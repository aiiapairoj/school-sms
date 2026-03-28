<?php
// ================================================================
//  รายวิชา (Subjects) — CRUD + CSV Import
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';
$error    = '';
$importLog= [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save') {
        $id           = (int)($_POST['id'] ?? 0);
        $classLevelId = (int)($_POST['class_level_id'] ?? 0);
        $groupId      = (int)($_POST['subject_group_id'] ?? 0);
        $code         = trim($_POST['subject_code'] ?? '');
        $name         = trim($_POST['subject_name'] ?? '');
        $credits      = (float)($_POST['credits'] ?? 0.5);
        $hours        = (int)($_POST['hours_per_week'] ?? 1);
        $type         = $_POST['subject_type'] ?? 'พื้นฐาน';
        $isActive     = isset($_POST['is_active']) ? 1 : 0;

        if (empty($code) || empty($name) || !$classLevelId) {
            $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        } else {
            $dup = $db->prepare("SELECT COUNT(*) FROM subjects WHERE subject_code=? AND school_id=? AND id!=?");
            $dup->execute([$code,$schoolId,$id]);
            if ($dup->fetchColumn() > 0) {
                $error = "รหัสวิชา $code มีอยู่แล้ว";
            } else {
                if ($id) {
                    $db->prepare("UPDATE subjects SET class_level_id=?,subject_group_id=?,subject_code=?,subject_name=?,credits=?,hours_per_week=?,subject_type=?,is_active=?,updated_at=NOW() WHERE id=? AND school_id=?")
                       ->execute([$classLevelId,$groupId?:null,$code,$name,$credits,$hours,$type,$isActive,$id,$schoolId]);
                    setFlash('success','แก้ไขวิชา "'.$name.'" เรียบร้อย');
                } else {
                    $db->prepare("INSERT INTO subjects(school_id,class_level_id,subject_group_id,subject_code,subject_name,credits,hours_per_week,subject_type,is_active) VALUES(?,?,?,?,?,?,?,?,?)")
                       ->execute([$schoolId,$classLevelId,$groupId?:null,$code,$name,$credits,$hours,$type,$isActive]);
                    setFlash('success','เพิ่มวิชา "'.$name.'" เรียบร้อย');
                }
                header('Location: subjects.php'); exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $db->prepare("SELECT COUNT(*) FROM grades WHERE subject_id=?");
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            setFlash('error','ไม่สามารถลบได้ มีการบันทึกคะแนนวิชานี้แล้ว');
        } else {
            $db->prepare("DELETE FROM subjects WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            setFlash('success','ลบวิชาเรียบร้อย');
        }
        header('Location: subjects.php'); exit;
    } elseif ($action === 'import_csv') {
        $file = $_FILES['csv_file'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $handle = fopen($file['tmp_name'], 'r');
            fgetcsv($handle); // skip header
            $ok = 0; $skip = 0;
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 7) { $skip++; continue; }
                [$name,$code,$credits,$hours,$groupName,$levelShort,$type] = $row;
                $name  = trim($name); $code = trim($code);
                if (empty($name) || empty($code)) { $skip++; continue; }
                // Find level
                $lv = $db->prepare("SELECT id FROM class_levels WHERE school_id=? AND (level_short=? OR level_name=?) LIMIT 1");
                $lv->execute([$schoolId,trim($levelShort),trim($levelShort)]);
                $lvId = $lv->fetchColumn();
                // Find group
                $gp = $db->prepare("SELECT id FROM subject_groups WHERE school_id=? AND group_name=? LIMIT 1");
                $gp->execute([$schoolId,trim($groupName)]);
                $gpId = $gp->fetchColumn();
                // Check dup
                $dup = $db->prepare("SELECT COUNT(*) FROM subjects WHERE subject_code=? AND school_id=?");
                $dup->execute([$code,$schoolId]);
                if ($dup->fetchColumn()) { $skip++; $importLog[] = "⚠️ $code ($name) — รหัสซ้ำ ข้ามไป"; continue; }
                $db->prepare("INSERT INTO subjects(school_id,class_level_id,subject_group_id,subject_code,subject_name,credits,hours_per_week,subject_type,is_active) VALUES(?,?,?,?,?,?,?,?,1)")
                   ->execute([$schoolId,$lvId?:null,$gpId?:null,$code,$name,(float)$credits,(int)$hours,trim($type)?:'พื้นฐาน']);
                $ok++;
                $importLog[] = "✅ $code — $name";
            }
            fclose($handle);
            setFlash('success',"นำเข้าวิชาสำเร็จ $ok รายการ" . ($skip>0 ? " (ข้าม $skip)" : ''));
        } else {
            setFlash('error','ไม่พบไฟล์หรือเกิดข้อผิดพลาด');
        }
        header('Location: subjects.php'); exit;
    }
}

// Filters
$filterLevel = (int)($_GET['level_id'] ?? 0);
$filterGroup = (int)($_GET['group_id'] ?? 0);
$search      = trim($_GET['q'] ?? '');

// Lookups
$allLevels = $db->prepare("SELECT * FROM class_levels WHERE school_id=? AND is_active=1 ORDER BY level_order");
$allLevels->execute([$schoolId]);
$allLevels = $allLevels->fetchAll();

$allGroups = $db->prepare("SELECT * FROM subject_groups WHERE school_id=? ORDER BY sort_order");
$allGroups->execute([$schoolId]);
$allGroups = $allGroups->fetchAll();

$where = "WHERE s.school_id=?";
$params = [$schoolId];
if ($filterLevel) { $where .= " AND s.class_level_id=?"; $params[] = $filterLevel; }
if ($filterGroup) { $where .= " AND s.subject_group_id=?"; $params[] = $filterGroup; }
if ($search)      { $where .= " AND (s.subject_code LIKE ? OR s.subject_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $db->prepare("
    SELECT s.*, cl.level_short, cl.level_name, sg.group_name, sg.group_code
    FROM subjects s
    LEFT JOIN class_levels cl ON cl.id=s.class_level_id
    LEFT JOIN subject_groups sg ON sg.id=s.subject_group_id
    $where
    ORDER BY cl.level_order, sg.sort_order, s.subject_code
");
$stmt->execute($params);
$subjects = $stmt->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $s2 = $db->prepare("SELECT * FROM subjects WHERE id=? AND school_id=?");
    $s2->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s2->fetch();
}

$pageTitle     = 'รายวิชา';
$currentModule = 'subjects';
$breadcrumb    = ['ข้อมูลการศึกษา' => null, 'รายวิชา' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-book"></i></div>
    <div>
      <h1>รายวิชา</h1>
      <p>จัดการรายวิชาทั้งหมด รองรับ 8 กลุ่มสาระการเรียนรู้</p>
    </div>
  </div>
  <div class="page-header-right">
    <a href="<?= APP_URL ?>/education/subject_groups.php" class="btn btn-outline">
      <i class="fas fa-folder-open"></i> กลุ่มสาระ
    </a>
    <button class="btn btn-outline" onclick="openModal('modalImport')">
      <i class="fas fa-upload"></i> นำเข้า CSV
    </button>
    <button class="btn btn-outline" onclick="openModal('modalSubject')">
      <i class="fas fa-plus"></i> เพิ่มวิชา
    </button>
  </div>
</div>

<!-- Filter bar -->
<div class="filter-bar">
  <div class="search-input-wrap">
    <i class="fas fa-search"></i>
    <input type="text" class="search-input" id="searchInput" placeholder="ค้นหารหัสวิชา / ชื่อวิชา..."
           value="<?= h($search) ?>">
  </div>
  <select class="form-control" id="filterLevel" style="width:180px;">
    <option value="">ทุกระดับชั้น</option>
    <?php foreach ($allLevels as $lv): ?>
    <option value="<?= $lv['id'] ?>" <?= $filterLevel==$lv['id'] ? 'selected' : '' ?>><?= h($lv['level_short']) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="form-control" id="filterGroup" style="width:200px;">
    <option value="">ทุกกลุ่มสาระ</option>
    <?php foreach ($allGroups as $g): ?>
    <option value="<?= $g['id'] ?>" <?= $filterGroup==$g['id'] ? 'selected' : '' ?>><?= h($g['group_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-secondary btn-sm" onclick="applyFilter()"><i class="fas fa-filter"></i> กรอง</button>
  <?php if ($filterLevel||$filterGroup||$search): ?>
  <a href="?" class="btn btn-sm" style="color:#94a3b8;"><i class="fas fa-times"></i> ล้าง</a>
  <?php endif; ?>
  <div style="margin-left:auto;">
    <button class="btn btn-sm btn-secondary" onclick="exportCSV()">
      <i class="fas fa-download"></i> Export CSV
    </button>
  </div>
</div>

<!-- Stats chips -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
  <?php
  $byGroup = [];
  foreach ($subjects as $s) {
    $gn = $s['group_name'] ?? 'ไม่ระบุ';
    $byGroup[$gn] = ($byGroup[$gn] ?? 0) + 1;
  }
  foreach ($byGroup as $gn => $cnt): ?>
  <span class="badge badge-blue"><?= h($gn) ?>: <?= $cnt ?></span>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-book"></i> รายวิชาทั้งหมด (<?= count($subjects) ?> วิชา)</div>
  </div>
  <div class="table-responsive">
    <table class="data-table" id="subjectTable">
      <thead>
        <tr>
          <th class="col-num">#</th>
          <th>รหัสวิชา</th>
          <th>ชื่อวิชา</th>
          <th>ระดับชั้น</th>
          <th>กลุ่มสาระ</th>
          <th>หน่วยกิต</th>
          <th>ชม./สัปดาห์</th>
          <th>ประเภท</th>
          <th>สถานะ</th>
          <th style="width:110px;">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subjects)): ?>
        <tr><td colspan="10" class="table-empty"><i class="fas fa-book"></i><div>ยังไม่มีรายวิชา</div></td></tr>
        <?php else: ?>
        <?php foreach ($subjects as $i => $row): ?>
        <tr>
          <td class="col-num text-muted"><?= $i+1 ?></td>
          <td><code style="background:#f1f5f9;padding:2px 8px;border-radius:6px;font-size:12px;"><?= h($row['subject_code']) ?></code></td>
          <td><strong><?= h($row['subject_name']) ?></strong></td>
          <td><?= h($row['level_short'] ?? '-') ?></td>
          <td>
            <?php if ($row['group_code']): ?>
            <span class="badge badge-purple"><?= h($row['group_code']) ?></span>
            <?php endif; ?>
            <span class="text-muted fs-12"><?= h($row['group_name'] ?? '-') ?></span>
          </td>
          <td class="text-center fw-600"><?= $row['credits'] ?></td>
          <td class="text-center"><?= $row['hours_per_week'] ?></td>
          <td>
            <span class="badge <?= $row['subject_type']==='พื้นฐาน' ? 'badge-blue' : 'badge-yellow' ?>">
              <?= h($row['subject_type']) ?>
            </span>
          </td>
          <td>
            <span class="badge <?= $row['is_active'] ? 'badge-green' : 'badge-gray' ?>">
              <?= $row['is_active'] ? 'ใช้งาน' : 'ปิด' ?>
            </span>
          </td>
          <td>
            <div style="display:flex;gap:5px;">
              <button class="btn-icon btn-icon-edit" onclick='editSubject(<?= json_encode($row) ?>)'>
                <i class="fas fa-pen"></i>
              </button>
              <form method="POST" id="del<?= $row['id'] ?>" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="button" class="btn-icon btn-icon-delete"
                        onclick="confirmDelete('del<?= $row['id'] ?>','<?= h($row['subject_name']) ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Add/Edit Subject -->
<div class="modal-overlay" id="modalSubject">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="modalSubjectTitle"><i class="fas fa-book"></i> เพิ่มรายวิชา</div>
      <button class="modal-close" onclick="closeModal('modalSubject')">&times;</button>
    </div>
    <?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editSubjectId" value="0">
      <div class="form-grid form-grid-3">
        <div class="form-group">
          <label class="required">รหัสวิชา</label>
          <input type="text" name="subject_code" id="editSubCode" class="form-control" placeholder="เช่น ท11101" required>
        </div>
        <div class="form-group col-2">
          <label class="required">ชื่อวิชา</label>
          <input type="text" name="subject_name" id="editSubName" class="form-control" placeholder="เช่น ภาษาไทย" required>
        </div>
        <div class="form-group">
          <label class="required">ระดับชั้น</label>
          <select name="class_level_id" id="editSubLevel" class="form-control" required>
            <option value="">เลือกระดับชั้น</option>
            <?php foreach ($allLevels as $lv): ?>
            <option value="<?= $lv['id'] ?>"><?= h($lv['level_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>กลุ่มสาระการเรียนรู้</label>
          <select name="subject_group_id" id="editSubGroup" class="form-control">
            <option value="">ไม่ระบุ</option>
            <?php foreach ($allGroups as $g): ?>
            <option value="<?= $g['id'] ?>"><?= h($g['group_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>ประเภทวิชา</label>
          <select name="subject_type" id="editSubType" class="form-control">
            <option value="พื้นฐาน">พื้นฐาน</option>
            <option value="เพิ่มเติม">เพิ่มเติม</option>
          </select>
        </div>
        <div class="form-group">
          <label>หน่วยกิต</label>
          <input type="number" name="credits" id="editSubCredits" class="form-control" value="0.5" step="0.5" min="0" max="10">
        </div>
        <div class="form-group">
          <label>ชั่วโมง/สัปดาห์</label>
          <input type="number" name="hours_per_week" id="editSubHours" class="form-control" value="1" min="0" max="30">
        </div>
        <div class="form-group col-3">
          <div class="form-check" style="margin-top:28px;">
            <input type="checkbox" name="is_active" id="editSubActive" checked>
            <label for="editSubActive">เปิดใช้งาน</label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalSubject')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import CSV -->
<div class="modal-overlay" id="modalImport">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-upload"></i> นำเข้าวิชาจาก CSV</div>
      <button class="modal-close" onclick="closeModal('modalImport')">&times;</button>
    </div>
    <div class="alert alert-info mb-16">
      <i class="fas fa-info-circle"></i>
      <div>
        <div style="font-weight:600;">รูปแบบ CSV</div>
        <code style="font-size:11px;">ชื่อรายวิชา, รหัสรายวิชา, หน่วยกิต, เวลาเรียน, กลุ่มสาระ, ชั้นเรียน, ประเภทวิชา</code>
        <div style="margin-top:6px;">
          <a href="<?= APP_URL ?>/assets/templates/subjects_template.csv" class="btn btn-sm btn-secondary">
            <i class="fas fa-download"></i> ดาวน์โหลด Template
          </a>
        </div>
      </div>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="import_csv">
      <div class="form-group">
        <label class="required">เลือกไฟล์ CSV</label>
        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalImport')">ยกเลิก</button>
        <button type="submit" class="btn btn-success"><i class="fas fa-upload"></i> นำเข้า</button>
      </div>
    </form>
  </div>
</div>

<script>
function editSubject(row) {
  document.getElementById('modalSubjectTitle').innerHTML = '<i class="fas fa-pen"></i> แก้ไขรายวิชา';
  document.getElementById('editSubjectId').value   = row.id;
  document.getElementById('editSubCode').value     = row.subject_code;
  document.getElementById('editSubName').value     = row.subject_name;
  document.getElementById('editSubLevel').value    = row.class_level_id || '';
  document.getElementById('editSubGroup').value    = row.subject_group_id || '';
  document.getElementById('editSubType').value     = row.subject_type || 'พื้นฐาน';
  document.getElementById('editSubCredits').value  = row.credits;
  document.getElementById('editSubHours').value    = row.hours_per_week;
  document.getElementById('editSubActive').checked = row.is_active == 1;
  openModal('modalSubject');
}

function applyFilter() {
  const q  = document.getElementById('searchInput').value;
  const lv = document.getElementById('filterLevel').value;
  const gp = document.getElementById('filterGroup').value;
  const params = new URLSearchParams();
  if (q)  params.set('q', q);
  if (lv) params.set('level_id', lv);
  if (gp) params.set('group_id', gp);
  location.href = '?' + params.toString();
}

function exportCSV() {
  const table = document.getElementById('subjectTable');
  const rows = [...table.querySelectorAll('tbody tr')];
  let csv = '\uFEFF' + 'รหัสวิชา,ชื่อวิชา,ระดับชั้น,กลุ่มสาระ,หน่วยกิต,ชม./สัปดาห์,ประเภท\n';
  rows.forEach(r => {
    const cells = r.querySelectorAll('td');
    if (cells.length < 9) return;
    csv += [cells[1].textContent.trim(), cells[2].textContent.trim(),
            cells[3].textContent.trim(), cells[4].textContent.trim(),
            cells[5].textContent.trim(), cells[6].textContent.trim(),
            cells[7].textContent.trim()].join(',') + '\n';
  });
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download = 'subjects.csv'; a.click();
}

document.getElementById('searchInput').addEventListener('keydown', e => {
  if (e.key === 'Enter') applyFilter();
});
<?php if ($error): ?>openModal('modalSubject');<?php endif; ?>
<?php if ($editRow): ?>editSubject(<?= json_encode($editRow) ?>);<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

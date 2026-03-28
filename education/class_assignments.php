<?php
// ================================================================
//  มอบหมายชั้นเรียน/ปีการศึกษา (Class Assignments)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save') {
        $id          = (int)($_POST['id'] ?? 0);
        $classLevelId= (int)($_POST['class_level_id'] ?? 0);
        $yearId      = (int)($_POST['academic_year_id'] ?? 0);
        $section     = (int)($_POST['section'] ?? 1);
        $maxStudents = (int)($_POST['max_students'] ?? 40);

        if (!$classLevelId || !$yearId || $section < 1) {
            $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        } else {
            $dup = $db->prepare("SELECT COUNT(*) FROM class_assignments WHERE class_level_id=? AND academic_year_id=? AND section=? AND school_id=? AND id!=?");
            $dup->execute([$classLevelId,$yearId,$section,$schoolId,$id]);
            if ($dup->fetchColumn() > 0) {
                $error = 'ชั้นเรียนนี้มีอยู่แล้ว (ซ้ำกัน)';
            } else {
                if ($id) {
                    $db->prepare("UPDATE class_assignments SET class_level_id=?,academic_year_id=?,section=?,max_students=?,updated_at=NOW() WHERE id=? AND school_id=?")
                       ->execute([$classLevelId,$yearId,$section,$maxStudents,$id,$schoolId]);
                    setFlash('success','แก้ไขชั้นเรียนเรียบร้อยแล้ว');
                } else {
                    $db->prepare("INSERT INTO class_assignments(school_id,class_level_id,academic_year_id,section,max_students) VALUES(?,?,?,?,?)")
                       ->execute([$schoolId,$classLevelId,$yearId,$section,$maxStudents]);
                    $newId = $db->lastInsertId();
                    activityLog('create','education','เพิ่มชั้นเรียน',null,$newId);
                    setFlash('success','เพิ่มชั้นเรียนเรียบร้อยแล้ว');
                }
                header('Location: class_assignments.php'); exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $db->prepare("SELECT COUNT(*) FROM student_classes WHERE class_assignment_id=?");
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            setFlash('error','ไม่สามารถลบได้ มีนักเรียนที่อยู่ในชั้นเรียนนี้');
        } else {
            $db->prepare("DELETE FROM class_assignments WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            setFlash('success','ลบชั้นเรียนเรียบร้อยแล้ว');
        }
        header('Location: class_assignments.php'); exit;
    } elseif ($action === 'bulk_create') {
        // Bulk create for a year
        $yearId    = (int)($_POST['bulk_year_id'] ?? 0);
        $levelIds  = $_POST['bulk_levels'] ?? [];
        $sections  = (int)($_POST['bulk_sections'] ?? 1);
        $maxStu    = (int)($_POST['bulk_max'] ?? 40);
        $created   = 0;
        foreach ($levelIds as $lid) {
            for ($s = 1; $s <= $sections; $s++) {
                $dup = $db->prepare("SELECT COUNT(*) FROM class_assignments WHERE class_level_id=? AND academic_year_id=? AND section=? AND school_id=?");
                $dup->execute([$lid,$yearId,$s,$schoolId]);
                if (!$dup->fetchColumn()) {
                    $db->prepare("INSERT INTO class_assignments(school_id,class_level_id,academic_year_id,section,max_students) VALUES(?,?,?,?,?)")
                       ->execute([$schoolId,$lid,$yearId,$s,$maxStu]);
                    $created++;
                }
            }
        }
        setFlash('success','เพิ่มชั้นเรียนอัตโนมัติ '.$created.' ห้อง');
        header('Location: class_assignments.php'); exit;
    }
}

// Filters
$filterYear = (int)($_GET['year_id'] ?? 0);

// Fetch lookup lists
$allYears  = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]);
$allYears  = $allYears->fetchAll();

$allLevels = $db->prepare("SELECT * FROM class_levels WHERE school_id=? AND is_active=1 ORDER BY level_order");
$allLevels->execute([$schoolId]);
$allLevels = $allLevels->fetchAll();

// Current year default
$curYear = getCurrentYear($db, $schoolId);
if (!$filterYear && $curYear) $filterYear = $curYear['id'];

// Fetch assignments
$where = "WHERE ca.school_id = ?";
$params = [$schoolId];
if ($filterYear) { $where .= " AND ca.academic_year_id = ?"; $params[] = $filterYear; }

$s = $db->prepare("
    SELECT ca.*,
        cl.level_name, cl.level_short, cl.level_order,
        ay.year AS academic_year, ay.is_current,
        (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_assignment_id = ca.id) AS student_count,
        (SELECT CONCAT(u.title,' ',u.first_name,' ',u.last_name)
         FROM class_teachers ct JOIN users u ON u.id=ct.user_id
         WHERE ct.class_assignment_id=ca.id LIMIT 1) AS teacher_name
    FROM class_assignments ca
    JOIN class_levels cl ON cl.id = ca.class_level_id
    JOIN academic_years ay ON ay.id = ca.academic_year_id
    $where
    ORDER BY cl.level_order, ca.section
");
$s->execute($params);
$assignments = $s->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $s2 = $db->prepare("SELECT * FROM class_assignments WHERE id=? AND school_id=?");
    $s2->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s2->fetch();
}

$pageTitle     = 'มอบหมายชั้นเรียน/ปี';
$currentModule = 'class_assignments';
$breadcrumb    = ['ข้อมูลการศึกษา' => null, 'มอบหมายชั้นเรียน/ปี' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-sitemap"></i></div>
    <div>
      <h1>มอบหมายชั้นเรียน/ปีการศึกษา</h1>
      <p>กำหนดชั้น-ห้อง-ปีการศึกษา รองรับหลายห้องต่อระดับชั้น</p>
    </div>
  </div>
  <div class="page-header-right">
    <button class="btn btn-outline" onclick="openModal('modalBulk')">
      <i class="fas fa-magic"></i> สร้างอัตโนมัติ
    </button>
    <button class="btn btn-outline" onclick="openModal('modalAssign')">
      <i class="fas fa-plus"></i> เพิ่มห้องเรียน
    </button>
  </div>
</div>

<!-- Year Filter Tabs -->
<div class="tab-nav" style="margin-bottom:18px;">
  <a href="?year_id=0" class="tab-btn <?= !$filterYear ? 'active' : '' ?>">ทั้งหมด</a>
  <?php foreach ($allYears as $y): ?>
  <a href="?year_id=<?= $y['id'] ?>" class="tab-btn <?= $filterYear==$y['id'] ? 'active' : '' ?>">
    <?= $y['year'] ?> <?php if ($y['is_current']): ?><span style="font-size:10px;">⭐</span><?php endif; ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-list"></i> รายการห้องเรียน (<?= count($assignments) ?> ห้อง)</div>
    <div style="display:flex;gap:8px;">
      <span class="badge badge-blue">นักเรียนทั้งหมด: <?= numFormat(array_sum(array_column($assignments,'student_count'))) ?> คน</span>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th class="col-num">#</th>
          <th>ห้องเรียน</th>
          <th>ปีการศึกษา</th>
          <th>นักเรียน/สูงสุด</th>
          <th>ครูประจำชั้น</th>
          <th style="width:130px;">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($assignments)): ?>
        <tr><td colspan="6" class="table-empty"><i class="fas fa-sitemap"></i><div>ยังไม่มีชั้นเรียน</div><div class="text-muted fs-12">กดปุ่ม "สร้างอัตโนมัติ" เพื่อสร้างทีเดียว</div></td></tr>
        <?php else: ?>
        <?php foreach ($assignments as $i => $row): ?>
        <tr>
          <td class="col-num text-muted"><?= $i+1 ?></td>
          <td>
            <div style="font-weight:600;font-size:15px;"><?= h($row['level_name']) ?>/<?= $row['section'] ?></div>
            <div class="text-muted fs-12"><?= h($row['level_short']) ?>-<?= $row['section'] ?></div>
          </td>
          <td>
            <span class="badge <?= $row['is_current'] ? 'badge-green' : 'badge-gray' ?>">
              <?= $row['academic_year'] ?> พ.ศ.
            </span>
          </td>
          <td>
            <?php
              $pct = $row['max_students'] > 0 ? ($row['student_count']/$row['max_students']*100) : 0;
              $pctColor = $pct > 90 ? '#ef4444' : ($pct > 70 ? '#f59e0b' : '#10b981');
            ?>
            <div style="font-weight:600;"><?= $row['student_count'] ?> / <?= $row['max_students'] ?> คน</div>
            <div style="height:4px;background:#e2e8f0;border-radius:4px;margin-top:4px;width:80px;">
              <div style="height:100%;background:<?= $pctColor ?>;border-radius:4px;width:<?= min(100,$pct) ?>%;"></div>
            </div>
          </td>
          <td>
            <?php if ($row['teacher_name']): ?>
            <span class="text-muted"><?= h($row['teacher_name']) ?></span>
            <?php else: ?>
            <span class="badge badge-yellow"><i class="fas fa-exclamation"></i> ยังไม่ได้กำหนด</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <button class="btn-icon btn-icon-edit" onclick='editAssign(<?= json_encode($row) ?>)'>
                <i class="fas fa-pen"></i>
              </button>
              <?php if ($row['student_count'] == 0): ?>
              <form method="POST" id="del<?= $row['id'] ?>" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="button" class="btn-icon btn-icon-delete"
                        onclick="confirmDelete('del<?= $row['id'] ?>','ห้อง <?= h($row['level_short']) ?>/<?= $row['section'] ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
              <?php else: ?>
              <button class="btn-icon" style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed;" title="มีนักเรียนอยู่">
                <i class="fas fa-trash"></i>
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Add/Edit -->
<div class="modal-overlay" id="modalAssign">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modalAssignTitle"><i class="fas fa-plus"></i> เพิ่มห้องเรียน</div>
      <button class="modal-close" onclick="closeModal('modalAssign')">&times;</button>
    </div>
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= h($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editAssignId" value="0">
      <div class="form-grid">
        <div class="form-group">
          <label class="required">ระดับชั้น</label>
          <select name="class_level_id" id="editAssignLevel" class="form-control" required>
            <option value="">เลือกระดับชั้น</option>
            <?php foreach ($allLevels as $lv): ?>
            <option value="<?= $lv['id'] ?>"><?= h($lv['level_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="required">ปีการศึกษา</label>
          <select name="academic_year_id" id="editAssignYear" class="form-control" required>
            <option value="">เลือกปีการศึกษา</option>
            <?php foreach ($allYears as $y): ?>
            <option value="<?= $y['id'] ?>" <?= $y['is_current'] ? 'selected' : '' ?>>
              <?= $y['year'] ?> พ.ศ.<?= $y['is_current'] ? ' (ปัจจุบัน)' : '' ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="required">ห้อง (Section)</label>
          <input type="number" name="section" id="editAssignSection" class="form-control" value="1" min="1" max="20">
        </div>
        <div class="form-group">
          <label>จำนวนนักเรียนสูงสุด</label>
          <input type="number" name="max_students" id="editAssignMax" class="form-control" value="40" min="1" max="200">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalAssign')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Bulk Create -->
<div class="modal-overlay" id="modalBulk">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-magic"></i> สร้างชั้นเรียนอัตโนมัติ</div>
      <button class="modal-close" onclick="closeModal('modalBulk')">&times;</button>
    </div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="bulk_create">
      <div class="form-group" style="margin-bottom:16px;">
        <label class="required">ปีการศึกษา</label>
        <select name="bulk_year_id" class="form-control" required>
          <?php foreach ($allYears as $y): ?>
          <option value="<?= $y['id'] ?>" <?= $y['is_current'] ? 'selected' : '' ?>>
            <?= $y['year'] ?> พ.ศ.<?= $y['is_current'] ? ' (ปัจจุบัน)' : '' ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:16px;">
        <label class="required">เลือกระดับชั้น</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
          <?php foreach ($allLevels as $lv): ?>
          <label style="display:flex;align-items:center;gap:6px;padding:6px 12px;border:1.5px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:13px;">
            <input type="checkbox" name="bulk_levels[]" value="<?= $lv['id'] ?>" checked>
            <?= h($lv['level_short'] ?: $lv['level_name']) ?>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>จำนวนห้องต่อชั้น</label>
          <input type="number" name="bulk_sections" class="form-control" value="1" min="1" max="10">
          <div class="form-hint">จะสร้างห้อง/1, /2, /3... ตามจำนวนนี้</div>
        </div>
        <div class="form-group">
          <label>จำนวนนักเรียนสูงสุดต่อห้อง</label>
          <input type="number" name="bulk_max" class="form-control" value="40" min="1" max="200">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalBulk')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-magic"></i> สร้างอัตโนมัติ</button>
      </div>
    </form>
  </div>
</div>

<script>
function editAssign(row) {
  document.getElementById('modalAssignTitle').innerHTML = '<i class="fas fa-pen"></i> แก้ไขห้องเรียน';
  document.getElementById('editAssignId').value      = row.id;
  document.getElementById('editAssignLevel').value   = row.class_level_id;
  document.getElementById('editAssignYear').value    = row.academic_year_id;
  document.getElementById('editAssignSection').value = row.section;
  document.getElementById('editAssignMax').value     = row.max_students;
  openModal('modalAssign');
}
<?php if ($error): ?>openModal('modalAssign');<?php endif; ?>
<?php if ($editRow): ?>editAssign(<?= json_encode($editRow) ?>);<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

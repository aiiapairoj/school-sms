<?php
// ================================================================
//  ปีการศึกษา (Academic Years) — CRUD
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
        $year        = (int)($_POST['year'] ?? 0);
        $startDate   = $_POST['start_date'] ?? '';
        $endDate     = $_POST['end_date'] ?? '';
        $scoreType   = trim($_POST['scoring_type'] ?? 'ภาคเรียนละ 100 คะแนน');
        $isCurrent   = isset($_POST['is_current']) ? 1 : 0;

        if ($year < 2500 || $year > 2600) {
            $error = 'ปีการศึกษาไม่ถูกต้อง (พ.ศ. 2500–2600)';
        } else {
            // Check duplicate
            $dup = $db->prepare("SELECT COUNT(*) FROM academic_years WHERE year=? AND school_id=? AND id!=?");
            $dup->execute([$year, $schoolId, $id]);
            if ($dup->fetchColumn() > 0) {
                $error = "ปีการศึกษา $year มีอยู่แล้ว";
            } else {
                if ($isCurrent) {
                    $db->prepare("UPDATE academic_years SET is_current=0 WHERE school_id=?")->execute([$schoolId]);
                }
                if ($id) {
                    $db->prepare("UPDATE academic_years SET year=?,scoring_type=?,is_current=?,start_date=?,end_date=?,updated_at=NOW() WHERE id=? AND school_id=?")
                       ->execute([$year,$scoreType,$isCurrent,$startDate?:null,$endDate?:null,$id,$schoolId]);
                    activityLog('update','education','แก้ไขปีการศึกษา: '.$year,null,$id);
                    setFlash('success','แก้ไขปีการศึกษา '.$year.' เรียบร้อยแล้ว');
                } else {
                    $db->prepare("INSERT INTO academic_years(school_id,year,scoring_type,is_current,start_date,end_date) VALUES(?,?,?,?,?,?)")
                       ->execute([$schoolId,$year,$scoreType,$isCurrent,$startDate?:null,$endDate?:null]);
                    $newId = $db->lastInsertId();
                    activityLog('create','education','เพิ่มปีการศึกษา: '.$year,null,$newId);
                    setFlash('success','เพิ่มปีการศึกษา '.$year.' เรียบร้อยแล้ว');
                }
                header('Location: academic_years.php'); exit;
            }
        }
    } elseif ($action === 'set_current') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("UPDATE academic_years SET is_current=0 WHERE school_id=?")->execute([$schoolId]);
        $db->prepare("UPDATE academic_years SET is_current=1 WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
        setFlash('success','เปลี่ยนปีการศึกษาปัจจุบันเรียบร้อยแล้ว');
        header('Location: academic_years.php'); exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $db->prepare("SELECT COUNT(*) FROM class_assignments WHERE academic_year_id=? AND school_id=?");
        $used->execute([$id,$schoolId]);
        if ($used->fetchColumn() > 0) {
            setFlash('error','ไม่สามารถลบได้ มีชั้นเรียนที่ใช้ปีการศึกษานี้อยู่');
        } else {
            $db->prepare("DELETE FROM academic_years WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            setFlash('success','ลบปีการศึกษาเรียบร้อยแล้ว');
        }
        header('Location: academic_years.php'); exit;
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM academic_years WHERE id=? AND school_id=?");
    $s->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s->fetch();
}

// Fetch with stats
$rows = $db->prepare("
    SELECT ay.*,
        (SELECT COUNT(DISTINCT ca.id) FROM class_assignments ca WHERE ca.academic_year_id=ay.id) as class_count,
        (SELECT COUNT(DISTINCT sc.student_id)
         FROM student_classes sc JOIN class_assignments ca ON ca.id=sc.class_assignment_id
         WHERE ca.academic_year_id=ay.id) as student_count
    FROM academic_years ay
    WHERE ay.school_id=?
    ORDER BY ay.year DESC
");
$rows->execute([$schoolId]);
$years = $rows->fetchAll();

$pageTitle     = 'ปีการศึกษา';
$currentModule = 'academic_years';
$breadcrumb    = ['ข้อมูลการศึกษา' => null, 'ปีการศึกษา' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-calendar-check"></i></div>
    <div>
      <h1>ปีการศึกษา</h1>
      <p>จัดการปีการศึกษา พ.ศ. และกำหนดปีปัจจุบัน</p>
    </div>
  </div>
  <div class="page-header-right">
    <button class="btn btn-outline" onclick="openModal('modalYear')">
      <i class="fas fa-plus"></i> เพิ่มปีการศึกษา
    </button>
  </div>
</div>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-calendar"></i> รายการปีการศึกษา</div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th class="col-num">#</th>
          <th>ปีการศึกษา</th>
          <th>วันเปิด–ปิด</th>
          <th>รูปแบบวัดผล</th>
          <th>จำนวนห้อง</th>
          <th>นักเรียน</th>
          <th>สถานะ</th>
          <th style="width:140px;">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($years)): ?>
        <tr><td colspan="8" class="table-empty"><i class="fas fa-calendar"></i><div>ยังไม่มีปีการศึกษา</div></td></tr>
        <?php else: ?>
        <?php foreach ($years as $i => $row): ?>
        <tr <?= $row['is_current'] ? 'style="background:#f0f9ff;"' : '' ?>>
          <td class="col-num text-muted"><?= $i+1 ?></td>
          <td>
            <strong style="font-size:16px;"><?= $row['year'] ?></strong>
            <?php if ($row['is_current']): ?>
            <span class="badge badge-green" style="margin-left:6px;"><i class="fas fa-star"></i> ปัจจุบัน</span>
            <?php endif; ?>
          </td>
          <td class="text-muted">
            <?php if ($row['start_date'] && $row['end_date']): ?>
            <?= thaiDate($row['start_date'],true) ?> — <?= thaiDate($row['end_date'],true) ?>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td><?= h($row['scoring_type'] ?? '-') ?></td>
          <td><span class="badge badge-blue"><?= $row['class_count'] ?> ห้อง</span></td>
          <td><span class="badge badge-purple"><?= numFormat($row['student_count']) ?> คน</span></td>
          <td>
            <?php if ($row['is_current']): ?>
            <span class="badge badge-green">ปีปัจจุบัน</span>
            <?php else: ?>
            <form method="POST" style="display:inline;">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="set_current">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <button type="submit" class="btn btn-sm btn-secondary">ตั้งเป็นปัจจุบัน</button>
            </form>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <button class="btn-icon btn-icon-edit" onclick='editYear(<?= json_encode($row) ?>)' title="แก้ไข">
                <i class="fas fa-pen"></i>
              </button>
              <?php if (!$row['is_current'] && $row['class_count'] == 0): ?>
              <form method="POST" id="del<?= $row['id'] ?>" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="button" class="btn-icon btn-icon-delete" onclick="confirmDelete('del<?= $row['id'] ?>','ปี <?= $row['year'] ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
              <?php else: ?>
              <button class="btn-icon" style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed;">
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

<!-- Modal -->
<div class="modal-overlay" id="modalYear">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modalYearTitle"><i class="fas fa-calendar-check"></i> เพิ่มปีการศึกษา</div>
      <button class="modal-close" onclick="closeModal('modalYear')">&times;</button>
    </div>
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= h($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editYearId" value="0">
      <div class="form-grid">
        <div class="form-group">
          <label class="required">ปีการศึกษา (พ.ศ.)</label>
          <input type="number" name="year" id="editYearNum" class="form-control"
                 value="<?= currentThaiYear() ?>" min="2500" max="2600" required>
        </div>
        <div class="form-group">
          <label>รูปแบบการวัดผล</label>
          <input type="text" name="scoring_type" id="editScoreType" class="form-control"
                 value="ภาคเรียนละ 100 คะแนน">
        </div>
        <div class="form-group">
          <label>วันเปิดเรียน</label>
          <input type="date" name="start_date" id="editStartDate" class="form-control">
        </div>
        <div class="form-group">
          <label>วันปิดเรียน</label>
          <input type="date" name="end_date" id="editEndDate" class="form-control">
        </div>
        <div class="form-group col-2">
          <div class="form-check" style="margin-top:8px;">
            <input type="checkbox" name="is_current" id="editIsCurrent">
            <label for="editIsCurrent">ตั้งเป็นปีการศึกษาปัจจุบัน</label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalYear')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
function editYear(row) {
  document.getElementById('modalYearTitle').innerHTML = '<i class="fas fa-calendar-check"></i> แก้ไขปีการศึกษา';
  document.getElementById('editYearId').value     = row.id;
  document.getElementById('editYearNum').value    = row.year;
  document.getElementById('editScoreType').value  = row.scoring_type || '';
  document.getElementById('editStartDate').value  = row.start_date || '';
  document.getElementById('editEndDate').value    = row.end_date || '';
  document.getElementById('editIsCurrent').checked = row.is_current == 1;
  openModal('modalYear');
}
<?php if ($error): ?>openModal('modalYear');<?php endif; ?>
<?php if ($editRow): ?>editYear(<?= json_encode($editRow) ?>);<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

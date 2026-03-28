<?php
// ================================================================
//  ระดับชั้น (Class Levels) — CRUD
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';
$error    = '';

// ─── Handle POST ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save') {
        $id        = (int)($_POST['id'] ?? 0);
        $levelName = trim($_POST['level_name'] ?? '');
        $levelShort= trim($_POST['level_short'] ?? '');
        $levelOrder= (int)($_POST['level_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (empty($levelName)) {
            $error = 'กรุณากรอกชื่อระดับชั้น';
        } else {
            if ($id) {
                $db->prepare("UPDATE class_levels SET level_name=?,level_short=?,level_order=?,is_active=?,updated_at=NOW() WHERE id=? AND school_id=?")
                   ->execute([$levelName,$levelShort,$levelOrder,$isActive,$id,$schoolId]);
                activityLog('update','education','แก้ไขระดับชั้น: '.$levelName,null,$id);
                setFlash('success','แก้ไขระดับชั้น "'.$levelName.'" เรียบร้อยแล้ว');
            } else {
                $db->prepare("INSERT INTO class_levels(school_id,level_name,level_short,level_order,is_active) VALUES(?,?,?,?,?)")
                   ->execute([$schoolId,$levelName,$levelShort,$levelOrder,$isActive]);
                $newId = $db->lastInsertId();
                activityLog('create','education','เพิ่มระดับชั้น: '.$levelName,null,$newId);
                setFlash('success','เพิ่มระดับชั้น "'.$levelName.'" เรียบร้อยแล้ว');
            }
            header('Location: class_levels.php'); exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Check usage
        $used = $db->prepare("SELECT COUNT(*) FROM class_assignments WHERE class_level_id=? AND school_id=?");
        $used->execute([$id,$schoolId]);
        if ($used->fetchColumn() > 0) {
            setFlash('error','ไม่สามารถลบได้ มีชั้นเรียนที่ใช้ระดับชั้นนี้อยู่');
        } else {
            $row = $db->prepare("SELECT level_name FROM class_levels WHERE id=?");
            $row->execute([$id]);
            $name = $row->fetchColumn();
            $db->prepare("DELETE FROM class_levels WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            activityLog('delete','education','ลบระดับชั้น: '.$name,null,$id);
            setFlash('success','ลบระดับชั้น "'.$name.'" เรียบร้อยแล้ว');
        }
        header('Location: class_levels.php'); exit;
    }
}

// ─── Edit record ──────────────────────────────────────────────────
$editRow = null;
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM class_levels WHERE id=? AND school_id=?");
    $s->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s->fetch();
}

// ─── Fetch all ────────────────────────────────────────────────────
$rows = $db->prepare("
    SELECT cl.*,
        (SELECT COUNT(*) FROM class_assignments ca WHERE ca.class_level_id=cl.id) AS assign_count
    FROM class_levels cl
    WHERE cl.school_id=? ORDER BY cl.level_order, cl.id
");
$rows->execute([$schoolId]);
$levels = $rows->fetchAll();

$pageTitle     = 'ระดับชั้น';
$currentModule = 'class_levels';
$breadcrumb    = ['ข้อมูลการศึกษา' => null, 'ระดับชั้น' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-layer-group"></i></div>
    <div>
      <h1>ระดับชั้น</h1>
      <p>จัดการระดับชั้นเรียนทั้งหมดของโรงเรียน (ป.1–ป.6 / ม.1–ม.6)</p>
    </div>
  </div>
  <div class="page-header-right">
    <button class="btn btn-outline" onclick="openModal('modalAdd')">
      <i class="fas fa-plus"></i> เพิ่มระดับชั้น
    </button>
  </div>
</div>

<!-- Quick Setup -->
<?php if (count($levels) === 0): ?>
<div class="card mb-20">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-magic"></i> ตั้งค่าด่วน</div>
  </div>
  <p style="color:#64748b;margin-bottom:16px;">ยังไม่มีระดับชั้น กรุณาเพิ่มหรือใช้ปุ่มตั้งค่าด่วน</p>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="quick_setup">
      <button type="button" class="btn btn-primary" onclick="quickSetup('primary')">
        <i class="fas fa-bolt"></i> เพิ่ม ป.1–ป.6 (ประถม)
      </button>
    </form>
    <button type="button" class="btn btn-success" onclick="quickSetup('secondary')">
      <i class="fas fa-bolt"></i> เพิ่ม ม.1–ม.6 (มัธยม)
    </button>
  </div>
</div>
<?php endif; ?>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-list"></i> รายการระดับชั้น (<?= count($levels) ?> ชั้น)</div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalAdd')">
      <i class="fas fa-plus"></i> เพิ่ม
    </button>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th class="col-num">#</th>
          <th>ชื่อระดับชั้น</th>
          <th>ชื่อย่อ</th>
          <th>ลำดับ</th>
          <th>จำนวนห้อง</th>
          <th>สถานะ</th>
          <th style="width:120px;">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($levels)): ?>
        <tr><td colspan="7" class="table-empty"><i class="fas fa-layer-group"></i><div>ยังไม่มีระดับชั้น</div></td></tr>
        <?php else: ?>
        <?php foreach ($levels as $i => $row): ?>
        <tr>
          <td class="col-num text-muted"><?= $i+1 ?></td>
          <td><strong><?= h($row['level_name']) ?></strong></td>
          <td><?= h($row['level_short']) ?></td>
          <td><?= $row['level_order'] ?></td>
          <td>
            <?php if ($row['assign_count'] > 0): ?>
            <span class="badge badge-blue"><?= $row['assign_count'] ?> ห้อง</span>
            <?php else: ?>
            <span class="badge badge-gray">ยังไม่มี</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($row['is_active']): ?>
            <span class="badge badge-green"><i class="fas fa-check"></i> ใช้งาน</span>
            <?php else: ?>
            <span class="badge badge-gray"><i class="fas fa-times"></i> ปิด</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <button class="btn-icon btn-icon-edit" title="แก้ไข"
                      onclick='editLevel(<?= json_encode($row) ?>)'>
                <i class="fas fa-pen"></i>
              </button>
              <?php if ($row['assign_count'] == 0): ?>
              <form method="POST" id="del<?= $row['id'] ?>" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="button" class="btn-icon btn-icon-delete" title="ลบ"
                        onclick="confirmDelete('del<?= $row['id'] ?>','<?= h($row['level_name']) ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
              <?php else: ?>
              <button class="btn-icon" style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed;" title="มีห้องเรียนอยู่ ไม่สามารถลบ">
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
<div class="modal-overlay" id="modalAdd">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-title" id="modalAddTitle"><i class="fas fa-layer-group"></i> เพิ่มระดับชั้น</div>
      <button class="modal-close" onclick="closeModal('modalAdd')">&times;</button>
    </div>
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= h($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editId" value="0">
      <div class="form-group" style="margin-bottom:14px;">
        <label class="required">ชื่อระดับชั้น</label>
        <input type="text" name="level_name" id="editName" class="form-control"
               placeholder="เช่น ประถมศึกษาปีที่ 1" required>
      </div>
      <div class="form-grid" style="margin-bottom:14px;">
        <div class="form-group">
          <label>ชื่อย่อ</label>
          <input type="text" name="level_short" id="editShort" class="form-control"
                 placeholder="เช่น ป.1">
        </div>
        <div class="form-group">
          <label>ลำดับจัดเรียง</label>
          <input type="number" name="level_order" id="editOrder" class="form-control" value="0" min="0">
        </div>
      </div>
      <div class="form-check" style="margin-bottom:20px;">
        <input type="checkbox" name="is_active" id="editActive" checked>
        <label for="editActive">เปิดใช้งาน</label>
      </div>
      <div class="modal-footer" style="margin-top:0;padding-top:0;border-top:none;justify-content:space-between;">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalAdd')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
function editLevel(row) {
  document.getElementById('modalAddTitle').innerHTML = '<i class="fas fa-layer-group"></i> แก้ไขระดับชั้น';
  document.getElementById('editId').value    = row.id;
  document.getElementById('editName').value  = row.level_name;
  document.getElementById('editShort').value = row.level_short || '';
  document.getElementById('editOrder').value = row.level_order;
  document.getElementById('editActive').checked = row.is_active == 1;
  openModal('modalAdd');
}

async function quickSetup(type) {
  const levels = type === 'primary'
    ? [['ประถมศึกษาปีที่ 1','ป.1',1],['ประถมศึกษาปีที่ 2','ป.2',2],
       ['ประถมศึกษาปีที่ 3','ป.3',3],['ประถมศึกษาปีที่ 4','ป.4',4],
       ['ประถมศึกษาปีที่ 5','ป.5',5],['ประถมศึกษาปีที่ 6','ป.6',6]]
    : [['มัธยมศึกษาปีที่ 1','ม.1',7],['มัธยมศึกษาปีที่ 2','ม.2',8],
       ['มัธยมศึกษาปีที่ 3','ม.3',9],['มัธยมศึกษาปีที่ 4','ม.4',10],
       ['มัธยมศึกษาปีที่ 5','ม.5',11],['มัธยมศึกษาปีที่ 6','ม.6',12]];

  for (const [name, short, order] of levels) {
    const fd = new FormData();
    fd.append('csrf_token', '<?= csrfToken() ?>');
    fd.append('action', 'save');
    fd.append('id', '0');
    fd.append('level_name', name);
    fd.append('level_short', short);
    fd.append('level_order', order);
    fd.append('is_active', '1');
    await fetch('', { method: 'POST', body: fd });
  }
  location.reload();
}

<?php if ($error): ?>openModal('modalAdd');<?php endif; ?>
<?php if ($editRow): ?>editLevel(<?= json_encode($editRow) ?>);<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

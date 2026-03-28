<?php
// ================================================================
//  กลุ่มสาระการเรียนรู้ (Subject Groups) — CRUD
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
        $id        = (int)($_POST['id'] ?? 0);
        $name      = trim($_POST['group_name'] ?? '');
        $code      = trim($_POST['group_code'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        if (empty($name)) { $error = 'กรุณากรอกชื่อกลุ่มสาระ'; }
        else {
            if ($id) {
                $db->prepare("UPDATE subject_groups SET group_name=?,group_code=?,sort_order=?,updated_at=NOW() WHERE id=? AND school_id=?")
                   ->execute([$name,$code,$sortOrder,$id,$schoolId]);
                setFlash('success','แก้ไขกลุ่มสาระ "'.$name.'" เรียบร้อย');
            } else {
                $db->prepare("INSERT INTO subject_groups(school_id,group_name,group_code,sort_order) VALUES(?,?,?,?)")
                   ->execute([$schoolId,$name,$code,$sortOrder]);
                setFlash('success','เพิ่มกลุ่มสาระ "'.$name.'" เรียบร้อย');
            }
            header('Location: subject_groups.php'); exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $db->prepare("SELECT COUNT(*) FROM subjects WHERE subject_group_id=? AND school_id=?");
        $used->execute([$id,$schoolId]);
        if ($used->fetchColumn() > 0) {
            setFlash('error','ไม่สามารถลบได้ มีวิชาที่ใช้กลุ่มสาระนี้อยู่');
        } else {
            $db->prepare("DELETE FROM subject_groups WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            setFlash('success','ลบกลุ่มสาระเรียบร้อย');
        }
        header('Location: subject_groups.php'); exit;
    } elseif ($action === 'setup_8') {
        $groups8 = [
            ['ภาษาไทย','TH',1],['คณิตศาสตร์','MA',2],
            ['วิทยาศาสตร์และเทคโนโลยี','SC',3],
            ['สังคมศึกษา ศาสนาและวัฒนธรรม','SO',4],
            ['สุขศึกษาและพลศึกษา','HE',5],['ศิลปะ','AR',6],
            ['การงานอาชีพ','WO',7],['ภาษาต่างประเทศ','EN',8],
        ];
        foreach ($groups8 as [$n,$c,$o]) {
            $exists = $db->prepare("SELECT COUNT(*) FROM subject_groups WHERE school_id=? AND group_code=?");
            $exists->execute([$schoolId,$c]);
            if (!$exists->fetchColumn()) {
                $db->prepare("INSERT INTO subject_groups(school_id,group_name,group_code,sort_order) VALUES(?,?,?,?)")
                   ->execute([$schoolId,$n,$c,$o]);
            }
        }
        setFlash('success','เพิ่ม 8 กลุ่มสาระหลักเรียบร้อยแล้ว');
        header('Location: subject_groups.php'); exit;
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM subject_groups WHERE id=? AND school_id=?");
    $s->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s->fetch();
}

$rows = $db->prepare("
    SELECT sg.*,(SELECT COUNT(*) FROM subjects s WHERE s.subject_group_id=sg.id) AS subj_count
    FROM subject_groups sg WHERE sg.school_id=? ORDER BY sg.sort_order,sg.id
");
$rows->execute([$schoolId]);
$groups = $rows->fetchAll();

$pageTitle     = 'กลุ่มสาระการเรียนรู้';
$currentModule = 'subject_groups';
$breadcrumb    = ['ข้อมูลการศึกษา' => null, 'กลุ่มสาระการเรียนรู้' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-folder-open"></i></div>
    <div><h1>กลุ่มสาระการเรียนรู้</h1><p>จัดการ 8 กลุ่มสาระหลักตามหลักสูตรแกนกลาง</p></div>
  </div>
  <div class="page-header-right">
    <?php if (count($groups) === 0): ?>
    <form method="POST" style="display:inline;">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="setup_8">
      <button type="submit" class="btn btn-success"><i class="fas fa-magic"></i> ตั้งค่า 8 กลุ่มสาระ</button>
    </form>
    <?php endif; ?>
    <button class="btn btn-outline" onclick="openModal('modalGroup')"><i class="fas fa-plus"></i> เพิ่มกลุ่มสาระ</button>
  </div>
</div>

<?php if (count($groups) === 0): ?>
<div class="card mb-20" style="text-align:center;padding:40px;">
  <div style="font-size:48px;color:#e2e8f0;margin-bottom:16px;"><i class="fas fa-folder-open"></i></div>
  <div style="font-size:16px;font-weight:600;margin-bottom:8px;">ยังไม่มีกลุ่มสาระการเรียนรู้</div>
  <p class="text-muted">กดปุ่ม "ตั้งค่า 8 กลุ่มสาระ" เพื่อเพิ่มกลุ่มสาระมาตรฐานตามหลักสูตรแกนกลาง</p>
</div>
<?php else: ?>
<div class="grid-4 mb-20">
<?php foreach ($groups as $g):
  $bgColors=['TH'=>'#eff6ff','MA'=>'#ecfdf5','SC'=>'#f5f3ff','SO'=>'#fff7ed','HE'=>'#fef2f2','AR'=>'#fdf4ff','WO'=>'#f0fdf4','EN'=>'#fffbeb'];
  $textColors=['TH'=>'#3b82f6','MA'=>'#10b981','SC'=>'#8b5cf6','SO'=>'#f97316','HE'=>'#ef4444','AR'=>'#a855f7','WO'=>'#22c55e','EN'=>'#f59e0b'];
  $bg = $bgColors[$g['group_code']] ?? '#f1f5f9';
  $tc = $textColors[$g['group_code']] ?? '#64748b';
?>
<div class="card" style="text-align:center;cursor:pointer;" onclick='editGroup(<?= json_encode($g) ?>)'>
  <div style="width:60px;height:60px;border-radius:16px;background:<?= $bg ?>;color:<?= $tc ?>;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;margin:0 auto 12px;">
    <?= h($g['group_code'] ?: mb_substr($g['group_name'],0,2)) ?>
  </div>
  <div style="font-weight:600;font-size:13px;"><?= h($g['group_name']) ?></div>
  <div class="badge badge-blue" style="margin-top:8px;"><?= $g['subj_count'] ?> วิชา</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-list"></i> รายการกลุ่มสาระ</div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalGroup')"><i class="fas fa-plus"></i> เพิ่ม</button>
  </div>
  <table class="data-table">
    <thead><tr><th>#</th><th>รหัส</th><th>ชื่อกลุ่มสาระ</th><th>ลำดับ</th><th>จำนวนวิชา</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php if (empty($groups)): ?>
      <tr><td colspan="6" class="table-empty"><i class="fas fa-folder"></i><div>ยังไม่มีกลุ่มสาระ</div></td></tr>
      <?php else: ?>
      <?php foreach ($groups as $i => $g): ?>
      <tr>
        <td class="col-num"><?= $i+1 ?></td>
        <td><code style="background:#f1f5f9;padding:2px 8px;border-radius:6px;"><?= h($g['group_code']) ?></code></td>
        <td><strong><?= h($g['group_name']) ?></strong></td>
        <td><?= $g['sort_order'] ?></td>
        <td><span class="badge badge-blue"><?= $g['subj_count'] ?> วิชา</span></td>
        <td>
          <div style="display:flex;gap:6px;">
            <button class="btn-icon btn-icon-edit" onclick='editGroup(<?= json_encode($g) ?>)'><i class="fas fa-pen"></i></button>
            <?php if ($g['subj_count'] == 0): ?>
            <form method="POST" id="del<?= $g['id'] ?>" style="display:inline;">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $g['id'] ?>">
              <button type="button" class="btn-icon btn-icon-delete" onclick="confirmDelete('del<?= $g['id'] ?>','<?= h($g['group_name']) ?>')">
                <i class="fas fa-trash"></i>
              </button>
            </form>
            <?php else: ?>
            <button class="btn-icon" style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed;"><i class="fas fa-trash"></i></button>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalGroup">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-title" id="modalGroupTitle"><i class="fas fa-folder-open"></i> เพิ่มกลุ่มสาระ</div>
      <button class="modal-close" onclick="closeModal('modalGroup')">&times;</button>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editGroupId" value="0">
      <div class="form-group" style="margin-bottom:14px;">
        <label class="required">ชื่อกลุ่มสาระ</label>
        <input type="text" name="group_name" id="editGroupName" class="form-control" placeholder="เช่น ภาษาไทย" required>
      </div>
      <div class="form-grid" style="margin-bottom:14px;">
        <div class="form-group">
          <label>รหัสกลุ่ม</label>
          <input type="text" name="group_code" id="editGroupCode" class="form-control" placeholder="เช่น TH, MA">
        </div>
        <div class="form-group">
          <label>ลำดับ</label>
          <input type="number" name="sort_order" id="editGroupOrder" class="form-control" value="0">
        </div>
      </div>
      <div class="modal-footer" style="padding-top:0;border-top:none;margin-top:0;">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalGroup')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
function editGroup(row) {
  document.getElementById('modalGroupTitle').innerHTML = '<i class="fas fa-pen"></i> แก้ไขกลุ่มสาระ';
  document.getElementById('editGroupId').value    = row.id;
  document.getElementById('editGroupName').value  = row.group_name;
  document.getElementById('editGroupCode').value  = row.group_code || '';
  document.getElementById('editGroupOrder').value = row.sort_order;
  openModal('modalGroup');
}
<?php if ($error): ?>openModal('modalGroup');<?php endif; ?>
<?php if ($editRow): ?>editGroup(<?= json_encode($editRow) ?>);<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

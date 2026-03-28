<?php
// ================================================================
//  จัดการผู้ใช้งาน (Users) — Admin only
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
if (!hasRole('admin','director')) {
    setFlash('error','คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    header('Location: '.APP_URL.'/dashboard.php'); exit;
}

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save') {
        $id        = (int)($_POST['id'] ?? 0);
        $username  = trim($_POST['username']  ?? '');
        $password  = $_POST['password']  ?? '';
        $title     = trim($_POST['title']     ?? '');
        $firstName = trim($_POST['first_name']?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $phone     = trim($_POST['phone']     ?? '');
        $role      = $_POST['role'] ?? 'teacher';
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (empty($username) || empty($firstName) || empty($lastName)) {
            $error = 'กรุณากรอกข้อมูลให้ครบ';
        } else {
            $dup = $db->prepare("SELECT COUNT(*) FROM users WHERE username=? AND school_id=? AND id!=?");
            $dup->execute([$username,$schoolId,$id]);
            if ($dup->fetchColumn() > 0) {
                $error = "ชื่อผู้ใช้ '$username' มีอยู่แล้ว";
            } else {
                if ($id) {
                    $sets = "username=?,title=?,first_name=?,last_name=?,email=?,phone=?,role=?,is_active=?,updated_at=NOW()";
                    $vals = [$username,$title,$firstName,$lastName,$email,$phone,$role,$isActive,$id,$schoolId];
                    if (!empty($password)) {
                        $sets .= ",password=?";
                        $vals = [$username,$title,$firstName,$lastName,$email,$phone,$role,$isActive,password_hash($password,PASSWORD_BCRYPT),$id,$schoolId];
                        $db->prepare("UPDATE users SET $sets WHERE id=? AND school_id=?")->execute($vals);
                    } else {
                        $db->prepare("UPDATE users SET $sets WHERE id=? AND school_id=?")->execute($vals);
                    }
                    activityLog('update','users','แก้ไขผู้ใช้: '.$firstName,null,$id);
                    setFlash('success','แก้ไขผู้ใช้ "'.$firstName.'" เรียบร้อย');
                } else {
                    if (empty($password)) $password = '1234';
                    $db->prepare("INSERT INTO users(school_id,username,password,title,first_name,last_name,email,phone,role,is_active) VALUES(?,?,?,?,?,?,?,?,?,?)")
                       ->execute([$schoolId,$username,password_hash($password,PASSWORD_BCRYPT),$title,$firstName,$lastName,$email,$phone,$role,$isActive]);
                    $newId = $db->lastInsertId();
                    activityLog('create','users','เพิ่มผู้ใช้: '.$firstName,null,$newId);
                    setFlash('success','เพิ่มผู้ใช้ "'.$firstName.'" เรียบร้อย (password: '.$password.')');
                }
                header('Location: users.php'); exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === currentUserId()) {
            setFlash('error','ไม่สามารถลบบัญชีตัวเองได้');
        } else {
            $db->prepare("DELETE FROM users WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
            setFlash('success','ลบผู้ใช้เรียบร้อย');
        }
        header('Location: users.php'); exit;
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
        setFlash('success','เปลี่ยนสถานะเรียบร้อย');
        header('Location: users.php'); exit;
    }
}

$search = trim($_GET['q'] ?? '');
$filterRole = $_GET['role'] ?? '';
$where = "WHERE school_id=?"; $params=[$schoolId];
if ($search)     { $where.=" AND (username LIKE ? OR first_name LIKE ? OR last_name LIKE ?)"; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }
if ($filterRole) { $where.=" AND role=?"; $params[]=$filterRole; }

$users = $db->prepare("SELECT * FROM users $where ORDER BY role,first_name");
$users->execute($params); $users=$users->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) { $s=$db->prepare("SELECT * FROM users WHERE id=? AND school_id=?"); $s->execute([(int)$_GET['edit'],$schoolId]); $editRow=$s->fetch(); }

$pageTitle='จัดการผู้ใช้งาน';$currentModule='users';$breadcrumb=['ข้อมูลบุคลากร'=>null,'ผู้ใช้งาน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-users-cog"></i></div>
    <div><h1>จัดการผู้ใช้งาน</h1><p>RBAC: admin / teacher / director</p></div></div>
  <div class="page-header-right"><button class="btn btn-outline" onclick="openModal('modalUser')"><i class="fas fa-plus"></i> เพิ่มผู้ใช้</button></div></div>
<!-- Filter -->
<div class="filter-bar">
  <div class="search-input-wrap"><i class="fas fa-search"></i>
    <input type="text" class="search-input" id="searchInput" placeholder="ชื่อผู้ใช้ / ชื่อ..." value="<?=h($search)?>"></div>
  <select class="form-control" id="filterRole" style="width:150px;">
    <option value="">ทุกบทบาท</option>
    <?php foreach(ROLES as $k=>$v): ?><option value="<?=$k?>" <?=$filterRole===$k?'selected':''?>><?=$v?></option><?php endforeach;?>
  </select>
  <button class="btn btn-secondary btn-sm" onclick="applyFilter()"><i class="fas fa-filter"></i> กรอง</button>
</div>
<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:16px;">
<?php foreach(ROLES as $rk=>$rv): $cnt=count(array_filter($users,fn($u)=>$u['role']===$rk));?>
<div class="stat-card <?=['admin'=>'rose','teacher'=>'blue','director'=>'green'][$rk]??'blue' ?>">
  <div class="stat-icon"><i class="fas <?=['admin'=>'fa-user-shield','teacher'=>'fa-chalkboard-teacher','director'=>'fa-user-tie'][$rk]??'fa-user'?>"></i></div>
  <div class="stat-number"><?=$cnt?></div>
  <div class="stat-label"><?=$rv?></div>
</div>
<?php endforeach;?>
</div>
<div class="table-wrap">
  <div class="table-toolbar"><div class="card-title"><i class="fas fa-users"></i> รายการผู้ใช้ (<?=count($users)?> คน)</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>ชื่อผู้ใช้</th><th>ชื่อ-นามสกุล</th><th>บทบาท</th><th>อีเมล</th><th>เข้าสู่ระบบล่าสุด</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
  <tbody>
    <?php if(empty($users)):?><tr><td colspan="8" class="table-empty"><i class="fas fa-users"></i><div>ไม่พบผู้ใช้</div></td></tr>
    <?php else: foreach($users as $i=>$row):?>
    <tr <?=$row['id']==currentUserId()?'style="background:#f0f9ff;"':''?>>
      <td class="col-num"><?=$i+1?></td>
      <td><code style="background:#f1f5f9;padding:2px 8px;border-radius:6px;"><?=h($row['username'])?></code></td>
      <td>
        <div style="display:flex;align-items:center;gap:10px;">
          <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,<?=['admin'=>'#ef4444,#f97316','teacher'=>'#3b82f6,#6366f1','director'=>'#10b981,#059669'][$row['role']]??'#94a3b8,#64748b'?>);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;">
            <?=mb_substr($row['first_name'],0,1)?></div>
          <div><div style="font-weight:600;"><?=h($row['title'].' '.$row['first_name'].' '.$row['last_name'])?></div></div>
        </div>
      </td>
      <td><span class="badge <?=['admin'=>'badge-red','teacher'=>'badge-blue','director'=>'badge-green'][$row['role']]??'badge-gray'?>"><?=ROLES[$row['role']]??$row['role']?></span></td>
      <td class="text-muted"><?=h($row['email']??'-')?></td>
      <td class="text-muted"><?=$row['last_login']?timeAgo($row['last_login']):'ยังไม่เคย'?></td>
      <td><?php if($row['is_active']):?><span class="badge badge-green">ใช้งาน</span><?php else:?><span class="badge badge-gray">ปิด</span><?php endif;?></td>
      <td><div style="display:flex;gap:5px;">
        <button class="btn-icon btn-icon-edit" onclick='editUser(<?=json_encode($row)?>'><i class="fas fa-pen"></i></button>
        <form method="POST" style="display:inline;"><?=csrfField()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$row['id']?>">
          <button type="submit" class="btn-icon" style="background:#f1f5f9;color:#64748b;" title="เปิด/ปิด"><i class="fas fa-power-off"></i></button></form>
        <?php if($row['id']!=currentUserId()):?>
        <form method="POST" id="del<?=$row['id']?>" style="display:inline;"><?=csrfField()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$row['id']?>">
          <button type="button" class="btn-icon btn-icon-delete" onclick="confirmDelete('del<?=$row['id']?>','<?=h($row['username'])?>')"><i class="fas fa-trash"></i></button></form>
        <?php endif;?>
      </div></td>
    </tr>
    <?php endforeach;endif;?>
  </tbody></table></div>

<!-- Modal -->
<div class="modal-overlay" id="modalUser"><div class="modal">
  <div class="modal-header"><div class="modal-title" id="modalUserTitle"><i class="fas fa-user-plus"></i> เพิ่มผู้ใช้</div><button class="modal-close" onclick="closeModal('modalUser')">&times;</button></div>
  <?php if($error):?><div class="alert alert-error"><?=h($error)?></div><?php endif;?>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="editUserId" value="0">
    <div class="form-grid form-grid-3">
      <div class="form-group"><label class="required">ชื่อผู้ใช้</label><input type="text" name="username" id="editUsername" class="form-control" required></div>
      <div class="form-group"><label>รหัสผ่าน <span class="text-muted" style="font-weight:400;">(ว่าง=ไม่เปลี่ยน)</span></label><input type="password" name="password" id="editPassword" class="form-control" placeholder="ค่าเริ่มต้น: 1234"></div>
      <div class="form-group"><label class="required">บทบาท</label>
        <select name="role" id="editRole" class="form-control">
          <?php foreach(ROLES as $k=>$v):?><option value="<?=$k?>"><?=$v?></option><?php endforeach;?>
        </select></div>
      <div class="form-group"><label>คำนำหน้า</label>
        <select name="title" id="editUserTitle" class="form-control">
          <?php foreach(['นาย','นาง','นางสาว','ว่าที่ ร.ต.','ดร.'] as $t):?><option><?=$t?></option><?php endforeach;?>
        </select></div>
      <div class="form-group"><label class="required">ชื่อ</label><input type="text" name="first_name" id="editUserFname" class="form-control" required></div>
      <div class="form-group"><label class="required">นามสกุล</label><input type="text" name="last_name" id="editUserLname" class="form-control" required></div>
      <div class="form-group"><label>อีเมล</label><input type="email" name="email" id="editUserEmail" class="form-control"></div>
      <div class="form-group"><label>เบอร์โทร</label><input type="text" name="phone" id="editUserPhone" class="form-control"></div>
      <div class="form-group"><div class="form-check" style="margin-top:28px;"><input type="checkbox" name="is_active" id="editUserActive" checked><label for="editUserActive">เปิดใช้งาน</label></div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('modalUser')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>

<script>
function editUser(row) {
  document.getElementById('modalUserTitle').innerHTML='<i class="fas fa-pen"></i> แก้ไขผู้ใช้';
  document.getElementById('editUserId').value     = row.id;
  document.getElementById('editUsername').value   = row.username;
  document.getElementById('editPassword').value   = '';
  document.getElementById('editRole').value       = row.role;
  document.getElementById('editUserTitle').value  = row.title||'นาย';
  document.getElementById('editUserFname').value  = row.first_name;
  document.getElementById('editUserLname').value  = row.last_name;
  document.getElementById('editUserEmail').value  = row.email||'';
  document.getElementById('editUserPhone').value  = row.phone||'';
  document.getElementById('editUserActive').checked = row.is_active==1;
  openModal('modalUser');
}
function applyFilter() {
  const p=new URLSearchParams();
  const q=document.getElementById('searchInput').value;
  const r=document.getElementById('filterRole').value;
  if(q)p.set('q',q);if(r)p.set('role',r);location.href='?'+p.toString();
}
document.getElementById('searchInput').addEventListener('keydown',e=>{if(e.key==='Enter')applyFilter();});
<?php if($error):?>openModal('modalUser');<?php endif;?>
<?php if($editRow):?>editUser(<?=json_encode($editRow)?>);<?php endif;?>
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

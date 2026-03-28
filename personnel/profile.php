<?php
// ================================================================
//  โปรไฟล์ผู้ใช้ (User Profile)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$userId   = currentUserId();
$action   = $_POST['action'] ?? '';
$error    = ''; $success = '';

$user = $db->prepare("SELECT * FROM users WHERE id=? AND school_id=?");
$user->execute([$userId,$schoolId]); $user = $user->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'update_profile') {
        $title    = trim($_POST['title']      ?? '');
        $fname    = trim($_POST['first_name'] ?? '');
        $lname    = trim($_POST['last_name']  ?? '');
        $email    = trim($_POST['email']      ?? '');
        $phone    = trim($_POST['phone']      ?? '');
        if (empty($fname)||empty($lname)) { $error='กรุณากรอกชื่อ-นามสกุล'; }
        else {
            $db->prepare("UPDATE users SET title=?,first_name=?,last_name=?,email=?,phone=?,updated_at=NOW() WHERE id=? AND school_id=?")
               ->execute([$title,$fname,$lname,$email,$phone,$userId,$schoolId]);
            $success='แก้ไขโปรไฟล์เรียบร้อย';
            $user = $db->prepare("SELECT * FROM users WHERE id=?"); $user->execute([$userId]); $user=$user->fetch();
        }
    } elseif ($action === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cnf = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $user['password'])) { $error='รหัสผ่านเดิมไม่ถูกต้อง'; }
        elseif (strlen($new) < 4) { $error='รหัสผ่านใหม่ต้องมีอย่างน้อย 4 ตัวอักษร'; }
        elseif ($new !== $cnf) { $error='รหัสผ่านใหม่ไม่ตรงกัน'; }
        else {
            $db->prepare("UPDATE users SET password=?,updated_at=NOW() WHERE id=?")->execute([password_hash($new,PASSWORD_BCRYPT),$userId]);
            $success='เปลี่ยนรหัสผ่านเรียบร้อย';
        }
    }
}

// Activity log
$logs = $db->prepare("SELECT * FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 15");
$logs->execute([$userId]); $logs=$logs->fetchAll();

$pageTitle='โปรไฟล์ผู้ใช้';$currentModule='profile';$breadcrumb=['โปรไฟล์'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-user-cog"></i></div>
    <div><h1>โปรไฟล์ผู้ใช้</h1><p>แก้ไขข้อมูลส่วนตัวและเปลี่ยนรหัสผ่าน</p></div></div>
</div>

<?php if($success):?><div class="alert alert-success mb-16"><i class="fas fa-check-circle"></i> <?=h($success)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error mb-16"><i class="fas fa-times-circle"></i> <?=h($error)?></div><?php endif;?>

<div class="grid-2">
  <div>
    <!-- Profile card -->
    <div class="card" style="text-align:center;padding:28px;margin-bottom:16px;">
      <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:28px;margin:0 auto 12px;">
        <?=mb_substr($user['first_name'],0,1)?></div>
      <div style="font-size:18px;font-weight:700;"><?=h($user['title'].' '.$user['first_name'].' '.$user['last_name'])?></div>
      <div style="color:#64748b;margin-top:4px;">@<?=h($user['username'])?></div>
      <span class="badge <?=['admin'=>'badge-red','teacher'=>'badge-blue','director'=>'badge-green'][$user['role']]??'badge-gray'?>" style="margin-top:10px;font-size:13px;"><?=ROLES[$user['role']]??$user['role']?></span>
      <div style="margin-top:12px;font-size:12px;color:#94a3b8;">เข้าสู่ระบบล่าสุด: <?=$user['last_login']?thaiDate($user['last_login'],true):'ยังไม่เคย'?></div>
    </div>

    <!-- Edit profile -->
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-pen"></i> แก้ไขโปรไฟล์</div>
      <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="update_profile">
        <div class="form-grid">
          <div class="form-group"><label>คำนำหน้า</label>
            <select name="title" class="form-control">
              <?php foreach(['นาย','นาง','นางสาว','ว่าที่ ร.ต.','ดร.'] as $t):?>
              <option <?=$user['title']===$t?'selected':''?>><?=$t?></option><?php endforeach;?>
            </select></div>
          <div class="form-group"><label class="required">ชื่อ</label><input type="text" name="first_name" class="form-control" value="<?=h($user['first_name'])?>" required></div>
          <div class="form-group col-2"><label class="required">นามสกุล</label><input type="text" name="last_name" class="form-control" value="<?=h($user['last_name'])?>" required></div>
          <div class="form-group"><label>อีเมล</label><input type="email" name="email" class="form-control" value="<?=h($user['email']??'')?>"></div>
          <div class="form-group"><label>เบอร์โทร</label><input type="text" name="phone" class="form-control" value="<?=h($user['phone']??'')?>"></div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </form>
    </div>

    <!-- Change password -->
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-lock"></i> เปลี่ยนรหัสผ่าน</div>
      <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="change_password">
        <div class="form-group" style="margin-bottom:12px;"><label class="required">รหัสผ่านเดิม</label><input type="password" name="old_password" class="form-control" required></div>
        <div class="form-group" style="margin-bottom:12px;"><label class="required">รหัสผ่านใหม่</label><input type="password" name="new_password" class="form-control" required minlength="4"></div>
        <div class="form-group" style="margin-bottom:20px;"><label class="required">ยืนยันรหัสผ่านใหม่</label><input type="password" name="confirm_password" class="form-control" required minlength="4"></div>
        <button type="submit" class="btn btn-warning"><i class="fas fa-lock"></i> เปลี่ยนรหัสผ่าน</button>
      </form>
    </div>
  </div>

  <!-- Activity log -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-history"></i> ประวัติกิจกรรมล่าสุด</div>
      <?php if(empty($logs)):?>
      <div style="text-align:center;padding:24px;color:#94a3b8;"><i class="fas fa-history" style="font-size:32px;margin-bottom:8px;"></i><div>ยังไม่มีกิจกรรม</div></div>
      <?php else:?>
      <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach($logs as $log):
        $colors=['create'=>'#10b981','update'=>'#3b82f6','delete'=>'#ef4444','login'=>'#8b5cf6','view'=>'#94a3b8'];
        $icons =['create'=>'fa-plus','update'=>'fa-pen','delete'=>'fa-trash','login'=>'fa-sign-in-alt','view'=>'fa-eye'];
        $clr=$colors[$log['action']]??'#94a3b8';$icn=$icons[$log['action']]??'fa-circle';
      ?>
      <div style="display:flex;gap:10px;align-items:flex-start;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
        <div style="width:32px;height:32px;border-radius:50%;background:<?=$clr?>22;color:<?=$clr?>;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0;">
          <i class="fas <?=$icn?>"></i></div>
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:500;"><?=h($log['description'])?></div>
          <div class="text-muted" style="font-size:11px;"><?=thaiDate($log['created_at'],true)?></div>
        </div>
      </div>
      <?php endforeach;?>
      </div>
      <?php endif;?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

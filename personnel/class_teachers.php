<?php
// ================================================================
//  ครูประจำชั้น (Class Teachers)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
if (!hasRole('admin','director')) { setFlash('error','ไม่มีสิทธิ์'); header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB();$schoolId=currentSchoolId();$action=$_POST['action']??'';

if($_SERVER['REQUEST_METHOD']==='POST'&&csrfVerify()){
    if($action==='save_ct'){
        $classId=(int)($_POST['class_assignment_id']??0);$userId=(int)($_POST['user_id']??0);
        $db->prepare("DELETE FROM class_teachers WHERE class_assignment_id=? AND school_id=?")->execute([$classId,$schoolId]);
        if($userId)$db->prepare("INSERT INTO class_teachers(school_id,class_assignment_id,user_id) VALUES(?,?,?)")->execute([$schoolId,$classId,$userId]);
        setFlash('success','บันทึกครูประจำชั้นเรียบร้อย');header('Location: class_teachers.php');exit;
    }
}

$curYear=(int)(getCurrentYear($db,$schoolId)['id']??0);
$filterYear=(int)($_GET['year_id']??$curYear);
$allYears=$db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");$allYears->execute([$schoolId]);$allYears=$allYears->fetchAll();
$allUsers=$db->prepare("SELECT * FROM users WHERE school_id=? AND is_active=1 ORDER BY first_name");$allUsers->execute([$schoolId]);$allUsers=$allUsers->fetchAll();

$classes=$db->prepare("
    SELECT ca.*,cl.level_name,cl.level_short,
        (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_assignment_id=ca.id) AS stu_count,
        ct.user_id AS ct_uid,
        CONCAT(u.title,' ',u.first_name,' ',u.last_name) AS ct_name
    FROM class_assignments ca
    JOIN class_levels cl ON cl.id=ca.class_level_id
    LEFT JOIN class_teachers ct ON ct.class_assignment_id=ca.id AND ct.school_id=?
    LEFT JOIN users u ON u.id=ct.user_id
    WHERE ca.school_id=? AND ca.academic_year_id=?
    ORDER BY cl.level_order,ca.section
");
$classes->execute([$schoolId,$schoolId,$filterYear]);$classes=$classes->fetchAll();

$pageTitle='ครูประจำชั้น';$currentModule='class_teachers';$breadcrumb=['ข้อมูลบุคลากร'=>null,'ครูประจำชั้น'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-user-tie"></i></div>
    <div><h1>ครูประจำชั้น</h1><p>กำหนดครูประจำชั้นสำหรับแต่ละห้องเรียน</p></div></div>
  <div class="page-header-right">
    <select class="form-control" style="width:160px;" onchange="location.href='?year_id='+this.value">
      <?php foreach($allYears as $y):?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?></option><?php endforeach;?>
    </select>
  </div>
</div>
<div class="grid-3">
<?php foreach($classes as $c):?>
<div class="card" style="padding:20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <div><div style="font-size:18px;font-weight:700;"><?=h($c['level_short'])?>/<?=$c['section']?></div>
    <div class="text-muted fs-12"><?=h($c['level_name'])?> | <?=$c['stu_count']?> คน</div></div>
    <div style="width:48px;height:48px;border-radius:50%;background:<?=$c['ct_uid']?'linear-gradient(135deg,#3b82f6,#6366f1)':'#f1f5f9'?>;display:flex;align-items:center;justify-content:center;color:<?=$c['ct_uid']?'#fff':'#94a3b8'?>;font-size:20px;">
      <i class="fas fa-chalkboard-teacher"></i></div>
  </div>
  <?php if($c['ct_name']):?>
  <div style="font-weight:600;margin-bottom:12px;"><?=h($c['ct_name'])?></div>
  <?php else:?>
  <div class="badge badge-yellow" style="margin-bottom:12px;"><i class="fas fa-exclamation"></i> ยังไม่ได้กำหนด</div>
  <?php endif;?>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save_ct">
    <input type="hidden" name="class_assignment_id" value="<?=$c['id']?>">
    <select name="user_id" class="form-control" style="margin-bottom:8px;font-size:13px;">
      <option value="">ไม่กำหนด</option>
      <?php foreach($allUsers as $u):?>
      <option value="<?=$u['id']?>" <?=$c['ct_uid']==$u['id']?'selected':''?>><?=h($u['title'].' '.$u['first_name'].' '.$u['last_name'])?></option>
      <?php endforeach;?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm" style="width:100%;"><i class="fas fa-save"></i> บันทึก</button>
  </form>
</div>
<?php endforeach;?>
</div>
<?php if(empty($classes)):?>
<div class="card" style="text-align:center;padding:40px;"><div style="color:#94a3b8;font-size:40px;margin-bottom:12px;"><i class="fas fa-sitemap"></i></div><div>ยังไม่มีห้องเรียน</div></div>
<?php endif;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// ================================================================
//  ครูวิชาการ / ผู้อำนวยการ (Academic Heads)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
if (!hasRole('admin','director')) { setFlash('error','ไม่มีสิทธิ์'); header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB(); $schoolId=currentSchoolId(); $action=$_POST['action']??'';

if($_SERVER['REQUEST_METHOD']==='POST'&&csrfVerify()){
    if($action==='save'){
        $yearId    =(int)($_POST['academic_year_id']??0);
        $ahId      =(int)($_POST['academic_head_id']??0)?:(null);
        $dirId     =(int)($_POST['director_id']??0)?:(null);
        $db->prepare("DELETE FROM academic_heads WHERE school_id=? AND academic_year_id=?")->execute([$schoolId,$yearId]);
        $db->prepare("INSERT INTO academic_heads(school_id,academic_year_id,academic_head_id,director_id) VALUES(?,?,?,?)")->execute([$schoolId,$yearId,$ahId?:null,$dirId?:null]);
        setFlash('success','บันทึกข้อมูลเรียบร้อย');header('Location: academic_heads.php');exit;
    }
}

$allYears=$db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");$allYears->execute([$schoolId]);$allYears=$allYears->fetchAll();
$allUsers=$db->prepare("SELECT * FROM users WHERE school_id=? AND is_active=1 ORDER BY first_name");$allUsers->execute([$schoolId]);$allUsers=$allUsers->fetchAll();

$heads=$db->prepare("
    SELECT ah.*,ay.year,ay.is_current,
        CONCAT(u1.title,' ',u1.first_name,' ',u1.last_name) AS ah_name,
        CONCAT(u2.title,' ',u2.first_name,' ',u2.last_name) AS dir_name
    FROM academic_heads ah
    JOIN academic_years ay ON ay.id=ah.academic_year_id
    LEFT JOIN users u1 ON u1.id=ah.academic_head_id
    LEFT JOIN users u2 ON u2.id=ah.director_id
    WHERE ah.school_id=? ORDER BY ay.year DESC
");
$heads->execute([$schoolId]);$heads=$heads->fetchAll();

$pageTitle='ครูวิชาการ / ผู้อำนวยการ';$currentModule='academic_heads';$breadcrumb=['ข้อมูลบุคลากร'=>null,'ครูวิชาการ/ผู้อำนวยการ'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-user-tie"></i></div>
    <div><h1>ครูวิชาการ / ผู้อำนวยการ</h1><p>กำหนดผู้ลงนาม ปพ.5 รายปีการศึกษา</p></div></div>
  <div class="page-header-right"><button class="btn btn-outline" onclick="openModal('modalHead')"><i class="fas fa-plus"></i> เพิ่ม/แก้ไข</button></div>
</div>
<div class="table-wrap">
  <div class="table-toolbar"><div class="card-title"><i class="fas fa-list"></i> ข้อมูลรายปี</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>ปีการศึกษา</th><th>ครูวิชาการ</th><th>ผู้อำนวยการ</th></tr></thead>
  <tbody>
    <?php if(empty($heads)):?><tr><td colspan="4" class="table-empty"><i class="fas fa-user-tie"></i><div>ยังไม่มีข้อมูล</div></td></tr>
    <?php else: foreach($heads as $i=>$h):?>
    <tr>
      <td class="col-num"><?=$i+1?></td>
      <td><?=$h['year']?> พ.ศ.<?=$h['is_current']?' <span class="badge badge-green">ปัจจุบัน</span>':''?></td>
      <td><?=$h['ah_name']?h($h['ah_name']):'<span class="badge badge-yellow">ยังไม่กำหนด</span>'?></td>
      <td><?=$h['dir_name']?h($h['dir_name']):'<span class="badge badge-yellow">ยังไม่กำหนด</span>'?></td>
    </tr>
    <?php endforeach;endif;?>
  </tbody></table></div>

<div class="modal-overlay" id="modalHead"><div class="modal">
  <div class="modal-header"><div class="modal-title"><i class="fas fa-user-tie"></i> กำหนดครูวิชาการ / ผู้อำนวยการ</div><button class="modal-close" onclick="closeModal('modalHead')">&times;</button></div>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save">
    <div class="form-group" style="margin-bottom:14px;"><label class="required">ปีการศึกษา</label>
      <select name="academic_year_id" class="form-control" required>
        <?php foreach($allYears as $y):?><option value="<?=$y['id']?>"><?=$y['year']?> พ.ศ.</option><?php endforeach;?>
      </select></div>
    <div class="form-group" style="margin-bottom:14px;"><label>ครูวิชาการ</label>
      <select name="academic_head_id" class="form-control">
        <option value="">ไม่กำหนด</option>
        <?php foreach($allUsers as $u):?><option value="<?=$u['id']?>"><?=h($u['title'].' '.$u['first_name'].' '.$u['last_name'])?></option><?php endforeach;?>
      </select></div>
    <div class="form-group" style="margin-bottom:20px;"><label>ผู้อำนวยการโรงเรียน</label>
      <select name="director_id" class="form-control">
        <option value="">ไม่กำหนด</option>
        <?php foreach($allUsers as $u):?><option value="<?=$u['id']?>"><?=h($u['title'].' '.$u['first_name'].' '.$u['last_name'])?></option><?php endforeach;?>
      </select></div>
    <div class="modal-footer" style="padding-top:0;border-top:none;margin-top:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modalHead')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

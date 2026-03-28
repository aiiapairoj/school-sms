<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$db=$db = getDB();$schoolId=currentSchoolId();$action=$_POST['action']??'';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'&&csrfVerify()){
  if($action==='save'){$id=(int)($_POST['id']??0);$name=trim($_POST['term_name']??'');$order=(int)($_POST['term_order']??1);
    if(empty($name)){$error='กรุณากรอกชื่อภาคเรียน';}else{
      if($id){$db->prepare("UPDATE terms SET term_name=?,term_order=?,updated_at=NOW() WHERE id=? AND school_id=?")->execute([$name,$order,$id,$schoolId]);setFlash('success','แก้ไขเรียบร้อย');}
      else{$db->prepare("INSERT INTO terms(school_id,term_name,term_order) VALUES(?,?,?)")->execute([$schoolId,$name,$order]);setFlash('success','เพิ่มเรียบร้อย');}
      header('Location: terms.php');exit;}}
  elseif($action==='delete'){$id=(int)($_POST['id']??0);$db->prepare("DELETE FROM terms WHERE id=? AND school_id=?")->execute([$id,$schoolId]);setFlash('success','ลบเรียบร้อย');header('Location: terms.php');exit;}
  elseif($action==='setup'){
    foreach([['ภาคเรียนที่ 1',1],['ภาคเรียนที่ 2',2]] as [$n,$o]){
      $ex=$db->prepare("SELECT COUNT(*) FROM terms WHERE school_id=? AND term_name=?");$ex->execute([$schoolId,$n]);
      if(!$ex->fetchColumn())$db->prepare("INSERT INTO terms(school_id,term_name,term_order) VALUES(?,?,?)")->execute([$schoolId,$n,$o]);}
    setFlash('success','เพิ่ม 2 ภาคเรียนเรียบร้อย');header('Location: terms.php');exit;}
}
$editRow=null;if(isset($_GET['edit'])){$s=$db->prepare("SELECT * FROM terms WHERE id=? AND school_id=?");$s->execute([(int)$_GET['edit'],$schoolId]);$editRow=$s->fetch();}
$rows=$db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");$rows->execute([$schoolId]);$terms=$rows->fetchAll();
$pageTitle='ภาคเรียน';$currentModule='terms';$breadcrumb=['ข้อมูลการศึกษา'=>null,'ภาคเรียน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-calendar-alt"></i></div>
    <div><h1>ภาคเรียน</h1><p>กำหนดภาคเรียนของปีการศึกษา</p></div></div>
  <div class="page-header-right">
    <?php if(count($terms)===0):?><form method="POST" style="display:inline;"><?=csrfField()?><input type="hidden" name="action" value="setup"><button type="submit" class="btn btn-success"><i class="fas fa-magic"></i> ตั้งค่าด่วน 2 ภาคเรียน</button></form><?php endif;?>
    <button class="btn btn-outline" onclick="openModal('modalTerm')"><i class="fas fa-plus"></i> เพิ่มภาคเรียน</button></div></div>
<div class="table-wrap">
  <div class="table-toolbar"><div class="card-title"><i class="fas fa-list"></i> รายการภาคเรียน</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>ชื่อภาคเรียน</th><th>ลำดับ</th><th>จัดการ</th></tr></thead><tbody>
    <?php if(empty($terms)):?><tr><td colspan="4" class="table-empty"><i class="fas fa-calendar"></i><div>ยังไม่มีภาคเรียน</div></td></tr>
    <?php else: foreach($terms as $i=>$row):?>
    <tr><td class="col-num"><?=$i+1?></td><td><strong><?=h($row['term_name'])?></strong></td><td><?=$row['term_order']?></td>
    <td><div style="display:flex;gap:6px;">
      <button class="btn-icon btn-icon-edit" onclick='editTerm(<?=json_encode($row)?>)'><i class="fas fa-pen"></i></button>
      <form method="POST" id="del<?=$row['id']?>" style="display:inline;"><?=csrfField()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$row['id']?>">
      <button type="button" class="btn-icon btn-icon-delete" onclick="confirmDelete('del<?=$row['id']?>','<?=h($row['term_name'])?>');"><i class="fas fa-trash"></i></button></form>
    </div></td></tr>
    <?php endforeach;endif;?></tbody></table></div>
<div class="modal-overlay" id="modalTerm"><div class="modal modal-sm">
  <div class="modal-header"><div class="modal-title" id="modalTermTitle"><i class="fas fa-calendar-alt"></i> เพิ่มภาคเรียน</div><button class="modal-close" onclick="closeModal('modalTerm')">&times;</button></div>
  <?php if($error):?><div class="alert alert-error"><?=h($error)?></div><?php endif;?>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="editTermId" value="0">
  <div class="form-group" style="margin-bottom:14px;"><label class="required">ชื่อภาคเรียน</label><input type="text" name="term_name" id="editTermName" class="form-control" placeholder="เช่น ภาคเรียนที่ 1" required></div>
  <div class="form-group" style="margin-bottom:20px;"><label>ลำดับ</label><input type="number" name="term_order" id="editTermOrder" class="form-control" value="1"></div>
  <div class="modal-footer" style="padding-top:0;border-top:none;margin-top:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modalTerm')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>
<script>
function editTerm(row){document.getElementById('modalTermTitle').innerHTML='<i class="fas fa-pen"></i> แก้ไขภาคเรียน';document.getElementById('editTermId').value=row.id;document.getElementById('editTermName').value=row.term_name;document.getElementById('editTermOrder').value=row.term_order;openModal('modalTerm');}
<?php if($error):?>openModal('modalTerm');<?php endif;?>
<?php if($editRow):?>editTerm(<?=json_encode($editRow)?>);<?php endif;?>
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

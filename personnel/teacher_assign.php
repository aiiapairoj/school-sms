<?php
// ================================================================
//  ครูผู้สอน (Teacher Assignments)
//  Fixed: teacher_assignments has no academic_year_id
//         filter year via JOIN class_assignments→academic_years
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
if (!hasRole('admin','director')) { setFlash('error','ไม่มีสิทธิ์'); header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db=$db=getDB();$db=getDB();$schoolId=currentSchoolId();$action=$_POST['action']??'';

if($_SERVER['REQUEST_METHOD']==='POST'&&csrfVerify()){
    if($action==='save_ta'){
        $userId   =(int)($_POST['user_id']??0);
        $classId  =(int)($_POST['class_assignment_id']??0);
        $subjectId=(int)($_POST['subject_id']??0);
        $termId   =(int)($_POST['term_id']??0)?:(null);
        // UNIQUE KEY uk_teacher_assign (user_id, subject_id, class_assignment_id) — no term in key
        $dup=$db->prepare("SELECT COUNT(*) FROM teacher_assignments WHERE school_id=? AND user_id=? AND class_assignment_id=? AND subject_id=?");
        $dup->execute([$schoolId,$userId,$classId,$subjectId]);
        if(!$dup->fetchColumn()){
            $db->prepare("INSERT INTO teacher_assignments(school_id,user_id,class_assignment_id,subject_id,term_id,status) VALUES(?,?,?,?,?,'approved')")
               ->execute([$schoolId,$userId,$classId,$subjectId,$termId]);
            setFlash('success','มอบหมายครูผู้สอนเรียบร้อย');
        }else{
            setFlash('error','มีการมอบหมายนี้อยู่แล้ว (ครู+วิชา+ห้องซ้ำกัน)');
        }
        header('Location: teacher_assign.php'); exit;
    }elseif($action==='delete_ta'){
        $id=(int)($_POST['id']??0);
        $db->prepare("DELETE FROM teacher_assignments WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
        setFlash('success','ลบการมอบหมายเรียบร้อย');
        header('Location: teacher_assign.php'); exit;
    }
}

$curYear   = getCurrentYear($db,$schoolId);
$filterYear= (int)($_GET['year_id'] ?? $curYear['id'] ?? 0);

$allYears=$db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");$allYears->execute([$schoolId]);$allYears=$allYears->fetchAll();
$allTeachers=$db->prepare("SELECT * FROM users WHERE school_id=? AND is_active=1 ORDER BY first_name");$allTeachers->execute([$schoolId]);$allTeachers=$allTeachers->fetchAll();
$allClasses=$db->prepare("SELECT ca.*,cl.level_short,cl.level_name FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order,ca.section");
$allClasses->execute([$schoolId,$filterYear]);$allClasses=$allClasses->fetchAll();
$allTerms=$db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");$allTerms->execute([$schoolId]);$allTerms=$allTerms->fetchAll();
$allSubjects=$db->prepare("SELECT sub.*,cl.level_short FROM subjects sub JOIN class_levels cl ON cl.id=sub.class_level_id WHERE sub.school_id=? AND sub.is_active=1 ORDER BY cl.level_order,sub.subject_code");$allSubjects->execute([$schoolId]);$allSubjects=$allSubjects->fetchAll();

// Fetch assignments — filter year via JOIN class_assignments→academic_years
$tas=$db->prepare("
    SELECT ta.*,
        CONCAT(u.title,' ',u.first_name,' ',u.last_name) AS teacher_name,
        sub.subject_name, sub.subject_code,
        cl.level_short, ca.section,
        t.term_name, ay.year AS academic_year
    FROM teacher_assignments ta
    JOIN users u ON u.id=ta.user_id
    JOIN subjects sub ON sub.id=ta.subject_id
    JOIN class_assignments ca ON ca.id=ta.class_assignment_id
    JOIN academic_years ay ON ay.id=ca.academic_year_id
    JOIN class_levels cl ON cl.id=ca.class_level_id
    LEFT JOIN terms t ON t.id=ta.term_id
    WHERE ta.school_id=? AND ay.id=?
    ORDER BY cl.level_order, ca.section, sub.subject_code
");
$tas->execute([$schoolId,$filterYear]);$assignments=$tas->fetchAll();

$pageTitle='มอบหมายครูผู้สอน';$currentModule='teacher_assign';$breadcrumb=['ข้อมูลบุคลากร'=>null,'ครูผู้สอน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div class="page-header-left"><div class="page-header-icon"><i class="fas fa-chalkboard-teacher"></i></div>
    <div><h1>มอบหมายครูผู้สอน</h1><p>กำหนดครูผู้สอนรายวิชา-ห้องเรียน</p></div></div>
  <div class="page-header-right">
    <select class="form-control" style="width:160px;" onchange="location.href='?year_id='+this.value">
      <?php foreach($allYears as $y):?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?></option><?php endforeach;?>
    </select>
    <button class="btn btn-outline" onclick="openModal('modalTA')"><i class="fas fa-plus"></i> เพิ่ม</button>
  </div>
</div>
<div class="table-wrap">
  <div class="table-toolbar"><div class="card-title"><i class="fas fa-list"></i> การมอบหมาย (<?=count($assignments)?> รายการ)</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>ครู</th><th>วิชา</th><th>ห้อง</th><th>ภาคเรียน</th><th>จัดการ</th></tr></thead>
  <tbody>
    <?php if(empty($assignments)):?>
    <tr><td colspan="6" class="table-empty"><i class="fas fa-chalkboard-teacher"></i><div>ยังไม่มีการมอบหมาย</div></td></tr>
    <?php else: foreach($assignments as $i=>$row):?>
    <tr>
      <td class="col-num"><?=$i+1?></td>
      <td><strong><?=h($row['teacher_name'])?></strong></td>
      <td><code style="font-size:11px;background:#f1f5f9;padding:2px 7px;border-radius:5px;"><?=h($row['subject_code'])?></code> <?=h($row['subject_name'])?></td>
      <td><span class="badge badge-blue"><?=h($row['level_short'])?>/<?=$row['section']?></span></td>
      <td><?=$row['term_name']?h($row['term_name']):'<span class="text-muted">ทุกภาค</span>'?></td>
      <td><form method="POST" id="del_ta<?=$row['id']?>" style="display:inline;"><?=csrfField()?><input type="hidden" name="action" value="delete_ta"><input type="hidden" name="id" value="<?=$row['id']?>">
        <button type="button" class="btn-icon btn-icon-delete" onclick="confirmDelete('del_ta<?=$row['id']?>','การมอบหมายนี้')"><i class="fas fa-trash"></i></button></form></td>
    </tr>
    <?php endforeach;endif;?>
  </tbody></table>
</div>

<div class="modal-overlay" id="modalTA"><div class="modal modal-lg">
  <div class="modal-header"><div class="modal-title"><i class="fas fa-plus"></i> มอบหมายครูผู้สอน</div><button class="modal-close" onclick="closeModal('modalTA')">&times;</button></div>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save_ta">
    <div class="form-grid form-grid-3">
      <div class="form-group"><label class="required">ครูผู้สอน</label>
        <select name="user_id" class="form-control" required><option value="">เลือกครู</option>
        <?php foreach($allTeachers as $t):?><option value="<?=$t['id']?>"><?=h($t['title'].' '.$t['first_name'].' '.$t['last_name'])?></option><?php endforeach;?></select></div>
      <div class="form-group"><label class="required">ห้องเรียน</label>
        <select name="class_assignment_id" class="form-control" required><option value="">เลือกห้อง</option>
        <?php foreach($allClasses as $c):?><option value="<?=$c['id']?>"><?=h($c['level_name'])?>/<?=$c['section']?></option><?php endforeach;?></select></div>
      <div class="form-group"><label>ภาคเรียน</label>
        <select name="term_id" class="form-control"><option value="">ทุกภาคเรียน</option>
        <?php foreach($allTerms as $t):?><option value="<?=$t['id']?>"><?=h($t['term_name'])?></option><?php endforeach;?></select></div>
      <div class="form-group col-3"><label class="required">วิชา</label>
        <select name="subject_id" class="form-control" required><option value="">เลือกวิชา</option>
        <?php foreach($allSubjects as $s):?><option value="<?=$s['id']?>"><?=h($s['level_short'])?> | <?=h($s['subject_code'])?> — <?=h($s['subject_name'])?></option><?php endforeach;?></select></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('modalTA')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

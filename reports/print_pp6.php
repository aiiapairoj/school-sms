<?php
// ================================================================
//  พิมพ์ ปพ.6 — แบบรายงานผลการพัฒนาคุณภาพผู้เรียนรายคน
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();

$stuId      = (int)($_GET['student_id'] ?? 0);
$filterYear = (int)($_GET['year_id']    ?? 0);
$filterTerm = (int)($_GET['term_id']    ?? 0);

if (!$stuId) {
    header('Location: student_report.php'); exit;
}

// Student
$sQ = $db->prepare("SELECT * FROM students WHERE id=? AND school_id=?");
$sQ->execute([$stuId,$schoolId]); $stu=$sQ->fetch();
if (!$stu) { header('Location: student_report.php'); exit; }

// School
$school = getSchoolInfo($db,$schoolId);

// Year/Term
$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears=$allYears->fetchAll();
$allTerms = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");
$allTerms->execute([$schoolId]); $allTerms=$allTerms->fetchAll();
$selectedYear=null; foreach($allYears as $y){if($y['id']==$filterYear){$selectedYear=$y;break;}}
$selectedTerm=null; foreach($allTerms as $t){if($t['id']==$filterTerm){$selectedTerm=$t;break;}}

// Class assignment
$caQ = $db->prepare("SELECT sc.*,ca.*,cl.level_short,cl.level_name FROM student_classes sc JOIN class_assignments ca ON ca.id=sc.class_assignment_id JOIN class_levels cl ON cl.id=ca.class_level_id WHERE sc.student_id=? AND ca.academic_year_id=? LIMIT 1");
$caQ->execute([$stuId,$filterYear]); $classInfo=$caQ->fetch();
$classId = $classInfo['class_assignment_id'] ?? 0;

// Class teacher
$ctQ = $db->prepare("SELECT u.* FROM class_teachers ct JOIN users u ON u.id=ct.user_id WHERE ct.class_assignment_id=? LIMIT 1");
$ctQ->execute([$classId]); $classTeacher=$ctQ->fetch();

// Academic head & director
$headQ = $db->prepare("SELECT ah.*,u1.title ah_t,u1.first_name ah_f,u1.last_name ah_l,u2.title dir_t,u2.first_name dir_f,u2.last_name dir_l FROM academic_heads ah LEFT JOIN users u1 ON u1.id=ah.academic_head_id LEFT JOIN users u2 ON u2.id=ah.director_id WHERE ah.school_id=? AND ah.academic_year_id=? LIMIT 1");
$headQ->execute([$schoolId,$filterYear]); $head=$headQ->fetch();

// Subjects + grades
$subjects = [];
if ($classInfo) {
    $sQ2=$db->prepare("SELECT sub.*,sg.group_name,sg.group_code FROM subjects sub LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id WHERE sub.school_id=? AND sub.class_level_id=? AND sub.is_active=1 ORDER BY sg.sort_order,sub.subject_code");
    $sQ2->execute([$schoolId,$classInfo['class_level_id']]); $subjects=$sQ2->fetchAll();
}
$gradeBySubject = [];
if ($classId) {
    $gQ=$db->prepare("SELECT * FROM grades WHERE student_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=?");
    $gQ->execute([$stuId,$classId,$filterTerm,$filterYear]);
    foreach($gQ->fetchAll() as $g) $gradeBySubject[$g['subject_id']]=$g;
}
$gpaRow=null;
if($classId){$gpQ=$db->prepare("SELECT * FROM gpa_summary WHERE student_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=? LIMIT 1");$gpQ->execute([$stuId,$classId,$filterTerm,$filterYear]);$gpaRow=$gpQ->fetch();}
$assessRow=null;
if($classId){$aeQ=$db->prepare("SELECT * FROM assessments WHERE student_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=? LIMIT 1");$aeQ->execute([$stuId,$classId,$filterTerm,$filterYear]);$assessRow=$aeQ->fetch();}

// Group subjects
$groupedSubjects=[];
foreach($subjects as $s){$gn=$s['group_name']??'ไม่ระบุ';$groupedSubjects[$gn][]=$s;}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ปพ.6 — <?= h($stu['first_name'].' '.$stu['last_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Noto Sans Thai',sans-serif; font-size:13px; color:#222; background:#fff; }
@page { size: A4 portrait; margin: 1cm; }
@media print { .no-print { display:none!important; } }

.toolbar { background:#fff; padding:10px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:10px; position:sticky; top:0; z-index:100; }
.page-wrap { max-width:720px; margin:20px auto; padding:20px; border:1px solid #e2e8f0; }
.pp6-header { text-align:center; margin-bottom:16px; border-bottom:2px solid #1e3a5f; padding-bottom:12px; }
.pp6-header h1 { font-size:17px; font-weight:700; color:#1e3a5f; }
.pp6-header h2 { font-size:13px; font-weight:600; margin-top:4px; }
.pp6-header .subtitle { font-size:12px; color:#374151; margin-top:3px; }
.info-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:16px; }
.info-item { display:flex; gap:6px; font-size:12px; }
.info-label { color:#64748b; white-space:nowrap; }
.info-value { font-weight:600; }
.section-title { font-weight:700; font-size:13px; color:#1e3a5f; border-bottom:1.5px solid #1e3a5f; padding-bottom:4px; margin-bottom:10px; }
table.grade-table { width:100%; border-collapse:collapse; font-size:12px; margin-bottom:16px; }
.grade-table th,.grade-table td { border:1px solid #cbd5e1; padding:4px 7px; }
.grade-table th { background:#f0f4f8; font-weight:600; text-align:center; }
.grade-table .group-row td { background:#e8f0fe; font-weight:600; color:#1e3a5f; font-size:11px; padding:3px 7px; }
.grade-4{color:#10b981}.grade-35{color:#3b82f6}.grade-3{color:#6366f1}.grade-25{color:#8b5cf6}
.grade-2{color:#f59e0b}.grade-15{color:#f97316}.grade-1{color:#ef4444}.grade-0{color:#94a3b8}
.assess-box { border:1px solid #cbd5e1; border-radius:8px; padding:12px; margin-bottom:16px; }
.assess-row { display:flex; gap:10px; }
.assess-item { flex:1; text-align:center; }
.assess-item .label { font-size:11px; color:#64748b; margin-bottom:4px; }
.assess-item .value { font-size:16px; font-weight:700; }
.gpa-box { text-align:center; padding:16px; border:2px solid #1e3a5f; border-radius:12px; margin-bottom:16px; }
.gpa-box .gpa-num { font-size:40px; font-weight:700; color:#1e3a5f; line-height:1; }
.gpa-box .gpa-label { font-size:12px; color:#64748b; margin-top:4px; }
.sign-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:24px; }
.sign-box { text-align:center; }
.sign-line { border-top:1px solid #222; margin-top:36px; padding-top:4px; font-size:11px; }
.footer { text-align:center; margin-top:16px; font-size:10px; color:#94a3b8; border-top:1px solid #e2e8f0; padding-top:8px; }
.grade-cell { font-weight:700; font-size:14px; text-align:center; }
</style>
</head>
<body>

<!-- Toolbar no-print -->
<div class="toolbar no-print">
  <a href="student_report.php?student_id=<?=$stuId?>&year_id=<?=$filterYear?>&term_id=<?=$filterTerm?>" style="text-decoration:none;color:#374151;font-size:13px;">← กลับ</a>
  <button onclick="window.print()" style="background:#1e3a5f;color:#fff;border:none;padding:6px 16px;border-radius:6px;cursor:pointer;font-family:inherit;">🖨️ พิมพ์</button>
  <div style="font-size:13px;color:#64748b;">
    ปพ.6 — <?=h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name'])?> 
    | <?=h($selectedTerm['term_name']??'')?> ปี <?=$selectedYear['year']??''?> พ.ศ.
  </div>
  <!-- Year/Term selector -->
  <form method="GET" style="display:flex;gap:8px;margin-left:auto;">
    <input type="hidden" name="student_id" value="<?=$stuId?>">
    <select name="year_id" style="font-size:12px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;" onchange="this.form.submit()">
      <?php foreach($allYears as $y):?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.</option><?php endforeach;?>
    </select>
    <select name="term_id" style="font-size:12px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;" onchange="this.form.submit()">
      <?php foreach($allTerms as $t):?><option value="<?=$t['id']?>" <?=$filterTerm==$t['id']?'selected':''?>><?=h($t['term_name'])?></option><?php endforeach;?>
    </select>
  </form>
</div>

<div class="page-wrap">
  <!-- Header -->
  <div class="pp6-header">
    <h1>แบบรายงานผลการพัฒนาคุณภาพผู้เรียน (ปพ.6)</h1>
    <h2><?= h($school['school_name']??'') ?></h2>
    <div class="subtitle">
      ชั้น <?=h($classInfo['level_name']??'-')?> ห้อง <?=$classInfo['section']??'-'?>
      &nbsp;|&nbsp; <?=h($selectedTerm['term_name']??'')?> ปีการศึกษา <?=$selectedYear['year']??''?> พ.ศ.
    </div>
  </div>

  <!-- Student info -->
  <div class="section-title">ข้อมูลนักเรียน</div>
  <div class="info-grid" style="margin-bottom:16px;">
    <div class="info-item"><span class="info-label">รหัสนักเรียน:</span><span class="info-value"><?=h($stu['student_code'])?></span></div>
    <div class="info-item"><span class="info-label">เลขที่:</span><span class="info-value"><?=$classInfo['student_number']??'-'?></span></div>
    <div class="info-item" style="grid-column:span 2;"><span class="info-label">ชื่อ-นามสกุล:</span><span class="info-value"><?=h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name'])?></span></div>
    <div class="info-item"><span class="info-label">วันเกิด:</span><span class="info-value"><?=thaiDate($stu['date_of_birth']??'',true)?></span></div>
    <div class="info-item"><span class="info-label">อายุ:</span><span class="info-value"><?=thaiAge($stu['date_of_birth']??'')?> ปี</span></div>
    <div class="info-item"><span class="info-label">ผู้ปกครอง:</span><span class="info-value"><?=h($stu['guardian_name']??'-')?></span></div>
    <div class="info-item"><span class="info-label">ครูประจำชั้น:</span><span class="info-value"><?=$classTeacher?h($classTeacher['title'].' '.$classTeacher['first_name'].' '.$classTeacher['last_name']):'-'?></span></div>
  </div>

  <!-- GPA Box -->
  <?php if ($gpaRow): ?>
  <div style="display:grid;grid-template-columns:1fr 3fr;gap:16px;margin-bottom:16px;">
    <div class="gpa-box">
      <div class="gpa-label">เกรดเฉลี่ยสะสม</div>
      <div class="gpa-num" style="color:<?=gradeToColor(scoreToGrade((float)$gpaRow['gpa']*25))?>;"><?=number_format($gpaRow['gpa'],2)?></div>
      <div style="font-size:11px;color:#64748b;margin-top:6px;">หน่วยกิต <?=$gpaRow['total_credits']?> | ผ่าน <?=$gpaRow['pass_count']?> ไม่ผ่าน <?=$gpaRow['fail_count']?></div>
    </div>
    <!-- Grade distribution mini chart -->
    <?php
      $gradeCount=[]; foreach($gradeBySubject as $g){ $grade=$g['grade']??null; if($grade)$gradeCount[$grade]=($gradeCount[$grade]??0)+1; }
      krsort($gradeCount);
    ?>
    <div style="padding:12px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
      <div style="font-size:11px;color:#64748b;margin-bottom:8px;font-weight:600;">การกระจายเกรด</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach($gradeCount as $g=>$cnt): $clr=gradeToColor($g);?>
        <div style="text-align:center;background:<?=$clr?>22;border-radius:8px;padding:6px 10px;">
          <div style="font-weight:700;font-size:15px;color:<?=$clr?>;"><?=$g?></div>
          <div style="font-size:10px;color:#64748b;"><?=$cnt?> วิชา</div>
        </div>
        <?php endforeach;?>
      </div>
    </div>
  </div>
  <?php endif;?>

  <!-- Grades table -->
  <div class="section-title">ผลการเรียน</div>
  <table class="grade-table">
    <thead>
      <tr>
        <th style="width:80px;">รหัสวิชา</th>
        <th>ชื่อรายวิชา</th>
        <th style="width:50px;">หน่วยกิต</th>
        <th style="width:55px;">กลางภาค</th>
        <th style="width:55px;">ปลายภาค</th>
        <th style="width:45px;">รวม</th>
        <th style="width:40px;">เกรด</th>
        <th style="width:55px;">สถานะ</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($groupedSubjects as $gn=>$subs): ?>
      <tr class="group-row"><td colspan="8"><?=h($gn)?></td></tr>
      <?php foreach($subs as $s):
        $g=$gradeBySubject[$s['id']]??null;
        $grade=$g['grade']??null;
        $clr=gradeToColor($grade??'0');
        $gc=['4'=>'grade-4','3.5'=>'grade-35','3'=>'grade-3','2.5'=>'grade-25','2'=>'grade-2','1.5'=>'grade-15','1'=>'grade-1','0'=>'grade-0'][$grade??'']??'';
      ?>
      <tr>
        <td style="font-size:11px;"><code style="background:#f1f5f9;padding:1px 5px;border-radius:4px;"><?=h($s['subject_code'])?></code></td>
        <td><?=h($s['subject_name'])?></td>
        <td style="text-align:center;"><?=$s['credits']?></td>
        <td style="text-align:center;"><?=$g?number_format((float)$g['midterm_score'],1):'-'?></td>
        <td style="text-align:center;"><?=$g?number_format((float)$g['final_score'],1):'-'?></td>
        <td style="text-align:center;font-weight:600;"><?=$g?number_format((float)$g['total_score'],1):'-'?></td>
        <td class="grade-cell <?=$gc?>"><?=$grade??'-'?></td>
        <td style="text-align:center;font-size:11px;">
          <?php if($g&&$g['grade_status']==='pass'): ?><span style="color:#10b981;font-weight:600;">ผ่าน</span>
          <?php elseif($g&&$g['grade_status']==='fail'): ?><span style="color:#ef4444;font-weight:600;">ไม่ผ่าน</span>
          <?php else: ?><span style="color:#94a3b8;">-</span><?php endif; ?>
        </td>
      </tr>
      <?php endforeach;?>
      <?php endforeach;?>
      <?php if(empty($gradeBySubject)):?>
      <tr><td colspan="8" style="text-align:center;padding:20px;color:#94a3b8;">ยังไม่มีผลการเรียนในภาคเรียนนี้</td></tr>
      <?php endif;?>
    </tbody>
  </table>

  <!-- Assessment results -->
  <?php if ($assessRow): ?>
  <div class="section-title">ผลการประเมินกิจกรรม</div>
  <div class="assess-box">
    <div class="assess-row">
      <?php
        $levels=['ดีเยี่ยม'=>'ดีเยี่ยม','ดี'=>'ดี','ผ่าน'=>'ผ่าน','ไม่ผ่าน'=>'ไม่ผ่าน'];
        $aColors=['ดีเยี่ยม'=>'#10b981','ดี'=>'#3b82f6','ผ่าน'=>'#f59e0b','ไม่ผ่าน'=>'#ef4444'];
        $assessItems=[
          ['คุณลักษณะอันพึงประสงค์',$assessRow['desirable_characteristics']??null,true],
          ['การอ่าน-คิดวิเคราะห์-เขียน',$assessRow['reading_analytical']??null,true],
          ['กิจกรรมพัฒนาผู้เรียน',$assessRow['student_activities']??null,false],
        ];
        foreach($assessItems as [$lbl,$val,$isLevel]):
          $clr=$isLevel?($aColors[$val]??'#94a3b8'):($val==='ผ่าน'?'#10b981':($val==='ไม่ผ่าน'?'#ef4444':'#94a3b8'));
          $display=$isLevel?($levels[$val]??$val??'-'):($val??'-');
      ?>
      <div class="assess-item">
        <div class="label"><?=h($lbl)?></div>
        <div class="value" style="color:<?=$clr?>;"><?=h($display)?></div>
      </div>
      <?php endforeach;?>
    </div>
    <?php if(!empty($assessRow['remark'])):?>
    <div style="margin-top:10px;font-size:11px;color:#374151;border-top:1px solid #e2e8f0;padding-top:8px;">
      <strong>หมายเหตุ:</strong> <?=h($assessRow['remark'])?>
    </div>
    <?php endif;?>
  </div>
  <?php endif;?>

  <!-- Signature section -->
  <div class="sign-grid">
    <div class="sign-box">
      <div class="sign-line">
        (<?=$classTeacher?h($classTeacher['title'].' '.$classTeacher['first_name'].' '.$classTeacher['last_name']):'....................................'?>)
      </div>
      <div>ครูประจำชั้น</div>
      <div style="font-size:10px;margin-top:3px;">วันที่....../....../......</div>
    </div>
    <div class="sign-box">
      <div class="sign-line">
        (<?=$head?h($head['ah_t'].' '.$head['ah_f'].' '.$head['ah_l']):'....................................'?>)
      </div>
      <div>ครูวิชาการ</div>
      <div style="font-size:10px;margin-top:3px;">วันที่....../....../......</div>
    </div>
    <div class="sign-box">
      <div class="sign-line">
        (<?=$head?h($head['dir_t'].' '.$head['dir_f'].' '.$head['dir_l']):'....................................'?>)
      </div>
      <div>ผู้อำนวยการโรงเรียน</div>
      <div style="font-size:10px;margin-top:3px;">วันที่....../....../......</div>
    </div>
  </div>

  <div class="footer">
    พิมพ์โดยระบบบริหารงานโรงเรียน | BUGpairoj / AI Pairoj | <?=date('d/m/Y H:i')?>
  </div>
</div>

</body>
</html>

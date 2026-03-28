<?php
// ================================================================
//  พิมพ์ ปพ.5 — แบบรายงานผลการพัฒนาคุณภาพผู้เรียน
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();

$classId  = (int)($_GET['class_id']  ?? 0);
$termId   = (int)($_GET['term_id']   ?? 0);
$yearId   = (int)($_GET['year_id']   ?? 0);
$subjectId= (int)($_GET['subject_id']?? 0);

// Lookups
$allYears   = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC"); $allYears->execute([$schoolId]); $allYears=$allYears->fetchAll();
$allClasses = $db->prepare("SELECT ca.*,cl.level_short,cl.level_name FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order,ca.section"); $allClasses->execute([$schoolId,$yearId]); $allClasses=$allClasses->fetchAll();
$allTerms   = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order"); $allTerms->execute([$schoolId]); $allTerms=$allTerms->fetchAll();

$selectedClass = null; foreach($allClasses as $c){ if($c['id']==$classId){$selectedClass=$c;break;} }
$selectedYear  = null; foreach($allYears  as $y){ if($y['id']==$yearId) {$selectedYear=$y; break;} }
$selectedTerm  = null; foreach($allTerms  as $t){ if($t['id']==$termId) {$selectedTerm=$t; break;} }

// School info
$school = getSchoolInfo($db,$schoolId);

// Academic head / director
$head = null;
if ($yearId) {
    $h = $db->prepare("SELECT ah.*,u1.title AS ah_title,u1.first_name AS ah_fname,u1.last_name AS ah_lname,u2.title AS dir_title,u2.first_name AS dir_fname,u2.last_name AS dir_lname FROM academic_heads ah LEFT JOIN users u1 ON u1.id=ah.academic_head_id LEFT JOIN users u2 ON u2.id=ah.director_id WHERE ah.school_id=? AND ah.academic_year_id=? LIMIT 1");
    $h->execute([$schoolId,$yearId]); $head=$h->fetch();
}

// Class teacher
$classTeacher = null;
if ($classId) {
    $ct = $db->prepare("SELECT u.* FROM class_teachers ct JOIN users u ON u.id=ct.user_id WHERE ct.class_assignment_id=? LIMIT 1");
    $ct->execute([$classId]); $classTeacher=$ct->fetch();
}

// Subjects
$subjects = [];
if ($classId) {
    $caRow = $db->prepare("SELECT class_level_id FROM class_assignments WHERE id=? AND school_id=?"); $caRow->execute([$classId,$schoolId]); $ca=$caRow->fetch();
    if ($ca) {
        $s = $db->prepare("SELECT sub.*,sg.group_name,sg.group_code FROM subjects sub LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id WHERE sub.school_id=? AND sub.class_level_id=? AND sub.is_active=1 ORDER BY sg.sort_order,sub.subject_code");
        $s->execute([$schoolId,$ca['class_level_id']]); $subjects=$s->fetchAll();
    }
}

// Students + grades + assessment
$reportData = [];
if ($classId && $termId && $yearId) {
    $s = $db->prepare("SELECT s.*,sc.student_number FROM students s JOIN student_classes sc ON sc.student_id=s.id AND sc.class_assignment_id=? WHERE s.status='active' ORDER BY sc.student_number,s.first_name");
    $s->execute([$classId]); $students=$s->fetchAll();
    $g = $db->prepare("SELECT g.student_id,g.subject_id,g.total_score,g.grade,g.grade_status FROM grades g WHERE g.school_id=? AND g.class_assignment_id=? AND g.term_id=? AND g.academic_year_id=?");
    $g->execute([$schoolId,$classId,$termId,$yearId]); $allGrades=[];
    foreach($g->fetchAll() as $gr) $allGrades[$gr['student_id']][$gr['subject_id']]=$gr;
    $assess = $db->prepare("SELECT * FROM assessments WHERE school_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=?");
    $assess->execute([$schoolId,$classId,$termId,$yearId]); $allAssess=[];
    foreach($assess->fetchAll() as $a) $allAssess[$a['student_id']]=$a;
    $gpa = $db->prepare("SELECT * FROM gpa_summary WHERE class_assignment_id=? AND term_id=? AND academic_year_id=?");
    $gpa->execute([$classId,$termId,$yearId]); $allGpa=[];
    foreach($gpa->fetchAll() as $g) $allGpa[$g['student_id']]=$g;
    foreach($students as $stu) {
        $reportData[]=[ 'student'=>$stu, 'grades'=>($allGrades[$stu['id']]??[]), 'assess'=>($allAssess[$stu['id']]??null), 'gpa'=>($allGpa[$stu['id']]??null) ];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ปพ.5 — <?= h($selectedClass['level_name']??'') ?>/<?= $selectedClass['section']??'' ?></title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/app.css" rel="stylesheet">
<style>
/* Print styles */
@media print {
  .no-print { display: none !important; }
  .sidebar, .topbar, .footer-credit { display: none !important; }
  .main { margin-left: 0 !important; }
  .content { padding: 0 !important; }
  body { background: #fff; }
}
@page { size: A3 landscape; margin: 0.8cm; }

.pp5-container { background: #fff; }
.pp5-header {
  text-align: center; margin-bottom: 12px; padding-bottom: 10px;
  border-bottom: 2px solid #000;
}
.pp5-header h1 { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
.pp5-header h2 { font-size: 15px; font-weight: 600; }
.pp5-header .meta { font-size: 13px; color: #374151; margin-top: 6px; }
.pp5-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.pp5-table th, .pp5-table td {
  border: 1px solid #000; padding: 4px 5px; text-align: center; vertical-align: middle;
}
.pp5-table th { background: #f3f4f6; font-weight: 600; }
.pp5-table .name-col { text-align: left; min-width: 150px; }
.pp5-table .num-col  { width: 36px; }
.pp5-table .grade-col { width: 40px; }
.pp5-footer { display: flex; justify-content: space-between; margin-top: 24px; }
.sign-box { text-align: center; flex: 1; margin: 0 10px; }
.sign-line { border-top: 1px solid #000; margin-top: 40px; padding-top: 4px; }
.grade-4 { color: #10b981; } .grade-35 { color: #3b82f6; }
.grade-3 { color: #6366f1; } .grade-25 { color: #8b5cf6; }
.grade-2 { color: #f59e0b; } .grade-15 { color: #f97316; }
.grade-1 { color: #ef4444; } .grade-0  { color: #94a3b8; }
.pass-count { color: #10b981; font-weight: 600; }
.fail-count { color: #ef4444; font-weight: 600; }
</style>
</head>
<body>

<?php if (!($classId && $termId && $yearId)): ?>
<!-- Selector when no class selected -->
<div style="margin-left:280px;">
  <?php
  $pageTitle='พิมพ์ ปพ.5';$currentModule='print_pp5';$breadcrumb=['รายงาน'=>null,'พิมพ์ ปพ.5'=>null];
  require_once __DIR__.'/../includes/header.php'; ?>
  <div class="page-header">
    <div class="page-header-left">
      <div class="page-header-icon"><i class="fas fa-print"></i></div>
      <div><h1>พิมพ์ ปพ.5</h1><p>แบบรายงานผลการพัฒนาคุณภาพผู้เรียน</p></div>
    </div>
  </div>
  <div class="card">
    <form method="GET">
      <div class="form-grid form-grid-3">
        <div class="form-group"><label>ปีการศึกษา</label>
          <select name="year_id" class="form-control" onchange="this.form.submit()">
            <?php foreach($allYears as $y): ?><option value="<?=$y['id']?>" <?=$yearId==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?></option><?php endforeach; ?>
          </select></div>
        <div class="form-group"><label>ห้องเรียน</label>
          <select name="class_id" class="form-control">
            <option value="">เลือกห้องเรียน</option>
            <?php foreach($allClasses as $c): ?><option value="<?=$c['id']?>" <?=$classId==$c['id']?'selected':''?>><?=h($c['level_name'])?>/<?=$c['section']?></option><?php endforeach; ?>
          </select></div>
        <div class="form-group"><label>ภาคเรียน</label>
          <select name="term_id" class="form-control">
            <option value="">เลือกภาคเรียน</option>
            <?php foreach($allTerms as $t): ?><option value="<?=$t['id']?>" <?=$termId==$t['id']?'selected':''?>><?=h($t['term_name'])?></option><?php endforeach; ?>
          </select></div>
      </div>
      <div style="margin-top:16px;"><button type="submit" class="btn btn-primary"><i class="fas fa-eye"></i> แสดงตัวอย่าง</button></div>
    </form>
  </div>
  <?php require_once __DIR__.'/../includes/footer.php'; ?>
</div>
<?php else: ?>

<!-- Toolbar (no-print) -->
<div class="no-print" style="background:#fff;padding:12px 24px;border-bottom:1px solid #e2e8f0;display:flex;gap:10px;align-items:center;position:sticky;top:0;z-index:100;">
  <a href="<?= APP_URL ?>/reports/class_report.php?class_id=<?=$classId?>&term_id=<?=$termId?>&year_id=<?=$yearId?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> กลับ</a>
  <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> พิมพ์</button>
  <div style="font-size:13px;color:#64748b;">
    ปพ.5 — <?=h($selectedClass['level_name']??'')?>/<?=$selectedClass['section']??''?>
    — <?=h($selectedTerm['term_name']??'')?>
    — ปีการศึกษา <?=$selectedYear['year']??''?> พ.ศ.
  </div>
  <a href="<?= APP_URL ?>/reports/class_report.php?class_id=<?=$classId?>&term_id=<?=$termId?>&year_id=<?=$yearId?>&export=1" class="btn btn-secondary btn-sm" style="margin-left:auto;"><i class="fas fa-download"></i> Export CSV</a>
</div>

<div style="padding:16px;" class="pp5-container">
  <!-- ปพ.5 Header -->
  <div class="pp5-header">
    <h1>แบบรายงานผลการพัฒนาคุณภาพผู้เรียน (ปพ.5)</h1>
    <h2><?= h($school['school_name']??'') ?></h2>
    <div class="meta">
      ชั้น <?= h($selectedClass['level_name']??'') ?> ห้อง <?= $selectedClass['section']??'' ?>
      &nbsp;|&nbsp; <?= h($selectedTerm['term_name']??'') ?>
      &nbsp;|&nbsp; ปีการศึกษา <?= $selectedYear['year']??'' ?> พ.ศ.
      <?php if ($classTeacher): ?>
      &nbsp;|&nbsp; ครูประจำชั้น: <?= h($classTeacher['title'].' '.$classTeacher['first_name'].' '.$classTeacher['last_name']) ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Grade Table -->
  <table class="pp5-table">
    <thead>
      <tr>
        <th rowspan="2" class="num-col">ที่</th>
        <th rowspan="2" style="width:90px;">รหัสนักเรียน</th>
        <th rowspan="2" class="name-col">ชื่อ-นามสกุล</th>
        <?php
          // Group subjects by group
          $groups = [];
          foreach ($subjects as $s) {
            $gn = $s['group_name'] ?: 'ไม่ระบุ';
            if (!isset($groups[$gn])) $groups[$gn] = [];
            $groups[$gn][] = $s;
          }
        ?>
        <?php foreach ($groups as $gname => $gsubjs): ?>
        <th colspan="<?= count($gsubjs) ?>" style="background:#dbeafe;"><?= h($gname) ?></th>
        <?php endforeach; ?>
        <th rowspan="2" style="background:#dcfce7;width:45px;">รวม<br>หน่วยกิต</th>
        <th rowspan="2" style="background:#dcfce7;width:50px;">GPA</th>
        <th colspan="3" style="background:#fef9c3;">ผลการประเมิน</th>
        <th rowspan="2" style="width:45px;">ผ่าน</th>
        <th rowspan="2" style="width:45px;">ไม่ผ่าน</th>
      </tr>
      <tr>
        <?php foreach ($groups as $gname => $gsubjs): ?>
        <?php foreach ($gsubjs as $s): ?>
        <th class="grade-col" title="<?= h($s['subject_name']) ?>"><?= h($s['subject_code']) ?><br><span style="font-size:9px;">(<?= $s['credits'] ?>)</span></th>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <th style="font-size:10px;background:#fef9c3;">คุณลักษณะ</th>
        <th style="font-size:10px;background:#fef9c3;">อ่าน-คิด</th>
        <th style="font-size:10px;background:#fef9c3;">กิจกรรม</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reportData as $i => $rd):
        $stu  = $rd['student'];
        $sg   = $rd['grades'];
        $sa   = $rd['assess'];
        $gpa  = $rd['gpa'];
        $gradeClass = ['4'=>'grade-4','3.5'=>'grade-35','3'=>'grade-3','2.5'=>'grade-25','2'=>'grade-2','1.5'=>'grade-15','1'=>'grade-1','0'=>'grade-0'];
      ?>
      <tr>
        <td><?= $stu['student_number']??($i+1) ?></td>
        <td style="font-size:11px;"><?= h($stu['student_code']) ?></td>
        <td class="name-col" style="text-align:left;padding-left:8px;"><?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?></td>
        <?php foreach ($groups as $gname => $gsubjs): ?>
        <?php foreach ($gsubjs as $s):
          $g = $sg[$s['id']] ?? null;
          $grd = $g['grade'] ?? null;
          $gc = $grd ? ($gradeClass[$grd] ?? '') : '';
        ?>
        <td class="grade-col <?= $gc ?>">
          <?php if ($grd): ?>
          <strong><?= $grd ?></strong>
          <?php else: ?>
          <span style="color:#e2e8f0;">—</span>
          <?php endif; ?>
        </td>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <td style="background:#f0fdf4;font-weight:600;"><?= $gpa ? $gpa['total_credits'] : '—' ?></td>
        <td style="background:#f0fdf4;font-weight:700;color:<?= $gpa && $gpa['gpa'] ? gradeToColor(scoreToGrade((float)$gpa['gpa']*25)) : '#94a3b8' ?>;">
          <?= $gpa ? number_format($gpa['gpa'],2) : '—' ?>
        </td>
        <td style="background:#fefce8;font-size:11px;"><?= h($sa['desirable_characteristics']??'—') ?></td>
        <td style="background:#fefce8;font-size:11px;"><?= h($sa['reading_analytical']??'—') ?></td>
        <td style="background:#fefce8;font-size:11px;"><?= h($sa['student_activities']??'—') ?></td>
        <td class="pass-count"><?= $gpa ? $gpa['pass_count'] : '—' ?></td>
        <td class="<?= ($gpa && $gpa['fail_count'] > 0) ? 'fail-count' : '' ?>"><?= $gpa ? $gpa['fail_count'] : '—' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Signature section -->
  <div class="pp5-footer">
    <div class="sign-box">
      <div class="sign-line">
        (<?= $classTeacher ? h($classTeacher['title'].' '.$classTeacher['first_name'].' '.$classTeacher['last_name']) : '.....................................' ?>)
      </div>
      <div>ครูประจำชั้น / ครูผู้สอน</div>
      <div style="font-size:11px;margin-top:4px;">วันที่............/............/............</div>
    </div>
    <div class="sign-box">
      <div class="sign-line">
        (<?= $head ? h($head['ah_title'].' '.$head['ah_fname'].' '.$head['ah_lname']) : '.....................................' ?>)
      </div>
      <div>ครูวิชาการ</div>
      <div style="font-size:11px;margin-top:4px;">วันที่............/............/............</div>
    </div>
    <div class="sign-box">
      <div class="sign-line">
        (<?= $head ? h($head['dir_title'].' '.$head['dir_fname'].' '.$head['dir_lname']) : '.....................................' ?>)
      </div>
      <div>ผู้อำนวยการโรงเรียน</div>
      <div style="font-size:11px;margin-top:4px;">วันที่............/............/............</div>
    </div>
  </div>

  <div style="text-align:center;margin-top:12px;font-size:10px;color:#94a3b8;">
    พิมพ์โดยระบบบริหารงานโรงเรียน | BUGpairoj / AI Pairoj | <?= date('d/m/Y H:i') ?>
  </div>
</div>

<?php endif; ?>
</body>
</html>

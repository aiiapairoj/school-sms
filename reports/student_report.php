<?php
// ================================================================
//  รายงานผลการเรียนรายคน (Student Report)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();

// Filters
$stuId      = (int)($_GET['student_id'] ?? 0);
$filterYear = (int)($_GET['year_id']    ?? 0);
$filterTerm = (int)($_GET['term_id']    ?? 0);

// Lookups for selector
$curYear = getCurrentYear($db,$schoolId);
if (!$filterYear) $filterYear = $curYear['id'] ?? 0;

$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears=$allYears->fetchAll();

$allTerms = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");
$allTerms->execute([$schoolId]); $allTerms=$allTerms->fetchAll();

// Search students
$search = trim($_GET['q'] ?? '');
$students = [];
if ($search || $filterYear) {
    $where = "WHERE s.school_id=?"; $params=[$schoolId];
    if ($search) { $where.=" AND (s.student_code LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)"; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }
    $sq = $db->prepare("SELECT s.*,cl.level_short,ca.section,ay.year as academic_year FROM students s LEFT JOIN student_classes sc ON sc.student_id=s.id LEFT JOIN class_assignments ca ON ca.id=sc.class_assignment_id LEFT JOIN class_levels cl ON cl.id=ca.class_level_id LEFT JOIN academic_years ay ON ay.id=ca.academic_year_id $where GROUP BY s.id ORDER BY s.student_code LIMIT 50");
    $sq->execute($params); $students=$sq->fetchAll();
}

// Selected student
$stu = null;
if ($stuId) {
    $s2 = $db->prepare("SELECT s.*,cl.level_short,cl.level_name,ca.section,ay.year AS academic_year,sc.student_number FROM students s LEFT JOIN student_classes sc ON sc.student_id=s.id LEFT JOIN class_assignments ca ON ca.id=sc.class_assignment_id LEFT JOIN class_levels cl ON cl.id=ca.class_level_id LEFT JOIN academic_years ay ON ay.id=ca.academic_year_id WHERE s.id=? AND s.school_id=? GROUP BY s.id");
    $s2->execute([$stuId,$schoolId]); $stu=$s2->fetch();
}

// Grade data for selected student+year+term
$gradeRows = [];
$subjects  = [];
$gpaRow    = null;
$assessRow = null;
$classId   = 0;
if ($stu && $filterYear && $filterTerm) {
    // Get class assignment
    $caQ = $db->prepare("SELECT sc.class_assignment_id FROM student_classes sc JOIN class_assignments ca ON ca.id=sc.class_assignment_id WHERE sc.student_id=? AND ca.academic_year_id=? LIMIT 1");
    $caQ->execute([$stuId,$filterYear]); $classId=(int)$caQ->fetchColumn();

    if ($classId) {
        // Subjects
        $caRow2 = $db->prepare("SELECT class_level_id FROM class_assignments WHERE id=? AND school_id=?"); $caRow2->execute([$classId,$schoolId]); $ca2=$caRow2->fetch();
        if ($ca2) {
            $sQ=$db->prepare("SELECT sub.*,sg.group_name,sg.group_code FROM subjects sub LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id WHERE sub.school_id=? AND sub.class_level_id=? AND sub.is_active=1 ORDER BY sg.sort_order,sub.subject_code");
            $sQ->execute([$schoolId,$ca2['class_level_id']]); $subjects=$sQ->fetchAll();
        }
        // Grades
        $gQ=$db->prepare("SELECT g.*,sub.subject_name,sub.subject_code,sub.credits,sg.group_name FROM grades g JOIN subjects sub ON sub.id=g.subject_id LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id WHERE g.student_id=? AND g.class_assignment_id=? AND g.term_id=? AND g.academic_year_id=? ORDER BY sg.sort_order,sub.subject_code");
        $gQ->execute([$stuId,$classId,$filterTerm,$filterYear]); $gradeRows=$gQ->fetchAll();
        // GPA
        $gpQ=$db->prepare("SELECT * FROM gpa_summary WHERE student_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=? LIMIT 1");
        $gpQ->execute([$stuId,$classId,$filterTerm,$filterYear]); $gpaRow=$gpQ->fetch();
        // Assessment
        $aeQ=$db->prepare("SELECT * FROM assessments WHERE student_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=? LIMIT 1");
        $aeQ->execute([$stuId,$classId,$filterTerm,$filterYear]); $assessRow=$aeQ->fetch();
    }
}

$school = getSchoolInfo($db,$schoolId);
$selectedYear  = null; foreach($allYears as $y) { if($y['id']==$filterYear) {$selectedYear=$y;break;} }
$selectedTerm  = null; foreach($allTerms as $t) { if($t['id']==$filterTerm)  {$selectedTerm=$t;break;} }

$pageTitle='รายงานผลการเรียนรายคน';$currentModule='student_report';$breadcrumb=['รายงาน'=>null,'รายคน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-user-graduate"></i></div>
    <div>
      <h1>รายงานผลการเรียนรายคน</h1>
      <p>ดูและพิมพ์ผลการเรียนรายนักเรียน</p>
    </div>
  </div>
  <?php if ($stu && !empty($gradeRows)): ?>
  <div class="page-header-right">
    <a href="print_pp6.php?student_id=<?=$stuId?>&year_id=<?=$filterYear?>&term_id=<?=$filterTerm?>"
       target="_blank" class="btn btn-outline">
      <i class="fas fa-print"></i> พิมพ์ ปพ.6
    </a>
  </div>
  <?php endif; ?>
</div>

<div class="grid-2" style="align-items:start;">
  <!-- Selector panel -->
  <div>
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-search"></i> ค้นหานักเรียน</div>
      <form method="GET">
        <div class="form-group" style="margin-bottom:12px;">
          <input type="text" name="q" class="form-control" placeholder="รหัสนักเรียน / ชื่อ / นามสกุล..."
                 value="<?= h($search) ?>">
        </div>
        <div class="form-grid" style="margin-bottom:12px;">
          <div class="form-group">
            <label>ปีการศึกษา</label>
            <select name="year_id" class="form-control">
              <?php foreach($allYears as $y): ?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>ภาคเรียน</label>
            <select name="term_id" class="form-control">
              <option value="">ทุกภาคเรียน</option>
              <?php foreach($allTerms as $t): ?><option value="<?=$t['id']?>" <?=$filterTerm==$t['id']?'selected':''?>><?=h($t['term_name'])?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-search"></i> ค้นหา</button>
      </form>
    </div>

    <!-- Search results -->
    <?php if (!empty($students)): ?>
    <div class="card">
      <div class="card-title" style="margin-bottom:12px;"><i class="fas fa-list"></i> ผลการค้นหา (<?=count($students)?>)</div>
      <?php foreach ($students as $s): ?>
      <a href="?student_id=<?=$s['id']?>&year_id=<?=$filterYear?>&term_id=<?=$filterTerm?>"
         style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit;<?=$s['id']==$stuId?'background:#eff6ff;padding:10px;border-radius:8px;margin:0 -4px;':''?>">
        <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,<?=$s['gender']==='male'?'#3b82f6,#60a5fa':'#ec4899,#f9a8d4'?>);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;flex-shrink:0;">
          <?=mb_substr($s['first_name'],0,1)?></div>
        <div>
          <div style="font-weight:600;font-size:13px;"><?=h($s['title'].' '.$s['first_name'].' '.$s['last_name'])?></div>
          <div style="font-size:11px;color:#94a3b8;"><?=h($s['student_code'])?> <?=$s['level_short']?'| '.h($s['level_short']).'/'.$s['section']:''?></div>
        </div>
        <?php if($s['id']==$stuId): ?><i class="fas fa-check-circle" style="color:#3b82f6;margin-left:auto;"></i><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Report panel -->
  <div>
    <?php if ($stu): ?>
    <!-- Student header -->
    <div class="card" style="margin-bottom:16px;">
      <div style="display:flex;align-items:center;gap:16px;">
        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,<?=$stu['gender']==='male'?'#3b82f6,#60a5fa':'#ec4899,#f9a8d4'?>);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:24px;flex-shrink:0;">
          <?=mb_substr($stu['first_name'],0,1)?></div>
        <div>
          <div style="font-size:20px;font-weight:700;"><?=h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name'])?></div>
          <div style="color:#64748b;">รหัส: <?=h($stu['student_code'])?></div>
          <?php if($stu['level_short']): ?>
          <span class="badge badge-blue" style="margin-top:4px;"><?=h($stu['level_short'])?>/<?=$stu['section']?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (!$filterTerm): ?>
    <div class="card" style="text-align:center;padding:32px;"><div style="color:#94a3b8;"><i class="fas fa-calendar-alt" style="font-size:40px;margin-bottom:12px;"></i><div>กรุณาเลือกภาคเรียน</div></div></div>

    <?php elseif (empty($gradeRows)): ?>
    <div class="card" style="text-align:center;padding:32px;">
      <div style="color:#94a3b8;"><i class="fas fa-database" style="font-size:40px;margin-bottom:12px;"></i>
        <div>ยังไม่มีผลการเรียนในภาคเรียนนี้</div>
        <div class="text-muted" style="margin-top:8px;">อาจยังไม่ได้บันทึกคะแนน หรือยังไม่ได้มอบหมายห้องเรียน</div>
      </div>
    </div>

    <?php else: ?>
    <!-- GPA Summary -->
    <?php if ($gpaRow): ?>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;">
      <div class="card" style="text-align:center;padding:16px;">
        <div class="text-muted" style="font-size:11px;">GPA</div>
        <div style="font-size:28px;font-weight:700;color:<?=gradeToColor(scoreToGrade((float)$gpaRow['gpa']*25))?>;margin:4px 0;"><?=number_format($gpaRow['gpa'],2)?></div>
      </div>
      <div class="card" style="text-align:center;padding:16px;">
        <div class="text-muted" style="font-size:11px;">หน่วยกิตรวม</div>
        <div style="font-size:24px;font-weight:700;color:#3b82f6;margin:4px 0;"><?=$gpaRow['total_credits']?></div>
      </div>
      <div class="card" style="text-align:center;padding:16px;">
        <div class="text-muted" style="font-size:11px;">วิชาที่ผ่าน</div>
        <div style="font-size:24px;font-weight:700;color:#10b981;margin:4px 0;"><?=$gpaRow['pass_count']?></div>
      </div>
      <div class="card" style="text-align:center;padding:16px;">
        <div class="text-muted" style="font-size:11px;">วิชาที่ไม่ผ่าน</div>
        <div style="font-size:24px;font-weight:700;color:<?=$gpaRow['fail_count']>0?'#ef4444':'#94a3b8'?>;margin:4px 0;"><?=$gpaRow['fail_count']?></div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Grades table -->
    <div class="table-wrap" style="margin-bottom:16px;">
      <div class="table-toolbar">
        <div class="card-title"><i class="fas fa-star" style="color:#f59e0b;"></i> ผลการเรียน — <?=h($selectedTerm['term_name']??'')?> ปี <?=$selectedYear['year']??''?> พ.ศ.</div>
      </div>
      <table class="data-table">
        <thead>
          <tr><th>รหัสวิชา</th><th>ชื่อวิชา</th><th>กลุ่มสาระ</th><th>หน่วยกิต</th><th>กลางภาค</th><th>ปลายภาค</th><th>รวม</th><th>เกรด</th><th>สถานะ</th></tr>
        </thead>
        <tbody>
          <?php
            $byGroup = [];
            foreach ($gradeRows as $g) {
                $gn = $g['group_name'] ?? 'ไม่ระบุ';
                $byGroup[$gn][] = $g;
            }
            foreach ($byGroup as $gn => $rows):
          ?>
          <tr style="background:#f8fafc;"><td colspan="9" style="font-weight:600;font-size:12px;color:#64748b;padding:6px 12px;"><?=h($gn)?></td></tr>
          <?php foreach ($rows as $g):
            $clr = gradeToColor($g['grade'] ?? '0');
          ?>
          <tr>
            <td><code style="font-size:11px;background:#f1f5f9;padding:2px 6px;border-radius:5px;"><?=h($g['subject_code'])?></code></td>
            <td><?=h($g['subject_name'])?></td>
            <td style="font-size:12px;color:#64748b;"><?=h($g['group_name']??'-')?></td>
            <td style="text-align:center;"><?=$g['credits']?></td>
            <td style="text-align:center;"><?=$g['midterm_score']??'-'?></td>
            <td style="text-align:center;"><?=$g['final_score']??'-'?></td>
            <td style="text-align:center;font-weight:600;"><?=number_format((float)($g['total_score']??0),1)?></td>
            <td style="text-align:center;">
              <span style="font-weight:700;font-size:18px;color:<?=$clr?>;"><?=$g['grade']??'-'?></span>
            </td>
            <td style="text-align:center;">
              <?php if($g['grade_status']==='pass'): ?><span class="badge badge-green">ผ่าน</span>
              <?php elseif($g['grade_status']==='fail'): ?><span class="badge badge-red">ไม่ผ่าน</span>
              <?php else: ?><span class="badge badge-gray">รอ</span><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Assessment -->
    <?php if ($assessRow): ?>
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-clipboard-check"></i> ผลการประเมิน</div>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
        <?php
          $levels=['3'=>['ดีเยี่ยม','#10b981'],'2'=>['ดี','#3b82f6'],'1'=>['ผ่าน','#f59e0b'],'0'=>['ไม่ผ่าน','#ef4444']];
          $items = [
            ['คุณลักษณะอันพึงประสงค์', $assessRow['desirable_characteristics']??null, $levels],
            ['การอ่าน-คิดวิเคราะห์',   $assessRow['reading_analytical']??null,        $levels],
            ['กิจกรรมพัฒนาผู้เรียน',   $assessRow['student_activities']??null,         ['ผ่าน'=>['ผ่าน','#10b981'],'ไม่ผ่าน'=>['ไม่ผ่าน','#ef4444']]],
          ];
          foreach ($items as [$lbl, $val, $map]):
            $clr = $map[$val][1] ?? '#94a3b8';
            $lbl2= $map[$val][0] ?? ($val?:'-');
        ?>
        <div style="text-align:center;padding:16px;background:#f8fafc;border-radius:12px;">
          <div style="font-size:11px;color:#94a3b8;margin-bottom:8px;"><?=h($lbl)?></div>
          <div style="font-size:20px;font-weight:700;color:<?=$clr?>;"><?=h($lbl2)?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($assessRow['remark'])): ?>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:8px;font-size:13px;color:#374151;">
        <strong>หมายเหตุ:</strong> <?=h($assessRow['remark'])?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php endif; // end gradeRows check ?>
    <?php else: ?>
    <div class="card" style="text-align:center;padding:48px;">
      <div style="font-size:48px;color:#e2e8f0;margin-bottom:16px;"><i class="fas fa-user-graduate"></i></div>
      <div style="font-weight:600;font-size:16px;margin-bottom:8px;">ค้นหานักเรียน</div>
      <p class="text-muted">กรอกชื่อหรือรหัสนักเรียนด้านซ้ายเพื่อดูรายงาน</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

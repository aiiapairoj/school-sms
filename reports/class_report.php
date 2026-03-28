<?php
// ================================================================
//  รายงานผลการเรียนรายชั้น (Class Report)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();

$curYear    = getCurrentYear($db, $schoolId);
$filterYear = (int)($_GET['year_id']  ?? $curYear['id'] ?? 0);
$filterClass= (int)($_GET['class_id'] ?? 0);
$filterTerm = (int)($_GET['term_id']  ?? 0);

// Lookups
$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears = $allYears->fetchAll();

$allClasses = $db->prepare("
    SELECT ca.*, cl.level_short, cl.level_name
    FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id
    WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order,ca.section
");
$allClasses->execute([$schoolId,$filterYear]); $allClasses = $allClasses->fetchAll();

$allTerms = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");
$allTerms->execute([$schoolId]); $allTerms = $allTerms->fetchAll();

// Selected names
$selectedClass = null;
if ($filterClass) {
    foreach ($allClasses as $c) { if ($c['id'] == $filterClass) { $selectedClass = $c; break; } }
}
$selectedYear = null;
foreach ($allYears as $y) { if ($y['id'] == $filterYear) { $selectedYear = $y; break; } }
$selectedTerm = null;
if ($filterTerm) { foreach ($allTerms as $t) { if ($t['id'] == $filterTerm) { $selectedTerm = $t; break; } } }

// Students + grades + GPA
$reportData = [];
$subjects   = [];
if ($filterClass && $filterTerm && $filterYear) {
    // Get subjects for this class level
    $caRow = $db->prepare("SELECT class_level_id FROM class_assignments WHERE id=? AND school_id=?");
    $caRow->execute([$filterClass,$schoolId]);
    $ca = $caRow->fetch();
    if ($ca) {
        $s = $db->prepare("
            SELECT sub.*, sg.group_name
            FROM subjects sub LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id
            WHERE sub.school_id=? AND sub.class_level_id=? AND sub.is_active=1
            ORDER BY sg.sort_order, sub.subject_code
        ");
        $s->execute([$schoolId,$ca['class_level_id']]);
        $subjects = $s->fetchAll();
    }

    // Students with GPA
    $s = $db->prepare("
        SELECT s.*, sc.student_number,
               gs.gpa, gs.total_credits, gs.pass_count, gs.fail_count
        FROM students s
        JOIN student_classes sc ON sc.student_id=s.id AND sc.class_assignment_id=?
        LEFT JOIN gpa_summary gs ON gs.student_id=s.id AND gs.class_assignment_id=?
                                 AND gs.term_id=? AND gs.academic_year_id=?
        WHERE s.status='active'
        ORDER BY sc.student_number, s.first_name
    ");
    $s->execute([$filterClass,$filterClass,$filterTerm,$filterYear]);
    $studentRows = $s->fetchAll();

    // Get all grades for this class+term+year
    $g = $db->prepare("
        SELECT g.student_id, g.subject_id, g.total_score, g.grade, g.grade_status
        FROM grades g
        WHERE g.school_id=? AND g.class_assignment_id=? AND g.term_id=? AND g.academic_year_id=?
    ");
    $g->execute([$schoolId,$filterClass,$filterTerm,$filterYear]);
    $allGrades = [];
    foreach ($g->fetchAll() as $gr) {
        $allGrades[$gr['student_id']][$gr['subject_id']] = $gr;
    }

    foreach ($studentRows as $stu) {
        $stuGrades = $allGrades[$stu['id']] ?? [];
        $reportData[] = ['student' => $stu, 'grades' => $stuGrades];
    }
}

// Export CSV
if (isset($_GET['export']) && $filterClass && $filterTerm) {
    $headers = ['เลขที่','รหัสนักเรียน','ชื่อ-นามสกุล'];
    foreach ($subjects as $s) { $headers[] = $s['subject_code']; }
    $headers = array_merge($headers, ['เกรดเฉลี่ย (GPA)','ผ่าน','ไม่ผ่าน']);
    $rows = [];
    foreach ($reportData as $rd) {
        $stu = $rd['student'];
        $row = [$stu['student_number']??'',$stu['student_code'],$stu['title'].' '.$stu['first_name'].' '.$stu['last_name']];
        foreach ($subjects as $s) {
            $row[] = $rd['grades'][$s['id']]['grade'] ?? '-';
        }
        $row[] = number_format($stu['gpa'] ?? 0, 2);
        $row[] = $stu['pass_count'] ?? '-';
        $row[] = $stu['fail_count'] ?? '-';
        $rows[] = $row;
    }
    $fn = 'report_'.$selectedClass['level_short'].'_'.$filterTerm.'_'.$filterYear.'.csv';
    csvExport($fn, $headers, $rows);
}

$pageTitle     = 'รายงานผลการเรียนรายชั้น';
$currentModule = 'report_class';
$breadcrumb    = ['รายงาน' => null, 'รายชั้น' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-chart-bar"></i></div>
    <div>
      <h1>รายงานผลการเรียนรายชั้น</h1>
      <p>ตารางสรุปเกรดและ GPA รายนักเรียนในห้องเรียน</p>
    </div>
  </div>
  <?php if (!empty($reportData)): ?>
  <div class="page-header-right">
    <a href="?year_id=<?=$filterYear?>&class_id=<?=$filterClass?>&term_id=<?=$filterTerm?>&export=1"
       class="btn btn-outline"><i class="fas fa-download"></i> Export CSV</a>
    <a href="<?= APP_URL ?>/reports/print_pp5.php?class_id=<?=$filterClass?>&term_id=<?=$filterTerm?>&year_id=<?=$filterYear?>"
       target="_blank" class="btn btn-outline"><i class="fas fa-print"></i> พิมพ์ ปพ.5</a>
  </div>
  <?php endif; ?>
</div>

<!-- Filter -->
<div class="card mb-20">
  <form method="GET">
    <div class="form-grid form-grid-3">
      <div class="form-group">
        <label>ปีการศึกษา</label>
        <select name="year_id" class="form-control" onchange="this.form.submit()">
          <?php foreach ($allYears as $y): ?>
          <option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>>
            <?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ห้องเรียน</label>
        <select name="class_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกห้องเรียน</option>
          <?php foreach ($allClasses as $c): ?>
          <option value="<?=$c['id']?>" <?=$filterClass==$c['id']?'selected':''?>>
            <?=h($c['level_name'])?>/<?=$c['section']?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ภาคเรียน</label>
        <select name="term_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกภาคเรียน</option>
          <?php foreach ($allTerms as $t): ?>
          <option value="<?=$t['id']?>" <?=$filterTerm==$t['id']?'selected':''?>>
            <?=h($t['term_name'])?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </form>
</div>

<?php if (!empty($reportData) && !empty($subjects)): ?>

<!-- Summary stats -->
<?php
$gpas = array_filter(array_column(array_column($reportData,'student'), 'gpa'));
$avgGpa = !empty($gpas) ? array_sum($gpas) / count($gpas) : 0;
$passAll= count(array_filter($reportData, fn($r) => ($r['student']['fail_count'] ?? 1) == 0));
?>
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px;">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-users"></i></div>
    <div class="stat-number"><?= count($reportData) ?></div>
    <div class="stat-label">นักเรียนทั้งหมด</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
    <div class="stat-number"><?= $passAll ?></div>
    <div class="stat-label">ผ่านทุกวิชา</div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-star"></i></div>
    <div class="stat-number"><?= number_format($avgGpa,2) ?></div>
    <div class="stat-label">GPA เฉลี่ยห้อง</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon"><i class="fas fa-book"></i></div>
    <div class="stat-number"><?= count($subjects) ?></div>
    <div class="stat-label">รายวิชา</div>
  </div>
</div>

<!-- Report Table -->
<div class="table-wrap">
  <div class="table-toolbar">
    <div>
      <div class="card-title">
        <i class="fas fa-table"></i>
        ผลการเรียน <?= h($selectedClass['level_name']??'') ?>/<?= $selectedClass['section']??'' ?>
        — <?= h($selectedTerm['term_name']??'') ?>
        — ปีการศึกษา <?= $selectedYear['year']??'' ?> พ.ศ.
      </div>
    </div>
  </div>
  <div class="table-responsive" style="overflow-x:auto;">
    <table class="data-table" id="reportTable" style="min-width:900px;">
      <thead>
        <tr style="background:#f8fafc;">
          <th style="width:40px;position:sticky;left:0;z-index:2;background:#f8fafc;">ที่</th>
          <th style="min-width:100px;position:sticky;left:40px;z-index:2;background:#f8fafc;">รหัส</th>
          <th style="min-width:180px;position:sticky;left:140px;z-index:2;background:#f8fafc;">ชื่อ-นามสกุล</th>
          <?php foreach ($subjects as $s): ?>
          <th style="width:70px;text-align:center;">
            <?= h($s['subject_code']) ?><br>
            <span class="text-muted" style="font-size:10px;"><?= h(mb_substr($s['subject_name'],0,8)) ?></span>
          </th>
          <?php endforeach; ?>
          <th style="width:80px;text-align:center;background:#f0f9ff;">GPA</th>
          <th style="width:60px;text-align:center;">ผ่าน</th>
          <th style="width:60px;text-align:center;">ไม่ผ่าน</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reportData as $i => $rd):
          $stu = $rd['student'];
          $sgrades = $rd['grades'];
        ?>
        <tr>
          <td style="position:sticky;left:0;background:#fff;font-size:13px;color:#94a3b8;"><?= $stu['student_number']??($i+1) ?></td>
          <td style="position:sticky;left:40px;background:#fff;">
            <code style="font-size:11px;"><?= h($stu['student_code']) ?></code>
          </td>
          <td style="position:sticky;left:140px;background:#fff;font-weight:500;">
            <?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?>
          </td>
          <?php foreach ($subjects as $s):
            $g = $sgrades[$s['id']] ?? null;
            $grade = $g['grade'] ?? null;
            $clr = $grade ? gradeToColor($grade) : '#94a3b8';
          ?>
          <td style="text-align:center;">
            <?php if ($grade): ?>
            <span style="font-weight:700;color:<?= $clr ?>;font-size:15px;"><?= $grade ?></span>
            <?php if ($g['grade_status'] === 'fail'): ?>
            <span style="font-size:10px;color:#ef4444;">✗</span>
            <?php endif; ?>
            <?php else: ?>
            <span style="color:#e2e8f0;">—</span>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
          <td style="text-align:center;background:#f0f9ff;">
            <?php if ($stu['gpa'] !== null): ?>
            <span style="font-weight:700;font-size:16px;color:<?= gradeToColor(scoreToGrade((float)$stu['gpa']*25)) ?>;">
              <?= number_format($stu['gpa'],2) ?>
            </span>
            <?php else: ?><span style="color:#e2e8f0;">—</span><?php endif; ?>
          </td>
          <td style="text-align:center;">
            <span class="badge badge-green"><?= $stu['pass_count'] ?? '—' ?></span>
          </td>
          <td style="text-align:center;">
            <?php if (($stu['fail_count'] ?? 0) > 0): ?>
            <span class="badge badge-red"><?= $stu['fail_count'] ?></span>
            <?php else: ?><span style="color:#e2e8f0;">0</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <!-- Summary row -->
        <tr style="background:#f8fafc;font-weight:600;">
          <td colspan="3" style="text-align:right;position:sticky;left:0;background:#f8fafc;padding-right:16px;">เฉลี่ยชั้นเรียน</td>
          <?php foreach ($subjects as $s):
            $subGrades = array_filter(array_map(fn($r) => $r['grades'][$s['id']]['total_score'] ?? null, $reportData));
            $subAvg = !empty($subGrades) ? array_sum($subGrades)/count($subGrades) : null;
            $subGrade = $subAvg !== null ? scoreToGrade($subAvg) : null;
          ?>
          <td style="text-align:center;">
            <?php if ($subAvg !== null): ?>
            <div style="font-size:12px;color:<?= gradeToColor($subGrade) ?>;"><?= number_format($subAvg,1) ?></div>
            <?php else: ?><span style="color:#e2e8f0;">—</span><?php endif; ?>
          </td>
          <?php endforeach; ?>
          <td style="text-align:center;background:#e0f2fe;font-size:16px;color:#0ea5e9;"><?= number_format($avgGpa,2) ?></td>
          <td></td><td></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($filterClass && $filterTerm): ?>
<div class="card" style="text-align:center;padding:48px;">
  <div style="font-size:40px;color:#e2e8f0;margin-bottom:12px;"><i class="fas fa-database"></i></div>
  <div style="font-weight:600;">ยังไม่มีข้อมูลเกรด</div>
  <p class="text-muted">ไปบันทึกคะแนนที่เมนู <a href="<?= APP_URL ?>/grades/index.php" style="color:#3b82f6;">บันทึกคะแนน/เกรด</a> ก่อน</p>
</div>
<?php else: ?>
<div class="card" style="text-align:center;padding:48px;">
  <div style="font-size:48px;color:#e2e8f0;margin-bottom:16px;"><i class="fas fa-chart-bar"></i></div>
  <div style="font-weight:600;font-size:16px;margin-bottom:8px;">กรุณาเลือกห้องเรียนและภาคเรียน</div>
  <p class="text-muted">เพื่อดูรายงานผลการเรียน</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

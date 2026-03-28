<?php
// ================================================================
//  บันทึกคะแนน / เกรด (Grades)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$userId   = currentUserId();
$action   = $_POST['action'] ?? '';
$msg      = '';

// ─── Save grades batch ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save_grades') {
        $classId   = (int)($_POST['class_assignment_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $termId    = (int)($_POST['term_id'] ?? 0);
        $yearId    = (int)($_POST['academic_year_id'] ?? 0);
        $scores    = $_POST['midterm'] ?? [];
        $finals    = $_POST['final'] ?? [];
        $remarks   = $_POST['remark'] ?? [];
        $saved = 0;
        foreach ($scores as $stuId => $midterm) {
            $stuId  = (int)$stuId;
            $mid    = $midterm === '' ? null : (float)$midterm;
            $fin    = isset($finals[$stuId]) && $finals[$stuId] !== '' ? (float)$finals[$stuId] : null;
            $total  = ($mid !== null && $fin !== null) ? ($mid + $fin) : null;
            $grade  = $total !== null ? scoreToGrade($total) : null;
            $status = $grade !== null ? gradePassFail($grade) : 'pending';
            $remark = trim($remarks[$stuId] ?? '');
            // Upsert
            $db->prepare("
                INSERT INTO grades (school_id,student_id,subject_id,class_assignment_id,term_id,academic_year_id,
                    midterm_score,final_score,total_score,grade,grade_status,remark,graded_by,graded_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
                ON DUPLICATE KEY UPDATE
                    midterm_score=VALUES(midterm_score), final_score=VALUES(final_score),
                    total_score=VALUES(total_score), grade=VALUES(grade), grade_status=VALUES(grade_status),
                    remark=VALUES(remark), graded_by=VALUES(graded_by), graded_at=NOW(), updated_at=NOW()
            ")->execute([$schoolId,$stuId,$subjectId,$classId,$termId,$yearId,$mid,$fin,$total,$grade,$status,$remark,$userId]);
            $saved++;
        }
        // Recalculate GPA
        $stuIds = array_keys($scores);
        foreach ($stuIds as $sId) {
            $sId = (int)$sId;
            $gpaq = $db->prepare("
                SELECT SUM(sub.credits) as tc, SUM(sub.credits * CAST(g.grade AS DECIMAL(4,2))) as tgp,
                       SUM(CASE WHEN g.grade_status='pass' THEN 1 ELSE 0 END) as pass_c,
                       SUM(CASE WHEN g.grade_status='fail' THEN 1 ELSE 0 END) as fail_c
                FROM grades g JOIN subjects sub ON sub.id=g.subject_id
                WHERE g.student_id=? AND g.class_assignment_id=? AND g.term_id=? AND g.academic_year_id=? AND g.grade IS NOT NULL
            ");
            $gpaq->execute([$sId,$classId,$termId,$yearId]);
            $gpa = $gpaq->fetch();
            if ($gpa && $gpa['tc'] > 0) {
                $gpaVal = round($gpa['tgp'] / $gpa['tc'], 2);
                $db->prepare("
                    INSERT INTO gpa_summary(student_id,class_assignment_id,academic_year_id,term_id,total_credits,total_grade_points,gpa,pass_count,fail_count)
                    VALUES(?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE total_credits=VALUES(total_credits),total_grade_points=VALUES(total_grade_points),
                    gpa=VALUES(gpa),pass_count=VALUES(pass_count),fail_count=VALUES(fail_count),calculated_at=NOW()
                ")->execute([$sId,$classId,$yearId,$termId,$gpa['tc'],$gpa['tgp'],$gpaVal,$gpa['pass_c'],$gpa['fail_c']]);
            }
        }
        activityLog('update','grades','บันทึกคะแนน '.$saved.' คน');
        setFlash('success',"บันทึกคะแนนเรียบร้อย $saved รายการ");
        header("Location: index.php?class_id=$classId&subject_id=$subjectId&term_id=$termId&year_id=$yearId"); exit;
    }
}

// ─── Filters ─────────────────────────────────────────────────────
$curYear   = getCurrentYear($db, $schoolId);
$filterYear= (int)($_GET['year_id']    ?? $curYear['id'] ?? 0);
$filterClass  = (int)($_GET['class_id']   ?? 0);
$filterSubject= (int)($_GET['subject_id'] ?? 0);
$filterTerm   = (int)($_GET['term_id']    ?? 0);

// Lookup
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

// Subjects for selected class
$allSubjects = [];
if ($filterClass) {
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
        $allSubjects = $s->fetchAll();
    }
}

// Students + existing grades
$students = [];
$existGrades = [];
if ($filterClass && $filterSubject && $filterTerm && $filterYear) {
    $s = $db->prepare("
        SELECT s.*, sc.student_number
        FROM students s
        JOIN student_classes sc ON sc.student_id=s.id
        WHERE sc.class_assignment_id=? AND s.status='active'
        ORDER BY sc.student_number, s.first_name
    ");
    $s->execute([$filterClass]);
    $students = $s->fetchAll();

    $g = $db->prepare("
        SELECT * FROM grades WHERE school_id=? AND class_assignment_id=? AND subject_id=? AND term_id=? AND academic_year_id=?
    ");
    $g->execute([$schoolId,$filterClass,$filterSubject,$filterTerm,$filterYear]);
    foreach ($g->fetchAll() as $gr) {
        $existGrades[$gr['student_id']] = $gr;
    }
}

// Selected names for display
$selectedClass   = null;
$selectedSubject = null;
$selectedTerm    = null;
if ($filterClass) {
    foreach ($allClasses as $c) { if ($c['id'] == $filterClass) { $selectedClass = $c; break; } }
}
if ($filterSubject) {
    foreach ($allSubjects as $s) { if ($s['id'] == $filterSubject) { $selectedSubject = $s; break; } }
}
if ($filterTerm) {
    foreach ($allTerms as $t) { if ($t['id'] == $filterTerm) { $selectedTerm = $t; break; } }
}

$pageTitle     = 'บันทึกคะแนน / เกรด';
$currentModule = 'grades';
$breadcrumb    = ['บันทึกคะแนน' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-star"></i></div>
    <div>
      <h1>บันทึกคะแนน / เกรด</h1>
      <p>เลือกห้องเรียน วิชา และภาคเรียน เพื่อบันทึกคะแนน</p>
    </div>
  </div>
  <?php if (!empty($students)): ?>
  <div class="page-header-right">
    <span class="badge badge-blue" style="font-size:13px;padding:8px 14px;">
      <i class="fas fa-users"></i> <?= count($students) ?> คน
    </span>
  </div>
  <?php endif; ?>
</div>

<!-- Selector Panel -->
<div class="card mb-20">
  <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-filter"></i> เลือกห้องเรียน / วิชา</div>
  <form method="GET" id="selectorForm">
    <div class="form-grid form-grid-4">
      <div class="form-group">
        <label>ปีการศึกษา</label>
        <select name="year_id" class="form-control" onchange="this.form.submit()">
          <?php foreach ($allYears as $y): ?>
          <option value="<?= $y['id'] ?>" <?= $filterYear==$y['id'] ? 'selected' : '' ?>>
            <?= $y['year'] ?> พ.ศ.<?= $y['is_current'] ? ' ★' : '' ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ห้องเรียน</label>
        <select name="class_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกห้องเรียน</option>
          <?php foreach ($allClasses as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filterClass==$c['id'] ? 'selected' : '' ?>>
            <?= h($c['level_name']) ?>/<?= $c['section'] ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>รายวิชา</label>
        <select name="subject_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกวิชา</option>
          <?php foreach ($allSubjects as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $filterSubject==$s['id'] ? 'selected' : '' ?>>
            <?= h($s['subject_code']) ?> <?= h($s['subject_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ภาคเรียน</label>
        <select name="term_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกภาคเรียน</option>
          <?php foreach ($allTerms as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $filterTerm==$t['id'] ? 'selected' : '' ?>>
            <?= h($t['term_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </form>
</div>

<?php if ($filterClass && $filterSubject && $filterTerm && $filterYear): ?>

<!-- Grade Entry Table -->
<form method="POST" id="gradeForm">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save_grades">
  <input type="hidden" name="class_assignment_id" value="<?= $filterClass ?>">
  <input type="hidden" name="subject_id" value="<?= $filterSubject ?>">
  <input type="hidden" name="term_id" value="<?= $filterTerm ?>">
  <input type="hidden" name="academic_year_id" value="<?= $filterYear ?>">

  <div class="table-wrap">
    <div class="table-toolbar">
      <div>
        <div class="card-title">
          <i class="fas fa-star" style="color:#f59e0b;"></i>
          บันทึกคะแนน: <?= h($selectedClass ? $selectedClass['level_name'].'/'.$selectedClass['section'] : '') ?>
          — <?= h($selectedSubject ? $selectedSubject['subject_code'].' '.$selectedSubject['subject_name'] : '') ?>
          — <?= h($selectedTerm ? $selectedTerm['term_name'] : '') ?>
        </div>
        <?php if ($selectedSubject): ?>
        <div class="text-muted fs-12" style="margin-top:4px;">
          หน่วยกิต: <?= $selectedSubject['credits'] ?> | ภาคเรียนละ 100 คะแนน (กลางภาค + ปลายภาค)
        </div>
        <?php endif; ?>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn btn-sm btn-secondary" onclick="autoFill()">
          <i class="fas fa-magic"></i> กรอกอัตโนมัติ
        </button>
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="fas fa-save"></i> บันทึกคะแนน
        </button>
      </div>
    </div>

    <!-- Grade Summary Stats -->
    <?php if (!empty($existGrades)): ?>
    <div style="padding:12px 20px;background:#f8fafc;border-bottom:1px solid #e2e8f0;display:flex;gap:16px;flex-wrap:wrap;">
      <?php
        $gradeCount = array_count_values(array_column($existGrades,'grade'));
        $avgScore   = array_sum(array_column($existGrades,'total_score')) / count($existGrades);
        $passCount  = count(array_filter($existGrades, fn($g) => $g['grade_status'] === 'pass'));
      ?>
      <span class="text-muted fs-12"><strong>คะแนนเฉลี่ย:</strong> <?= number_format($avgScore,2) ?></span>
      <span class="text-muted fs-12"><strong>ผ่าน:</strong> <?= $passCount ?> คน</span>
      <span class="text-muted fs-12"><strong>ไม่ผ่าน:</strong> <?= count($existGrades)-$passCount ?> คน</span>
      <?php foreach (['4','3.5','3','2.5','2','1.5','1','0'] as $g): if(isset($gradeCount[$g])): ?>
      <span class="badge" style="background:<?= gradeToColor($g) ?>22;color:<?= gradeToColor($g) ?>;">
        เกรด <?= $g ?>: <?= $gradeCount[$g] ?>
      </span>
      <?php endif; endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:50px;">#</th>
            <th>รหัส</th>
            <th>ชื่อ-นามสกุล</th>
            <th style="width:120px;">กลางภาค<br><span class="text-muted" style="font-size:10px;">(50 คะแนน)</span></th>
            <th style="width:120px;">ปลายภาค<br><span class="text-muted" style="font-size:10px;">(50 คะแนน)</span></th>
            <th style="width:100px;">รวม</th>
            <th style="width:80px;">เกรด</th>
            <th>หมายเหตุ</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
          <tr><td colspan="8" class="table-empty"><i class="fas fa-users"></i><div>ไม่มีนักเรียนในห้องนี้</div></td></tr>
          <?php else: ?>
          <?php foreach ($students as $i => $stu):
            $eg = $existGrades[$stu['id']] ?? null;
            $mid = $eg['midterm_score'] ?? '';
            $fin = $eg['final_score']   ?? '';
            $tot = $eg['total_score']   ?? '';
            $grd = $eg['grade']         ?? '';
            $rem = $eg['remark']        ?? '';
          ?>
          <tr id="row<?= $stu['id'] ?>">
            <td class="col-num text-muted"><?= $stu['student_number'] ?? ($i+1) ?></td>
            <td><code style="font-size:12px;background:#f1f5f9;padding:1px 7px;border-radius:5px;"><?= h($stu['student_code']) ?></code></td>
            <td>
              <div style="font-weight:500;"><?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?></div>
            </td>
            <td>
              <input type="number" name="midterm[<?= $stu['id'] ?>]"
                     class="form-control score-input" id="mid_<?= $stu['id'] ?>"
                     value="<?= h($mid) ?>" min="0" max="50" step="0.5"
                     placeholder="0-50"
                     onchange="calcTotal(<?= $stu['id'] ?>)"
                     style="text-align:center;">
            </td>
            <td>
              <input type="number" name="final[<?= $stu['id'] ?>]"
                     class="form-control score-input" id="fin_<?= $stu['id'] ?>"
                     value="<?= h($fin) ?>" min="0" max="50" step="0.5"
                     placeholder="0-50"
                     onchange="calcTotal(<?= $stu['id'] ?>)"
                     style="text-align:center;">
            </td>
            <td>
              <div id="tot_<?= $stu['id'] ?>" style="font-size:18px;font-weight:700;text-align:center;color:<?= $tot!=='' ? gradeToColor(scoreToGrade((float)$tot)) : '#94a3b8' ?>">
                <?= $tot !== '' ? number_format((float)$tot,1) : '-' ?>
              </div>
            </td>
            <td>
              <div id="grd_<?= $stu['id'] ?>"
                   style="text-align:center;font-size:20px;font-weight:700;
                          color:<?= $grd ? gradeToColor($grd) : '#94a3b8' ?>;">
                <?= $grd ?: '-' ?>
              </div>
            </td>
            <td>
              <input type="text" name="remark[<?= $stu['id'] ?>]"
                     class="form-control" value="<?= h($rem) ?>"
                     placeholder="หมายเหตุ..." style="font-size:12px;">
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (!empty($students)): ?>
    <div style="padding:16px 20px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;">
      <button type="button" class="btn btn-secondary" onclick="resetForm()">
        <i class="fas fa-undo"></i> ล้างค่า
      </button>
      <button type="submit" class="btn btn-primary btn-lg">
        <i class="fas fa-save"></i> บันทึกคะแนนทั้งหมด
      </button>
    </div>
    <?php endif; ?>
  </div>
</form>

<?php elseif ($filterClass && !$filterSubject): ?>
<div class="card" style="text-align:center;padding:40px;">
  <div style="font-size:40px;color:#e2e8f0;margin-bottom:12px;"><i class="fas fa-book"></i></div>
  <div style="font-weight:600;font-size:16px;margin-bottom:8px;">เลือกรายวิชา</div>
  <p class="text-muted">กรุณาเลือกวิชาที่ต้องการบันทึกคะแนน</p>
  <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:20px;">
    <?php foreach ($allSubjects as $s): ?>
    <a href="?year_id=<?=$filterYear?>&class_id=<?=$filterClass?>&subject_id=<?=$s['id']?>&term_id=<?=$filterTerm?>"
       class="card" style="min-width:140px;padding:16px;text-align:center;cursor:pointer;">
      <code style="font-size:12px;background:#f1f5f9;padding:3px 8px;border-radius:6px;"><?= h($s['subject_code']) ?></code>
      <div style="font-weight:500;margin-top:8px;font-size:13px;"><?= h($s['subject_name']) ?></div>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php else: ?>
<div class="card" style="text-align:center;padding:48px;">
  <div style="font-size:48px;color:#e2e8f0;margin-bottom:16px;"><i class="fas fa-star"></i></div>
  <div style="font-weight:600;font-size:16px;margin-bottom:8px;">กรุณาเลือกห้องเรียน วิชา และภาคเรียน</div>
  <p class="text-muted">เพื่อเริ่มบันทึกคะแนนนักเรียน</p>
</div>
<?php endif; ?>

<script>
const gradeMap = {
  80:'4',75:'3.5',70:'3',65:'2.5',60:'2',55:'1.5',50:'1',0:'0'
};
const gradeColors = {
  '4':'#10b981','3.5':'#3b82f6','3':'#6366f1','2.5':'#8b5cf6',
  '2':'#f59e0b','1.5':'#f97316','1':'#ef4444','0':'#94a3b8'
};
function scoreToGrade(score) {
  if (score >= 80) return '4'; if (score >= 75) return '3.5';
  if (score >= 70) return '3'; if (score >= 65) return '2.5';
  if (score >= 60) return '2'; if (score >= 55) return '1.5';
  if (score >= 50) return '1'; return '0';
}
function calcTotal(id) {
  const mid = parseFloat(document.getElementById('mid_'+id).value) || 0;
  const fin = parseFloat(document.getElementById('fin_'+id).value) || 0;
  const tot = mid + fin;
  const grade = scoreToGrade(tot);
  const totEl = document.getElementById('tot_'+id);
  const grdEl = document.getElementById('grd_'+id);
  totEl.textContent = tot.toFixed(1);
  totEl.style.color = gradeColors[grade];
  grdEl.textContent = grade;
  grdEl.style.color = gradeColors[grade];
}
function autoFill() {
  if (!confirm('กรอกคะแนน 0 ให้กับช่องที่ว่างทั้งหมด?')) return;
  document.querySelectorAll('.score-input').forEach(inp => {
    if (inp.value === '') { inp.value = '0'; }
  });
  document.querySelectorAll('[id^="mid_"]').forEach(el => {
    const id = el.id.replace('mid_','');
    calcTotal(id);
  });
}
function resetForm() {
  if (!confirm('ยืนยันการล้างค่าทั้งหมด?')) return;
  document.querySelectorAll('.score-input').forEach(inp => inp.value = '');
  document.querySelectorAll('[id^="tot_"]').forEach(el => { el.textContent = '-'; el.style.color = '#94a3b8'; });
  document.querySelectorAll('[id^="grd_"]').forEach(el => { el.textContent = '-'; el.style.color = '#94a3b8'; });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

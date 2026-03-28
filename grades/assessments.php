<?php
// ================================================================
//  ประเมินคุณลักษณะ / การอ่าน-คิด / กิจกรรม (Assessments)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$userId   = currentUserId();
$action   = $_POST['action'] ?? '';

// ─── Save Assessments ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save_assessments') {
        $classId = (int)($_POST['class_assignment_id'] ?? 0);
        $termId  = (int)($_POST['term_id']             ?? 0);
        $yearId  = (int)($_POST['academic_year_id']    ?? 0);
        $saved   = 0;

        $stuIds = $_POST['student_id'] ?? [];
        foreach ($stuIds as $stuId) {
            $stuId   = (int)$stuId;
            $conduct = trim($_POST['desirable_characteristics'][$stuId] ?? '');
            $reading = trim($_POST['reading_analytical'][$stuId]        ?? '');
            $activity= trim($_POST['student_activities'][$stuId]         ?? '');
            $remark  = trim($_POST['remark'][$stuId]                     ?? '');

            $db->prepare("
                INSERT INTO assessments
                    (school_id,student_id,class_assignment_id,academic_year_id,term_id,
                     desirable_characteristics,reading_analytical,student_activities,remark,assessed_by)
                VALUES (?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    desirable_characteristics=VALUES(desirable_characteristics),
                    reading_analytical=VALUES(reading_analytical),
                    student_activities=VALUES(student_activities),
                    remark=VALUES(remark),
                    assessed_by=VALUES(assessed_by),
                    updated_at=NOW()
            ")->execute([$schoolId,$stuId,$classId,$yearId,$termId,$conduct,$reading,$activity,$remark,$userId]);
            $saved++;
        }

        activityLog('update','grades','บันทึกประเมินคุณลักษณะ '.$saved.' คน');
        setFlash('success',"บันทึกผลการประเมิน $saved รายการเรียบร้อย");
        header("Location: assessments.php?class_id=$classId&term_id=$termId&year_id=$yearId"); exit;
    }
}

// ─── Filters ─────────────────────────────────────────────────────
$curYear      = getCurrentYear($db, $schoolId);
$filterYear   = (int)($_GET['year_id']  ?? $curYear['id'] ?? 0);
$filterClass  = (int)($_GET['class_id'] ?? 0);
$filterTerm   = (int)($_GET['term_id']  ?? 0);

// Lookups
$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears = $allYears->fetchAll();

$allClasses = $db->prepare("
    SELECT ca.*, cl.level_short, cl.level_name
    FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id
    WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order, ca.section
");
$allClasses->execute([$schoolId,$filterYear]); $allClasses = $allClasses->fetchAll();

$allTerms = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");
$allTerms->execute([$schoolId]); $allTerms = $allTerms->fetchAll();

// Students + existing assessments
$students     = [];
$existAssess  = [];
if ($filterClass && $filterTerm && $filterYear) {
    $s = $db->prepare("
        SELECT s.*, sc.student_number
        FROM students s
        JOIN student_classes sc ON sc.student_id=s.id AND sc.class_assignment_id=?
        WHERE s.status='active'
        ORDER BY sc.student_number, s.first_name
    ");
    $s->execute([$filterClass]); $students = $s->fetchAll();

    $a = $db->prepare("
        SELECT * FROM assessments
        WHERE school_id=? AND class_assignment_id=? AND term_id=? AND academic_year_id=?
    ");
    $a->execute([$schoolId,$filterClass,$filterTerm,$filterYear]);
    foreach ($a->fetchAll() as $row) {
        $existAssess[$row['student_id']] = $row;
    }
}

// Selected display names
$selectedClass = null; foreach ($allClasses as $c) { if ($c['id']==$filterClass) { $selectedClass=$c; break; } }
$selectedTerm  = null; foreach ($allTerms  as $t) { if ($t['id']==$filterTerm)  { $selectedTerm=$t;  break; } }

// Assessment levels — ENUM values are Thai text
$conductLevels  = ['ดีเยี่ยม'=>'ดีเยี่ยม','ดี'=>'ดี','ผ่าน'=>'ผ่าน','ไม่ผ่าน'=>'ไม่ผ่าน'];
$readingLevels  = ['ดีเยี่ยม'=>'ดีเยี่ยม','ดี'=>'ดี','ผ่าน'=>'ผ่าน','ไม่ผ่าน'=>'ไม่ผ่าน'];
$activityLevels = ['ดีเยี่ยม'=>'ดีเยี่ยม','ดี'=>'ดี','ผ่าน'=>'ผ่าน','ไม่ผ่าน'=>'ไม่ผ่าน'];

$pageTitle     = 'ประเมินคุณลักษณะ';
$currentModule = 'assessments';
$breadcrumb    = ['บันทึกคะแนน' => null, 'ประเมินคุณลักษณะ' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-clipboard-check"></i></div>
    <div>
      <h1>ประเมินคุณลักษณะอันพึงประสงค์</h1>
      <p>คุณลักษณะฯ | การอ่าน-คิดวิเคราะห์ | กิจกรรมพัฒนาผู้เรียน</p>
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

<!-- Selector -->
<div class="card mb-20">
  <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-filter"></i> เลือกห้องเรียน / ภาคเรียน</div>
  <form method="GET" id="selectorForm">
    <div class="form-grid form-grid-3">
      <div class="form-group">
        <label>ปีการศึกษา</label>
        <select name="year_id" class="form-control" onchange="this.form.submit()">
          <?php foreach ($allYears as $y): ?>
          <option value="<?= $y['id'] ?>" <?= $filterYear==$y['id']?'selected':'' ?>>
            <?= $y['year'] ?> พ.ศ.<?= $y['is_current']?' ★':'' ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ห้องเรียน</label>
        <select name="class_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกห้องเรียน</option>
          <?php foreach ($allClasses as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filterClass==$c['id']?'selected':'' ?>>
            <?= h($c['level_name']) ?>/<?= $c['section'] ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>ภาคเรียน</label>
        <select name="term_id" class="form-control" onchange="this.form.submit()">
          <option value="">เลือกภาคเรียน</option>
          <?php foreach ($allTerms as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $filterTerm==$t['id']?'selected':'' ?>>
            <?= h($t['term_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </form>
</div>

<!-- Guide cards -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-heart"></i></div>
    <div class="stat-number" style="font-size:16px;">คุณลักษณะ</div>
    <div class="stat-label">0=ไม่ผ่าน | 1=ผ่าน | 2=ดี | 3=ดีเยี่ยม</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
    <div class="stat-number" style="font-size:16px;">อ่าน-คิดวิเคราะห์</div>
    <div class="stat-label">0=ไม่ผ่าน | 1=ผ่าน | 2=ดี | 3=ดีเยี่ยม</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon"><i class="fas fa-users"></i></div>
    <div class="stat-number" style="font-size:16px;">กิจกรรมพัฒนาผู้เรียน</div>
    <div class="stat-label">ผ่าน / ไม่ผ่าน</div>
  </div>
</div>

<?php if ($filterClass && $filterTerm && $filterYear): ?>

<form method="POST" id="assessForm">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save_assessments">
  <input type="hidden" name="class_assignment_id" value="<?= $filterClass ?>">
  <input type="hidden" name="term_id" value="<?= $filterTerm ?>">
  <input type="hidden" name="academic_year_id" value="<?= $filterYear ?>">

  <div class="table-wrap">
    <div class="table-toolbar">
      <div class="card-title">
        <i class="fas fa-clipboard-check" style="color:#8b5cf6;"></i>
        ประเมินผล: <?= h($selectedClass ? $selectedClass['level_name'].'/'.$selectedClass['section'] : '') ?>
        — <?= h($selectedTerm ? $selectedTerm['term_name'] : '') ?>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn btn-sm btn-secondary" onclick="fillAll('conduct','2')">
          <i class="fas fa-magic"></i> คุณลักษณะ "ดี" ทั้งหมด
        </button>
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="fas fa-save"></i> บันทึกการประเมิน
        </button>
      </div>
    </div>

    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th class="col-num">#</th>
            <th style="min-width:180px;">ชื่อ-นามสกุล</th>
            <th style="min-width:150px;">คุณลักษณะอันพึงประสงค์</th>
            <th style="min-width:150px;">การอ่าน-คิดวิเคราะห์</th>
            <th style="min-width:120px;">กิจกรรมพัฒนาผู้เรียน</th>
            <th style="min-width:160px;">หมายเหตุ</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
          <tr><td colspan="6" class="table-empty"><i class="fas fa-users"></i><div>ไม่มีนักเรียนในห้องนี้</div></td></tr>
          <?php else: ?>
          <?php foreach ($students as $i => $stu):
            $ea = $existAssess[$stu['id']] ?? null;
          ?>
          <tr id="sturow_<?= $stu['id'] ?>">
            <td class="col-num text-muted"><?= $stu['student_number'] ?? ($i+1) ?></td>
            <td>
              <input type="hidden" name="student_id[]" value="<?= $stu['id'] ?>">
              <div style="font-weight:500;font-size:13px;"><?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?></div>
              <div style="font-size:11px;color:#94a3b8;"><?= h($stu['student_code']) ?></div>
            </td>
            <td>
              <select name="desirable_characteristics[<?= $stu['id'] ?>]"
                      class="form-control conduct-select"
                      style="font-size:13px;"
                      onchange="updateBadge(this, 'conduct_badge_<?= $stu['id'] ?>')">
                <option value="">ไม่ระบุ</option>
                <?php foreach ($conductLevels as $v => $label): ?>
                <option value="<?= $v ?>"
                  <?= (string)($ea['desirable_characteristics'] ?? '') === (string)$v ? 'selected' : '' ?>>
                  <?= $label ?>
                </option>
                <?php endforeach; ?>
              </select>
              <span id="conduct_badge_<?= $stu['id'] ?>" style="display:none;"></span>
            </td>
            <td>
              <select name="reading_analytical[<?= $stu['id'] ?>]"
                      class="form-control reading-select"
                      style="font-size:13px;"
                      onchange="updateBadge(this, 'reading_badge_<?= $stu['id'] ?>')">
                <option value="">ไม่ระบุ</option>
                <?php foreach ($readingLevels as $v => $label): ?>
                <option value="<?= $v ?>"
                  <?= (string)($ea['reading_analytical'] ?? '') === (string)$v ? 'selected' : '' ?>>
                  <?= $label ?>
                </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <select name="student_activities[<?= $stu['id'] ?>]"
                      class="form-control activity-select"
                      style="font-size:13px;">
                <option value="">ไม่ระบุ</option>
                <?php foreach ($activityLevels as $v => $label): ?>
                <option value="<?= $v ?>"
                  <?= ($ea['student_activities'] ?? '') === $v ? 'selected' : '' ?>>
                  <?= $label ?>
                </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <input type="text" name="remark[<?= $stu['id'] ?>]"
                     class="form-control" style="font-size:12px;"
                     value="<?= h($ea['remark'] ?? '') ?>"
                     placeholder="หมายเหตุ...">
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (!empty($students)): ?>
    <div style="padding:16px 20px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;">
      <button type="button" class="btn btn-secondary" onclick="resetAssess()">
        <i class="fas fa-undo"></i> ล้างทั้งหมด
      </button>
      <button type="submit" class="btn btn-primary btn-lg">
        <i class="fas fa-save"></i> บันทึกผลการประเมิน
      </button>
    </div>
    <?php endif; ?>
  </div>
</form>

<!-- Summary stats if data exists -->
<?php if (!empty($existAssess)): ?>
<div class="card" style="margin-top:20px;">
  <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-chart-pie"></i> สรุปผลการประเมิน</div>
  <div style="display:flex;gap:20px;flex-wrap:wrap;">
    <?php
      $conductStats  = array_count_values(array_filter(array_column($existAssess,'desirable_characteristics'), fn($v)=>$v!==''));
      $readingStats  = array_count_values(array_filter(array_column($existAssess,'reading_analytical'), fn($v)=>$v!==''));
      $activityStats = array_count_values(array_filter(array_column($existAssess,'student_activities'), fn($v)=>$v!==''));
      $conductColors = ['ดีเยี่ยม'=>'#10b981','ดี'=>'#3b82f6','ผ่าน'=>'#f59e0b','ไม่ผ่าน'=>'#ef4444'];
    ?>
    <div>
      <div style="font-weight:600;margin-bottom:8px;font-size:13px;color:#374151;">คุณลักษณะอันพึงประสงค์</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach ($conductLevels as $v => $lbl): if (isset($conductStats[$v])): ?>
        <span style="background:<?= $conductColors[$v] ?>22;color:<?= $conductColors[$v] ?>;padding:4px 10px;border-radius:20px;font-size:13px;font-weight:600;">
          <?= $lbl ?>: <?= $conductStats[$v] ?>
        </span>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <div style="border-left:1px solid #e2e8f0;padding-left:20px;">
      <div style="font-weight:600;margin-bottom:8px;font-size:13px;color:#374151;">การอ่าน-คิดวิเคราะห์</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach ($readingLevels as $v => $lbl): if (isset($readingStats[$v])): ?>
        <span style="background:<?= $conductColors[$v] ?>22;color:<?= $conductColors[$v] ?>;padding:4px 10px;border-radius:20px;font-size:13px;font-weight:600;">
          <?= $lbl ?>: <?= $readingStats[$v] ?>
        </span>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <div style="border-left:1px solid #e2e8f0;padding-left:20px;">
      <div style="font-weight:600;margin-bottom:8px;font-size:13px;color:#374151;">กิจกรรมพัฒนาผู้เรียน</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach ($activityStats as $v => $cnt): ?>
        <span style="background:<?= $v==='ผ่าน'?'#10b98122':'#ef444422' ?>;color:<?= $v==='ผ่าน'?'#10b981':'#ef4444' ?>;padding:4px 10px;border-radius:20px;font-size:13px;font-weight:600;">
          <?= h($v) ?>: <?= $cnt ?>
        </span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="card" style="text-align:center;padding:48px;">
  <div style="font-size:48px;color:#e2e8f0;margin-bottom:16px;"><i class="fas fa-clipboard-check"></i></div>
  <div style="font-weight:600;font-size:16px;margin-bottom:8px;">กรุณาเลือกห้องเรียนและภาคเรียน</div>
  <p class="text-muted">เพื่อเริ่มบันทึกผลการประเมินคุณลักษณะ</p>
</div>
<?php endif; ?>

<script>
function fillAll(type, value) {
  const selects = document.querySelectorAll('.' + type + '-select');
  selects.forEach(s => { s.value = value; });
}

function updateBadge(el, badgeId) {
  // Not needed for select, just visual feedback
}

function resetAssess() {
  if (!confirm('ล้างค่าทั้งหมด?')) return;
  document.querySelectorAll('.conduct-select, .reading-select, .activity-select').forEach(s => s.value='');
  document.querySelectorAll('input[name^="remark"]').forEach(i => i.value='');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

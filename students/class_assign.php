<?php
// ================================================================
//  มอบหมายนักเรียนเข้าห้องเรียน (Student Class Assignment)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$stuId    = (int)($_GET['student_id'] ?? 0);
$action   = $_POST['action'] ?? '';

// Student lookup
$stu = null;
if ($stuId) {
    $s = $db->prepare("SELECT * FROM students WHERE id=? AND school_id=?");
    $s->execute([$stuId,$schoolId]); $stu = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'assign') {
        $sId      = (int)($_POST['student_id']        ?? 0);
        $classId  = (int)($_POST['class_assignment_id']?? 0);
        $stuNum   = (int)($_POST['student_number']    ?? 0);
        if (!$sId || !$classId) {
            setFlash('error','ข้อมูลไม่ครบถ้วน');
        } else {
            // Check max
            $maxQ = $db->prepare("SELECT max_students FROM class_assignments WHERE id=? AND school_id=?");
            $maxQ->execute([$classId,$schoolId]); $maxStu = (int)$maxQ->fetchColumn();
            $curQ = $db->prepare("SELECT COUNT(*) FROM student_classes WHERE class_assignment_id=?");
            $curQ->execute([$classId]); $curStu = (int)$curQ->fetchColumn();
            if ($maxStu > 0 && $curStu >= $maxStu) {
                setFlash('error',"ห้องเรียนเต็มแล้ว ($curStu/$maxStu คน)");
            } else {
                // Check dup
                $dupQ = $db->prepare("SELECT COUNT(*) FROM student_classes WHERE student_id=? AND class_assignment_id=?");
                $dupQ->execute([$sId,$classId]);
                if ($dupQ->fetchColumn()) {
                    setFlash('error','นักเรียนคนนี้อยู่ในห้องนี้แล้ว');
                } else {
                    $db->prepare("INSERT INTO student_classes(student_id,class_assignment_id,student_number) VALUES(?,?,?)")
                       ->execute([$sId,$classId,$stuNum?:null]);
                    activityLog('create','students','มอบหมายนักเรียนเข้าห้อง',null,$sId);
                    setFlash('success','มอบหมายนักเรียนเข้าห้องเรียนเรียบร้อย');
                }
            }
        }
        header("Location: class_assign.php?student_id=$sId"); exit;
    } elseif ($action === 'remove') {
        $sId    = (int)($_POST['student_id'] ?? 0);
        $classId= (int)($_POST['class_id']   ?? 0);
        $db->prepare("DELETE FROM student_classes WHERE student_id=? AND class_assignment_id=?")->execute([$sId,$classId]);
        setFlash('success','ถอดนักเรียนออกจากห้องเรียนแล้ว');
        header("Location: class_assign.php?student_id=$sId"); exit;
    } elseif ($action === 'bulk_assign') {
        // Assign multiple students to a class
        $classId = (int)($_POST['class_assignment_id'] ?? 0);
        $stuIds  = $_POST['student_ids'] ?? [];
        $ok = 0;
        foreach ($stuIds as $sid) {
            $sid = (int)$sid;
            $dup = $db->prepare("SELECT COUNT(*) FROM student_classes WHERE student_id=? AND class_assignment_id=?");
            $dup->execute([$sid,$classId]);
            if (!$dup->fetchColumn()) {
                $db->prepare("INSERT INTO student_classes(student_id,class_assignment_id) VALUES(?,?)")->execute([$sid,$classId]);
                $ok++;
            }
        }
        setFlash('success',"มอบหมายนักเรียน $ok คน เรียบร้อย");
        header("Location: class_assign.php"); exit;
    }
}

// Lookups
$curYear = getCurrentYear($db,$schoolId);
$filterYear = (int)($_GET['year_id'] ?? $curYear['id'] ?? 0);

$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears = $allYears->fetchAll();

$allClasses = $db->prepare("
    SELECT ca.*,cl.level_short,cl.level_name,
        (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_assignment_id=ca.id) as cur_count
    FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id
    WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order,ca.section
");
$allClasses->execute([$schoolId,$filterYear]); $allClasses=$allClasses->fetchAll();

// Current assignments for the student
$currentAssign = [];
if ($stu) {
    $ca = $db->prepare("
        SELECT sc.*,cl.level_name,cl.level_short,ca.section,ay.year as academic_year,ay.is_current
        FROM student_classes sc
        JOIN class_assignments ca ON ca.id=sc.class_assignment_id
        JOIN class_levels cl ON cl.id=ca.class_level_id
        JOIN academic_years ay ON ay.id=ca.academic_year_id
        WHERE sc.student_id=? ORDER BY ay.year DESC
    ");
    $ca->execute([$stu['id']]); $currentAssign=$ca->fetchAll();
}

// Unassigned students (for bulk mode)
$unassigned = [];
if (!$stuId) {
    $ua = $db->prepare("
        SELECT s.* FROM students s
        WHERE s.school_id=? AND s.status='active'
          AND NOT EXISTS (SELECT 1 FROM student_classes sc
            JOIN class_assignments ca ON ca.id=sc.class_assignment_id
            WHERE sc.student_id=s.id AND ca.academic_year_id=?)
        ORDER BY s.student_code
    ");
    $ua->execute([$schoolId,$filterYear]); $unassigned=$ua->fetchAll();
}

$pageTitle     = $stu ? 'มอบหมายห้องเรียน — '.$stu['first_name'] : 'มอบหมายนักเรียนเข้าห้องเรียน';
$currentModule = 'students';
$breadcrumb    = ['ข้อมูลนักเรียน'=>'index.php','มอบหมายห้องเรียน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <a href="<?= $stu ? 'detail.php?id='.$stu['id'] : 'index.php' ?>" class="btn btn-secondary btn-sm" style="margin-right:12px;">
      <i class="fas fa-arrow-left"></i>
    </a>
    <div class="page-header-icon"><i class="fas fa-sitemap"></i></div>
    <div>
      <h1><?= $stu ? h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) : 'มอบหมายนักเรียนเข้าห้องเรียน' ?></h1>
      <p><?= $stu ? 'รหัส: '.h($stu['student_code']) : 'จัดนักเรียนที่ยังไม่ได้อยู่ห้องเข้าห้องเรียน' ?></p>
    </div>
  </div>
  <div class="page-header-right">
    <select class="form-control" id="yearSelect" style="width:160px;" onchange="location.href='?year_id='+this.value<?= $stu ? '.'.'&student_id='.$stu['id'] : '' ?>">
      <?php foreach ($allYears as $y): ?>
      <option value="<?= $y['id'] ?>" <?= $filterYear==$y['id'] ? 'selected' : '' ?>>
        ปี <?= $y['year'] ?> พ.ศ.<?= $y['is_current'] ? ' ★' : '' ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<?php if ($stu): ?>
<!-- Single student assignment -->
<div class="grid-2">
  <div>
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-plus"></i> มอบหมายห้องเรียน</div>
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="assign">
        <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
        <div class="form-group" style="margin-bottom:14px;">
          <label class="required">ห้องเรียน</label>
          <select name="class_assignment_id" class="form-control" required>
            <option value="">เลือกห้องเรียน</option>
            <?php foreach ($allClasses as $c): ?>
            <option value="<?= $c['id'] ?>">
              <?= h($c['level_name']) ?>/<?= $c['section'] ?>
              (<?= $c['cur_count'] ?>/<?= $c['max_students'] ?> คน)
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:20px;">
          <label>เลขที่นักเรียนในห้อง</label>
          <input type="number" name="student_number" class="form-control" placeholder="ไม่ระบุ = อัตโนมัติ" min="1">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> มอบหมาย</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-history"></i> ประวัติการอยู่ห้องเรียน</div>
      <?php if (empty($currentAssign)): ?>
      <div style="text-align:center;padding:24px;color:#94a3b8;">ยังไม่ได้มอบหมายห้องเรียน</div>
      <?php else: ?>
      <?php foreach ($currentAssign as $ca): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f1f5f9;">
        <div>
          <span class="badge badge-blue"><?= h($ca['level_name']) ?>/<?= $ca['section'] ?></span>
          <span class="text-muted" style="font-size:13px;margin-left:8px;">ปี <?= $ca['academic_year'] ?></span>
          <?php if ($ca['is_current']): ?><span class="badge badge-green" style="margin-left:6px;">ปัจจุบัน</span><?php endif; ?>
          <?php if ($ca['student_number']): ?><span class="text-muted" style="font-size:12px;margin-left:6px;">เลขที่ <?= $ca['student_number'] ?></span><?php endif; ?>
        </div>
        <form method="POST" style="display:inline;">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
          <input type="hidden" name="class_id" value="<?= $ca['class_assignment_id'] ?>">
          <button type="submit" class="btn-icon btn-icon-delete" title="ถอดออก"
                  onclick="return confirm('ถอดนักเรียนออกจากห้องนี้?')">
            <i class="fas fa-times"></i>
          </button>
        </form>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php else: ?>
<!-- Bulk assignment mode -->
<div class="grid-2">
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;">
        <i class="fas fa-users"></i> นักเรียนที่ยังไม่ได้อยู่ห้อง (<?= count($unassigned) ?> คน)
      </div>
      <?php if (empty($unassigned)): ?>
      <div style="text-align:center;padding:32px;color:#94a3b8;">
        <i class="fas fa-check-circle" style="font-size:40px;color:#10b981;margin-bottom:12px;"></i>
        <div>นักเรียนทุกคนมีห้องเรียนแล้ว</div>
      </div>
      <?php else: ?>
      <form method="POST" id="bulkForm">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="bulk_assign">
        <div style="margin-bottom:14px;">
          <label>มอบหมายไปยังห้อง</label>
          <select name="class_assignment_id" class="form-control" required>
            <option value="">เลือกห้องเรียน</option>
            <?php foreach ($allClasses as $c): ?>
            <option value="<?= $c['id'] ?>"><?= h($c['level_name']) ?>/<?= $c['section'] ?> (<?= $c['cur_count'] ?>/<?= $c['max_students'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:12px;align-items:center;">
          <button type="button" class="btn btn-sm btn-secondary" onclick="selectAll(true)">เลือกทั้งหมด</button>
          <button type="button" class="btn btn-sm btn-secondary" onclick="selectAll(false)">ยกเลิกทั้งหมด</button>
          <span class="text-muted fs-12" id="selectedCount">0 คนที่เลือก</span>
        </div>
        <div style="max-height:400px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;">
          <?php foreach ($unassigned as $us): ?>
          <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;">
            <input type="checkbox" name="student_ids[]" value="<?= $us['id'] ?>" class="stu-chk" onchange="updateCount()">
            <div>
              <div style="font-weight:500;"><?= h($us['title'].' '.$us['first_name'].' '.$us['last_name']) ?></div>
              <div class="text-muted fs-12"><?= h($us['student_code']) ?></div>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:14px;width:100%;">
          <i class="fas fa-save"></i> มอบหมายที่เลือก
        </button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-sitemap"></i> ห้องเรียน (ปี <?= $curYear['year']??'' ?>)</div>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>ห้องเรียน</th><th>นักเรียน</th><th>สูงสุด</th><th>เต็ม?</th></tr></thead>
          <tbody>
            <?php foreach ($allClasses as $c):
              $pct = $c['max_students'] > 0 ? ($c['cur_count']/$c['max_students']*100) : 0;
            ?>
            <tr>
              <td><strong><?= h($c['level_name']) ?>/<?= $c['section'] ?></strong></td>
              <td><strong><?= $c['cur_count'] ?></strong></td>
              <td><?= $c['max_students'] ?></td>
              <td>
                <?php if ($pct >= 100): ?><span class="badge badge-red">เต็ม</span>
                <?php elseif ($pct >= 80): ?><span class="badge badge-yellow"><?= round($pct) ?>%</span>
                <?php else: ?><span class="badge badge-green"><?= round($pct) ?>%</span><?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
function selectAll(v) {
  document.querySelectorAll('.stu-chk').forEach(c=>c.checked=v);
  updateCount();
}
function updateCount() {
  const cnt = document.querySelectorAll('.stu-chk:checked').length;
  document.getElementById('selectedCount').textContent = cnt + ' คนที่เลือก';
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// ================================================================
//  รายละเอียดนักเรียน (Student Detail)
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$stuId    = (int)($_GET['id'] ?? 0);
if (!$stuId) { header('Location: index.php'); exit; }

$s = $db->prepare("SELECT * FROM students WHERE id=? AND school_id=?");
$s->execute([$stuId,$schoolId]);
$stu = $s->fetch();
if (!$stu) { setFlash('error','ไม่พบนักเรียน'); header('Location: index.php'); exit; }

// Class history
$ch = $db->prepare("
    SELECT sc.*, sc.student_number,
           cl.level_name, cl.level_short, ca.section,
           ay.year as academic_year, ay.is_current
    FROM student_classes sc
    JOIN class_assignments ca ON ca.id=sc.class_assignment_id
    JOIN class_levels cl ON cl.id=ca.class_level_id
    JOIN academic_years ay ON ay.id=ca.academic_year_id
    WHERE sc.student_id=? ORDER BY ay.year DESC
");
$ch->execute([$stuId]); $classHistory = $ch->fetchAll();

// Grade history per year
$gh = $db->prepare("
    SELECT g.*, sub.subject_name, sub.subject_code, sub.credits,
           t.term_name, ay.year as academic_year, sg.group_name
    FROM grades g
    JOIN subjects sub ON sub.id=g.subject_id
    JOIN terms t ON t.id=g.term_id
    JOIN academic_years ay ON ay.id=g.academic_year_id
    LEFT JOIN subject_groups sg ON sg.id=sub.subject_group_id
    WHERE g.student_id=? AND g.school_id=?
    ORDER BY ay.year DESC, t.term_order, sg.sort_order, sub.subject_code
");
$gh->execute([$stuId,$schoolId]); $gradeHistory = $gh->fetchAll();

// GPA summary per term
$gpa = $db->prepare("
    SELECT gs.*, ay.year, t.term_name
    FROM gpa_summary gs
    JOIN academic_years ay ON ay.id=gs.academic_year_id
    JOIN terms t ON t.id=gs.term_id
    WHERE gs.student_id=? ORDER BY ay.year DESC, t.term_order
");
$gpa->execute([$stuId]); $gpaSummary = $gpa->fetchAll();

$pageTitle     = 'รายละเอียดนักเรียน';
$currentModule = 'students';
$breadcrumb    = ['ข้อมูลนักเรียน' => 'index.php', 'รายละเอียด' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <a href="index.php" class="btn btn-secondary btn-sm" style="margin-right:12px;">
      <i class="fas fa-arrow-left"></i>
    </a>
    <div class="page-header-icon"><i class="fas fa-user-graduate"></i></div>
    <div>
      <h1><?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?></h1>
      <p>รหัสนักเรียน: <?= h($stu['student_code']) ?></p>
    </div>
  </div>
  <div class="page-header-right">
    <button class="btn btn-outline" onclick="editStudent(<?= $stuId ?>)">
      <i class="fas fa-pen"></i> แก้ไข
    </button>
    <a href="class_assign.php?student_id=<?= $stuId ?>" class="btn btn-outline">
      <i class="fas fa-sitemap"></i> มอบหมายห้องเรียน
    </a>
  </div>
</div>

<div class="grid-2">
  <!-- Left: Profile card -->
  <div>
    <div class="card" style="text-align:center;padding:32px 24px;margin-bottom:16px;">
      <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,<?= $stu['gender']==='male'?'#3b82f6,#60a5fa':'#ec4899,#f9a8d4' ?>);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:32px;margin:0 auto 16px;">
        <?= mb_substr($stu['first_name'],0,1) ?>
      </div>
      <div style="font-size:20px;font-weight:700;"><?= h($stu['title'].' '.$stu['first_name'].' '.$stu['last_name']) ?></div>
      <div style="color:#64748b;margin-top:4px;"><?= h($stu['student_code']) ?></div>
      <div style="margin-top:12px;">
        <?php
          $statusColors=['active'=>'badge-green','graduated'=>'badge-blue','transferred'=>'badge-yellow','dropped'=>'badge-red'];
          $statusLabels=['active'=>'กำลังศึกษา','graduated'=>'จบการศึกษา','transferred'=>'โอนย้าย','dropped'=>'ออกกลางคัน'];
        ?>
        <span class="badge <?= $statusColors[$stu['status']] ?? 'badge-gray' ?>" style="font-size:13px;padding:6px 14px;">
          <?= $statusLabels[$stu['status']] ?? $stu['status'] ?>
        </span>
      </div>
      <?php if (!empty($classHistory)): $cur = $classHistory[0]; ?>
      <div style="margin-top:16px;padding-top:16px;border-top:1px solid #f1f5f9;">
        <div style="font-weight:600;font-size:16px;"><?= h($cur['level_name']) ?>/<?= $cur['section'] ?></div>
        <div class="text-muted" style="font-size:13px;">ปีการศึกษา <?= $cur['academic_year'] ?> พ.ศ.</div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Info card -->
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-id-card"></i> ข้อมูลส่วนตัว</div>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <?php
          $info = [
            ['fas fa-birthday-cake','วันเกิด', thaiDate($stu['date_of_birth']??'',true).' ('.thaiAge($stu['date_of_birth']??'').' ปี)'],
            ['fas fa-venus-mars','เพศ', $stu['gender']==='male'?'ชาย':'หญิง'],
            ['fas fa-id-card-alt','เลขบัตรประชาชน', formatNationalId($stu['national_id']??'') ?: '-'],
            ['fas fa-tint','หมู่เลือด', $stu['blood_type'] ?: '-'],
            ['fas fa-globe','สัญชาติ', $stu['nationality'] ?: 'ไทย'],
            ['fas fa-praying-hands','ศาสนา', $stu['religion'] ?: 'พุทธ'],
            ['fas fa-calendar-plus','วันเข้าเรียน', thaiDate($stu['enrollment_date']??'',true) ?: '-'],
          ];
          foreach ($info as [$ic,$lbl,$val]):
        ?>
        <div style="display:flex;gap:10px;align-items:flex-start;">
          <i class="<?= $ic ?>" style="color:#94a3b8;width:18px;margin-top:2px;"></i>
          <div><div style="font-size:11px;color:#94a3b8;"><?= $lbl ?></div><div style="font-weight:500;"><?= h($val) ?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Address -->
    <?php if ($stu['house_no'] || $stu['province']): ?>
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:12px;"><i class="fas fa-map-marker-alt"></i> ที่อยู่</div>
      <div style="line-height:1.8;color:#374151;">
        <?= h(implode(' ', array_filter([$stu['house_no']?'เลขที่ '.$stu['house_no']:null, $stu['village_no']?'หมู่ '.$stu['village_no']:null, $stu['sub_district']?'ต.'.$stu['sub_district']:null, $stu['district']?'อ.'.$stu['district']:null, $stu['province']?'จ.'.$stu['province']:null, $stu['zipcode']]))) ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Family -->
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-users"></i> ข้อมูลครอบครัว</div>
      <?php
        $family = [
          ['fas fa-male','บิดา', $stu['father_name'], $stu['father_phone'], $stu['father_occupation']],
          ['fas fa-female','มารดา', $stu['mother_name'], $stu['mother_phone'], $stu['mother_occupation']],
          ['fas fa-user-friends','ผู้ปกครอง', $stu['guardian_name'], $stu['guardian_phone'], $stu['guardian_relation']],
        ];
        foreach ($family as [$ic,$role,$name,$phone,$extra]):
          if (empty($name)) continue;
      ?>
      <div style="padding:12px 0;border-bottom:1px solid #f1f5f9;">
        <div style="display:flex;gap:10px;align-items:center;">
          <i class="<?= $ic ?>" style="color:#94a3b8;width:18px;"></i>
          <div>
            <div style="font-size:11px;color:#94a3b8;"><?= $role ?><?= $extra ? ' ('.$extra.')' : '' ?></div>
            <div style="font-weight:600;"><?= h($name) ?></div>
            <?php if ($phone): ?><div class="text-muted" style="font-size:13px;"><i class="fas fa-phone" style="font-size:11px;"></i> <?= h($phone) ?></div><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Right: Grades & History -->
  <div>
    <!-- GPA cards -->
    <?php if (!empty($gpaSummary)): ?>
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
      <?php foreach ($gpaSummary as $g): ?>
      <div class="card" style="flex:1;min-width:140px;text-align:center;padding:16px;">
        <div style="font-size:11px;color:#94a3b8;"><?= h($g['term_name']) ?> ปี <?= $g['year'] ?></div>
        <div style="font-size:28px;font-weight:700;color:<?= gradeToColor(scoreToGrade((float)$g['gpa']*25)) ?>;margin:8px 0;"><?= number_format($g['gpa'],2) ?></div>
        <div style="font-size:11px;color:#64748b;">GPA | ผ่าน <?= $g['pass_count'] ?> ไม่ผ่าน <?= $g['fail_count'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Class history -->
    <div class="card" style="margin-bottom:16px;">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-history"></i> ประวัติการศึกษา</div>
      <?php if (empty($classHistory)): ?>
      <div style="text-align:center;padding:24px;color:#94a3b8;">
        <i class="fas fa-sitemap" style="font-size:32px;margin-bottom:8px;"></i>
        <div>ยังไม่ได้มอบหมายห้องเรียน</div>
        <a href="class_assign.php?student_id=<?= $stuId ?>" class="btn btn-primary btn-sm" style="margin-top:12px;">
          <i class="fas fa-plus"></i> มอบหมายห้องเรียน
        </a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr><th>ปีการศึกษา</th><th>ชั้น/ห้อง</th><th>เลขที่</th><th>ปัจจุบัน</th></tr>
          </thead>
          <tbody>
            <?php foreach ($classHistory as $ch): ?>
            <tr>
              <td><?= $ch['academic_year'] ?> พ.ศ.</td>
              <td><span class="badge badge-blue"><?= h($ch['level_name']) ?>/<?= $ch['section'] ?></span></td>
              <td><?= $ch['student_number'] ?></td>
              <td><?= $ch['is_current'] ? '<span class="badge badge-green">✓</span>' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Grade history -->
    <div class="card">
      <div class="card-title" style="margin-bottom:16px;"><i class="fas fa-star"></i> ผลการเรียน</div>
      <?php if (empty($gradeHistory)): ?>
      <div style="text-align:center;padding:24px;color:#94a3b8;">
        <i class="fas fa-star" style="font-size:32px;margin-bottom:8px;"></i>
        <div>ยังไม่มีผลการเรียน</div>
      </div>
      <?php else:
        // Group by year+term
        $byTerm = [];
        foreach ($gradeHistory as $g) {
          $key = $g['academic_year'].'_'.$g['term_name'];
          $byTerm[$key][] = $g;
        }
      ?>
      <?php foreach ($byTerm as $termKey => $grades): ?>
      <div style="margin-bottom:20px;">
        <div style="font-weight:600;font-size:14px;color:#374151;margin-bottom:10px;padding:8px 12px;background:#f8fafc;border-radius:8px;border-left:3px solid #3b82f6;">
          ปีการศึกษา <?= $grades[0]['academic_year'] ?> พ.ศ. — <?= h($grades[0]['term_name']) ?>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr><th>รหัสวิชา</th><th>วิชา</th><th>กลางภาค</th><th>ปลายภาค</th><th>รวม</th><th>เกรด</th></tr>
            </thead>
            <tbody>
              <?php foreach ($grades as $g):
                $gc = gradeToColor($g['grade'] ?? '0');
              ?>
              <tr>
                <td><code style="font-size:11px;background:#f1f5f9;padding:2px 7px;border-radius:5px;"><?= h($g['subject_code']) ?></code></td>
                <td><?= h($g['subject_name']) ?></td>
                <td style="text-align:center;"><?= $g['midterm_score'] ?? '-' ?></td>
                <td style="text-align:center;"><?= $g['final_score'] ?? '-' ?></td>
                <td style="text-align:center;font-weight:600;"><?= $g['total_score'] ?? '-' ?></td>
                <td style="text-align:center;">
                  <?php if ($g['grade']): ?>
                  <span style="font-weight:700;font-size:18px;color:<?= $gc ?>;"><?= $g['grade'] ?></span>
                  <?php else: ?><span style="color:#e2e8f0;">—</span><?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
async function editStudent(id) {
  const res  = await fetch(`<?= APP_URL ?>/api/student.php?id=${id}`);
  const row  = await res.json();
  if (!row.id) return;
  // Build quick edit form via alert — redirect to index with edit param
  window.location.href = `index.php?edit=${id}`;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

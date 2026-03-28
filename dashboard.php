<?php
// ================================================================
//  Dashboard — ระบบบริหารงานโรงเรียน
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$db        = getDB();
$schoolId  = currentSchoolId();
$curYear   = getCurrentYear($db, $schoolId);
$yearId    = $curYear['id'] ?? 0;
$yearLabel = $curYear ? $curYear['year'] . ' พ.ศ.' : '-';

// ─── Stats ────────────────────────────────────────────────────────
$stats = [];

// Total students (active)
$s = $db->prepare("SELECT COUNT(*) FROM students WHERE school_id = ? AND status = 'active'");
$s->execute([$schoolId]);
$stats['students'] = $s->fetchColumn();

// Total teachers
$s = $db->prepare("SELECT COUNT(*) FROM users WHERE school_id = ? AND role = 'teacher' AND is_active = 1");
$s->execute([$schoolId]);
$stats['teachers'] = $s->fetchColumn();

// Total classes (current year)
$s = $db->prepare("SELECT COUNT(*) FROM class_assignments WHERE school_id = ? AND academic_year_id = ?");
$s->execute([$schoolId, $yearId]);
$stats['classes'] = $s->fetchColumn();

// Total subjects
$s = $db->prepare("SELECT COUNT(*) FROM subjects WHERE school_id = ? AND is_active = 1");
$s->execute([$schoolId]);
$stats['subjects'] = $s->fetchColumn();

// Average GPA
$s = $db->prepare("SELECT ROUND(AVG(gpa),2) FROM gpa_summary gs JOIN student_classes sc ON sc.id=gs.class_assignment_id WHERE gs.academic_year_id = ?");
$s->execute([$yearId]);
$stats['gpa'] = $s->fetchColumn() ?: 0;

// ─── Students per class (current year) ────────────────────────────
$s = $db->prepare("
    SELECT cl.level_short, cl.level_name, COUNT(sc.id) as total
    FROM class_assignments ca
    JOIN class_levels cl ON cl.id = ca.class_level_id
    LEFT JOIN student_classes sc ON sc.class_assignment_id = ca.id
    WHERE ca.school_id = ? AND ca.academic_year_id = ?
    GROUP BY ca.class_level_id, ca.section
    ORDER BY cl.level_order, ca.section
");
$s->execute([$schoolId, $yearId]);
$classStats = $s->fetchAll();

// ─── Grade distribution ────────────────────────────────────────────
$s = $db->prepare("
    SELECT grade, COUNT(*) as cnt
    FROM grades
    WHERE school_id = ? AND academic_year_id = ?
    GROUP BY grade ORDER BY CAST(grade AS DECIMAL) DESC
");
$s->execute([$schoolId, $yearId]);
$gradeDist = $s->fetchAll(PDO::FETCH_KEY_PAIR);

// ─── Recent activity ──────────────────────────────────────────────
$s = $db->prepare("
    SELECT al.*, u.first_name, u.last_name, u.role
    FROM activity_log al
    LEFT JOIN users u ON u.id = al.user_id
    WHERE al.school_id = ?
    ORDER BY al.created_at DESC LIMIT 8
");
$s->execute([$schoolId]);
$activities = $s->fetchAll();

// ─── Upcoming calendar events ─────────────────────────────────────
$s = $db->prepare("
    SELECT * FROM holidays
    WHERE school_id = ? AND holiday_date >= CURDATE()
    ORDER BY holiday_date ASC LIMIT 5
");
$s->execute([$schoolId]);
$events = $s->fetchAll();

// ─── Subject groups summary ───────────────────────────────────────
$s = $db->prepare("
    SELECT sg.group_name, sg.group_code, COUNT(sub.id) as subj_count
    FROM subject_groups sg
    LEFT JOIN subjects sub ON sub.subject_group_id = sg.id AND sub.school_id = ?
    WHERE sg.school_id = ?
    GROUP BY sg.id ORDER BY sg.sort_order
");
$s->execute([$schoolId, $schoolId]);
$subjectGroups = $s->fetchAll();

$pageTitle     = 'Dashboard';
$currentModule = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Stats Grid -->
<div class="stats-grid">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
    <div class="stat-number"><?= numFormat($stats['students']) ?></div>
    <div class="stat-label">นักเรียนทั้งหมด</div>
    <div class="stat-change up"><i class="fas fa-users"></i> ปีการศึกษา <?= h($yearLabel) ?></div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
    <div class="stat-number"><?= numFormat($stats['teachers']) ?></div>
    <div class="stat-label">ครู / บุคลากร</div>
    <div class="stat-change up"><i class="fas fa-user-check"></i> ใช้งานอยู่</div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
    <div class="stat-number"><?= numFormat($stats['classes']) ?></div>
    <div class="stat-label">ห้องเรียน</div>
    <div class="stat-change up"><i class="fas fa-calendar"></i> ปีนี้</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
    <div class="stat-number"><?= numFormat($stats['subjects']) ?></div>
    <div class="stat-label">รายวิชา</div>
    <div class="stat-change up"><i class="fas fa-folder-open"></i> ทุกกลุ่มสาระ</div>
  </div>
</div>

<!-- Charts Grid -->
<div class="grid-2 mb-20">
  <!-- Students per class chart -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="fas fa-chart-bar" style="color:#3b82f6;"></i>
        จำนวนนักเรียนแต่ละชั้น
      </div>
      <span class="badge badge-blue">ปี <?= h($yearLabel) ?></span>
    </div>
    <canvas id="classChart" height="220"></canvas>
  </div>

  <!-- Grade distribution -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="fas fa-chart-pie" style="color:#8b5cf6;"></i>
        สัดส่วนผลการเรียน
      </div>
      <?php if ($stats['gpa']): ?>
      <div style="text-align:center;">
        <div style="font-size:22px;font-weight:700;color:#1e293b;"><?= $stats['gpa'] ?></div>
        <div style="font-size:11px;color:#94a3b8;">GPA เฉลี่ย</div>
      </div>
      <?php endif; ?>
    </div>
    <?php if (array_sum($gradeDist) > 0): ?>
    <canvas id="gradeChart" height="220"></canvas>
    <?php else: ?>
    <div class="table-empty">
      <i class="fas fa-chart-pie"></i>
      <div>ยังไม่มีข้อมูลเกรด</div>
      <small>บันทึกคะแนนเพื่อดูสัดส่วน</small>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Quick Actions -->
<div style="margin-bottom:12px;font-size:15px;font-weight:600;">
  <i class="fas fa-bolt" style="color:#f59e0b;margin-right:8px;"></i>เข้าถึงด่วน
</div>
<div class="grid-4 mb-20">
  <?php
  $quickLinks = [
    ['icon'=>'fa-user-plus',    'label'=>'เพิ่มนักเรียน',      'url'=>'/students/index.php?action=add', 'color'=>'#3b82f6'],
    ['icon'=>'fa-star',         'label'=>'บันทึกคะแนน',         'url'=>'/grades/index.php',              'color'=>'#8b5cf6'],
    ['icon'=>'fa-print',        'label'=>'พิมพ์ ปพ.5',          'url'=>'/reports/print_pp5.php',          'color'=>'#10b981'],
    ['icon'=>'fa-file-alt',     'label'=>'รายงานรายชั้น',       'url'=>'/reports/class_report.php',      'color'=>'#f59e0b'],
    ['icon'=>'fa-book',         'label'=>'จัดการรายวิชา',       'url'=>'/education/subjects.php',         'color'=>'#f43f5e'],
    ['icon'=>'fa-users',        'label'=>'มอบหมายชั้นเรียน',    'url'=>'/students/class_assign.php',     'color'=>'#06b6d4'],
    ['icon'=>'fa-calendar-day', 'label'=>'ปฏิทินการศึกษา',     'url'=>'/calendar/index.php',            'color'=>'#6366f1'],
    ['icon'=>'fa-file-alt',     'label'=>'พิมพ์ ปพ.6',          'url'=>'/reports/print_pp6.php',          'color'=>'#84cc16'],
  ];
  foreach ($quickLinks as $q): ?>
  <a class="card" href="<?= APP_URL . $q['url'] ?>"
     style="text-align:center;cursor:pointer;text-decoration:none;color:inherit;transition:all 0.2s;"
     onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 20px rgba(0,0,0,0.12)'"
     onmouseout="this.style.transform='';this.style.boxShadow=''">
    <div style="width:52px;height:52px;border-radius:14px;background:<?= $q['color'] ?>;
                display:flex;align-items:center;justify-content:center;
                font-size:22px;color:#fff;margin:0 auto 10px;">
      <i class="fas <?= $q['icon'] ?>"></i>
    </div>
    <div style="font-size:13px;font-weight:500;"><?= $q['label'] ?></div>
  </a>
  <?php endforeach; ?>
</div>

<!-- Bottom: Activity + Events -->
<div class="grid-2">
  <!-- Recent Activity -->
  <div class="table-wrap">
    <div class="table-toolbar">
      <div class="card-title"><i class="fas fa-clock" style="color:#f59e0b;"></i> กิจกรรมล่าสุด</div>
      <a href="<?= APP_URL ?>/reports/class_report.php" class="btn btn-sm btn-secondary">ดูทั้งหมด</a>
    </div>
    <table class="data-table">
      <thead><tr><th>กิจกรรม</th><th>ผู้ดำเนินการ</th><th>เมื่อ</th></tr></thead>
      <tbody>
        <?php if (empty($activities)): ?>
        <tr><td colspan="3" class="table-empty">ยังไม่มีกิจกรรม</td></tr>
        <?php else: ?>
        <?php foreach ($activities as $act): ?>
        <?php
          $roleColors = ['admin'=>'badge-green','teacher'=>'badge-blue','director'=>'badge-purple'];
          $rc = $roleColors[$act['role'] ?? ''] ?? 'badge-gray';
        ?>
        <tr>
          <td><?= h($act['description']) ?></td>
          <td>
            <?php if ($act['first_name']): ?>
            <span class="badge <?= $rc ?>">
              <?= h($act['first_name']) ?> <?= h(mb_substr($act['last_name'],0,1)) ?>.
            </span>
            <?php else: ?>
            <span class="badge badge-gray">ระบบ</span>
            <?php endif; ?>
          </td>
          <td class="text-muted"><?= timeAgo($act['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Calendar Events -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-calendar-alt" style="color:#10b981;"></i> ปฏิทินการศึกษา</div>
      <a href="<?= APP_URL ?>/calendar/index.php" class="btn btn-sm btn-secondary">ดูปฏิทิน</a>
    </div>
    <?php if (empty($events)): ?>
    <div class="table-empty">
      <i class="fas fa-calendar-times"></i>
      <div>ไม่มีกิจกรรมที่จะถึง</div>
    </div>
    <?php else: ?>
    <?php
    $evColors = [
      'national' => ['bg'=>'#eff6ff','color'=>'#3b82f6'],
      'school'   => ['bg'=>'#ecfdf5','color'=>'#10b981'],
      'activity' => ['bg'=>'#f5f3ff','color'=>'#8b5cf6'],
      'other'    => ['bg'=>'#fffbeb','color'=>'#f59e0b'],
    ];
    foreach ($events as $ev):
      $ec = $evColors[$ev['holiday_type']] ?? $evColors['other'];
      $d  = new DateTime($ev['holiday_date']);
    ?>
    <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #f1f5f9;">
      <div style="width:50px;height:50px;border-radius:12px;background:<?= $ec['bg'] ?>;
                  color:<?= $ec['color'] ?>;display:flex;flex-direction:column;
                  align-items:center;justify-content:center;flex-shrink:0;font-weight:700;font-size:16px;line-height:1.2;">
        <?= $d->format('j') ?>
        <small style="font-size:10px;font-weight:500;">
          <?= THAI_MONTHS_SHORT[(int)$d->format('n')] ?>
        </small>
      </div>
      <div>
        <div style="font-size:14px;font-weight:500;"><?= h($ev['holiday_name']) ?></div>
        <div style="font-size:12px;color:#94a3b8;"><?= thaiDate($ev['holiday_date']) ?></div>
      </div>
      <span class="badge badge-<?= ['national'=>'blue','school'=>'green','activity'=>'purple','other'=>'yellow'][$ev['holiday_type']] ?? 'gray' ?>" style="margin-left:auto;">
        <?= ['national'=>'ราชการ','school'=>'โรงเรียน','activity'=>'กิจกรรม','other'=>'อื่นๆ'][$ev['holiday_type']] ?? '' ?>
      </span>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Subject groups summary -->
    <div style="margin-top:18px;padding-top:16px;border-top:1px solid #f1f5f9;">
      <div style="font-size:13px;font-weight:600;margin-bottom:10px;">กลุ่มสาระการเรียนรู้</div>
      <div style="display:flex;flex-wrap:wrap;gap:6px;">
        <?php foreach ($subjectGroups as $sg): ?>
        <span class="badge badge-blue">
          <?= h($sg['group_code']) ?>
          <span style="background:rgba(59,130,246,0.15);padding:1px 6px;border-radius:8px;margin-left:4px;">
            <?= $sg['subj_count'] ?>
          </span>
        </span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
// ─── Students per class chart ─────────────────────────────────────
const classLabels = <?= json_encode(array_column($classStats,'level_short')) ?>;
const classCounts = <?= json_encode(array_map('intval', array_column($classStats,'total'))) ?>;
if (classLabels.length > 0 && document.getElementById('classChart')) {
  new Chart(document.getElementById('classChart'), {
    type: 'bar',
    data: {
      labels: classLabels,
      datasets: [{
        label: 'จำนวนนักเรียน',
        data: classCounts,
        backgroundColor: 'rgba(59,130,246,0.7)',
        borderColor: '#3b82f6',
        borderWidth: 2,
        borderRadius: 8,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
        x: { grid: { display: false } }
      }
    }
  });
}

// ─── Grade distribution chart ─────────────────────────────────────
const gradeData = <?= json_encode($gradeDist) ?>;
const gradeKeys = Object.keys(gradeData);
if (gradeKeys.length > 0 && document.getElementById('gradeChart')) {
  const colors = {'4':'#10b981','3.5':'#3b82f6','3':'#6366f1','2.5':'#8b5cf6',
                  '2':'#f59e0b','1.5':'#f97316','1':'#ef4444','0':'#94a3b8'};
  new Chart(document.getElementById('gradeChart'), {
    type: 'doughnut',
    data: {
      labels: gradeKeys.map(k => 'เกรด ' + k),
      datasets: [{
        data: gradeKeys.map(k => gradeData[k]),
        backgroundColor: gradeKeys.map(k => colors[k] || '#94a3b8'),
        borderWidth: 2, borderColor: '#fff',
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { position: 'right', labels: { font: { family: 'Noto Sans Thai', size: 12 } } }
      },
      cutout: '60%'
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

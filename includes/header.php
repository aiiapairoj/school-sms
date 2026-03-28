<?php
// ================================================================
//  Header Layout — Sidebar + Topbar
//  BUGpairoj / AI Pairoj
// ================================================================

$user       = currentUser();
$schoolName = $user['school_name'] ?? APP_NAME;
$userRole   = ROLES[$user['role'] ?? 'teacher'] ?? 'ผู้ใช้งาน';
$userInit   = mb_substr($user['first_name'] ?? 'U', 0, 1);
$currentModule = $currentModule ?? '';

// Get current academic year for display
$db = getDB();
$currentYear = getCurrentYear($db, currentSchoolId());
$yearDisplay = $currentYear ? 'ปี ' . ($currentYear['year']) . ' พ.ศ.' : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>

<!-- ===== Sidebar ===== -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="logo"><i class="fas fa-graduation-cap"></i> <?= APP_SHORT ?></div>
    <div class="subtitle">School Management System</div>
    <div class="sidebar-school"><?= h(mb_substr($schoolName, 0, 30)) ?></div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">
      <div class="nav-label">หน้าหลัก</div>
      <a class="nav-item <?= $currentModule === 'dashboard' ? 'active' : '' ?>" href="<?= APP_URL ?>/dashboard.php">
        <i class="fas fa-th-large"></i> Dashboard
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-label">ข้อมูลการศึกษา</div>
      <a class="nav-item <?= $currentModule === 'class_levels' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/class_levels.php">
        <i class="fas fa-layer-group"></i> ระดับชั้น
      </a>
      <a class="nav-item <?= $currentModule === 'terms' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/terms.php">
        <i class="fas fa-calendar-alt"></i> ภาคเรียน
      </a>
      <a class="nav-item <?= $currentModule === 'academic_years' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/academic_years.php">
        <i class="fas fa-calendar-check"></i> ปีการศึกษา
      </a>
      <a class="nav-item <?= $currentModule === 'class_assignments' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/class_assignments.php">
        <i class="fas fa-sitemap"></i> มอบหมายชั้นเรียน/ปี
      </a>
      <a class="nav-item <?= $currentModule === 'subject_groups' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/subject_groups.php">
        <i class="fas fa-folder-open"></i> กลุ่มสาระการเรียนรู้
      </a>
      <a class="nav-item <?= $currentModule === 'subjects' ? 'active' : '' ?>" href="<?= APP_URL ?>/education/subjects.php">
        <i class="fas fa-book"></i> รายวิชา
      </a>
      <a class="nav-item <?= $currentModule === 'calendar' ? 'active' : '' ?>" href="<?= APP_URL ?>/calendar/index.php">
        <i class="fas fa-calendar-day"></i> ปฏิทินการศึกษา
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-label">ข้อมูลบุคลากร</div>
      <?php if (hasRole('admin', 'director')): ?>
      <a class="nav-item <?= $currentModule === 'users' ? 'active' : '' ?>" href="<?= APP_URL ?>/personnel/users.php">
        <i class="fas fa-users-cog"></i> ผู้ใช้งาน
      </a>
      <?php endif; ?>
      <a class="nav-item <?= $currentModule === 'teacher_assign' ? 'active' : '' ?>" href="<?= APP_URL ?>/personnel/teacher_assign.php">
        <i class="fas fa-chalkboard-teacher"></i> ครูผู้สอน
      </a>
      <a class="nav-item <?= $currentModule === 'class_teachers' ? 'active' : '' ?>" href="<?= APP_URL ?>/personnel/class_teachers.php">
        <i class="fas fa-user-tie"></i> ครูประจำชั้น
      </a>
      <?php if (hasRole('admin', 'director')): ?>
      <a class="nav-item <?= $currentModule === 'academic_heads' ? 'active' : '' ?>" href="<?= APP_URL ?>/personnel/academic_heads.php">
        <i class="fas fa-user-shield"></i> ครูวิชาการ/ผอ.
      </a>
      <?php endif; ?>
    </div>

    <div class="nav-section">
      <div class="nav-label">ข้อมูลนักเรียน</div>
      <a class="nav-item <?= $currentModule === 'students' ? 'active' : '' ?>" href="<?= APP_URL ?>/students/index.php">
        <i class="fas fa-user-graduate"></i> รายชื่อนักเรียน
      </a>
      <a class="nav-item <?= $currentModule === 'student_classes' ? 'active' : '' ?>" href="<?= APP_URL ?>/students/class_assign.php">
        <i class="fas fa-users"></i> มอบหมายประจำชั้น
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-label">บันทึกคะแนน</div>
      <a class="nav-item <?= $currentModule === 'grades' ? 'active' : '' ?>" href="<?= APP_URL ?>/grades/index.php">
        <i class="fas fa-star"></i> บันทึกคะแนน/เกรด
      </a>
      <a class="nav-item <?= $currentModule === 'assessments' ? 'active' : '' ?>" href="<?= APP_URL ?>/grades/assessments.php">
        <i class="fas fa-clipboard-check"></i> ประเมินคุณลักษณะ
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-label">รายงาน</div>
      <a class="nav-item <?= $currentModule === 'report_class' ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/class_report.php">
        <i class="fas fa-chart-bar"></i> รายงานรายชั้น
      </a>
      <a class="nav-item <?= $currentModule === 'report_student' ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/student_report.php">
        <i class="fas fa-user-chart"></i> รายงานรายคน
      </a>
      <a class="nav-item <?= $currentModule === 'print_pp5' ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/print_pp5.php">
        <i class="fas fa-print"></i> พิมพ์ ปพ.5
      </a>
      <a class="nav-item <?= $currentModule === 'print_pp6' ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/print_pp6.php">
        <i class="fas fa-file-alt"></i> พิมพ์ ปพ.6
      </a>
    </div>
  </nav>

  <!-- Sidebar User Info -->
  <div class="sidebar-user">
    <div class="avatar-sm"><?= h($userInit) ?></div>
    <div>
      <div class="sidebar-username"><?= h($user['first_name'] ?? '') ?> <?= h($user['last_name'] ?? '') ?></div>
      <div class="sidebar-role"><?= h($userRole) ?></div>
    </div>
    <a href="<?= APP_URL ?>/logout.php" class="logout-btn" title="ออกจากระบบ">
      <i class="fas fa-sign-out-alt"></i>
    </a>
  </div>
</div>

<!-- ===== Main Content ===== -->
<div class="main" id="main">
  <!-- Topbar -->
  <div class="topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
        <i class="fas fa-bars"></i>
      </button>
      <div>
        <h2><?= h($pageTitle ?? '') ?></h2>
        <?php if (!empty($breadcrumb)): ?>
        <div class="breadcrumb">
          <a href="<?= APP_URL ?>/dashboard.php">หน้าหลัก</a>
          <?php foreach ($breadcrumb as $label => $url): ?>
            <?php if ($url): ?>
              <span>/</span><a href="<?= $url ?>"><?= h($label) ?></a>
            <?php else: ?>
              <span>/</span><span><?= h($label) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="topbar-right">
      <?php if ($yearDisplay): ?>
      <div class="year-badge"><i class="fas fa-calendar"></i> <?= h($yearDisplay) ?></div>
      <?php endif; ?>
      <div class="school-badge"><i class="fas fa-school"></i> <?= h(mb_substr($schoolName, 0, 25)) ?></div>
      <div class="topbar-user">
        <div class="avatar"><?= h($userInit) ?></div>
        <div class="topbar-user-info">
          <div class="tui-name"><?= h($user['first_name'] ?? '') ?></div>
          <div class="tui-role"><?= h($userRole) ?></div>
        </div>
        <div class="topbar-user-menu">
          <a href="<?= APP_URL ?>/personnel/profile.php"><i class="fas fa-user"></i> โปรไฟล์</a>
          <a href="<?= APP_URL ?>/logout.php"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Flash Message -->
  <?php echo renderFlash(); ?>

  <!-- Page Content starts here -->
  <div class="content">

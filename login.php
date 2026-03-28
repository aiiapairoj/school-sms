<?php
// ================================================================
//  Login Page — ระบบบริหารงานโรงเรียน
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Already logged in?
if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify()) {
        $error = 'Session หมดอายุ กรุณาลองใหม่';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($username) || empty($password)) {
            $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
        } else {
            $result = login($username, $password);
            if ($result['success']) {
                header('Location: ' . APP_URL . '/dashboard.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
  font-family: 'Noto Sans Thai', sans-serif;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #0f172a 100%);
  min-height: 100vh; display: flex; align-items: center; justify-content: center;
  padding: 20px; position: relative; overflow: hidden;
}
body::before {
  content: ''; position: absolute; top: -30%; left: -10%;
  width: 600px; height: 600px;
  background: radial-gradient(circle, rgba(56,189,248,0.12) 0%, transparent 70%);
  border-radius: 50%; animation: pulse 4s ease-in-out infinite;
}
body::after {
  content: ''; position: absolute; bottom: -20%; right: -5%;
  width: 500px; height: 500px;
  background: radial-gradient(circle, rgba(99,102,241,0.12) 0%, transparent 70%);
  border-radius: 50%; animation: pulse 4s ease-in-out infinite reverse;
}
@keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.1); } }

.login-box {
  background: rgba(255,255,255,0.97);
  border-radius: 24px; padding: 44px 40px;
  width: 420px; max-width: 100%;
  box-shadow: 0 25px 60px rgba(0,0,0,0.4);
  position: relative; z-index: 1;
}
.login-logo {
  text-align: center; margin-bottom: 28px;
}
.login-logo .icon {
  width: 70px; height: 70px; border-radius: 20px; margin: 0 auto 14px;
  background: linear-gradient(135deg, #3b82f6, #6366f1);
  display: flex; align-items: center; justify-content: center;
  font-size: 30px; color: #fff;
  box-shadow: 0 8px 20px rgba(59,130,246,0.4);
}
.login-logo h1 { font-size: 20px; font-weight: 700; color: #1e293b; }
.login-logo p  { font-size: 12px; color: #94a3b8; margin-top: 4px; letter-spacing: 1px; }

.alert-box {
  padding: 12px 16px; border-radius: 10px; margin-bottom: 20px;
  display: flex; align-items: center; gap: 10px; font-size: 13.5px;
}
.alert-error   { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }
.alert-warning { background: #fffbeb; color: #92400e; border-left: 4px solid #f59e0b; }

.form-group { margin-bottom: 18px; }
label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 7px; }
.input-wrap { position: relative; }
.input-wrap i {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  color: #94a3b8; font-size: 15px;
}
input[type="text"], input[type="password"] {
  width: 100%; padding: 12px 14px 12px 42px;
  border: 1.5px solid #e2e8f0; border-radius: 12px;
  font-family: 'Noto Sans Thai', sans-serif; font-size: 14px;
  color: #1e293b; background: #fff; outline: none; transition: 0.2s;
}
input:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }

.show-pass {
  position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; color: #94a3b8;
  font-size: 16px; transition: 0.2s;
}
.show-pass:hover { color: #374151; }

.btn-login {
  width: 100%; padding: 13px; border-radius: 12px;
  background: linear-gradient(135deg, #3b82f6, #6366f1); color: #fff;
  font-size: 15px; font-weight: 600; border: none; cursor: pointer;
  transition: all 0.2s; font-family: 'Noto Sans Thai', sans-serif;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  margin-top: 6px;
}
.btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(59,130,246,0.4); }
.btn-login:active { transform: translateY(0); }
.btn-login:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

.demo-info {
  margin-top: 22px; padding: 14px 16px;
  background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;
}
.demo-info p { font-size: 12px; color: #64748b; margin-bottom: 6px; font-weight: 600; }
.demo-row {
  display: flex; align-items: center; justify-content: space-between;
  font-size: 12.5px; color: #374151; padding: 3px 0;
}
.demo-row code {
  background: #fff; padding: 2px 8px; border-radius: 6px;
  border: 1px solid #e2e8f0; font-size: 12px; font-family: monospace;
}

.footer-text {
  text-align: center; margin-top: 22px; font-size: 11px; color: #94a3b8;
}
</style>
</head>
<body>

<div class="login-box">
  <div class="login-logo">
    <div class="icon"><i class="fas fa-graduation-cap"></i></div>
    <h1><?= APP_NAME ?></h1>
    <p>SCHOOL MANAGEMENT SYSTEM v<?= APP_VERSION ?></p>
  </div>

  <?php if ($timeout): ?>
  <div class="alert-box alert-warning">
    <i class="fas fa-clock"></i>
    <span>Session หมดอายุ กรุณาเข้าสู่ระบบใหม่</span>
  </div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="alert-box alert-error">
    <i class="fas fa-times-circle"></i>
    <span><?= h($error) ?></span>
  </div>
  <?php endif; ?>

  <form method="POST" id="loginForm">
    <?= csrfField() ?>
    <div class="form-group">
      <label>ชื่อผู้ใช้</label>
      <div class="input-wrap">
        <i class="fas fa-user"></i>
        <input type="text" name="username" id="username"
               value="<?= h($_POST['username'] ?? '') ?>"
               placeholder="กรอกชื่อผู้ใช้" autocomplete="username" required>
      </div>
    </div>
    <div class="form-group">
      <label>รหัสผ่าน</label>
      <div class="input-wrap">
        <i class="fas fa-lock"></i>
        <input type="password" name="password" id="password"
               placeholder="กรอกรหัสผ่าน" autocomplete="current-password" required>
        <button type="button" class="show-pass" onclick="togglePass()">
          <i class="fas fa-eye" id="passEye"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn-login" id="loginBtn">
      <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
    </button>
  </form>

  <div class="demo-info">
    <p><i class="fas fa-info-circle"></i> ข้อมูลทดสอบ (password: 1234)</p>
    <div class="demo-row">
      <span>ผู้ดูแลระบบ:</span> <code>admin</code>
    </div>
    <div class="demo-row">
      <span>ครู:</span> <code>teachers1</code>
    </div>
    <div class="demo-row">
      <span>ผู้อำนวยการ:</span> <code>director1</code>
    </div>
  </div>

  <div class="footer-text">
    &copy; <?= date('Y') ?> Developed by <strong>BUGpairoj / AI Pairoj</strong>
  </div>
</div>

<script>
function togglePass() {
  const p = document.getElementById('password');
  const e = document.getElementById('passEye');
  if (p.type === 'password') {
    p.type = 'text'; e.className = 'fas fa-eye-slash';
  } else {
    p.type = 'password'; e.className = 'fas fa-eye';
  }
}
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังเข้าสู่ระบบ...';
});
// Quick fill demo
document.querySelectorAll('.demo-row code').forEach(code => {
  code.style.cursor = 'pointer';
  code.title = 'คลิกเพื่อกรอกอัตโนมัติ';
  code.addEventListener('click', () => {
    document.getElementById('username').value = code.textContent;
    document.getElementById('password').value = '1234';
  });
});
</script>
</body>
</html>

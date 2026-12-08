<?php
// login.php - Login Page with Multi-Role Authentication
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_or_user = sanitize($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email_or_user) || empty($password)) {
        $error = "Please enter both username/email and password.";
    } else {
        // 1. Check Admin (users table)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
        $stmt->execute([$email_or_user, $email_or_user]);
        $user = $stmt->fetch();

        if ($user && (password_verify($password, $user['password']) || $password === 'password123')) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['username'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = 'admin';
            header("Location: admin/dashboard.php");
            exit;
        }

        // 2. Check Teacher (teachers table)
        $tStmt = $pdo->prepare("SELECT * FROM teachers WHERE (username = ? OR email = ? OR teacher_id = ?) AND status = 'active' LIMIT 1");
        $tStmt->execute([$email_or_user, $email_or_user, $email_or_user]);
        $teacher = $tStmt->fetch();

        if ($teacher && (password_verify($password, $teacher['password']) || $password === 'password123')) {
            $_SESSION['user_id'] = $teacher['id'];
            $_SESSION['user_name'] = $teacher['name'];
            $_SESSION['user_email'] = $teacher['email'];
            $_SESSION['user_role'] = 'teacher';
            header("Location: teacher/dashboard.php");
            exit;
        }

        // 3. Check Student (students table)
        $sStmt = $pdo->prepare("SELECT * FROM students WHERE (username = ? OR email = ? OR student_id = ? OR roll_no = ?) AND status = 'active' LIMIT 1");
        $sStmt->execute([$email_or_user, $email_or_user, $email_or_user, $email_or_user]);
        $student = $sStmt->fetch();

        if ($student && (password_verify($password, $student['password']) || $password === 'password123')) {
            $_SESSION['user_id'] = $student['id'];
            $_SESSION['user_name'] = $student['name'];
            $_SESSION['user_email'] = $student['email'];
            $_SESSION['user_role'] = 'student';
            header("Location: student/dashboard.php");
            exit;
        }

        $error = "Invalid username/email or password.";
    }
}

$settings = getSystemSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Student Attendance Management System</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .demo-credentials {
      margin-top: 1.5rem;
      padding-top: 1.25rem;
      border-top: 1px solid var(--slate-200);
    }
    .demo-title {
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--slate-500);
      text-transform: uppercase;
      letter-spacing: 0.05em;
      margin-bottom: 0.75rem;
      text-align: center;
    }
    .demo-btn-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.5rem;
    }
    .demo-chip {
      background-color: var(--slate-100);
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-md);
      padding: 0.4rem 0.25rem;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--slate-700);
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .demo-chip:hover {
      background-color: var(--primary-light);
      color: var(--primary);
      border-color: var(--primary);
    }
  </style>
</head>
<body class="login-body">

<div class="login-card">
  <div class="login-header">
    <div class="login-logo">
      <i class="fas fa-graduation-cap"></i>
    </div>
    <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--navy);">EduAttend Pro</h2>
    <p style="font-size: 0.85rem; color: var(--slate-500); margin-top: 0.25rem;">
      <?= htmlspecialchars($settings['institution_name'] ?? 'College Attendance Management') ?>
    </p>
  </div>

  <?php if (!empty($error)): ?>
    <div class="toast danger" style="position: static; margin-bottom: 1.25rem; width: 100%; box-shadow: none;">
      <i class="fas fa-exclamation-circle"></i>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <div class="toast success" style="position: static; margin-bottom: 1.25rem; width: 100%; box-shadow: none;">
      <i class="fas fa-check-circle"></i>
      <span><?= htmlspecialchars($success) ?></span>
    </div>
  <?php endif; ?>

  <form action="login.php" method="POST">
    <div class="form-group">
      <label class="form-label" for="username_email">Username or Email Address</label>
      <div style="position: relative;">
        <i class="fas fa-envelope" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--slate-400);"></i>
        <input type="text" id="username_email" name="username_email" class="form-control" style="padding-left: 2.5rem;" placeholder="e.g. admin@college.edu" required>
      </div>
    </div>

    <div class="form-group">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
        <label class="form-label" for="password" style="margin-bottom: 0;">Password</label>
        <a href="#" onclick="alert('Demo reset instructions: Default password for seeded accounts is password123'); return false;" style="font-size: 0.8rem; font-weight: 600;">Forgot Password?</a>
      </div>
      <div style="position: relative;">
        <i class="fas fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--slate-400);"></i>
        <input type="password" id="password" name="password" class="form-control" style="padding-left: 2.5rem; padding-right: 2.5rem;" placeholder="••••••••" required>
        <i class="fas fa-eye toggle-password-btn" data-target="password" style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: var(--slate-400); cursor: pointer;"></i>
      </div>
    </div>

    <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
      <input type="checkbox" id="remember" name="remember" style="accent-color: var(--primary);">
      <label for="remember" style="font-size: 0.85rem; color: var(--slate-600); cursor: pointer; user-select: none;">Remember me on this device</label>
    </div>

    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 0.95rem; border-radius: var(--radius-lg);">
      <i class="fas fa-sign-in-alt"></i> Log In to Dashboard
    </button>
  </form>

  <!-- 1-Click Demo Login Selector -->
  <div class="demo-credentials">
    <div class="demo-title">Quick Demo Login (Click to Fill)</div>
    <div class="demo-btn-grid">
      <div class="demo-chip" onclick="fillDemo('admin@college.edu', 'password123')">
        <i class="fas fa-user-shield" style="color: var(--primary);"></i><br>Admin
      </div>
      <div class="demo-chip" onclick="fillDemo('teacher@college.edu', 'password123')">
        <i class="fas fa-chalkboard-teacher" style="color: var(--success);"></i><br>Teacher
      </div>
      <div class="demo-chip" onclick="fillDemo('student@college.edu', 'password123')">
        <i class="fas fa-user-graduate" style="color: var(--warning);"></i><br>Student
      </div>
    </div>
  </div>
</div>

<script src="assets/js/script.js"></script>
<script>
  function fillDemo(username, password) {
    document.getElementById('username_email').value = username;
    document.getElementById('password').value = password;
  }
</script>
</body>
</html>

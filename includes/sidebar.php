<?php
// includes/sidebar.php - Dynamic Role-Based Sidebar Navigation
$role = $_SESSION['user_role'] ?? 'student';
$username = $_SESSION['user_name'] ?? 'User';
$email = $_SESSION['user_email'] ?? '';
$baseUrl = getBaseUrl();
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-header">
    <a href="<?= $baseUrl ?><?= $role ?>/dashboard.php" class="brand-logo">
      <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
      <span>EduAttend Pro</span>
    </a>
  </div>

  <div class="sidebar-menu">
    <div class="menu-category">Main Menu</div>
    
    <?php if ($role === 'admin'): ?>
      <a href="<?= $baseUrl ?>admin/dashboard.php" class="nav-link <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
        <i class="fas fa-chart-line"></i> <span>Dashboard</span>
      </a>
      <a href="<?= $baseUrl ?>admin/students.php" class="nav-link <?= $currentFile === 'students.php' ? 'active' : '' ?>">
        <i class="fas fa-user-graduate"></i> <span>Students</span>
      </a>
      <a href="<?= $baseUrl ?>admin/teachers.php" class="nav-link <?= $currentFile === 'teachers.php' ? 'active' : '' ?>">
        <i class="fas fa-chalkboard-teacher"></i> <span>Teachers</span>
      </a>
      <a href="<?= $baseUrl ?>admin/classes.php" class="nav-link <?= $currentFile === 'classes.php' ? 'active' : '' ?>">
        <i class="fas fa-school"></i> <span>Classes</span>
      </a>
      <a href="<?= $baseUrl ?>admin/subjects.php" class="nav-link <?= $currentFile === 'subjects.php' ? 'active' : '' ?>">
        <i class="fas fa-book"></i> <span>Subjects</span>
      </a>

      <div class="menu-category">Attendance & Reports</div>
      <a href="<?= $baseUrl ?>admin/attendance.php" class="nav-link <?= $currentFile === 'attendance.php' ? 'active' : '' ?>">
        <i class="fas fa-clipboard-check"></i> <span>Mark Attendance</span>
      </a>
      <a href="<?= $baseUrl ?>admin/reports.php" class="nav-link <?= $currentFile === 'reports.php' ? 'active' : '' ?>">
        <i class="fas fa-file-alt"></i> <span>Attendance Reports</span>
      </a>

      <div class="menu-category">Administration</div>
      <a href="<?= $baseUrl ?>admin/users.php" class="nav-link <?= $currentFile === 'users.php' ? 'active' : '' ?>">
        <i class="fas fa-users-cog"></i> <span>User Accounts</span>
      </a>
      <a href="<?= $baseUrl ?>admin/notifications.php" class="nav-link <?= $currentFile === 'notifications.php' ? 'active' : '' ?>">
        <i class="fas fa-bell"></i> <span>Notifications</span>
      </a>
      <a href="<?= $baseUrl ?>admin/settings.php" class="nav-link <?= $currentFile === 'settings.php' ? 'active' : '' ?>">
        <i class="fas fa-cog"></i> <span>System Settings</span>
      </a>

    <?php elseif ($role === 'teacher'): ?>
      <a href="<?= $baseUrl ?>teacher/dashboard.php" class="nav-link <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
        <i class="fas fa-chart-line"></i> <span>Dashboard</span>
      </a>
      <a href="<?= $baseUrl ?>teacher/attendance.php" class="nav-link <?= $currentFile === 'attendance.php' ? 'active' : '' ?>">
        <i class="fas fa-clipboard-check"></i> <span>Mark Attendance</span>
      </a>
      <a href="<?= $baseUrl ?>teacher/students.php" class="nav-link <?= $currentFile === 'students.php' ? 'active' : '' ?>">
        <i class="fas fa-user-graduate"></i> <span>My Students</span>
      </a>
      <a href="<?= $baseUrl ?>teacher/reports.php" class="nav-link <?= $currentFile === 'reports.php' ? 'active' : '' ?>">
        <i class="fas fa-file-alt"></i> <span>Class Reports</span>
      </a>

    <?php elseif ($role === 'student'): ?>
      <a href="<?= $baseUrl ?>student/dashboard.php" class="nav-link <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
        <i class="fas fa-chart-line"></i> <span>My Dashboard</span>
      </a>
      <a href="<?= $baseUrl ?>student/attendance.php" class="nav-link <?= $currentFile === 'attendance.php' ? 'active' : '' ?>">
        <i class="fas fa-calendar-check"></i> <span>My Attendance History</span>
      </a>
    <?php endif; ?>

    <div class="menu-category">Account</div>
    <a href="<?= $baseUrl ?><?= $role ?>/profile.php" class="nav-link <?= $currentFile === 'profile.php' ? 'active' : '' ?>">
      <i class="fas fa-user-circle"></i> <span>My Profile</span>
    </a>
    <a href="<?= $baseUrl ?>logout.php" class="nav-link">
      <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
    </a>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar">
      <?= strtoupper(substr($username, 0, 1)) ?>
    </div>
    <div class="user-details">
      <div class="user-name"><?= htmlspecialchars($username) ?></div>
      <div class="user-role"><?= htmlspecialchars($role) ?></div>
    </div>
  </div>
</aside>

<div class="main-wrapper">

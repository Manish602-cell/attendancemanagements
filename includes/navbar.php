<?php
// includes/navbar.php - Top Navigation Header
$pageTitle = $pageTitle ?? 'Dashboard';
$role = $_SESSION['user_role'] ?? 'student';
$username = $_SESSION['user_name'] ?? 'User';
$baseUrl = getBaseUrl();
$settings = getSystemSettings();
?>
<header class="top-navbar">
  <div style="display: flex; align-items: center; gap: 1rem;">
    <button class="nav-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
      <i class="fas fa-bars"></i>
    </button>
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
  </div>

  <div class="nav-actions">
    <div class="system-badge">
      <i class="fas fa-calendar-alt"></i>
      <span>Session: <?= htmlspecialchars($settings['academic_session'] ?? '2025-2026') ?></span>
    </div>

    <a href="<?= $baseUrl ?><?= $role === 'admin' ? 'admin/notifications.php' : ($role === 'teacher' ? 'teacher/dashboard.php' : 'student/dashboard.php') ?>" class="icon-btn" title="Notifications">
      <i class="fas fa-bell"></i>
      <span class="badge-dot"></span>
    </a>

    <div style="display: flex; align-items: center; gap: 0.6rem; padding-left: 0.5rem; border-left: 1px solid var(--slate-200);">
      <div class="user-avatar" style="width: 36px; height: 36px; font-size: 0.9rem;">
        <?= strtoupper(substr($username, 0, 1)) ?>
      </div>
      <div style="display: flex; flex-direction: column; line-height: 1.2;">
        <span style="font-size: 0.85rem; font-weight: 700; color: var(--navy);"><?= htmlspecialchars($username) ?></span>
        <span style="font-size: 0.72rem; color: var(--slate-500); text-transform: capitalize;"><?= htmlspecialchars($role) ?></span>
      </div>
    </div>
  </div>
</header>

<main class="content-body">

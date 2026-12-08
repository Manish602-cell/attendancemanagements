<?php
// admin/notifications.php - Notifications & System Alerts
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Notifications & System Logs';

if (isset($_GET['mark_all_read'])) {
    $pdo->query("UPDATE notifications SET is_read = 1");
    $_SESSION['flash_message'] = ['text' => 'All notifications marked as read.', 'type' => 'success'];
    header("Location: notifications.php");
    exit;
}

$notifications = $pdo->query("SELECT * FROM notifications ORDER BY id DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-bell" style="color: var(--primary);"></i> Notifications Log</div>
    <a href="notifications.php?mark_all_read=1" class="btn btn-sm btn-secondary"><i class="fas fa-check-double"></i> Mark All as Read</a>
  </div>

  <div style="display: flex; flex-direction: column; gap: 0.75rem;">
    <?php if (empty($notifications)): ?>
      <div style="text-align: center; color: var(--slate-400); padding: 2rem;">No system notifications found.</div>
    <?php else: ?>
      <?php foreach ($notifications as $n): ?>
        <div style="padding: 1rem; border-radius: var(--radius-lg); background-color: var(--slate-100); border-left: 4px solid var(--<?= $n['type'] === 'warning' ? 'warning' : ($n['type'] === 'success' ? 'success' : 'primary') ?>); display: flex; align-items: flex-start; justify-content: space-between;">
          <div>
            <div style="font-weight: 700; color: var(--navy); font-size: 0.95rem;"><?= htmlspecialchars($n['title']) ?></div>
            <div style="font-size: 0.85rem; color: var(--slate-600); margin-top: 0.2rem;"><?= htmlspecialchars($n['message']) ?></div>
            <div style="font-size: 0.75rem; color: var(--slate-400); margin-top: 0.35rem;"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php if (!$n['is_read']): ?>
            <span class="badge badge-present">New</span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

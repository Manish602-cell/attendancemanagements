<?php
// admin/users.php - System User Accounts Management
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Admin User Accounts';

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $role = 'admin';
    $password = password_hash($_POST['password'] ?? 'password123', PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$username, $email, $password, $role]);
        $_SESSION['flash_message'] = ['text' => "Admin account '$username' created!", 'type' => 'success'];
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = ['text' => 'Error: ' . $e->getMessage(), 'type' => 'danger'];
    }
    header("Location: users.php");
    exit;
}

// Handle Status Toggle / Reset Password
if (isset($_GET['toggle_status'])) {
    $user_id = (int)$_GET['toggle_status'];
    $u = $pdo->prepare("SELECT status FROM users WHERE id = ?");
    $u->execute([$user_id]);
    $user = $u->fetch();

    if ($user) {
        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $user_id]);
        $_SESSION['flash_message'] = ['text' => 'User status updated.', 'type' => 'info'];
    }
    header("Location: users.php");
    exit;
}

if (isset($_GET['reset_pwd'])) {
    $user_id = (int)$_GET['reset_pwd'];
    $newPwd = password_hash('password123', PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newPwd, $user_id]);
    $_SESSION['flash_message'] = ['text' => 'Password reset to default (password123).', 'type' => 'success'];
    header("Location: users.php");
    exit;
}

// Fetch Users List (Only Admins)
$users = $pdo->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-user-shield" style="color: var(--primary);"></i> Admin User Accounts</div>
    <button class="btn btn-primary" data-modal-target="addUserModal"><i class="fas fa-user-plus"></i> Add New Admin</button>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>User ID</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
          <th>Created Date</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><code>#<?= $u['id'] ?></code></td>
            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <span class="badge badge-<?= $u['role'] === 'admin' ? 'present' : ($u['role'] === 'teacher' ? 'late' : 'leave') ?>">
                <?= ucfirst($u['role']) ?>
              </span>
            </td>
            <td><span class="badge badge-<?= $u['status'] ?>"><?= ucfirst($u['status']) ?></span></td>
            <td><?= date('Y-m-d', strtotime($u['created_at'])) ?></td>
            <td style="text-align: right; white-space: nowrap;">
              <a href="users.php?reset_pwd=<?= $u['id'] ?>" class="btn btn-sm btn-secondary" title="Reset Password to password123" onclick="return confirm('Reset password to default (password123)?');">
                <i class="fas fa-key"></i> Reset
              </a>
              <a href="users.php?toggle_status=<?= $u['id'] ?>" class="btn btn-sm btn-<?= $u['status'] === 'active' ? 'danger' : 'success' ?>" title="Toggle Active/Inactive">
                <?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal-overlay" id="addUserModal">
  <div class="modal-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-user-shield"></i> Create Admin Account</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="users.php" method="POST">
      <input type="hidden" name="action" value="add_user">
      <div class="form-group">
        <label class="form-label">Username *</label>
        <input type="text" name="username" class="form-control" placeholder="e.g. admin_raj" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address *</label>
        <input type="email" name="email" class="form-control" placeholder="admin@college.edu" required>
      </div>
      <div class="form-group">
        <label class="form-label">Initial Password *</label>
        <input type="password" name="password" class="form-control" value="password123" required>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Admin</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

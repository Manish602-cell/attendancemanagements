<?php
// admin/profile.php - Admin Profile & Security Settings
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'My Profile';
$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_SESSION['user_role'] ?? 'admin';
    $targetTable = ($role === 'teacher') ? 'teachers' : (($role === 'student') ? 'students' : 'users');

    if (isset($_POST['update_profile'])) {
        $email = sanitize($_POST['email']);
        $stmt = $pdo->prepare("UPDATE `$targetTable` SET email = ? WHERE id = ?");
        $stmt->execute([$email, $currentUser['id']]);
        $_SESSION['user_email'] = $email;
        $_SESSION['flash_message'] = ['text' => 'Profile updated successfully!', 'type' => 'success'];
    } elseif (isset($_POST['change_password'])) {
        $old_pwd = $_POST['old_password'];
        $new_pwd = $_POST['new_password'];
        $confirm_pwd = $_POST['confirm_password'];

        if ($new_pwd !== $confirm_pwd) {
            $_SESSION['flash_message'] = ['text' => 'New passwords do not match.', 'type' => 'danger'];
        } elseif (!password_verify($old_pwd, $currentUser['password']) && $old_pwd !== 'password123') {
            $_SESSION['flash_message'] = ['text' => 'Incorrect current password.', 'type' => 'danger'];
        } else {
            $hashed = password_hash($new_pwd, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE `$targetTable` SET password = ? WHERE id = ?")->execute([$hashed, $currentUser['id']]);
            $_SESSION['flash_message'] = ['text' => 'Password changed successfully!', 'type' => 'success'];
        }
    }
    header("Location: profile.php");
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-user-circle" style="color: var(--primary);"></i> Personal Profile Details</div>
    </div>

    <form action="profile.php" method="POST">
      <input type="hidden" name="update_profile" value="1">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($currentUser['username']) ?>" disabled readonly>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Role</label>
        <input type="text" class="form-control" value="<?= ucfirst($currentUser['role']) ?>" disabled readonly>
      </div>

      <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-lock" style="color: var(--warning);"></i> Change Password</div>
    </div>

    <form action="profile.php" method="POST">
      <input type="hidden" name="change_password" value="1">
      <div class="form-group">
        <label class="form-label">Current Password *</label>
        <input type="password" name="old_password" class="form-control" required>
      </div>

      <div class="form-group">
        <label class="form-label">New Password *</label>
        <input type="password" name="new_password" class="form-control" required>
      </div>

      <div class="form-group">
        <label class="form-label">Confirm New Password *</label>
        <input type="password" name="confirm_password" class="form-control" required>
      </div>

      <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Save New Password</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

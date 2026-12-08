<?php
// admin/settings.php - System Configuration Settings
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'System Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['settings'] as $key => $val) {
        $key = sanitize($key);
        $val = sanitize($val);

        $check = $pdo->prepare("SELECT id FROM settings WHERE setting_key = ?");
        $check->execute([$key]);
        if ($check->fetch()) {
            $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?")->execute([$val, $key]);
        } else {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)")->execute([$key, $val]);
        }
    }

    $_SESSION['flash_message'] = ['text' => 'System settings updated successfully!', 'type' => 'success'];
    header("Location: settings.php");
    exit;
}

$settings = getSystemSettings();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card" style="max-width: 720px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-cog" style="color: var(--primary);"></i> Global Institution & Attendance Rules</div>
  </div>

  <form action="settings.php" method="POST">
    <div class="form-group">
      <label class="form-label">School / College Name *</label>
      <input type="text" name="settings[institution_name]" class="form-control" value="<?= htmlspecialchars($settings['institution_name'] ?? '') ?>" required>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
      <div class="form-group">
        <label class="form-label">Academic Session *</label>
        <input type="text" name="settings[academic_session]" class="form-control" value="<?= htmlspecialchars($settings['academic_session'] ?? '2025-2026') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Minimum Attendance Required (%) *</label>
        <input type="number" name="settings[min_attendance_percentage]" class="form-control" value="<?= htmlspecialchars($settings['min_attendance_percentage'] ?? '75') ?>" min="50" max="100" required>
      </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
      <div class="form-group">
        <label class="form-label">System Admin Email</label>
        <input type="email" name="settings[system_email]" class="form-control" value="<?= htmlspecialchars($settings['system_email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label">Contact Phone</label>
        <input type="text" name="settings[contact_phone]" class="form-control" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Institution Campus Address</label>
      <textarea name="settings[address]" class="form-control" rows="2"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;"><i class="fas fa-save"></i> Save System Configuration</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

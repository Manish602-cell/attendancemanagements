<?php
// student/profile.php - Student Profile & Guardian Info View
require_once __DIR__ . '/../config/auth.php';
requireRole('student');

$pageTitle = 'My Profile';
$user_id = $_SESSION['user_id'];

// Get Student Profile
$stuStmt = $pdo->prepare("
    SELECT s.*, c.class_name, c.section as class_section
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.id = ? OR s.user_id = ?
");
$stuStmt->execute([$user_id, $user_id]);
$student = $stuStmt->fetch();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-user-graduate" style="color: var(--primary);"></i> Academic & Personal Info</div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Full Name:</span><br><strong><?= htmlspecialchars($student['name'] ?? 'N/A') ?></strong></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Student ID:</span><br><code><?= htmlspecialchars($student['student_id'] ?? 'N/A') ?></code></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Roll Number:</span><br><strong>#<?= htmlspecialchars($student['roll_no'] ?? 'N/A') ?></strong></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Class & Section:</span><br><?= htmlspecialchars($student['class_name'] ?? 'N/A') ?> (Sec <?= htmlspecialchars($student['section'] ?? 'A') ?>)</div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Gender / DOB:</span><br><?= htmlspecialchars($student['gender'] ?? 'N/A') ?> / <?= htmlspecialchars($student['dob'] ?? 'N/A') ?></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Email Address:</span><br><?= htmlspecialchars($student['email'] ?? 'N/A') ?></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Personal Phone:</span><br><?= htmlspecialchars($student['phone'] ?? 'N/A') ?></div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-users" style="color: var(--success);"></i> Guardian & Contact Info</div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Parent / Guardian Name:</span><br><strong><?= htmlspecialchars($student['guardian_name'] ?? 'N/A') ?></strong></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Guardian Emergency Phone:</span><br><strong><?= htmlspecialchars($student['guardian_phone'] ?? 'N/A') ?></strong></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Residential Address:</span><br><?= htmlspecialchars($student['address'] ?? 'N/A') ?></div>
      <div><span style="color: var(--slate-500); font-size: 0.85rem;">Admission Date:</span><br><?= htmlspecialchars($student['admission_date'] ?? 'N/A') ?></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

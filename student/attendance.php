<?php
// student/attendance.php - Student Attendance History & Monthly Calendar View
require_once __DIR__ . '/../config/auth.php';
requireRole('student');

$pageTitle = 'My Attendance History';
$user_id = $_SESSION['user_id'];

// Get Student ID
$stu = $pdo->prepare("SELECT id FROM students WHERE id = ? OR user_id = ?");
$stu->execute([$user_id, $user_id]);
$student = $stu->fetch();
$student_id = $student['id'] ?? 0;

// Fetch All Attendance Logs
$logs = $pdo->query("
    SELECT a.*, sub.subject_name, sub.subject_code, t.name as teacher_name
    FROM attendance a
    JOIN subjects sub ON a.subject_id = sub.id
    LEFT JOIN teachers t ON a.teacher_id = t.id
    WHERE a.student_id = $student_id
    ORDER BY a.attendance_date DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-calendar-alt" style="color: var(--primary);"></i> Complete Attendance History Log</div>
    <button class="btn btn-sm btn-secondary" onclick="window.print()"><i class="fas fa-print"></i> Print Transcript</button>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Subject Code</th>
          <th>Subject Name</th>
          <th>Faculty</th>
          <th>Status</th>
          <th>Remarks</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" style="text-align: center; color: var(--slate-400); padding: 2rem;">No attendance history available yet.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $row): ?>
            <tr>
              <td><strong><?= date('d M Y (D)', strtotime($row['attendance_date'])) ?></strong></td>
              <td><code><?= htmlspecialchars($row['subject_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($row['subject_name']) ?></strong></td>
              <td><?= htmlspecialchars($row['teacher_name'] ?? 'Faculty') ?></td>
              <td><span class="badge badge-<?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
              <td><span style="font-size: 0.8rem; color: var(--slate-500);"><?= htmlspecialchars($row['remarks'] ?: '—') ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// teacher/students.php - Teacher Roster View of Enrolled Students
require_once __DIR__ . '/../config/auth.php';
requireRole(['teacher', 'admin']);

$pageTitle = 'My Students';
$user_id = $_SESSION['user_id'];

// Get Teacher Record
$tStmt = $pdo->prepare("SELECT id FROM teachers WHERE id = ? OR user_id = ?");
$tStmt->execute([$user_id, $user_id]);
$teacher = $tStmt->fetch();
$teacher_id = $teacher['id'] ?? 0;

// Fetch Students in Assigned Classes
$students = $pdo->query("
    SELECT s.*, c.class_name, c.section as class_section,
    (SELECT COUNT(*) FROM attendance WHERE student_id = s.id) as total_att,
    (SELECT COUNT(*) FROM attendance WHERE student_id = s.id AND status = 'Present') as present_att
    FROM students s
    JOIN classes c ON s.class_id = c.id
    WHERE c.teacher_id = $teacher_id OR s.class_id IN (SELECT class_id FROM subjects WHERE teacher_id = $teacher_id)
    ORDER BY s.roll_no ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-user-graduate" style="color: var(--primary);"></i> Enrolled Class Students</div>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Roll No</th>
          <th>Student Name</th>
          <th>Student ID</th>
          <th>Class & Section</th>
          <th>Guardian Contact</th>
          <th>Attendance Rate</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="7" style="text-align: center; color: var(--slate-400); padding: 2rem;">No students enrolled in your assigned classes.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $stu): 
            $pct = $stu['total_att'] > 0 ? round(($stu['present_att'] / $stu['total_att']) * 100, 1) : 0;
            $badgeColor = $pct >= 75 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
          ?>
            <tr>
              <td><strong>#<?= htmlspecialchars($stu['roll_no']) ?></strong></td>
              <td>
                <strong><?= htmlspecialchars($stu['name']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--slate-400);"><?= htmlspecialchars($stu['email']) ?></div>
              </td>
              <td><code><?= htmlspecialchars($stu['student_id']) ?></code></td>
              <td><?= htmlspecialchars($stu['class_name']) ?> (Sec <?= htmlspecialchars($stu['section']) ?>)</td>
              <td><?= htmlspecialchars($stu['guardian_name']) ?> (<?= htmlspecialchars($stu['guardian_phone']) ?>)</td>
              <td>
                <span class="badge badge-<?= $badgeColor ?>">
                  <?= $pct ?>% (<?= $stu['present_att'] ?>/<?= $stu['total_att'] ?>)
                </span>
              </td>
              <td><span class="badge badge-<?= $stu['status'] ?>"><?= htmlspecialchars($stu['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

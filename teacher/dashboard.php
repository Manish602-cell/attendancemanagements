<?php
// teacher/dashboard.php - Faculty / Teacher Dashboard
require_once __DIR__ . '/../config/auth.php';
requireRole('teacher');

$pageTitle = 'Teacher Dashboard';
$user_id = $_SESSION['user_id'];

// Get Teacher Record
$tStmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ? OR user_id = ?");
$tStmt->execute([$user_id, $user_id]);
$teacher = $tStmt->fetch();
$teacher_id = $teacher['id'] ?? 0;

// Metrics
$assignedClasses = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ?");
$assignedClasses->execute([$teacher_id]);
$classList = $assignedClasses->fetchAll();

$assignedSubjects = $pdo->prepare("SELECT sub.*, c.class_name, c.section FROM subjects sub JOIN classes c ON sub.class_id = c.id WHERE sub.teacher_id = ?");
$assignedSubjects->execute([$teacher_id]);
$subjectList = $assignedSubjects->fetchAll();

$totalStudents = 0;
if (!empty($classList)) {
    $classIds = array_column($classList, 'id');
    $inClause = implode(',', array_map('intval', $classIds));
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM students WHERE class_id IN ($inClause)")->fetchColumn();
}

$today = date('Y-m-d');
$todayMarked = $pdo->query("SELECT COUNT(DISTINCT subject_id) FROM attendance WHERE teacher_id = $teacher_id AND attendance_date = '$today'")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- TEACHER STATS -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-school"></i></div>
    <div>
      <div class="stat-value"><?= count($classList) ?></div>
      <div class="stat-label">Assigned Classes</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-book"></i></div>
    <div>
      <div class="stat-value"><?= count($subjectList) ?></div>
      <div class="stat-label">Assigned Subjects</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-user-graduate"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalStudents) ?></div>
      <div class="stat-label">Total Enrolled Students</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon purple"><i class="fas fa-check-double"></i></div>
    <div>
      <div class="stat-value"><?= $todayMarked ?></div>
      <div class="stat-label">Subjects Marked Today</div>
    </div>
  </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
  <!-- ASSIGNED SUBJECTS & QUICK MARK -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-clipboard-list" style="color: var(--primary);"></i> My Teaching Schedule & Courses</div>
      <a href="attendance.php" class="btn btn-sm btn-primary"><i class="fas fa-pen"></i> Mark Attendance</a>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Subject Code</th>
            <th>Subject Name</th>
            <th>Class Section</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($subjectList)): ?>
            <tr><td colspan="4" style="text-align: center; color: var(--slate-400);">No subjects currently assigned.</td></tr>
          <?php else: ?>
            <?php foreach ($subjectList as $sub): ?>
              <tr>
                <td><code><?= htmlspecialchars($sub['subject_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($sub['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars($sub['class_name']) ?> (Sec <?= htmlspecialchars($sub['section']) ?>)</td>
                <td>
                  <a href="attendance.php?class_id=<?= $sub['class_id'] ?>&subject_id=<?= $sub['id'] ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-check"></i> Take Attendance
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- TEACHER PROFILE CARD SUMMARY -->
  <div class="card" style="text-align: center;">
    <div style="width: 80px; height: 80px; border-radius: 50%; background-color: var(--primary); color: #fff; font-size: 2rem; font-weight: 800; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
      <?= strtoupper(substr($teacher['name'] ?? 'F', 0, 1)) ?>
    </div>
    <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--navy);"><?= htmlspecialchars($teacher['name'] ?? 'Faculty Member') ?></h3>
    <p style="font-size: 0.85rem; color: var(--slate-500); margin-bottom: 1rem;"><?= htmlspecialchars($teacher['department'] ?? 'Department') ?></p>
    
    <div style="background-color: var(--slate-100); padding: 1rem; border-radius: var(--radius-lg); font-size: 0.82rem; text-align: left;">
      <div style="margin-bottom: 0.5rem;"><strong>Teacher ID:</strong> <?= htmlspecialchars($teacher['teacher_id'] ?? 'N/A') ?></div>
      <div style="margin-bottom: 0.5rem;"><strong>Qualification:</strong> <?= htmlspecialchars($teacher['qualification'] ?? 'N/A') ?></div>
      <div><strong>Email:</strong> <?= htmlspecialchars($teacher['email'] ?? 'N/A') ?></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

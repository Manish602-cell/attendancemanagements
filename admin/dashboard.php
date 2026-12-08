<?php
// admin/dashboard.php - Comprehensive Admin Dashboard
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Admin Overview Dashboard';

// Calculate Real-Time Metrics from Database
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalClasses  = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$totalSubjects = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();

// Today's Attendance Metrics
$todayDate = date('Y-m-d');
$todayTotal  = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$todayDate'")->fetchColumn();
$todayPresent = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$todayDate' AND status = 'Present'")->fetchColumn();
$todayAbsent  = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$todayDate' AND status = 'Absent'")->fetchColumn();
$todayLate    = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$todayDate' AND status = 'Late'")->fetchColumn();

$todayPercentage = $todayTotal > 0 ? round(($todayPresent / $todayTotal) * 100, 1) : 0;

// Fetch 7-Day Attendance Trends for Bar Chart
$chartDates = [];
$chartPresent = [];
$chartAbsent = [];

for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartDates[] = date('M d', strtotime($d));
    $p = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$d' AND status = 'Present'")->fetchColumn();
    $a = $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$d' AND status = 'Absent'")->fetchColumn();
    $chartPresent[] = (int)$p;
    $chartAbsent[]  = (int)$a;
}

// Fetch Recent Attendance Activity Log
$recentAttendance = $pdo->query("
    SELECT a.*, s.name as student_name, s.roll_no, c.class_name, c.section, sub.subject_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN classes c ON a.class_id = c.id
    JOIN subjects sub ON a.subject_id = sub.id
    ORDER BY a.created_at DESC LIMIT 5
")->fetchAll();

// Fetch Recently Enrolled Students
$recentStudents = $pdo->query("
    SELECT s.*, c.class_name, c.section 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    ORDER BY s.id DESC LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- STATS GRID -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalStudents) ?></div>
      <div class="stat-label">Total Students</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-chalkboard-teacher"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalTeachers) ?></div>
      <div class="stat-label">Total Teachers</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon purple"><i class="fas fa-school"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalClasses) ?></div>
      <div class="stat-label">Total Classes</div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-book"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalSubjects) ?></div>
      <div class="stat-label">Total Subjects</div>
    </div>
  </div>
</div>

<!-- TODAY ATTENDANCE OVERVIEW ROW -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
  <div class="card" style="margin-bottom: 0;">
    <div class="card-header">
      <div class="card-title">
        <i class="fas fa-chart-bar" style="color: var(--primary);"></i> 7-Day Attendance Trend Analysis
      </div>
      <a href="reports.php" class="btn btn-sm btn-secondary">Full Reports</a>
    </div>
    <div style="height: 220px; position: relative;">
      <canvas id="trendChart" style="width: 100%; height: 100%;"></canvas>
    </div>
  </div>

  <div class="card" style="margin-bottom: 0; text-align: center; display: flex; flex-direction: column; justify-content: center;">
    <div class="card-title" style="justify-content: center; margin-bottom: 1rem;">
      Today's Attendance Rate
    </div>
    <div style="position: relative; width: 140px; height: 140px; margin: 0 auto;">
      <canvas id="todayDonut" width="140" height="140"></canvas>
    </div>
    <div style="margin-top: 1rem; display: flex; justify-content: space-around; font-size: 0.85rem; font-weight: 700;">
      <span style="color: var(--success);"><i class="fas fa-circle"></i> Present: <?= $todayPresent ?></span>
      <span style="color: var(--danger);"><i class="fas fa-circle"></i> Absent: <?= $todayAbsent ?></span>
      <span style="color: var(--warning);"><i class="fas fa-circle"></i> Late: <?= $todayLate ?></span>
    </div>
  </div>
</div>

<!-- QUICK ACTIONS & DATA TABLES -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
  <!-- Recent Attendance Activity -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-history" style="color: var(--primary);"></i> Recent Attendance Activity</div>
      <a href="attendance.php" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Take Attendance</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Class</th>
            <th>Subject</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentAttendance)): ?>
            <tr><td colspan="4" style="text-align: center; color: var(--slate-400);">No attendance recorded today.</td></tr>
          <?php else: ?>
            <?php foreach ($recentAttendance as $att): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($att['student_name']) ?></strong>
                  <div style="font-size: 0.75rem; color: var(--slate-400);">Roll: <?= htmlspecialchars($att['roll_no']) ?></div>
                </td>
                <td><?= htmlspecialchars($att['class_name']) ?> (<?= htmlspecialchars($att['section']) ?>)</td>
                <td><?= htmlspecialchars($att['subject_name']) ?></td>
                <td>
                  <span class="badge badge-<?= strtolower($att['status']) ?>"><?= htmlspecialchars($att['status']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recently Added Students -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-user-plus" style="color: var(--success);"></i> Recently Added Students</div>
      <a href="students.php" class="btn btn-sm btn-secondary">Manage Students</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Student ID</th>
            <th>Name</th>
            <th>Class</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentStudents)): ?>
            <tr><td colspan="4" style="text-align: center; color: var(--slate-400);">No students added yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentStudents as $stu): ?>
              <tr>
                <td><code><?= htmlspecialchars($stu['student_id']) ?></code></td>
                <td>
                  <strong><?= htmlspecialchars($stu['name']) ?></strong>
                  <div style="font-size: 0.75rem; color: var(--slate-400);"><?= htmlspecialchars($stu['email']) ?></div>
                </td>
                <td><?= htmlspecialchars($stu['class_name'] ?? 'N/A') ?> (<?= htmlspecialchars($stu['section'] ?? '') ?>)</td>
                <td><span class="badge badge-<?= $stu['status'] ?>"><?= htmlspecialchars($stu['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  renderAttendanceBarChart('trendChart', 
    <?= json_encode($chartDates) ?>, 
    <?= json_encode($chartPresent) ?>, 
    <?= json_encode($chartAbsent) ?>
  );

  renderDonutPercentage('todayDonut', <?= $todayPercentage ?>);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

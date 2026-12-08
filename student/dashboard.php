<?php
// student/dashboard.php - Student Portal Overview Dashboard
require_once __DIR__ . '/../config/auth.php';
requireRole('student');

$pageTitle = 'Student Portal Dashboard';
$user_id = $_SESSION['user_id'];

// Get Student Profile
$stuStmt = $pdo->prepare("
    SELECT s.*, c.class_name, c.section as class_section, t.name as class_teacher_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN teachers t ON c.teacher_id = t.id
    WHERE s.id = ? OR s.user_id = ?
");
$stuStmt->execute([$user_id, $user_id]);
$student = $stuStmt->fetch();
$student_id = $student['id'] ?? 0;

// Fetch Attendance Breakdown
$totalAtt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = $student_id")->fetchColumn();
$presentAtt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND status = 'Present'")->fetchColumn();
$absentAtt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND status = 'Absent'")->fetchColumn();
$lateAtt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND status = 'Late'")->fetchColumn();
$leaveAtt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND status = 'Leave'")->fetchColumn();

$overallPct = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100, 1) : 0;
$settings = getSystemSettings();
$minReqPct = (float)($settings['min_attendance_percentage'] ?? 75);

// Fetch Subject-Wise Attendance Breakdown
$subjectStats = $pdo->query("
    SELECT sub.id, sub.subject_name, sub.subject_code, t.name as teacher_name,
    (SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND subject_id = sub.id) as total_classes,
    (SELECT COUNT(*) FROM attendance WHERE student_id = $student_id AND subject_id = sub.id AND status = 'Present') as present_classes
    FROM subjects sub
    LEFT JOIN teachers t ON sub.teacher_id = t.id
    WHERE sub.class_id = " . (int)($student['class_id'] ?? 0) . "
")->fetchAll();

// Fetch Recent Logs
$recentLogs = $pdo->query("
    SELECT a.*, sub.subject_name
    FROM attendance a
    JOIN subjects sub ON a.subject_id = sub.id
    WHERE a.student_id = $student_id
    ORDER BY a.attendance_date DESC LIMIT 7
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- LOW ATTENDANCE ALERT WARNING -->
<?php if ($overallPct < $minReqPct): ?>
  <div class="toast danger" style="position: static; margin-bottom: 1.5rem; width: 100%; box-shadow: none; border-radius: var(--radius-xl);">
    <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>
    <div>
      <div style="font-size: 0.95rem; font-weight: 700;">Low Attendance Alert!</div>
      <div style="font-size: 0.85rem;">Your attendance is currently <strong><?= $overallPct ?>%</strong>, which is below the required institution threshold of <strong><?= $minReqPct ?>%</strong>. Please contact your class teacher.</div>
    </div>
  </div>
<?php endif; ?>

<!-- STUDENT PROFILE HEADER CARD -->
<div class="card" style="background: linear-gradient(135deg, var(--navy), #1e293b); color: #ffffff; padding: 2rem;">
  <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
    <div style="display: flex; align-items: center; gap: 1.25rem;">
      <div style="width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), #3b82f6); color: #fff; font-size: 2rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);">
        <?= strtoupper(substr($student['name'] ?? 'S', 0, 1)) ?>
      </div>
      <div>
        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 0.2rem; color: #ffffff;"><?= htmlspecialchars($student['name'] ?? 'Student') ?></h2>
        <div style="font-size: 0.88rem; color: var(--slate-400);">
          Roll No: <strong>#<?= htmlspecialchars($student['roll_no'] ?? 'N/A') ?></strong> | Student ID: <code><?= htmlspecialchars($student['student_id'] ?? 'N/A') ?></code>
        </div>
        <div style="font-size: 0.85rem; color: var(--slate-300); margin-top: 0.35rem;">
          Class: <strong><?= htmlspecialchars($student['class_name'] ?? 'N/A') ?> (Sec <?= htmlspecialchars($student['section'] ?? 'A') ?>)</strong> | Faculty Advisor: <?= htmlspecialchars($student['class_teacher_name'] ?? 'Dr. Rajesh Sharma') ?>
        </div>
      </div>
    </div>

    <!-- GAUGING CIRCLE -->
    <div style="text-align: center; background: rgba(255, 255, 255, 0.08); padding: 1rem 1.5rem; border-radius: var(--radius-xl); backdrop-filter: blur(4px);">
      <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--slate-400); font-weight: 700;">Overall Percentage</div>
      <div style="font-size: 2.2rem; font-weight: 800; color: <?= $overallPct >= $minReqPct ? '#10b981' : '#ef4444' ?>; margin-top: 0.2rem;">
        <?= $overallPct ?>%
      </div>
      <div style="font-size: 0.75rem; color: var(--slate-300);"><?= $presentAtt ?> Present of <?= $totalAtt ?> Total Sessions</div>
    </div>
  </div>
</div>

<!-- METRICS STATS -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
    <div>
      <div class="stat-value"><?= $presentAtt ?></div>
      <div class="stat-label">Present Sessions</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
    <div>
      <div class="stat-value"><?= $absentAtt ?></div>
      <div class="stat-label">Absent Sessions</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-user-clock"></i></div>
    <div>
      <div class="stat-value"><?= $lateAtt ?></div>
      <div class="stat-label">Late Arrivals</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-calendar-minus"></i></div>
    <div>
      <div class="stat-value"><?= $leaveAtt ?></div>
      <div class="stat-label">Approved Leave</div>
    </div>
  </div>
</div>

<!-- SUBJECT-WISE BREAKDOWN TABLE & RECENT LOGS -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-book-open" style="color: var(--primary);"></i> Subject-Wise Attendance Breakdown</div>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Subject Code</th>
            <th>Subject Name</th>
            <th>Instructor</th>
            <th>Classes Attended</th>
            <th>Percentage</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($subjectStats)): ?>
            <tr><td colspan="5" style="text-align: center; color: var(--slate-400);">No subjects assigned for your class.</td></tr>
          <?php else: ?>
            <?php foreach ($subjectStats as $sub): 
              $sPct = $sub['total_classes'] > 0 ? round(($sub['present_classes'] / $sub['total_classes']) * 100, 1) : 0;
              $sBadge = $sPct >= 75 ? 'success' : ($sPct >= 60 ? 'warning' : 'danger');
            ?>
              <tr>
                <td><code><?= htmlspecialchars($sub['subject_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($sub['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars($sub['teacher_name'] ?? 'N/A') ?></td>
                <td><strong><?= $sub['present_classes'] ?> / <?= $sub['total_classes'] ?></strong></td>
                <td>
                  <span class="badge badge-<?= $sBadge ?>"><?= $sPct ?>%</span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-history" style="color: var(--primary);"></i> Recent Records</div>
      <a href="attendance.php" class="btn btn-sm btn-secondary">Full Calendar</a>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
      <?php if (empty($recentLogs)): ?>
        <div style="text-align: center; color: var(--slate-400);">No recent attendance logs.</div>
      <?php else: ?>
        <?php foreach ($recentLogs as $log): ?>
          <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.85rem; border-radius: var(--radius-md); background-color: var(--slate-100);">
            <div>
              <div style="font-weight: 700; font-size: 0.85rem; color: var(--navy);"><?= htmlspecialchars($log['subject_name']) ?></div>
              <div style="font-size: 0.75rem; color: var(--slate-500);"><?= date('M d, Y', strtotime($log['attendance_date'])) ?></div>
            </div>
            <span class="badge badge-<?= strtolower($log['status']) ?>"><?= htmlspecialchars($log['status']) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

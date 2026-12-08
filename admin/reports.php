<?php
// admin/reports.php - Comprehensive Attendance Reports Generator
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'teacher']);

$pageTitle = 'Attendance Reports & Analytics';

// Fetch Filter Options
$classes = $pdo->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_name ASC")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects WHERE status = 'active' ORDER BY subject_name ASC")->fetchAll();
$studentsList = $pdo->query("SELECT id, name, roll_no, student_id FROM students WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Get Selected Filters
$filter_class = (int)($_GET['class_id'] ?? 0);
$filter_subject = (int)($_GET['subject_id'] ?? 0);
$filter_student = (int)($_GET['student_id'] ?? 0);
$start_date = sanitize($_GET['start_date'] ?? date('Y-m-01')); // Default first of current month
$end_date = sanitize($_GET['end_date'] ?? date('Y-m-d'));

// Build Dynamic SQL Query
$query = "
    SELECT a.*, s.name as student_name, s.roll_no, s.student_id as stu_code,
           c.class_name, c.section, sub.subject_name, sub.subject_code, t.name as teacher_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN classes c ON a.class_id = c.id
    JOIN subjects sub ON a.subject_id = sub.id
    LEFT JOIN teachers t ON a.teacher_id = t.id
    WHERE a.attendance_date BETWEEN ? AND ?
";

$params = [$start_date, $end_date];

if ($filter_class > 0) {
    $query .= " AND a.class_id = ?";
    $params[] = $filter_class;
}
if ($filter_subject > 0) {
    $query .= " AND a.subject_id = ?";
    $params[] = $filter_subject;
}
if ($filter_student > 0) {
    $query .= " AND a.student_id = ?";
    $params[] = $filter_student;
}

$query .= " ORDER BY a.attendance_date DESC, s.roll_no ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reportData = $stmt->fetchAll();

// Calculate Summary Statistics
$totalRecords = count($reportData);
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
$leaveCount = 0;

foreach ($reportData as $row) {
    if ($row['status'] === 'Present') $presentCount++;
    elseif ($row['status'] === 'Absent') $absentCount++;
    elseif ($row['status'] === 'Late') $lateCount++;
    elseif ($row['status'] === 'Leave') $leaveCount++;
}

$overallPct = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card no-print">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-filter" style="color: var(--primary);"></i> Report Filters</div>
  </div>

  <form method="GET" action="reports.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
    <div>
      <label class="form-label">Start Date</label>
      <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>">
    </div>
    <div>
      <label class="form-label">End Date</label>
      <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>">
    </div>
    <div>
      <label class="form-label">Class</label>
      <select name="class_id" class="form-select">
        <option value="0">All Classes</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['class_name']) ?> (Sec <?= htmlspecialchars($c['section']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">Subject</label>
      <select name="subject_id" class="form-select">
        <option value="0">All Subjects</option>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $filter_subject == $s['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['subject_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">Student</label>
      <select name="student_id" class="form-select">
        <option value="0">All Students</option>
        <?php foreach ($studentsList as $stu): ?>
          <option value="<?= $stu['id'] ?>" <?= $filter_student == $stu['id'] ? 'selected' : '' ?>>
            #<?= htmlspecialchars($stu['roll_no']) ?> - <?= htmlspecialchars($stu['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
      <button type="submit" class="btn btn-primary" style="flex: 1;"><i class="fas fa-search"></i> Generate</button>
      <a href="reports.php" class="btn btn-secondary">Reset</a>
    </div>
  </form>
</div>

<!-- REPORT METRICS SUMMARY -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-list-alt"></i></div>
    <div>
      <div class="stat-value"><?= number_format($totalRecords) ?></div>
      <div class="stat-label">Total Logs</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
    <div>
      <div class="stat-value"><?= number_format($presentCount) ?></div>
      <div class="stat-label">Present</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
    <div>
      <div class="stat-value"><?= number_format($absentCount) ?></div>
      <div class="stat-label">Absent</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
    <div>
      <div class="stat-value"><?= number_format($lateCount) ?> / <?= number_format($leaveCount) ?></div>
      <div class="stat-label">Late / Leave</div>
    </div>
  </div>
</div>

<!-- REPORT TABLE CARD -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-file-invoice" style="color: var(--primary);"></i> Attendance Summary Report
      <span class="badge badge-present" style="margin-left: 0.5rem;"><?= $overallPct ?>% Overall Rate</span>
    </div>
    <div style="display: flex; gap: 0.5rem;" class="no-print">
      <button class="btn btn-sm btn-secondary" onclick="exportTableToCSV('reportTable', 'Attendance_Report_<?= date('Y-m-d') ?>.csv')">
        <i class="fas fa-file-csv"></i> Export CSV
      </button>
      <button class="btn btn-sm btn-primary" onclick="printReport()">
        <i class="fas fa-print"></i> Print Report
      </button>
    </div>
  </div>

  <div style="font-size: 0.85rem; color: var(--slate-500); margin-bottom: 1rem;">
    Showing report records from <strong><?= date('d M Y', strtotime($start_date)) ?></strong> to <strong><?= date('d M Y', strtotime($end_date)) ?></strong>.
  </div>

  <div class="table-responsive">
    <table class="table" id="reportTable">
      <thead>
        <tr>
          <th>Date</th>
          <th>Student ID</th>
          <th>Roll No</th>
          <th>Student Name</th>
          <th>Class & Section</th>
          <th>Subject</th>
          <th>Status</th>
          <th>Remarks</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reportData)): ?>
          <tr><td colspan="8" style="text-align: center; color: var(--slate-400); padding: 2rem;">No attendance logs match the specified criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($reportData as $row): ?>
            <tr>
              <td><strong><?= date('Y-m-d', strtotime($row['attendance_date'])) ?></strong></td>
              <td><code><?= htmlspecialchars($row['stu_code']) ?></code></td>
              <td>#<?= htmlspecialchars($row['roll_no']) ?></td>
              <td><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
              <td><?= htmlspecialchars($row['class_name']) ?> (Sec <?= htmlspecialchars($row['section']) ?>)</td>
              <td><?= htmlspecialchars($row['subject_name']) ?></td>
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

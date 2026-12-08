<?php
// admin/attendance.php - Smart Attendance Taking & Editing Engine
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'teacher']);

$pageTitle = 'Mark Attendance';

// Process Attendance Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $class_id = (int)$_POST['class_id'];
    $subject_id = (int)$_POST['subject_id'];
    $attendance_date = sanitize($_POST['attendance_date']);
    $teacher_id = ($_SESSION['user_role'] === 'teacher') ? (int)$_SESSION['user_id'] : null;
    $attendance_records = $_POST['attendance'] ?? []; // [student_id => status]
    $remarks_records = $_POST['remarks'] ?? []; // [student_id => remark]

    if (empty($class_id) || empty($subject_id) || empty($attendance_date)) {
        $_SESSION['flash_message'] = ['text' => 'Please select Class, Subject, and Date.', 'type' => 'danger'];
    } else {
        $savedCount = 0;
        foreach ($attendance_records as $student_id => $status) {
            $student_id = (int)$student_id;
            $status = sanitize($status);
            $remark = sanitize($remarks_records[$student_id] ?? '');

            // Upsert Attendance Record (Prevent duplicate errors)
            $checkStmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND subject_id = ? AND attendance_date = ?");
            $checkStmt->execute([$student_id, $class_id, $subject_id, $attendance_date]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                $updateStmt = $pdo->prepare("UPDATE attendance SET status = ?, remarks = ?, teacher_id = ? WHERE id = ?");
                $updateStmt->execute([$status, $remark, $teacher_id, $existing['id']]);
            } else {
                $insertStmt = $pdo->prepare("INSERT INTO attendance (student_id, class_id, subject_id, teacher_id, attendance_date, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insertStmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $attendance_date, $status, $remark]);
            }
            $savedCount++;
        }

        $_SESSION['flash_message'] = ['text' => "Attendance saved successfully for $savedCount students on $attendance_date!", 'type' => 'success'];
        header("Location: attendance.php?class_id=$class_id&subject_id=$subject_id&attendance_date=$attendance_date");
        exit;
    }
}

// Fetch Selection Filters
$classes = $pdo->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_name ASC")->fetchAll();
$selected_class_id = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$selected_date = sanitize($_GET['attendance_date'] ?? date('Y-m-d'));

$subjects = [];
if ($selected_class_id > 0) {
    $sStmt = $pdo->prepare("SELECT * FROM subjects WHERE class_id = ? AND status = 'active'");
    $sStmt->execute([$selected_class_id]);
    $subjects = $sStmt->fetchAll();
}
$selected_subject_id = (int)($_GET['subject_id'] ?? ($subjects[0]['id'] ?? 0));

// Fetch Students & Existing Attendance for Selected Criteria
$students = [];
$existingAttendance = [];

if ($selected_class_id > 0) {
    $stuStmt = $pdo->prepare("SELECT * FROM students WHERE class_id = ? AND status = 'active' ORDER BY roll_no ASC");
    $stuStmt->execute([$selected_class_id]);
    $students = $stuStmt->fetchAll();

    if ($selected_subject_id > 0) {
        $attStmt = $pdo->prepare("SELECT student_id, status, remarks FROM attendance WHERE class_id = ? AND subject_id = ? AND attendance_date = ?");
        $attStmt->execute([$selected_class_id, $selected_subject_id, $selected_date]);
        while ($row = $attStmt->fetch()) {
            $existingAttendance[$row['student_id']] = $row;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-clipboard-check" style="color: var(--primary);"></i> Attendance Register</div>
    <div style="font-size: 0.85rem; color: var(--slate-500); font-weight: 600;">
      Today: <?= date('d M Y') ?>
    </div>
  </div>

  <!-- FILTER SELECTION FORM -->
  <form method="GET" action="attendance.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; background-color: var(--slate-100); padding: 1.25rem; border-radius: var(--radius-lg);">
    <div>
      <label class="form-label">Select Class *</label>
      <select name="class_id" class="form-select" onchange="this.form.submit()">
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $selected_class_id == $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['class_name']) ?> (Sec <?= htmlspecialchars($c['section']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="form-label">Select Subject *</label>
      <select name="subject_id" class="form-select" onchange="this.form.submit()">
        <?php if (empty($subjects)): ?>
          <option value="0">No Subjects Available</option>
        <?php else: ?>
          <?php foreach ($subjects as $sub): ?>
            <option value="<?= $sub['id'] ?>" <?= $selected_subject_id == $sub['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($sub['subject_name']) ?> (<?= htmlspecialchars($sub['subject_code']) ?>)
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>

    <div>
      <label class="form-label">Attendance Date *</label>
      <input type="date" name="attendance_date" class="form-control" value="<?= htmlspecialchars($selected_date) ?>" onchange="this.form.submit()">
    </div>

    <div style="display: flex; align-items: flex-end;">
      <button type="submit" class="btn btn-secondary" style="width: 100%;"><i class="fas fa-filter"></i> Load Register</button>
    </div>
  </form>

  <?php if (empty($students)): ?>
    <div style="text-align: center; padding: 3rem; color: var(--slate-500);">
      <i class="fas fa-users-slash" style="font-size: 2.5rem; color: var(--slate-300); margin-bottom: 0.75rem;"></i>
      <p>No active students found in this class section.</p>
    </div>
  <?php else: ?>
    <!-- ATTENDANCE TAKING FORM -->
    <form action="attendance.php" method="POST">
      <input type="hidden" name="save_attendance" value="1">
      <input type="hidden" name="class_id" value="<?= $selected_class_id ?>">
      <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
      <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selected_date) ?>">

      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
          <span style="font-weight: 700; color: var(--navy);"><?= count($students) ?> Students Enrolled</span>
          <?php if (!empty($existingAttendance)): ?>
            <span class="badge badge-present" style="margin-left: 0.5rem;"><i class="fas fa-check-circle"></i> Records Loaded (Editable)</span>
          <?php else: ?>
            <span class="badge badge-late" style="margin-left: 0.5rem;"><i class="fas fa-edit"></i> New Entry</span>
          <?php endif; ?>
        </div>
        <div style="display: flex; gap: 0.5rem;">
          <button type="button" class="btn btn-sm btn-success" id="markAllPresentBtn"><i class="fas fa-check-double"></i> Mark All Present</button>
          <button type="button" class="btn btn-sm btn-danger" id="markAllAbsentBtn"><i class="fas fa-times-circle"></i> Mark All Absent</button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th style="width: 80px;">Roll No</th>
              <th>Student Name</th>
              <th>Student ID</th>
              <th style="text-align: center;">Attendance Marking</th>
              <th>Remarks / Note</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $stu): 
              $currentStatus = $existingAttendance[$stu['id']]['status'] ?? 'Present';
              $currentRemark = $existingAttendance[$stu['id']]['remarks'] ?? '';
            ?>
              <tr>
                <td><strong>#<?= htmlspecialchars($stu['roll_no']) ?></strong></td>
                <td>
                  <strong><?= htmlspecialchars($stu['name']) ?></strong>
                  <div style="font-size: 0.75rem; color: var(--slate-400);"><?= htmlspecialchars($stu['email']) ?></div>
                </td>
                <td><code><?= htmlspecialchars($stu['student_id']) ?></code></td>
                <td>
                  <div class="attendance-options" style="justify-content: center;">
                    <label>
                      <input type="radio" class="attendance-radio" name="attendance[<?= $stu['id'] ?>]" value="Present" <?= $currentStatus === 'Present' ? 'checked' : '' ?>>
                      <span class="attendance-label">P</span>
                    </label>
                    <label>
                      <input type="radio" class="attendance-radio" name="attendance[<?= $stu['id'] ?>]" value="Absent" <?= $currentStatus === 'Absent' ? 'checked' : '' ?>>
                      <span class="attendance-label">A</span>
                    </label>
                    <label>
                      <input type="radio" class="attendance-radio" name="attendance[<?= $stu['id'] ?>]" value="Late" <?= $currentStatus === 'Late' ? 'checked' : '' ?>>
                      <span class="attendance-label">L</span>
                    </label>
                    <label>
                      <input type="radio" class="attendance-radio" name="attendance[<?= $stu['id'] ?>]" value="Leave" <?= $currentStatus === 'Leave' ? 'checked' : '' ?>>
                      <span class="attendance-label">V</span>
                    </label>
                  </div>
                </td>
                <td>
                  <input type="text" name="remarks[<?= $stu['id'] ?>]" class="form-control" style="padding: 0.35rem 0.6rem; font-size: 0.8rem;" placeholder="Optional remark" value="<?= htmlspecialchars($currentRemark) ?>">
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
        <button type="reset" class="btn btn-secondary"><i class="fas fa-undo"></i> Reset Form</button>
        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;"><i class="fas fa-save"></i> Save Attendance Record</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

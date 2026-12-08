<?php
// admin/students.php - Complete Student Management System
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Student Management';

// Handle Student Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_student') {
    $student_id = sanitize($_POST['student_id']);
    $roll_no = sanitize($_POST['roll_no']);
    $name = sanitize($_POST['name']);
    $gender = sanitize($_POST['gender']);
    $dob = sanitize($_POST['dob']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $guardian_name = sanitize($_POST['guardian_name']);
    $guardian_phone = sanitize($_POST['guardian_phone']);
    $class_id = (int)$_POST['class_id'];
    $section = sanitize($_POST['section']);
    $admission_date = sanitize($_POST['admission_date']);
    $username = sanitize($_POST['username'] ?? '') ?: strtolower(explode('@', $email)[0]);
    $password = password_hash($_POST['password'] ?? 'password123', PASSWORD_DEFAULT);

    try {
        // Insert Student directly with credentials
        $sStmt = $pdo->prepare("INSERT INTO students (student_id, roll_no, name, username, password, gender, dob, email, phone, address, guardian_name, guardian_phone, class_id, section, admission_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $sStmt->execute([$student_id, $roll_no, $name, $username, $password, $gender, $dob, $email, $phone, $address, $guardian_name, $guardian_phone, $class_id, $section, $admission_date]);

        $_SESSION['flash_message'] = ['text' => 'Student added successfully!', 'type' => 'success'];
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = ['text' => 'Error: ' . $e->getMessage(), 'type' => 'danger'];
    }
    header("Location: students.php");
    exit;
}

// Handle Student Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_student') {
    $id = (int)$_POST['id'];
    $name = sanitize($_POST['name']);
    $roll_no = sanitize($_POST['roll_no']);
    $phone = sanitize($_POST['phone']);
    $guardian_name = sanitize($_POST['guardian_name']);
    $guardian_phone = sanitize($_POST['guardian_phone']);
    $class_id = (int)$_POST['class_id'];
    $section = sanitize($_POST['section']);
    $status = sanitize($_POST['status']);

    $stmt = $pdo->prepare("UPDATE students SET name = ?, roll_no = ?, phone = ?, guardian_name = ?, guardian_phone = ?, class_id = ?, section = ?, status = ? WHERE id = ?");
    $stmt->execute([$name, $roll_no, $phone, $guardian_name, $guardian_phone, $class_id, $section, $status, $id]);

    $_SESSION['flash_message'] = ['text' => 'Student details updated!', 'type' => 'success'];
    header("Location: students.php");
    exit;
}

// Handle Delete Student
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$delete_id]);

    $_SESSION['flash_message'] = ['text' => 'Student deleted.', 'type' => 'warning'];
    header("Location: students.php");
    exit;
}

// Fetch Classes for Select Dropdown
$classes = $pdo->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_name ASC")->fetchAll();

// Search & Filter Query
$search = sanitize($_GET['search'] ?? '');
$filter_class = (int)($_GET['class_id'] ?? 0);

$query = "
    SELECT s.*, c.class_name, c.section as class_section,
    (SELECT COUNT(*) FROM attendance WHERE student_id = s.id) as total_att,
    (SELECT COUNT(*) FROM attendance WHERE student_id = s.id AND status = 'Present') as present_att
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE 1=1
";

$params = [];
if (!empty($search)) {
    $query .= " AND (s.name LIKE ? OR s.student_id LIKE ? OR s.roll_no LIKE ? OR s.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter_class > 0) {
    $query .= " AND s.class_id = ?";
    $params[] = $filter_class;
}

$query .= " ORDER BY s.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-user-graduate" style="color: var(--primary);"></i> Student Records</div>
    <button class="btn btn-primary" data-modal-target="addStudentModal"><i class="fas fa-plus"></i> Add New Student</button>
  </div>

  <!-- SEARCH & FILTERS -->
  <form method="GET" action="students.php" style="display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 220px;">
      <input type="text" name="search" class="form-control" placeholder="Search by Name, Roll No, Student ID..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div style="width: 200px;">
      <select name="class_id" class="form-select" onchange="this.form.submit()">
        <option value="0">All Classes</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['class_name']) ?> (Sec <?= htmlspecialchars($c['section']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i> Filter</button>
    <?php if (!empty($search) || $filter_class > 0): ?>
      <a href="students.php" class="btn btn-secondary">Clear</a>
    <?php endif; ?>
  </form>

  <!-- STUDENTS TABLE -->
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Student ID</th>
          <th>Name & Email</th>
          <th>Roll No</th>
          <th>Class & Section</th>
          <th>Guardian Phone</th>
          <th>Attendance %</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="8" style="text-align: center; color: var(--slate-400); padding: 2rem;">No student records found matching search.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $stu): 
            $pct = $stu['total_att'] > 0 ? round(($stu['present_att'] / $stu['total_att']) * 100, 1) : 0;
            $badgeColor = $pct >= 75 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
          ?>
            <tr>
              <td><code><?= htmlspecialchars($stu['student_id']) ?></code></td>
              <td>
                <strong><?= htmlspecialchars($stu['name']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--slate-500);"><?= htmlspecialchars($stu['email']) ?></div>
              </td>
              <td><strong>#<?= htmlspecialchars($stu['roll_no']) ?></strong></td>
              <td><?= htmlspecialchars($stu['class_name'] ?? 'N/A') ?> (<?= htmlspecialchars($stu['section']) ?>)</td>
              <td><?= htmlspecialchars($stu['guardian_phone']) ?></td>
              <td>
                <span class="badge badge-<?= $badgeColor ?>">
                  <?= $pct ?>% (<?= $stu['present_att'] ?>/<?= $stu['total_att'] ?>)
                </span>
              </td>
              <td><span class="badge badge-<?= $stu['status'] ?>"><?= htmlspecialchars($stu['status']) ?></span></td>
              <td style="text-align: right; white-space: nowrap;">
                <button class="btn btn-sm btn-secondary" onclick='openEditModal(<?= json_encode($stu) ?>)' title="Edit Student">
                  <i class="fas fa-edit"></i>
                </button>
                <a href="students.php?delete_id=<?= $stu['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student record?');" title="Delete Student">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD STUDENT MODAL -->
<div class="modal-overlay" id="addStudentModal">
  <div class="modal-content" style="max-width: 680px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-user-plus"></i> Add New Student</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="students.php" method="POST">
      <input type="hidden" name="action" value="add_student">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Student ID *</label>
          <input type="text" name="student_id" class="form-control" value="STU-2025-<?= sprintf('%02d', rand(10, 99)) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Roll Number *</label>
          <input type="text" name="roll_no" class="form-control" placeholder="e.g. 106" required>
        </div>
        <div class="form-group" style="grid-column: span 2;">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Rohan Sharma" required>
        </div>
        <div class="form-group">
          <label class="form-label">Gender *</label>
          <select name="gender" class="form-select" required>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth *</label>
          <input type="date" name="dob" class="form-control" value="2004-01-01" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" placeholder="student@college.edu" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number *</label>
          <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210" required>
        </div>
        <div class="form-group">
          <label class="form-label">Class Assignment *</label>
          <select name="class_id" class="form-select" required>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?> (Sec <?= htmlspecialchars($c['section']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Section *</label>
          <input type="text" name="section" class="form-control" value="A" required>
        </div>
        <div class="form-group">
          <label class="form-label">Guardian Name *</label>
          <input type="text" name="guardian_name" class="form-control" placeholder="Parent/Guardian Name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Guardian Phone *</label>
          <input type="text" name="guardian_phone" class="form-control" placeholder="+91 98000 00000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Full Address</label>
          <input type="text" name="address" class="form-control" placeholder="City, State, Pincode">
        </div>
        <div class="form-group">
          <label class="form-label">Initial Password *</label>
          <input type="password" name="password" class="form-control" value="password123" required>
        </div>
        <input type="hidden" name="admission_date" value="<?= date('Y-m-d') ?>">
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Student</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT STUDENT MODAL -->
<div class="modal-overlay" id="editStudentModal">
  <div class="modal-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-user-edit"></i> Edit Student Record</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="students.php" method="POST">
      <input type="hidden" name="action" value="edit_student">
      <input type="hidden" name="id" id="edit_id">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" id="edit_name" class="form-control" required>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Roll Number</label>
          <input type="text" name="roll_no" id="edit_roll_no" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" id="edit_phone" class="form-control" required>
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Class</label>
          <select name="class_id" id="edit_class_id" class="form-select" required>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Section</label>
          <input type="text" name="section" id="edit_section" class="form-control" required>
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Guardian Name</label>
          <input type="text" name="guardian_name" id="edit_guardian_name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Guardian Phone</label>
          <input type="text" name="guardian_phone" id="edit_guardian_phone" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Account Status</label>
        <select name="status" id="edit_status" class="form-select">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Update Student</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(stu) {
  document.getElementById('edit_id').value = stu.id;
  document.getElementById('edit_name').value = stu.name;
  document.getElementById('edit_roll_no').value = stu.roll_no;
  document.getElementById('edit_phone').value = stu.phone;
  document.getElementById('edit_class_id').value = stu.class_id;
  document.getElementById('edit_section').value = stu.section;
  document.getElementById('edit_guardian_name').value = stu.guardian_name;
  document.getElementById('edit_guardian_phone').value = stu.guardian_phone;
  document.getElementById('edit_status').value = stu.status;

  document.getElementById('editStudentModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

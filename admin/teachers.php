<?php
// admin/teachers.php - Teacher Management Module
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Teacher Management';

// Handle Add Teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_teacher') {
    $teacher_id = sanitize($_POST['teacher_id']);
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $department = sanitize($_POST['department']);
    $qualification = sanitize($_POST['qualification']);
    $joining_date = sanitize($_POST['joining_date']);
    $username = sanitize($_POST['username'] ?? '') ?: strtolower(explode('@', $email)[0]);
    $password = password_hash($_POST['password'] ?? 'password123', PASSWORD_DEFAULT);

    try {
        $tStmt = $pdo->prepare("INSERT INTO teachers (teacher_id, name, username, password, email, phone, department, qualification, joining_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $tStmt->execute([$teacher_id, $name, $username, $password, $email, $phone, $department, $qualification, $joining_date]);

        $_SESSION['flash_message'] = ['text' => 'Teacher profile created successfully!', 'type' => 'success'];
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = ['text' => 'Error: ' . $e->getMessage(), 'type' => 'danger'];
    }
    header("Location: teachers.php");
    exit;
}

// Handle Delete Teacher
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$delete_id]);
    $_SESSION['flash_message'] = ['text' => 'Teacher record removed.', 'type' => 'warning'];
    header("Location: teachers.php");
    exit;
}

// Search Query
$search = sanitize($_GET['search'] ?? '');
$query = "SELECT t.*, 
    (SELECT COUNT(*) FROM classes WHERE teacher_id = t.id) as class_count,
    (SELECT COUNT(*) FROM subjects WHERE teacher_id = t.id) as subject_count
    FROM teachers t WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (t.name LIKE ? OR t.teacher_id LIKE ? OR t.department LIKE ? OR t.email LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

$query .= " ORDER BY t.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i> Faculty & Teacher Roster</div>
    <button class="btn btn-primary" data-modal-target="addTeacherModal"><i class="fas fa-plus"></i> Add New Teacher</button>
  </div>

  <form method="GET" action="teachers.php" style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
    <div style="flex: 1;">
      <input type="text" name="search" class="form-control" placeholder="Search by Faculty Name, Teacher ID, Department..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i> Search</button>
  </form>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Teacher ID</th>
          <th>Faculty Name</th>
          <th>Department</th>
          <th>Qualification</th>
          <th>Phone</th>
          <th>Classes Assigned</th>
          <th>Subjects</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($teachers)): ?>
          <tr><td colspan="9" style="text-align: center; color: var(--slate-400); padding: 2rem;">No teacher records found.</td></tr>
        <?php else: ?>
          <?php foreach ($teachers as $t): ?>
            <tr>
              <td><code><?= htmlspecialchars($t['teacher_id']) ?></code></td>
              <td>
                <strong><?= htmlspecialchars($t['name']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--slate-500);"><?= htmlspecialchars($t['email']) ?></div>
              </td>
              <td><span class="badge badge-leave"><?= htmlspecialchars($t['department']) ?></span></td>
              <td><?= htmlspecialchars($t['qualification']) ?></td>
              <td><?= htmlspecialchars($t['phone']) ?></td>
              <td><strong><?= $t['class_count'] ?> Classes</strong></td>
              <td><strong><?= $t['subject_count'] ?> Subjects</strong></td>
              <td><span class="badge badge-<?= $t['status'] ?>"><?= htmlspecialchars($t['status']) ?></span></td>
              <td style="text-align: right;">
                <a href="teachers.php?delete_id=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this teacher record?');"><i class="fas fa-trash-alt"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD TEACHER MODAL -->
<div class="modal-overlay" id="addTeacherModal">
  <div class="modal-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-user-plus"></i> Add Faculty Member</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="teachers.php" method="POST">
      <input type="hidden" name="action" value="add_teacher">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Teacher ID *</label>
          <input type="text" name="teacher_id" class="form-control" value="TCH-<?= rand(1003, 9999) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Dr. Anil Kumar" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" placeholder="teacher@college.edu" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone *</label>
          <input type="text" name="phone" class="form-control" placeholder="+91 98765 00000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Department *</label>
          <input type="text" name="department" class="form-control" placeholder="Computer Science" required>
        </div>
        <div class="form-group">
          <label class="form-label">Qualification *</label>
          <input type="text" name="qualification" class="form-control" placeholder="Ph.D. / M.Tech" required>
        </div>
        <div class="form-group">
          <label class="form-label">Joining Date *</label>
          <input type="date" name="joining_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Login Password *</label>
          <input type="password" name="password" class="form-control" value="password123" required>
        </div>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Faculty</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

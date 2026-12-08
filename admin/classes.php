<?php
// admin/classes.php - Class & Section Management
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Class & Section Management';

// Handle Add Class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_class') {
    $class_name = sanitize($_POST['class_name']);
    $section = sanitize($_POST['section']);
    $academic_year = sanitize($_POST['academic_year']);
    $teacher_id = (int)$_POST['teacher_id'];
    $room_no = sanitize($_POST['room_no']);

    $stmt = $pdo->prepare("INSERT INTO classes (class_name, section, academic_year, teacher_id, room_no, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$class_name, $section, $academic_year, $teacher_id, $room_no]);

    $_SESSION['flash_message'] = ['text' => 'New Class created successfully!', 'type' => 'success'];
    header("Location: classes.php");
    exit;
}

// Handle Delete Class
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$delete_id]);
    $_SESSION['flash_message'] = ['text' => 'Class deleted.', 'type' => 'warning'];
    header("Location: classes.php");
    exit;
}

// Fetch Teachers & Classes List
$teachers = $pdo->query("SELECT id, name, department FROM teachers WHERE status = 'active'")->fetchAll();
$classes = $pdo->query("
    SELECT c.*, t.name as teacher_name,
    (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    ORDER BY c.id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-school" style="color: var(--primary);"></i> College Classes & Sections</div>
    <button class="btn btn-primary" data-modal-target="addClassModal"><i class="fas fa-plus"></i> Add New Class</button>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Class Name</th>
          <th>Section</th>
          <th>Academic Year</th>
          <th>Class Teacher</th>
          <th>Room Number</th>
          <th>Total Students</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($classes)): ?>
          <tr><td colspan="8" style="text-align: center; color: var(--slate-400); padding: 2rem;">No classes configured yet.</td></tr>
        <?php else: ?>
          <?php foreach ($classes as $c): ?>
            <tr>
              <td><strong><?= htmlspecialchars($c['class_name']) ?></strong></td>
              <td><span class="badge badge-leave">Section <?= htmlspecialchars($c['section']) ?></span></td>
              <td><?= htmlspecialchars($c['academic_year']) ?></td>
              <td><?= htmlspecialchars($c['teacher_name'] ?? 'Not Assigned') ?></td>
              <td><code><?= htmlspecialchars($c['room_no']) ?></code></td>
              <td><strong><?= $c['student_count'] ?> Students</strong></td>
              <td><span class="badge badge-<?= $c['status'] ?>"><?= htmlspecialchars($c['status']) ?></span></td>
              <td style="text-align: right;">
                <a href="classes.php?delete_id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this class? All associated students will be unassigned.');"><i class="fas fa-trash-alt"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD CLASS MODAL -->
<div class="modal-overlay" id="addClassModal">
  <div class="modal-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-plus-circle"></i> Create Class Section</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="classes.php" method="POST">
      <input type="hidden" name="action" value="add_class">
      <div class="form-group">
        <label class="form-label">Class Name *</label>
        <input type="text" name="class_name" class="form-control" placeholder="e.g. B.Tech CSE" required>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Section *</label>
          <input type="text" name="section" class="form-control" placeholder="A, B, or C" required>
        </div>
        <div class="form-group">
          <label class="form-label">Academic Session *</label>
          <input type="text" name="academic_year" class="form-control" value="2025-2026" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Class Teacher</label>
        <select name="teacher_id" class="form-select">
          <option value="0">-- Assign Class Teacher --</option>
          <?php foreach ($teachers as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['department']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Room Number / Lab *</label>
        <input type="text" name="room_no" class="form-control" placeholder="e.g. Lab 301" required>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Class</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

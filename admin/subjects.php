<?php
// admin/subjects.php - Academic Subject Management
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle = 'Subject Management';

// Handle Add Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_subject') {
    $subject_code = sanitize($_POST['subject_code']);
    $subject_name = sanitize($_POST['subject_name']);
    $class_id = (int)$_POST['class_id'];
    $teacher_id = (int)$_POST['teacher_id'];
    $description = sanitize($_POST['description']);

    $stmt = $pdo->prepare("INSERT INTO subjects (subject_code, subject_name, class_id, teacher_id, description, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$subject_code, $subject_name, $class_id, $teacher_id, $description]);

    $_SESSION['flash_message'] = ['text' => 'New Subject created successfully!', 'type' => 'success'];
    header("Location: subjects.php");
    exit;
}

// Handle Delete Subject
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([$delete_id]);
    $_SESSION['flash_message'] = ['text' => 'Subject deleted.', 'type' => 'warning'];
    header("Location: subjects.php");
    exit;
}

// Fetch Classes & Teachers
$classes = $pdo->query("SELECT * FROM classes WHERE status = 'active'")->fetchAll();
$teachers = $pdo->query("SELECT * FROM teachers WHERE status = 'active'")->fetchAll();

// Fetch Subjects
$subjects = $pdo->query("
    SELECT sub.*, c.class_name, c.section, t.name as teacher_name
    FROM subjects sub
    JOIN classes c ON sub.class_id = c.id
    LEFT JOIN teachers t ON sub.teacher_id = t.id
    ORDER BY sub.id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-book" style="color: var(--primary);"></i> Academic Curriculum & Subjects</div>
    <button class="btn btn-primary" data-modal-target="addSubjectModal"><i class="fas fa-plus"></i> Add New Subject</button>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Subject Name</th>
          <th>Class Assignment</th>
          <th>Assigned Teacher</th>
          <th>Description</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subjects)): ?>
          <tr><td colspan="7" style="text-align: center; color: var(--slate-400); padding: 2rem;">No subjects registered yet.</td></tr>
        <?php else: ?>
          <?php foreach ($subjects as $s): ?>
            <tr>
              <td><code><?= htmlspecialchars($s['subject_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($s['subject_name']) ?></strong></td>
              <td><?= htmlspecialchars($s['class_name']) ?> (Sec <?= htmlspecialchars($s['section']) ?>)</td>
              <td><?= htmlspecialchars($s['teacher_name'] ?? 'Unassigned') ?></td>
              <td><span style="font-size: 0.8rem; color: var(--slate-500);"><?= htmlspecialchars($s['description']) ?></span></td>
              <td><span class="badge badge-<?= $s['status'] ?>"><?= htmlspecialchars($s['status']) ?></span></td>
              <td style="text-align: right;">
                <a href="subjects.php?delete_id=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this subject?');"><i class="fas fa-trash-alt"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD SUBJECT MODAL -->
<div class="modal-overlay" id="addSubjectModal">
  <div class="modal-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy);"><i class="fas fa-book-medical"></i> Add New Subject</h3>
      <button type="button" class="btn btn-sm btn-secondary" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form action="subjects.php" method="POST">
      <input type="hidden" name="action" value="add_subject">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Subject Code *</label>
          <input type="text" name="subject_code" class="form-control" placeholder="e.g. CS-304" required>
        </div>
        <div class="form-group">
          <label class="form-label">Subject Name *</label>
          <input type="text" name="subject_name" class="form-control" placeholder="e.g. Software Engineering" required>
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Class Assignment *</label>
          <select name="class_id" class="form-select" required>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?> (Sec <?= htmlspecialchars($c['section']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Subject Teacher</label>
          <select name="teacher_id" class="form-select">
            <option value="0">-- Assign Faculty --</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Syllabus Description</label>
        <textarea name="description" class="form-control" rows="2" placeholder="Brief outline of syllabus topics"></textarea>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Subject</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

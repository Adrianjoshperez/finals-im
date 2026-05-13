<?php
session_start();

// Login check - REQUIRED!
if (!isset($_SESSION['userID']) || empty($_SESSION['userID'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        try {
            $stmt = $pdo->prepare("INSERT INTO student (lastname, firstname, program, yearlevel) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['lastname'], $_POST['firstname'], $_POST['program'], $_POST['yearlevel']]);
            $msg = 'Student added successfully!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $pdo->prepare("UPDATE student SET lastname=?, firstname=?, program=?, yearlevel=? WHERE studentID=?");
            $stmt->execute([$_POST['lastname'], $_POST['firstname'], $_POST['program'], $_POST['yearlevel'], $_POST['studentID']]);
            $msg = 'Student updated!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM student WHERE studentID=?");
            $stmt->execute([$_POST['studentID']]);
            $msg = 'Student deleted.'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    }
}

$search = $_GET['search'] ?? '';
$query = $search
    ? $pdo->prepare("SELECT * FROM student WHERE firstname LIKE ? OR lastname LIKE ? OR program LIKE ? ORDER BY studentID DESC")
    : $pdo->prepare("SELECT * FROM student ORDER BY studentID DESC");
if ($search) $query->execute(["%$search%", "%$search%", "%$search%"]);
else $query->execute();
$students = $query->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Students</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Students <span>Registry</span></h1>
      <p class="page-subtitle">Manage enrolled students</p>
    </div>
  </div>
  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="page-card">
    <div class="toolbar">
      <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search students..." value="<?= htmlspecialchars($search) ?>">
      </form>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Student</button>
    </div>
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Last Name</th><th>First Name</th><th>Program</th><th>Year Level</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (count($students) === 0): ?>
          <tr><td colspan="6" class="empty-row">No students found.</td></tr>
        <?php endif; ?>
        <?php foreach ($students as $s): ?>
        <tr>
          <td><strong>#<?= $s['studentID'] ?></strong></td>
          <td><?= htmlspecialchars($s['lastname']) ?></td>
          <td><?= htmlspecialchars($s['firstname']) ?></td>
          <td><?= htmlspecialchars($s['program']) ?></td>
          <td><span class="badge badge--gray">Year <?= $s['yearlevel'] ?></span></td>
          <td>
            <div class="action-btns">
              <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($s)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this student?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="studentID" value="<?= $s['studentID'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="table-footer">Showing <?= count($students) ?> record(s)</div>
  </div>
</main>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🎓 Add New Student</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="lastname" class="form-control" required></div>
        <div class="form-group"><label class="form-label">First Name</label><input type="text" name="firstname" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Program</label><input type="text" name="program" class="form-control" placeholder="e.g. BSCS, BSIT" required></div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select name="yearlevel" class="form-control" required>
            <option value="1">1st Year</option><option value="2">2nd Year</option>
            <option value="3">3rd Year</option><option value="4">4th Year</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Student</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Edit Student</span>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="studentID" id="editStudentID">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="lastname" id="editLastname" class="form-control" required></div>
        <div class="form-group"><label class="form-label">First Name</label><input type="text" name="firstname" id="editFirstname" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Program</label><input type="text" name="program" id="editProgram" class="form-control" required></div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select name="yearlevel" id="editYearlevel" class="form-control" required>
            <option value="1">1st Year</option><option value="2">2nd Year</option>
            <option value="3">3rd Year</option><option value="4">4th Year</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function openEdit(data) {
  document.getElementById('editStudentID').value = data.studentID;
  document.getElementById('editLastname').value = data.lastname;
  document.getElementById('editFirstname').value = data.firstname;
  document.getElementById('editProgram').value = data.program;
  document.getElementById('editYearlevel').value = data.yearlevel;
  openModal('editModal');
}
window.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('active');
});
</script>
</body>
</html>

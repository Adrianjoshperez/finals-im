<?php
session_start();

// Login check
if (!isset($_SESSION['userID']) || empty($_SESSION['userID'])) {
    header("Location: login.php");
    exit;
}

$userRole = trim(strtolower($_SESSION['role'] ?? ''));

// If the user is a student, restrict access to admin/staff features
if ($userRole === 'student') {
    header("Location: index.php");
    exit;
}

// Staff permissions
$staffPermissions = [
    'books' => false,
    'locations' => false,
    'reservations' => false,
    'users' => false,
    'students' => false
];

// If user is staff (not student/admin), grant full permissions
if ($userRole === 'staff') {
    foreach ($staffPermissions as $key => $val) {
        $staffPermissions[$key] = true; // all editable
    }
}
require_once 'db.php';
$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        try {
            $stmt = $pdo->prepare("INSERT INTO staff (Role) VALUES (?)");
            $stmt->execute([$_POST['Role']]);
            $msg = 'Staff added!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $pdo->prepare("UPDATE staff SET Role=? WHERE staffID=?");
            $stmt->execute([$_POST['Role'], $_POST['staffID']]);
            $msg = 'Staff updated!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM staff WHERE staffID=?");
            $stmt->execute([$_POST['staffID']]);
            $msg = 'Staff deleted.'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    }
}

$roles = [1 => 'Librarian', 2 => 'Assistant', 3 => 'Admin', 4 => 'Intern'];
$staff = $pdo->query("SELECT * FROM staff ORDER BY staffID DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Staff</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Staff <span>Directory</span></h1>
      <p class="page-subtitle">Manage library personnel</p>
    </div>
  </div>
  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="page-card">
    <div class="toolbar">
      <span style="font-size:0.875rem;color:var(--gray-500)"><?= count($staff) ?> staff members</span>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Staff</button>
    </div>
    <table class="data-table">
      <thead>
        <tr><th>Staff ID</th><th>Role</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (count($staff) === 0): ?>
          <tr><td colspan="3" class="empty-row">No staff records found.</td></tr>
        <?php endif; ?>
        <?php foreach ($staff as $s): ?>
        <tr>
          <td><strong>#<?= $s['staffID'] ?></strong></td>
          <td>
            <span class="badge badge--<?= $s['Role'] == 3 ? 'red' : ($s['Role'] == 1 ? 'green' : 'gray') ?>">
              <?= $roles[$s['Role']] ?? 'Role '.$s['Role'] ?>
            </span>
          </td>
          <td>
            <div class="action-btns">
              <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($s)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this staff?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="staffID" value="<?= $s['staffID'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="table-footer">Showing <?= count($staff) ?> record(s)</div>
  </div>
</main>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">👤 Add Staff Member</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="Role" class="form-control" required>
            <?php foreach ($roles as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Staff</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Edit Staff</span>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="staffID" id="editStaffID">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="Role" id="editRole" class="form-control" required>
            <?php foreach ($roles as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function openEdit(data) {
  document.getElementById('editStaffID').value = data.staffID;
  document.getElementById('editRole').value = data.Role;
  openModal('editModal');
}
window.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('active');
});
</script>
</body>
</html>

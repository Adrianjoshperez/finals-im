<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['userID']) || empty($_SESSION['userID'])) {
    header("Location: login.php");
    exit;
}

// **STRICT STUDENT BLOCK** - Multiple checks
$userRole = trim(strtolower($_SESSION['role'] ?? ''));
if ($userRole === 'student' || strpos($userRole, 'student') !== false) {
    header("Location: index.php");
    exit;
}

require_once 'db.php';

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update') {
        try {
            $stmt = $pdo->prepare("
                UPDATE user 
                SET lastname=?, firstname=?, usertype=? 
                WHERE PersonID=?
            ");
            $stmt->execute([
                $_POST['lastname'],
                $_POST['firstname'],
                $_POST['usertype'],
                $_POST['PersonID']
            ]);
            $msg = 'User updated!';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Error: ' . $e->getMessage();
            $msgType = 'error';
        }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM user WHERE PersonID=?");
            $stmt->execute([$_POST['PersonID']]);
            $msg = 'User deleted.';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Error: ' . $e->getMessage();
            $msgType = 'error';
        }
    }
}

$search = $_GET['search'] ?? '';
if ($search) {
    $query = $pdo->prepare("
        SELECT * FROM user 
        WHERE lastname LIKE ? OR firstname LIKE ? OR usertype LIKE ?
        ORDER BY PersonID DESC
    ");
    $query->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $query = $pdo->prepare("SELECT * FROM user ORDER BY PersonID DESC");
    $query->execute();
}
$users = $query->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraryMS — Users</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">System <span>Users</span></h1>
            <p class="page-subtitle">Manage system access accounts</p>
        </div>
    </div>
    
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>">
        <?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?>
    </div>
    <?php endif; ?>

    <div class="page-card">
        <div class="toolbar">
            <form method="GET" class="search-bar">
                <input type="text" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
            </form>
            <a href="register.php" class="btn btn-primary">+ Add User</a>
        </div>
        
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Full Name</th><th>User Type</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (count($users) === 0): ?>
                <tr><td colspan="4" class="empty-row">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong>#<?= $u['PersonID'] ?></strong></td>
                        <td><?= htmlspecialchars($u['firstname'] . ' ' . $u['lastname']) ?></td>
                        <td>
                            <span class="badge badge--<?= 
                                $u['usertype'] === 'Admin' ? 'red' : 
                                ($u['usertype'] === 'Librarian' ? 'green' : 'gray') 
                            ?>">
                                <?= htmlspecialchars($u['usertype']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= json_encode($u) ?>)">✏️ Edit</button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="PersonID" value="<?= $u['PersonID'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="table-footer">Showing <?= count($users) ?> record(s)</div>
    </div>
</main>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">✏️ Edit User</span>
            <button class="modal-close" onclick="closeModal('editModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="PersonID" id="editPersonID">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="lastname" id="editLastname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">First Name</label>
                    <input type="text" name="firstname" id="editFirstname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">User Type</label>
                    <select name="usertype" id="editUsertype" class="form-control" required>
                        <option value="Admin">Admin</option>
                        <option value="Librarian">Librarian</option>
                        <option value="Staff">Staff</option>
                        <option value="Student">Student</option>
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
function openEdit(data) {
    document.getElementById('editPersonID').value = data.PersonID;
    document.getElementById('editLastname').value = data.lastname || '';
    document.getElementById('editFirstname').value = data.firstname || '';
    document.getElementById('editUsertype').value = data.usertype || 'Staff';
    document.getElementById('editModal').classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

window.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});
</script>
</body>
</html>
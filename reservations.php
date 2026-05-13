<?php
session_start();

// Login check
if (!isset($_SESSION['userID']) || empty($_SESSION['userID'])) {
    header("Location: login.php");
    exit;
}

require_once 'db.php';

$userRole = trim(strtolower($_SESSION['role'] ?? ''));
$isStudent = ($userRole === 'student');
$isStaff = ($userRole === 'staff' || $userRole === 'admin'); // FULL ACCESS FOR STAFF/ADMIN

// Hard block: Students cannot update/delete
if ($isStudent && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (in_array($_POST['action'], ['update', 'delete'])) {
        header("Location: " . basename($_SERVER['PHP_SELF']));
        exit;
    }
}

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        try {
            // FIXED: Direct date strings - NO strtotime()
            $stmt = $pdo->prepare("INSERT INTO reservation (reservationDate, expiryDate, stat) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['reservationDate'], $_POST['expiryDate'], $_POST['stat']]);
            $msg = 'Reservation created!'; $msgType = 'success';
        } catch (Exception $e) { 
            $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; 
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            // FIXED: Direct date strings - NO strtotime()
            $stmt = $pdo->prepare("UPDATE reservation SET reservationDate=?, expiryDate=?, stat=? WHERE reservationID=?");
            $stmt->execute([$_POST['reservationDate'], $_POST['expiryDate'], $_POST['stat'], $_POST['reservationID']]);
            $msg = 'Reservation updated!'; $msgType = 'success';
        } catch (Exception $e) { 
            $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; 
        }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM reservation WHERE reservationID=?");
            $stmt->execute([$_POST['reservationID']]);
            $msg = 'Reservation deleted.'; $msgType = 'success';
        } catch (Exception $e) { 
            $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; 
        }
    }
}

$reservations = $pdo->query("SELECT * FROM reservation ORDER BY reservationID DESC")->fetchAll();
?>  
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Reservations</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Book <span>Reservations</span></h1>
      <p class="page-subtitle">Track and manage book reservations</p>
    </div>
  </div>
  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="page-card">
    <div class="toolbar">
      <span style="font-size:0.875rem;color:var(--gray-500)"><?= count($reservations) ?> total reservations</span>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ New Reservation</button>
    </div>
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Reservation Date</th><th>Expiry Date</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (count($reservations) === 0): ?>
          <tr><td colspan="5" class="empty-row">No reservations found.</td></tr>
        <?php endif; ?>
        <?php foreach ($reservations as $r):
          $resDate = is_numeric($r['reservationDate']) ? date('M d, Y', $r['reservationDate']) : $r['reservationDate'];
          $expDate = date('M d, Y', strtotime($r['expiryDate']));
          $isExpired = strtotime($r['expiryDate']) < time();
        ?>
        <tr>
          <td><strong>#<?= $r['reservationID'] ?></strong></td>
          <td><?= $resDate ?></td>
          <td><?= $expDate ?></td>
          <td>
            <?php if ($isExpired): ?>
              <span class="badge badge--red">Expired</span>
            <?php elseif ($r['stat'] == 1): ?>
              <span class="badge badge--green">Active</span>
            <?php else: ?>
              <span class="badge badge--gray">Inactive</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="action-btns">
              <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($r)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete reservation?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="reservationID" value="<?= $r['reservationID'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="table-footer">Showing <?= count($reservations) ?> record(s)</div>
  </div>
</main>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🔖 New Reservation</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Reservation Date</label>
          <input type="date" name="reservationDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Expiry Date</label>
          <input type="date" name="expiryDate" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="stat" class="form-control" required>
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Edit Reservation</span>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="reservationID" id="editResID">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Reservation Date</label>
          <input type="date" name="reservationDate" id="editResDate" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Expiry Date</label>
          <input type="date" name="expiryDate" id="editExpDate" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="stat" id="editStat" class="form-control" required>
            <option value="1">Active</option>
            <option value="0">Inactive</option>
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
  document.getElementById('editResID').value = data.reservationID;
  const rd = data.reservationDate > 999999 ? new Date(data.reservationDate*1000) : new Date(data.reservationDate);
  document.getElementById('editResDate').value = rd.toISOString().split('T')[0];
  document.getElementById('editExpDate').value = data.expiryDate;
  document.getElementById('editStat').value = data.stat;
  openModal('editModal');
}
window.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('active');
});
</script>
</body>
</html>

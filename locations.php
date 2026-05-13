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
            $stmt = $pdo->prepare("INSERT INTO location (floor, section, shelfnumber) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['floor'], $_POST['section'], $_POST['shelfnumber']]);
            $msg = 'Location added!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $pdo->prepare("UPDATE location SET floor=?, section=?, shelfnumber=? WHERE locationID=?");
            $stmt->execute([$_POST['floor'], $_POST['section'], $_POST['shelfnumber'], $_POST['locationID']]);
            $msg = 'Location updated!'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM location WHERE locationID=?");
            $stmt->execute([$_POST['locationID']]);
            $msg = 'Location deleted.'; $msgType = 'success';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); $msgType = 'error'; }
    }
}

$locations = $pdo->query("SELECT * FROM location ORDER BY locationID DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Locations</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Shelf <span>Locations</span></h1>
      <p class="page-subtitle">Manage floors, sections, and shelf numbers</p>
    </div>
  </div>
  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="page-card">
    <div class="toolbar">
      <span style="font-size:0.875rem;color:var(--gray-500)"><?= count($locations) ?> locations</span>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Location</button>
    </div>
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Floor</th><th>Section</th><th>Shelf No.</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (count($locations) === 0): ?>
          <tr><td colspan="5" class="empty-row">No locations defined yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($locations as $l): ?>
        <tr>
          <td><strong>#<?= $l['locationID'] ?></strong></td>
          <td><?= htmlspecialchars($l['floor']) ?></td>
          <td><?= htmlspecialchars($l['section']) ?></td>
          <td><span class="badge badge--gray">Shelf <?= $l['shelfnumber'] ?></span></td>
          <td>
            <div class="action-btns">
              <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($l)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this location?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="locationID" value="<?= $l['locationID'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="table-footer">Showing <?= count($locations) ?> record(s)</div>
  </div>
</main>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📍 Add Location</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Floor</label><input type="text" name="floor" class="form-control" placeholder="e.g. Ground Floor, 2nd Floor" required></div>
        <div class="form-group"><label class="form-label">Section</label><input type="text" name="section" class="form-control" placeholder="e.g. Fiction, Science, History" required></div>
        <div class="form-group"><label class="form-label">Shelf Number</label><input type="number" name="shelfnumber" class="form-control" placeholder="e.g. 1" min="1" required></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Location</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Edit Location</span>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="locationID" id="editLocID">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Floor</label><input type="text" name="floor" id="editFloor" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Section</label><input type="text" name="section" id="editSection" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Shelf Number</label><input type="number" name="shelfnumber" id="editShelf" class="form-control" min="1" required></div>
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
  document.getElementById('editLocID').value = data.locationID;
  document.getElementById('editFloor').value = data.floor;
  document.getElementById('editSection').value = data.section;
  document.getElementById('editShelf').value = data.shelfnumber;
  openModal('editModal');
}
window.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('active');
});
</script>
</body>
</html>

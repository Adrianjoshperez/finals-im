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

// Hard block: students cannot update or delete
if ($isStudent && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update' || $_POST['action'] === 'delete') {
        header("Location: books.php");
        exit;
    }
}

$msg = '';
$msgType = '';

// Helper function to validate dates
function validateDate($date) {
    return $date && DateTime::createFromFormat('Y-m-d', $date) !== false;
}

// CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        try {
            // Handle publicationDate safely (NULL if empty)
            $publicationDate = null;
            if (!empty($_POST['publicationDate']) && validateDate($_POST['publicationDate'])) {
                $publicationDate = $_POST['publicationDate'];
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO book (title, author, publicationYear, publicationDate, status) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['title'], 
                $_POST['author'], 
                $_POST['publicationYear'], 
                $publicationDate,
                $_POST['status']
            ]);
            $msg = 'Book added successfully!';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Error: ' . $e->getMessage();
            $msgType = 'error';
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            // Handle publicationDate safely (NULL if empty)
            $publicationDate = null;
            if (!empty($_POST['publicationDate']) && validateDate($_POST['publicationDate'])) {
                $publicationDate = $_POST['publicationDate'];
            }
            
            $stmt = $pdo->prepare("
                UPDATE book 
                SET title=?, author=?, publicationYear=?, publicationDate=?, status=?, updatedAt=CURRENT_TIMESTAMP 
                WHERE bookID=?
            ");
            $stmt->execute([
                $_POST['title'], 
                $_POST['author'], 
                $_POST['publicationYear'], 
                $publicationDate,
                $_POST['status'], 
                $_POST['bookID']
            ]);
            $msg = 'Book updated successfully!';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Error: ' . $e->getMessage();
            $msgType = 'error';
        }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM book WHERE bookID=?");
            $stmt->execute([$_POST['bookID']]);
            $msg = 'Book deleted successfully.';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Error: ' . $e->getMessage();
            $msgType = 'error';
        }
    }
}

$search = $_GET['search'] ?? '';
$query = $search
    ? $pdo->prepare("
        SELECT * FROM book 
        WHERE title LIKE ? OR author LIKE ? 
        ORDER BY bookID DESC
    ")
    : $pdo->prepare("SELECT * FROM book ORDER BY bookID DESC");
if ($search) $query->execute(["%$search%", "%$search%"]);
else $query->execute();
$books = $query->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Books</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
.form-help { font-size: 0.875rem; color: #6b7280; margin-top: 0.25rem; }
.date-display { font-size: 0.875rem; color: #6b7280; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Books <span>Collection</span></h1>
      <p class="page-subtitle">Manage your library's book inventory</p>
    </div>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="page-card">
    <div class="toolbar">
      <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search books..." value="<?= htmlspecialchars($search) ?>">
      </form>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Book</button>
    </div>

    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Author</th><th>Year</th>
          <th>Pub Date</th><th>Status</th><th>Created</th><th>Updated</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($books) === 0): ?>
          <tr><td colspan="9" class="empty-row">No books found. Add your first book!</td></tr>
        <?php endif; ?>
        <?php foreach ($books as $b): ?>
        <tr>
          <td><strong>#<?= $b['bookID'] ?></strong></td>
          <td><?= htmlspecialchars($b['title']) ?></td>
          <td><?= htmlspecialchars($b['author']) ?></td>
          <td><?= $b['publicationYear'] ?></td>
          <td class="date-display"><?= $b['publicationDate'] ? date('M j, Y', strtotime($b['publicationDate'])) : '-' ?></td>
          <td><span class="badge badge--<?= $b['status'] === 'Available' ? 'green' : ($b['status'] === 'Reserved' ? 'yellow' : 'red') ?>"><?= htmlspecialchars($b['status']) ?></span></td>
          <td class="date-display"><?= isset($b['createdAt']) ? date('M j, Y', strtotime($b['createdAt'])) : '-' ?></td>
          <td class="date-display"><?= isset($b['updatedAt']) ? date('M j, Y', strtotime($b['updatedAt'])) : '-' ?></td>
          <td>
            <div class="action-btns">
              <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($b)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this book?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="bookID" value="<?= $b['bookID'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="table-footer">Showing <?= count($books) ?> record(s)</div>
  </div>
</main>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📚 Add New Book</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" placeholder="Book title" required>
        </div>
        <div class="form-group">
          <label class="form-label">Author *</label>
          <input type="text" name="author" class="form-control" placeholder="Author name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Publication Year *</label>
          <input type="number" name="publicationYear" class="form-control" placeholder="e.g. 2024" min="1000" max="9999" required>
        </div>
        <div class="form-group">
          <label class="form-label">Publication Date (Optional)</label>
          <input type="date" name="publicationDate" class="form-control">
          <small class="form-help">Leave empty if only year is known</small>
        </div>
        <div class="form-group">
          <label class="form-label">Status *</label>
          <select name="status" class="form-control" required>
            <option value="Available">Available</option>
            <option value="Borrowed">Borrowed</option>
            <option value="Reserved">Reserved</option>
            <option value="Damaged">Damaged</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Book</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Edit Book</span>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="bookID" id="editBookID">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" id="editTitle" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Author *</label>
          <input type="text" name="author" id="editAuthor" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Publication Year *</label>
          <input type="number" name="publicationYear" id="editYear" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Publication Date (Optional)</label>
          <input type="date" name="publicationDate" id="editPubDate" class="form-control">
          <small class="form-help">Leave empty if only year is known</small>
        </div>
        <div class="form-group">
          <label class="form-label">Status *</label>
          <select name="status" id="editStatus" class="form-control" required>
            <option value="Available">Available</option>
            <option value="Borrowed">Borrowed</option>
            <option value="Reserved">Reserved</option>
            <option value="Damaged">Damaged</option>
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
  document.getElementById('editBookID').value = data.bookID;
  document.getElementById('editTitle').value = data.title;
  document.getElementById('editAuthor').value = data.author;
  document.getElementById('editYear').value = data.publicationYear;
  document.getElementById('editPubDate').value = data.publicationDate || '';
  document.getElementById('editStatus').value = data.status;
  openModal('editModal');
}
window.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('active');
});
</script>
</body>
</html>
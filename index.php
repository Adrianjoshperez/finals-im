<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['userID'])) {
    header('Location: login.php');
    exit;
}

// Get user role
$userRole = $_SESSION['role'] ?? 'student';

$isStudent = ($userRole === 'student');
$isStaff = ($userRole === 'staff');

// Count stats
$stats = [];
$tables = ['book', 'student', 'staff', 'user', 'reservation'];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`");
        $stats[$table] = $stmt->fetch()['cnt'];
    } catch (Exception $e) {
        $stats[$table] = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">Dashboard</h1>
      <p class="page-subtitle">Welcome back to the Library Management System</p>
    </div>
    <div class="header-date"><?= date('l, F j, Y') ?></div>
  </div>

  <div class="stats-grid">
    <a href="books.php" class="stat-card">
      <div class="stat-icon">📚</div>
      <div class="stat-info">
        <span class="stat-number"><?= $stats['book'] ?></span>
        <span class="stat-label">Total Books</span>
      </div>
      <div class="stat-arrow">→</div>
    </a>

    <?php if (!$isStaff): ?>
    <a href="students.php" class="stat-card">
      <div class="stat-icon">🎓</div>
      <div class="stat-info">
        <span class="stat-number"><?= $stats['student'] ?></span>
        <span class="stat-label">Students</span>
      </div>
      <div class="stat-arrow">→</div>
    </a>
    <?php endif; ?>

    <?php if (!$isStudent): ?>
    <a href="staff.php" class="stat-card">
      <div class="stat-icon">👤</div>
      <div class="stat-info">
        <span class="stat-number"><?= $stats['staff'] ?></span>
        <span class="stat-label">Staff Members</span>
      </div>
      <div class="stat-arrow">→</div>
    </a>
    <?php endif; ?>

    <a href="reservations.php" class="stat-card stat-card--accent">
      <div class="stat-icon">🔖</div>
      <div class="stat-info">
        <span class="stat-number"><?= $stats['reservation'] ?></span>
        <span class="stat-label">Reservations</span>
      </div>
      <div class="stat-arrow">→</div>
    </a>

    <?php if (!$isStudent): ?>
    <a href="users.php" class="stat-card">
      <div class="stat-icon">🛡️</div>
      <div class="stat-info">
        <span class="stat-number"><?= $stats['user'] ?></span>
        <span class="stat-label">System Users</span>
      </div>
      <div class="stat-arrow">→</div>
    </a>
    <?php endif; ?>
  </div>

  <div class="dashboard-grid">
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Recent Books</h2>
        <a href="books.php" class="card-link">View All</a>
      </div>
      <table class="data-table">
        <thead>
          <tr><th>Title</th><th>Author</th><th>Year</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php
          try {
            $rows = $pdo->query("SELECT * FROM book ORDER BY bookID DESC LIMIT 5")->fetchAll();
            if (count($rows) === 0) {
              echo '<tr><td colspan="4" class="empty-row">No books added yet.</td></tr>';
            }
            foreach($rows as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['title']) ?></td>
              <td><?= htmlspecialchars($r['author']) ?></td>
              <td><?= htmlspecialchars($r['publicationYear']) ?></td>
              <td><span class="badge badge--<?= $r['status'] === 'Available' ? 'green' : 'red' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
            </tr>
          <?php endforeach; } catch (Exception $e) { echo '<tr><td colspan="4" class="empty-row">Table not found.</td></tr>'; } ?>
        </tbody>
      </table>
    </div>

    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Recent Reservations</h2>
        <a href="reservations.php" class="card-link">View All</a>
      </div>
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Expiry Date</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php
          try {
            $rows = $pdo->query("SELECT * FROM reservation ORDER BY reservationID DESC LIMIT 5")->fetchAll();
            if (count($rows) === 0) {
              echo '<tr><td colspan="3" class="empty-row">No reservations yet.</td></tr>';
            }
            foreach($rows as $r): ?>
            <tr>
              <td>#<?= $r['reservationID'] ?></td>
              <td><?= htmlspecialchars($r['expiryDate']) ?></td>
              <td><span class="badge badge--<?= $r['stat'] == 1 ? 'green' : 'red' ?>"><?= $r['stat'] == 1 ? 'Active' : 'Inactive' ?></span></td>
            </tr>
          <?php endforeach; } catch (Exception $e) { echo '<tr><td colspan="3" class="empty-row">Table not found.</td></tr>'; } ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

</body>
</html>
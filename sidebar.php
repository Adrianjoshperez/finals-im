<?php
$current = basename($_SERVER['PHP_SELF']);
$userRole = trim(strtolower($_SESSION['role'] ?? '')); // Added trim and strtolower
$isStudent = ($userRole === 'student'); // Exact match like books.php

$nav = [
    ['file' => 'index.php',        'icon' => '⬛', 'label' => 'Dashboard'],
    ['file' => 'books.php',        'icon' => '📚', 'label' => 'Books'],
    ['file' => 'students.php',     'icon' => '🎓', 'label' => 'Students'],
    ['file' => 'reservations.php', 'icon' => '🔖', 'label' => 'Reservations'],
    ['file' => 'locations.php',    'icon' => '📍', 'label' => 'Locations'],
];

// Staff and Users only visible to non-students
if (!$isStudent) {
    $nav[] = ['file' => 'staff.php', 'icon' => '👤', 'label' => 'Staff'];
    $nav[] = ['file' => 'users.php', 'icon' => '🛡️', 'label' => 'Users'];
}
?>

<aside class="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon">📖</span>
    <div>
      <div class="brand-name">CIT-U</div>
      <div class="brand-sub">Library System</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach($nav as $item): ?>
    <a href="<?= $item['file'] ?>" class="nav-item <?= $current === $item['file'] ? 'active' : '' ?>">
      <span class="nav-icon"><?= $item['icon'] ?></span>
      <span class="nav-label"><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div style="padding: 14px; display:flex; justify-content:center; gap:10px;">
    <a href="logout.php" class="nav-item" 
       style="background:#006400;color:white;padding:10px 20px;border-radius:5px;display:flex;align-items:center;gap:8px;">
      <span class="nav-label">Logout</span>
    </a>
  </div>

  <div class="sidebar-footer">
    <span>© <?= date('Y') ?> CIT University</span>
  </div>
</aside>
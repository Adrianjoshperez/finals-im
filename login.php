<?php
require_once 'db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Fetch user by username
    $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Check plain-text password
    if ($user && $password === $user['password']) {
        $_SESSION['userID'] = $user['PersonID'];
        $_SESSION['role'] = $user['usertype'];
        header('Location: index.php');
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LibraryMS — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
  /* ===== LOGIN PAGE ===== */
  body {
    display: flex;
    min-height: 100vh;
    background: var(--gray-100);
  }

  .login-wrapper {
    display: flex;
    width: 100%;
    min-height: 100vh;
  }

  /* ===== LEFT PANEL ===== */
  .login-panel {
    width: 420px;
    min-height: 100vh;
    background: linear-gradient(175deg, var(--dark-900) 0%, var(--dark-800) 50%, var(--red-900) 100%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 40px 36px;
    box-shadow: 4px 0 24px rgba(0,0,0,0.18);
    position: relative;
    overflow: hidden;
  }

  /* Decorative background circles matching sidebar feel */
  .login-panel::before {
    content: '';
    position: absolute;
    top: -80px; right: -80px;
    width: 280px; height: 280px;
    border-radius: 50%;
    background: rgba(204,0,0,0.12);
    pointer-events: none;
  }

  .login-panel::after {
    content: '';
    position: absolute;
    bottom: -60px; left: -60px;
    width: 220px; height: 220px;
    border-radius: 50%;
    background: rgba(204,0,0,0.08);
    pointer-events: none;
  }

  .panel-brand {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .panel-brand-icon {
    font-size: 2rem;
    filter: drop-shadow(0 2px 4px rgba(200,0,0,0.5));
  }

  .panel-brand-text .panel-brand-name {
    font-family: var(--font-display);
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--white);
    letter-spacing: 0.5px;
    display: block;
  }

  .panel-brand-text .panel-brand-sub {
    font-size: 0.68rem;
    color: var(--red-300);
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-top: 2px;
    display: block;
  }

  .panel-middle {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 48px 0;
  }

  .panel-quote {
    position: relative;
    padding-left: 20px;
  }

  .panel-quote::before {
    content: '';
    position: absolute;
    left: 0; top: 0;
    width: 3px; height: 100%;
    background: linear-gradient(180deg, var(--red-500), var(--red-700));
    border-radius: 2px;
  }

  .panel-quote blockquote {
    font-family: var(--font-display);
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--white);
    line-height: 1.55;
    margin-bottom: 12px;
  }

  .panel-quote cite {
    font-size: 0.78rem;
    color: var(--red-300);
    font-style: normal;
    letter-spacing: 0.5px;
  }

  .panel-stats {
    display: flex;
    gap: 0;
    border-radius: var(--radius);
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.08);
  }

  .panel-stat {
    flex: 1;
    padding: 16px 12px;
    text-align: center;
    background: rgba(255,255,255,0.05);
    border-right: 1px solid rgba(255,255,255,0.07);
    transition: background 0.2s;
  }

  .panel-stat:last-child { border-right: none; }
  .panel-stat:hover { background: rgba(255,255,255,0.09); }

  .panel-stat-num {
    display: block;
    font-family: var(--font-display);
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--white);
    line-height: 1;
  }

  .panel-stat-label {
    display: block;
    font-size: 0.68rem;
    color: rgba(255,255,255,0.45);
    margin-top: 5px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
  }

  /* ===== RIGHT FORM SIDE ===== */
  .login-form-side {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 24px;
    background: var(--gray-50);
  }

  .login-box {
    width: 100%;
    max-width: 420px;
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--gray-200);
    overflow: hidden;
  }

  /* Header strip matching modal-header style */
  .login-box-header {
    padding: 28px 32px 24px;
    background: linear-gradient(90deg, var(--dark-900), var(--dark-800));
    border-bottom: 3px solid var(--red-700);
  }

  .login-box-title {
    font-family: var(--font-display);
    font-size: 1.6rem;
    font-weight: 900;
    color: var(--white);
    line-height: 1;
  }

  .login-box-title span { color: var(--red-400); }

  .login-box-sub {
    margin-top: 6px;
    font-size: 0.8rem;
    color: rgba(255,255,255,0.45);
    letter-spacing: 0.3px;
  }

  .login-box-body {
    padding: 28px 32px 32px;
  }

  .login-error {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 16px;
    background: var(--red-100);
    color: var(--red-700);
    border-left: 4px solid var(--red-600);
    border-radius: var(--radius-sm);
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: 20px;
  }

  .login-error::before { content: '⚠'; font-size: 1rem; }

  .field-group {
    margin-bottom: 18px;
  }

  .field-label {
    display: block;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--gray-700);
    margin-bottom: 6px;
    letter-spacing: 0.5px;
    text-transform: uppercase;
  }

  .field-input {
    width: 100%;
    padding: 10px 14px;
    font-family: var(--font-body);
    font-size: 0.9rem;
    color: var(--gray-900);
    background: var(--white);
    border: 1.5px solid var(--gray-300);
    border-radius: var(--radius-sm);
    transition: border-color 0.18s, box-shadow 0.18s;
    outline: none;
  }

  .field-input:focus {
    border-color: var(--red-500);
    box-shadow: 0 0 0 3px rgba(204,0,0,0.10);
  }

  .field-input::placeholder { color: var(--gray-400); }

  .login-btn {
    width: 100%;
    padding: 12px 18px;
    margin-top: 8px;
    background: linear-gradient(135deg, var(--red-700), var(--red-500));
    color: var(--white);
    border: none;
    border-radius: var(--radius-sm);
    font-family: var(--font-body);
    font-size: 0.9rem;
    font-weight: 600;
    letter-spacing: 0.3px;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(204,0,0,0.28);
    transition: all 0.18s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }

  .login-btn:hover {
    background: linear-gradient(135deg, var(--red-800), var(--red-600));
    box-shadow: 0 5px 14px rgba(204,0,0,0.38);
    transform: translateY(-1px);
  }

  .login-divider {
    height: 1px;
    background: var(--gray-100);
    margin: 24px 0 20px;
  }

  .login-footer {
    font-size: 0.82rem;
    color: var(--gray-500);
    text-align: center;
  }

  .login-footer a {
    color: var(--red-600);
    font-weight: 600;
  }

  .login-footer a:hover { color: var(--red-400); }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 900px) {
    .login-panel { width: 320px; padding: 32px 24px; }
  }

  @media (max-width: 680px) {
    .login-panel { display: none; }
    .login-form-side { background: var(--gray-100); }
  }
</style>
</head>
<body>

<div class="login-wrapper">

  <!-- LEFT PANEL -->

  <!-- RIGHT FORM PANEL -->
  <div class="login-form-side">
    <div class="login-box">

      <div class="login-box-header">
        <h1 class="login-box-title">Welcome <span>back</span></h1>
        <p class="login-box-sub">Sign in to your library account</p>
      </div>

      <div class="login-box-body">

        <?php if (!empty($error)): ?>
          <div class="login-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
          <div class="field-group">
            <label class="field-label" for="username">Username</label>
            <input
              class="field-input"
              id="username"
              name="username"
              type="text"
              placeholder="Enter your username"
              autocomplete="username"
              required
            >
          </div>

          <div class="field-group">
            <label class="field-label" for="password">Password</label>
            <input
              class="field-input"
              id="password"
              name="password"
              type="password"
              placeholder="Enter your password"
              autocomplete="current-password"
              required
            >
          </div>

          <button class="login-btn" type="submit">
            Sign In <span>→</span>
          </button>
        </form>

        <div class="login-divider"></div>

        <p class="login-footer">
          Don't have an account? <a href="register.php">Register here</a>
        </p>

      </div>
    </div>
  </div>

</div>

</body>
</html>
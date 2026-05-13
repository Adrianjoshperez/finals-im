<?php
// db.php content
$host = 'localhost';
$db   = 'librarymanagement';
$user = 'root';      // change if your MySQL user is different
$pass = '';          // change if your MySQL password is set
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Database connection failed: " . $e->getMessage());
}

// register.php logic
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $usertype  = $_POST['role'] ?? '';

    // Basic validation
    if (!$firstname || !$lastname || !$username || !$email || !$password || !in_array($usertype, ['student','staff'])) {
        $error = "Please fill in all fields correctly.";
    } else {
        try {
            // Check if username or email exists
            $stmt = $pdo->prepare("SELECT PersonID FROM user WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Username or email already exists. Choose another.";
            } else {
                // Store plain password directly
                $stmt = $pdo->prepare("INSERT INTO user (lastname, firstname, usertype, username, email, password) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$lastname, $firstname, $usertype, $username, $email, $password]);

                header('Location: login.php?registered=1');
                exit;
            }
        } catch (Exception $e) {
            $error = "An error occurred: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>LibraryMS — Register</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">

<style>

/* ===== REGISTER PAGE ===== */

body{
    display:flex;
    min-height:100vh;
    background:var(--gray-100);
}

.register-wrapper{
    display:flex;
    width:100%;
    min-height:100vh;
}

/* ===== RIGHT SIDE ===== */

.register-form-side{
    flex:1;
    display:flex;
    align-items:center;
    justify-content:center;

    padding:40px 24px;

    background:var(--gray-50);
}

.register-box{
    width:100%;
    max-width:520px;

    background:var(--white);

    border-radius:var(--radius);

    box-shadow:var(--shadow-lg);

    border:1px solid var(--gray-200);

    overflow:hidden;
}

.register-box-header{
    padding:28px 32px 24px;

    background:linear-gradient(
        90deg,
        var(--dark-900),
        var(--dark-800)
    );

    border-bottom:3px solid var(--red-700);
}

.register-box-title{
    font-family:var(--font-display);
    font-size:1.7rem;
    font-weight:900;
    color:var(--white);
}

.register-box-title span{
    color:var(--red-400);
}

.register-box-sub{
    margin-top:6px;
    color:rgba(255,255,255,0.45);
    font-size:0.82rem;
}

.register-box-body{
    padding:28px 32px 32px;
}

.register-error{
    display:flex;
    align-items:center;
    gap:10px;

    padding:11px 16px;

    background:var(--red-100);
    color:var(--red-700);

    border-left:4px solid var(--red-600);

    border-radius:var(--radius-sm);

    font-size:0.875rem;
    font-weight:500;

    margin-bottom:20px;
}

.register-error::before{
    content:'⚠';
}

.field-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

.field-group{
    margin-bottom:18px;
}

.field-label{
    display:block;
    margin-bottom:6px;

    font-size:0.78rem;
    font-weight:600;

    color:var(--gray-700);

    letter-spacing:0.5px;
    text-transform:uppercase;
}

.field-input{
    width:100%;

    padding:10px 14px;

    border:1.5px solid var(--gray-300);
    border-radius:var(--radius-sm);

    font-family:var(--font-body);
    font-size:0.9rem;

    outline:none;

    transition:all 0.18s ease;
}

.field-input:focus{
    border-color:var(--red-500);
    box-shadow:0 0 0 3px rgba(204,0,0,0.10);
}

.role-group{
    display:flex;
    gap:12px;
    margin-top:8px;
}

.role-option{
    flex:1;
}

.role-option input{
    display:none;
}

.role-label{
    display:flex;
    align-items:center;
    justify-content:center;

    padding:12px;

    border:1.5px solid var(--gray-300);
    border-radius:var(--radius-sm);

    font-size:0.88rem;
    font-weight:600;

    cursor:pointer;

    transition:all 0.18s ease;
}

.role-option input:checked + .role-label{
    background:linear-gradient(
        135deg,
        var(--red-700),
        var(--red-500)
    );

    color:var(--white);

    border-color:var(--red-600);

    box-shadow:0 4px 12px rgba(204,0,0,0.20);
}

.register-btn{
    width:100%;

    padding:12px 18px;
    margin-top:8px;

    background:linear-gradient(
        135deg,
        var(--red-700),
        var(--red-500)
    );

    color:var(--white);

    border:none;
    border-radius:var(--radius-sm);

    font-size:0.92rem;
    font-weight:600;

    cursor:pointer;

    box-shadow:0 3px 10px rgba(204,0,0,0.28);

    transition:all 0.18s ease;
}

.register-btn:hover{
    transform:translateY(-1px);

    background:linear-gradient(
        135deg,
        var(--red-800),
        var(--red-600)
    );

    box-shadow:0 5px 14px rgba(204,0,0,0.38);
}

.register-divider{
    height:1px;
    background:var(--gray-100);
    margin:24px 0 20px;
}

.register-footer{
    text-align:center;
    font-size:0.82rem;
    color:var(--gray-500);
}

.register-footer a{
    color:var(--red-600);
    font-weight:600;
}

.register-footer a:hover{
    color:var(--red-400);
}

/* ===== RESPONSIVE ===== */

@media (max-width: 900px){

    .register-panel{
        width:320px;
        padding:32px 24px;
    }
}

@media (max-width: 700px){

    .register-panel{
        display:none;
    }

    .field-row{
        grid-template-columns:1fr;
    }

    .register-form-side{
        background:var(--gray-100);
    }
}

</style>

</head>
<body>

<div class="register-wrapper">
    <!-- RIGHT FORM SIDE -->

    <div class="register-form-side">

        <div class="register-box">

            <div class="register-box-header">

                <h1 class="register-box-title">
                    Create <span>Account</span>
                </h1>

                <p class="register-box-sub">
                    Register your library management account
                </p>

            </div>

            <div class="register-box-body">

                <?php if (!empty($error)): ?>
                    <div class="register-error">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="field-row">

                        <div class="field-group">
                            <label class="field-label" for="firstname">
                                First Name
                            </label>

                            <input
                                class="field-input"
                                type="text"
                                id="firstname"
                                name="firstname"
                                placeholder="Enter first name"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label class="field-label" for="lastname">
                                Last Name
                            </label>

                            <input
                                class="field-input"
                                type="text"
                                id="lastname"
                                name="lastname"
                                placeholder="Enter last name"
                                required
                            >
                        </div>

                    </div>

                    <div class="field-group">
                        <label class="field-label" for="username">
                            Username
                        </label>

                        <input
                            class="field-input"
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Choose a username"
                            required
                        >
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="email">
                            Email Address
                        </label>

                        <input
                            class="field-input"
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            required
                        >
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="password">
                            Password
                        </label>

                        <input
                            class="field-input"
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            required
                        >
                    </div>

                    <div class="field-group">

                        <label class="field-label">
                            Select Role
                        </label>

                        <div class="role-group">

                            <div class="role-option">
                                <input
                                    type="radio"
                                    id="student"
                                    name="role"
                                    value="student"
                                    checked
                                >

                                <label class="role-label" for="student">
                                    🎓 Student
                                </label>
                            </div>

                            <div class="role-option">
                                <input
                                    type="radio"
                                    id="staff"
                                    name="role"
                                    value="staff"
                                >

                                <label class="role-label" for="staff">
                                    👨‍💼 Staff
                                </label>
                            </div>

                        </div>

                    </div>

                    <button class="register-btn" type="submit">
                        Create Account →
                    </button>

                </form>

                <div class="register-divider"></div>

                <p class="register-footer">
                    Already have an account?
                    <a href="login.php">Sign in here</a>
                </p>

            </div>

        </div>

    </div>

</div>

</body>
</html>
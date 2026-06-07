<?php
require_once __DIR__ . '/../includes/session_polyfill.php';
session_start();
require_once __DIR__ . '/../includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES);
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'Email already registered.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $uid = $pdo->lastInsertId();

            // Default categories
            $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?,?,?),(?,?,?),(?,?,?)")
                ->execute([$uid,'Work','#6C63FF',$uid,'Personal','#4ECDC4',$uid,'Learning','#FFD93D']);

            $_SESSION['user_id']    = $uid;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TaskFlow — Register</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-wrapper">
  <div class="auth-left">
    <div class="auth-brand">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">TaskFlow</span>
    </div>
    <h2 class="auth-tagline">Start fresh.<br>Stay sharp.</h2>
    <p class="auth-sub">Join TaskFlow and bring order to your work, your goals, your life.</p>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <h1 class="auth-title">Create account</h1>
      <?php if ($error): ?>
      <div class="auth-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST" class="auth-form">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-input" placeholder="Your name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-input" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-input" placeholder="Min. 6 characters" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm" class="form-input" placeholder="Repeat password" required>
        </div>
        <button type="submit" class="btn-primary btn-full">Create Account →</button>
      </form>
      <p class="auth-footer">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
  </div>
</div>
</body>
</html>

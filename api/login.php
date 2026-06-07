<?php
require_once __DIR__ . '/../includes/session_polyfill.php';
session_start();
require_once __DIR__ . '/../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TaskFlow — Login</title>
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
    <h2 class="auth-tagline">Clarity in<br>every task.</h2>
    <p class="auth-sub">Stay focused, stay ahead. TaskFlow keeps your work beautifully organized.</p>
    <div class="auth-stats">
      <div class="auth-stat"><span>8</span><small>Demo Tasks</small></div>
      <div class="auth-stat"><span>4</span><small>Categories</small></div>
      <div class="auth-stat"><span>∞</span><small>Possibilities</small></div>
    </div>
  </div>

  <div class="auth-right">
    <div class="auth-card">
      <h1 class="auth-title">Welcome back</h1>
      <p class="auth-hint">Use demo credentials: <strong>demo@taskflow.io</strong> / <strong>demo123</strong></p>

      <?php if ($error): ?>
      <div class="auth-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="auth-form">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-input"
                 value="demo@taskflow.io" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-input"
                 value="demo123" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-primary btn-full">Sign In →</button>
      </form>
      <p class="auth-footer">Don't have an account? <a href="register.php">Create one</a></p>
    </div>
  </div>
</div>
</body>
</html>

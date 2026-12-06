<?php
session_start();

// If already logged in as admin, go straight to dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
    header('Location: admin/dashboard.php');
    exit();
}

$error   = '';
$success = '';

if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

if (isset($_GET['message']) && $_GET['message'] === 'logout') {
    $success = 'You have been logged out.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <a href="index.php" class="auth-logo">SOUTA.CO</a>
    <p class="auth-tagline">Admin Access</p>

    <?php if($error): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if($success): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form action="login_process.php" method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" required placeholder="admin@email.com" autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required placeholder="Enter your password">
        <div class="forgot-row"><a href="forgot_password.php">Forgot password?</a></div>
      </div>
      <button type="submit" class="btn btn-full" style="margin-top:8px;">Log In</button>
    </form>

    <div style="text-align:center;margin-top:20px;">
      <a href="index.php" style="font-size:13px;color:var(--gray);text-decoration:underline;text-underline-offset:2px;">← Back to Homepage</a>
    </div>
  </div>
</div>
</body>
</html>

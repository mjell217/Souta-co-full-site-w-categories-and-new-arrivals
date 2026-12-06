<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <a href="login.php" class="auth-logo">SOUTA.CO</a>
    <p class="auth-tagline">Reset your password</p>
    <div id="fpMsg"></div>
    <form id="fpForm">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" required placeholder="your@email.com">
      </div>
      <button type="submit" class="btn btn-full">Send Reset Link</button>
    </form>
    <div class="auth-link-row" style="margin-top:18px;"><a href="login.php">← Back to Login</a></div>
  </div>
</div>
<script>
document.getElementById('fpForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const fd=new FormData(this); const msg=document.getElementById('fpMsg');
  try{
    const r=await fetch('forgot_password_process.php',{method:'POST',body:fd});
    const d=await r.json();
    msg.innerHTML=d.success?'<div class="alert alert-success">'+d.message+'</div>':'<div class="alert alert-error">'+d.message+'</div>';
  }catch{ msg.innerHTML='<div class="alert alert-error">An error occurred.</div>'; }
});
</script>
</body>
</html>

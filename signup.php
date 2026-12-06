<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <a href="login.php" class="auth-logo">SOUTA.CO</a>
    <p class="auth-tagline">Join Our Thrift Community</p>

    <div id="signupSection">
      <form id="signupForm">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" id="full_name" name="full_name" required placeholder="Juan Dela Cruz">
        </div>
        <div class="form-group">
          <label>Contact Number</label>
          <input type="tel" id="contact_number" name="contact_number" required placeholder="+63 912 345 6789" pattern="[0-9+\s\-()]+">
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" id="email" name="email" required placeholder="your@email.com">
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" id="password" name="password" required placeholder="Create a strong password" minlength="6">
          <div class="pw-strength-bar"><div class="pw-bar" id="strengthBar"></div></div>
          <div class="pw-reqs">
            <div class="pw-req" id="req-length"><span class="req-icon">✗</span> At least 6 characters</div>
            <div class="pw-req" id="req-upper"><span class="req-icon">✗</span> One uppercase letter</div>
            <div class="pw-req" id="req-number"><span class="req-icon">✗</span> One number</div>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Repeat your password">
        </div>
        <div id="signupMsg"></div>
        <button type="submit" class="btn btn-full">Create Account</button>
      </form>
    </div>

    <!-- Verification Section -->
    <div id="verifySection" style="display:none;">
      <p style="font-size:14px;color:var(--dark-gray);margin-bottom:20px;text-align:center;">We sent a 6-digit code to your email. Enter it below.</p>
      <form id="verifyForm">
        <div class="form-group">
          <label>Verification Code</label>
          <input type="text" id="verifyCode" name="code" required placeholder="000000" maxlength="6" style="text-align:center;font-size:22px;letter-spacing:8px;font-weight:700;">
        </div>
        <div id="verifyMsg"></div>
        <button type="submit" class="btn btn-full">Verify Email</button>
      </form>
      <div class="auth-link-row" style="margin-top:14px;"><a href="#" onclick="goBack()">← Back</a></div>
    </div>

    <div class="auth-link-row">Already have an account? <a href="login.php">Log in</a></div>
  </div>
</div>

<script>
const pw=document.getElementById('password');
if(pw){
  pw.addEventListener('input',function(){
    const v=this.value;
    const hasLen=v.length>=6, hasUp=/[A-Z]/.test(v), hasNum=/[0-9]/.test(v);
    const bar=document.getElementById('strengthBar');
    const score=[hasLen,hasUp,hasNum].filter(Boolean).length;
    bar.className='pw-bar';
    if(score===1) bar.classList.add('pw-weak');
    else if(score===2) bar.classList.add('pw-medium');
    else if(score===3) bar.classList.add('pw-strong');
    setReq('req-length',hasLen); setReq('req-upper',hasUp); setReq('req-number',hasNum);
  });
}
function setReq(id,met){
  const el=document.getElementById(id); if(!el)return;
  el.classList.toggle('met',met);
  el.querySelector('.req-icon').textContent=met?'✓':'✗';
}

document.getElementById('signupForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const pw=document.getElementById('password').value;
  const cp=document.getElementById('confirmPassword').value;
  const msg=document.getElementById('signupMsg');
  if(pw!==cp){ msg.innerHTML='<div class="alert alert-error">Passwords do not match.</div>'; return; }
  const fd=new FormData(this);
  try{
    const r=await fetch('signup_process.php',{method:'POST',body:fd});
    const d=await r.json();
    if(d.success){ document.getElementById('signupSection').style.display='none'; document.getElementById('verifySection').style.display='block'; }
    else msg.innerHTML='<div class="alert alert-error">'+d.message+'</div>';
  }catch{ msg.innerHTML='<div class="alert alert-error">An error occurred.</div>'; }
});

document.getElementById('verifyForm')&&document.getElementById('verifyForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const fd=new FormData(this); const msg=document.getElementById('verifyMsg');
  try{
    const r=await fetch('verify_email.php',{method:'POST',body:fd});
    const d=await r.json();
    if(d.success) window.location.href='login.php?message=signup_success';
    else msg.innerHTML='<div class="alert alert-error">'+d.message+'</div>';
  }catch{ msg.innerHTML='<div class="alert alert-error">An error occurred.</div>'; }
});

function goBack(){ document.getElementById('verifySection').style.display='none'; document.getElementById('signupSection').style.display='block'; }
</script>
</body>
</html>

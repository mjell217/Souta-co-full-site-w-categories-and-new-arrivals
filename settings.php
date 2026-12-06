<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
  <style>
    .profile-pic-wrap { display:flex; align-items:center; gap:20px; margin-bottom:20px; }
    .profile-pic { width:72px; height:72px; border-radius:50%; background:var(--black); color:var(--white); display:flex; align-items:center; justify-content:center; font-size:26px; font-weight:700; font-family:var(--font-display); overflow:hidden; flex-shrink:0; }
    .profile-pic img { width:100%; height:100%; object-fit:cover; }
    .hint { font-size:12px; color:var(--gray); margin-top:5px; }
    .section-divider { height:1px; background:var(--border); margin:28px 0; }
    .section-sub { font-size:13px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; color:var(--gray); margin-bottom:18px; }
  </style>
</head>
<body>

<nav>
  <div class="nav-container">
    <a href="index.php" class="logo">SOUTA.CO</a>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="shop.php">Shop</a>
      <a href="new_arrivals.php">New Arrivals</a>
      <a href="contact.php">Contact</a>
      <?php if (isAdmin()): ?><a href="admin/dashboard.php">Admin</a><?php endif; ?>
      <div class="user-menu">
        <button class="user-button" onclick="toggleDropdown()">
          <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'],0,1)); ?></div>
          <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        </button>
        <div class="dropdown" id="userDropdown">
          <div class="user-info">
            <p><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
            <small><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
          </div>
          <a href="my_items.php">My Items</a>
          <a href="settings.php" style="font-weight:600;">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>Account Settings</h1>
  <p>Manage your profile and preferences</p>
</div>

<div class="container">
  <div class="settings-container">
    <div id="mainMessage"></div>

    <!-- Profile Card -->
    <div class="settings-card">
      <h2>Profile Information</h2>

      <div class="section-sub">Profile Picture</div>
      <div class="profile-pic-wrap">
        <div class="profile-pic" id="profilePic">
          <?php if (!empty($user['profile_picture'])): ?>
            <img src="<?php echo htmlspecialchars(imgUrl($user['profile_picture'])); ?>" alt="Profile" id="currentImg">
          <?php else: ?>
            <span id="profileInitial"><?php echo strtoupper(substr($user['full_name'],0,1)); ?></span>
          <?php endif; ?>
        </div>
        <div>
          <input type="file" id="profile_picture" accept="image/*" style="display:none;">
          <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('profile_picture').click()">Change Photo</button>
          <div class="hint" style="margin-top:8px;">JPG, PNG · Max 2MB</div>
        </div>
      </div>

      <div class="section-divider"></div>
      <div class="section-sub">Contact Information</div>

      <form id="settingsForm" enctype="multipart/form-data">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
        </div>
        <div class="form-group">
          <label>Contact Number</label>
          <input type="tel" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>" required pattern="[0-9+\s\-()]+">
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background:var(--off-white);color:var(--gray);">
          <div class="hint">Email cannot be changed.</div>
        </div>
        <button type="submit" class="btn">Save Changes</button>
      </form>
    </div>

    <!-- Password Card -->
    <div class="settings-card">
      <h2>Change Password</h2>
      <form id="passwordForm">
        <div class="form-group">
          <label>Current Password</label>
          <input type="password" name="current_password" placeholder="Enter current password">
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" minlength="6" placeholder="Min. 6 characters">
          <div class="hint">Must include a capital letter, a number, and a special character.</div>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" placeholder="Repeat new password">
        </div>
        <div id="pwMsg"></div>
        <button type="submit" class="btn">Update Password</button>
      </form>
    </div>
  </div>
</div>

<footer>© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

<script>
function toggleDropdown(){ document.getElementById('userDropdown').classList.toggle('active'); }
document.addEventListener('click',function(e){ const m=document.querySelector('.user-menu'); if(m&&!m.contains(e.target)) document.getElementById('userDropdown').classList.remove('active'); });

document.getElementById('profile_picture').addEventListener('change',function(e){
  const f=e.target.files[0]; if(!f)return;
  const r=new FileReader();
  r.onload=function(ev){
    const pic=document.getElementById('profilePic');
    pic.innerHTML='<img src="'+ev.target.result+'" style="width:100%;height:100%;object-fit:cover;">';
  };
  r.readAsDataURL(f);
});

document.getElementById('settingsForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const fd=new FormData(this);
  const fp=document.getElementById('profile_picture').files[0]; if(fp) fd.append('profile_picture',fp);
  const msg=document.getElementById('mainMessage');
  try{
    const r=await fetch('update_settings.php',{method:'POST',body:fd});
    const d=await r.json();
    msg.innerHTML=d.success?'<div class="alert alert-success">'+d.message+'</div>':'<div class="alert alert-error">'+d.message+'</div>';
    if(d.success&&d.name) document.querySelectorAll('.user-button span').forEach(el=>el.textContent=d.name);
  }catch{ msg.innerHTML='<div class="alert alert-error">An error occurred.</div>'; }
});

document.getElementById('passwordForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const fd=new FormData(this); const msg=document.getElementById('pwMsg');
  if(fd.get('new_password')!==fd.get('confirm_password')){ msg.innerHTML='<div class="alert alert-error">Passwords do not match.</div>'; return; }
  try{
    const r=await fetch('update_password.php',{method:'POST',body:fd});
    const d=await r.json();
    msg.innerHTML=d.success?'<div class="alert alert-success">'+d.message+'</div>':'<div class="alert alert-error">'+d.message+'</div>';
    if(d.success) this.reset();
  }catch{ msg.innerHTML='<div class="alert alert-error">An error occurred.</div>'; }
});
</script>
</body>
</html>

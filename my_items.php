<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
require_once 'item_helpers.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$items_query = "SELECT i.*, c.name as category_name 
                FROM items i 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.user_id = ? ORDER BY i.created_at DESC";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items_result = $stmt->get_result();
$my_rows = $items_result->fetch_all(MYSQLI_ASSOC);
$images_map = getItemImagesMap($conn, $my_rows);

$pending_count=0; $approved_count=0; $rejected_count=0;
$count_query = "SELECT status, COUNT(*) as count FROM items WHERE user_id = ? GROUP BY status";
$cs = $conn->prepare($count_query); $cs->bind_param("i",$user_id); $cs->execute();
$cr = $cs->get_result();
while($row=$cr->fetch_assoc()){
  if($row['status']=='pending') $pending_count=$row['count'];
  elseif($row['status']=='approved') $approved_count=$row['count'];
  elseif($row['status']=='rejected') $rejected_count=$row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Items — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
  <style>
    .stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:32px; }
    .stat-box { background:var(--white); border:1px solid var(--border); border-radius:var(--radius-lg); padding:22px; text-align:center; }
    .stat-box .num { font-family:var(--font-display); font-size:34px; font-weight:700; color:var(--black); }
    .stat-box .lbl { font-size:12px; color:var(--gray); margin-top:4px; text-transform:uppercase; letter-spacing:.06em; font-weight:600; }
    .my-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:20px; }
    .my-card { background:var(--white); border:1px solid var(--border); border-radius:var(--radius-lg); overflow:hidden; }
    .my-img { height:200px; background:var(--light-gray); display:flex; align-items:center; justify-content:center; position:relative; overflow:hidden; }
    .my-img img { width:100%; height:100%; object-fit:cover; }
    .status-badge { position:absolute; top:10px; right:10px; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
    .my-info { padding:16px 18px; }
    .my-title { font-family:var(--font-display); font-size:16px; margin-bottom:4px; font-weight:600; }
    .my-price { font-size:18px; font-weight:700; color:var(--black); margin:6px 0 8px; }
    .my-date { font-size:12px; color:var(--gray); }
    .rejection-box { background:#fef2f2; border:1px solid #fecaca; border-radius:var(--radius); padding:10px 12px; margin-top:10px; font-size:12px; color:#991b1b; }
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
          <a href="my_items.php" style="font-weight:600;">My Items</a>
          <a href="settings.php">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>My Items</h1>
  <p>Manage your thrift shop listings</p>
</div>

<div class="container">
  <div class="stats-row">
    <div class="stat-box"><div class="num"><?php echo $pending_count; ?></div><div class="lbl">Pending</div></div>
    <div class="stat-box"><div class="num"><?php echo $approved_count; ?></div><div class="lbl">Approved</div></div>
    <div class="stat-box"><div class="num"><?php echo $rejected_count; ?></div><div class="lbl">Rejected</div></div>
  </div>

  <?php if (count($my_rows) > 0): ?>
    <div class="my-grid">
      <?php foreach($my_rows as $item): ?>
        <div class="my-card">
          <div class="my-img">
            <?php echo renderCarousel($images_map[(int)$item['id']] ?? [], $item['title']); ?>
            <span class="status-badge status-<?php echo $item['status']; ?>"><?php echo ucfirst($item['status']); ?></span>
          </div>
          <div class="my-info">
            <div class="item-category"><?php echo htmlspecialchars($item['category_name']); ?></div>
            <div class="my-title"><?php echo htmlspecialchars($item['title']); ?></div>
            <div class="my-price">₱<?php echo number_format($item['price'],2); ?></div>
            <div class="my-date">Posted <?php echo date('M d, Y',strtotime($item['created_at'])); ?></div>
            <?php if ($item['status']==='pending'): ?>
              <button class="btn btn-outline btn-sm" style="margin-top:12px;width:100%;justify-content:center;" onclick="deleteItem(<?php echo $item['id']; ?>)">Delete</button>
            <?php endif; ?>
            <?php if ($item['status']==='rejected' && !empty($item['rejection_reason'])): ?>
              <div class="rejection-box"><strong>Rejection reason:</strong> <?php echo htmlspecialchars($item['rejection_reason']); ?></div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="no-items">
      <h3>No items posted yet</h3>
      <p>Start selling your pre-loved treasures!</p>
      <a href="shop.php" class="btn" style="margin-top:20px;">Post Your First Item</a>
    </div>
  <?php endif; ?>
</div>

<footer>© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

<script src="carousel.js?v=<?php echo @filemtime(__DIR__ . '/carousel.js'); ?>"></script>
<script>
function toggleDropdown(){ document.getElementById('userDropdown').classList.toggle('active'); }
document.addEventListener('click',function(e){ const m=document.querySelector('.user-menu'); if(m&&!m.contains(e.target)) document.getElementById('userDropdown').classList.remove('active'); });

async function deleteItem(id){
  if(!confirm('Delete this item? This cannot be undone.')) return;
  try{
    const r=await fetch('delete_item.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:id})});
    const d=await r.json();
    if(d.success) location.reload(); else alert(d.message);
  }catch{ alert('An error occurred.'); }
}
</script>
</body>
</html>

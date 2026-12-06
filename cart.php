<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$cart_query = "SELECT c.*, i.title, i.description, i.price, i.image_url, i.user_id as seller_id,
               u.full_name as seller_name, u.email as seller_email, u.contact_number as seller_contact
               FROM cart c
               JOIN items i ON c.item_id = i.id
               JOIN users u ON i.user_id = u.id
               WHERE c.user_id = ? AND i.status = 'approved'";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();
$total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cart — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
  <style>
    .cart-item { display:flex; gap:20px; padding:20px 0; border-bottom:1px solid var(--border); }
    .cart-item:last-child { border-bottom:none; }
    .cart-item-img { width:110px; height:110px; border-radius:var(--radius); background:var(--light-gray); flex-shrink:0; overflow:hidden; }
    .cart-item-img img { width:100%; height:100%; object-fit:cover; }
    .cart-item-details { flex:1; }
    .cart-item-title { font-family:var(--font-display); font-size:18px; font-weight:600; color:var(--black); margin-bottom:4px; }
    .cart-item-desc { font-size:13px; color:var(--gray); margin-bottom:8px; }
    .cart-item-seller { background:var(--off-white); border:1px solid var(--border); border-radius:var(--radius); padding:8px 12px; font-size:13px; color:var(--dark-gray); }
    .cart-item-price { font-family:var(--font-display); font-size:22px; font-weight:700; color:var(--black); margin-top:10px; }
    .btn-remove { padding:8px 14px; background:transparent; color:var(--dark-gray); border:1px solid var(--border); border-radius:var(--radius); cursor:pointer; font-size:12px; font-weight:600; font-family:var(--font-body); transition:.15s; }
    .btn-remove:hover { border-color:var(--black); color:var(--black); }
    .info-notice { background:var(--off-white); border:1px solid var(--border); border-radius:var(--radius); padding:14px 18px; margin-bottom:20px; font-size:13px; color:var(--dark-gray); }
    .cart-box { background:var(--white); border:1px solid var(--border); border-radius:var(--radius-lg); padding:24px 28px; margin-bottom:20px; }
    .empty-state { text-align:center; padding:72px 20px; }
    .empty-state h3 { font-family:var(--font-display); font-size:22px; color:var(--black); margin-bottom:10px; }
    .empty-state p { color:var(--gray); font-size:14px; }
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
          <a href="settings.php">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>Shopping Cart</h1>
  <p>Review your items before checkout</p>
</div>

<div class="container" style="max-width:900px;">
  <div id="message"></div>

  <?php if ($cart_result->num_rows > 0): ?>
    <div class="info-notice">When you checkout, sellers will be notified with your contact details to complete the transaction.</div>

    <div class="cart-box">
      <?php while($item = $cart_result->fetch_assoc()): $total += $item['price']; ?>
        <div class="cart-item">
          <div class="cart-item-img">
            <?php if (!empty($item['image_url'])): ?>
              <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
            <?php endif; ?>
          </div>
          <div class="cart-item-details">
            <div class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
            <div class="cart-item-desc"><?php echo htmlspecialchars(substr($item['description'],0,100)); ?>…</div>
            <div class="cart-item-seller">Seller: <strong><?php echo htmlspecialchars($item['seller_name']); ?></strong></div>
            <div class="cart-item-price">₱<?php echo number_format($item['price'],2); ?></div>
          </div>
          <div style="flex-shrink:0;">
            <button class="btn-remove" onclick="removeFromCart(<?php echo $item['item_id']; ?>)">Remove</button>
          </div>
        </div>
      <?php endwhile; ?>
    </div>

    <div class="cart-box">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <span style="font-size:14px;color:var(--gray);">Order Total</span>
        <span style="font-family:var(--font-display);font-size:28px;font-weight:700;color:var(--black);">₱<?php echo number_format($total,2); ?></span>
      </div>
      <button class="btn btn-full" style="font-size:15px;padding:15px;" onclick="checkout()">Checkout & Contact Sellers</button>
    </div>
  <?php else: ?>
    <div class="cart-box">
      <div class="empty-state">
        <h3>Your cart is empty</h3>
        <p>Browse our shop and add items you love!</p>
        <a href="shop.php" class="btn" style="margin-top:24px;">Browse Shop</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<footer>© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

<script>
function toggleDropdown(){ document.getElementById('userDropdown').classList.toggle('active'); }
document.addEventListener('click',function(e){ const m=document.querySelector('.user-menu'); if(m&&!m.contains(e.target)) document.getElementById('userDropdown').classList.remove('active'); });

async function removeFromCart(itemId){
  if(!confirm('Remove this item from cart?')) return;
  try{
    const r=await fetch('remove_from_cart.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:itemId})});
    const d=await r.json();
    if(d.success) location.reload(); else alert(d.message);
  }catch{ alert('An error occurred.'); }
}

async function checkout(){
  if(!confirm('Proceed with checkout?\n\nSellers will receive your contact information to complete the transaction.')) return;
  try{
    const r=await fetch('checkout.php',{method:'POST',headers:{'Content-Type':'application/json'}});
    const d=await r.json();
    if(d.success){
      document.getElementById('message').innerHTML='<div class="alert alert-success">'+d.message+'</div>';
      setTimeout(()=>{ window.location.href='index.php'; },3000);
    } else alert(d.message);
  }catch{ alert('An error occurred.'); }
}
</script>
</body>
</html>

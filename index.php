<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
require_once 'item_helpers.php';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;   // no extra file needed

$items_query = "SELECT i.*, u.full_name as seller_name, c.name as category_name 
                FROM items i 
                LEFT JOIN users u ON i.user_id = u.id 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.status IN ('approved','sold') ORDER BY i.created_at DESC LIMIT 6";
$items_result = $conn->query($items_query);
$items_rows   = $items_result ? $items_result->fetch_all(MYSQLI_ASSOC) : [];
$__avail = []; $__sold = [];
foreach ($items_rows as $__r) { if (($__r['status'] ?? '') === 'sold') $__sold[] = $__r; else $__avail[] = $__r; }
$items_rows = array_merge($__avail, $__sold);   // sold items go to the end
$images_map   = getItemImagesMap($conn, $items_rows);
$newMap       = array_flip(getNewArrivalIds());
// ── Shop by Category: every category with its number of available items ──
function categoryIconSvg($name) {
    $k = strtolower(preg_replace('/[^a-z]/i', '', (string)$name));
    $icons = [
      'bag'    => '<path d="M5.5 8h13l1 12.5h-15L5.5 8z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
      'bolt'   => '<path d="M13 2.5L4.5 13.5H11l-1 8 8.5-11H12l1-8z"/>',
      'hoodie' => '<path d="M8.5 4L3 7l2 5 3-1v10h8V11l3 1 2-5-5.5-3"/><path d="M8.5 4c.5 2.2 1.8 3.5 3.5 3.5S15 6.2 15.5 4"/><path d="M9.5 15.5h5"/><path d="M12 8v3"/>',
      'other'  => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
      'pants'  => '<path d="M7 3h10l1.5 18.5h-4.2L12 11.5l-2.3 10H5.5L7 3z"/><path d="M7 7h10"/>',
      'shorts' => '<path d="M6 4h12l2 14h-6l-2-6-2 6H4L6 4z"/><path d="M6.4 8h11.2"/>',
      'shoe'   => '<path d="M2.5 17v-4.5l5-1.5 2.5-3.5 3 2 4.5 1.2c2.5.6 4 2 4 4.3V17H2.5z"/><path d="M2.5 20h19"/><path d="M10 11.2l1.6 1.6M12.6 10.2l1.4 1.4"/>',
      'sweater'=> '<path d="M8.5 3.5L3 6.5 3.8 19h3l.7-7.5V20h9v-8.5l.7 7.5h3L21 6.5l-5.5-3c-.6 1.7-1.9 2.7-3.5 2.7s-2.9-1-3.5-2.7z"/><path d="M7.5 17h9"/>',
      'tshirt' => '<path d="M8.5 3.5L2.5 7l2.8 4.2L8 9.8V21h8V9.8l2.7 1.4L21.5 7l-6-3.5c-.6 1.7-1.9 2.7-3.5 2.7s-2.9-1-3.5-2.7z"/>',
    ];
    if (strpos($k, 'access') !== false || strpos($k, 'accec') !== false) $i = 'bag';
    elseif (strpos($k, 'active') !== false)  $i = 'bolt';
    elseif (strpos($k, 'hood') !== false)    $i = 'hoodie';
    elseif (strpos($k, 'short') !== false)   $i = 'shorts';
    elseif (strpos($k, 'pant') !== false)    $i = 'pants';
    elseif (strpos($k, 'shoe') !== false || strpos($k, 'sneak') !== false) $i = 'shoe';
    elseif (strpos($k, 'sweat') !== false)   $i = 'sweater';
    elseif (strpos($k, 'shirt') !== false || strpos($k, 'tee') !== false) $i = 'tshirt';
    else $i = 'other';
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $icons[$i] . '</svg>';
}
$cat_rows = [];
$__cr = $conn->query("SELECT c.id, c.name, COUNT(i.id) AS item_count
                      FROM categories c
                      LEFT JOIN items i ON i.category_id = c.id AND i.status = 'approved'
                      GROUP BY c.id, c.name ORDER BY c.name ASC");
if ($__cr) $cat_rows = $__cr->fetch_all(MYSQLI_ASSOC);
$cat_total = 0; foreach ($cat_rows as $__c) $cat_total += (int)$__c['item_count'];
$cat_covers = getCategoryCoverItems($conn);   // item shown on each category tile (admin-chosen, or newest)
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Souta.co — Thrift Shop</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>

<nav>
  <div class="nav-container">
    <a href="index.php" class="logo">SOUTA.CO</a>
    <div class="nav-links">
      <a href="index.php" class="active">Home</a>
      <a href="shop.php">Shop</a>
      <a href="new_arrivals.php">New Arrivals</a>
      <a href="contact.php">Contact</a>
      <?php if ($is_admin): ?><a href="admin/dashboard.php" class="btn btn-sm" style="margin-left:8px;">Dashboard</a><?php else: ?><a href="login.php" class="btn btn-sm" style="margin-left:8px;">Login</a><?php endif; ?>
    </div>
  </div>
</nav>

<!-- Hero -->
<div class="hero">
  <div class="hero-inner">
    <h1>Pre-loved Finds,<br>Unbeatable Prices</h1>
    <p>Browse unique thrift items curated just for you</p>
    <a href="shop.php" class="hero-cta">Browse Shop</a>
  </div>
</div>

<!-- Features Strip -->
<div style="background:var(--off-white);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
  <div style="max-width:1280px;margin:0 auto;padding:24px 40px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;">
    <div style="text-align:center;">
      <div style="font-size:22px;margin-bottom:6px;">🎁</div>
      <div style="font-size:13px;font-weight:600;color:var(--black);">FREE Shipping</div>
      <div style="font-size:12px;color:var(--gray);margin-top:2px;">On every item, always</div>
    </div>
    <div style="text-align:center;">
      <div style="font-size:22px;margin-bottom:6px;">✅</div>
      <div style="font-size:13px;font-weight:600;color:var(--black);">Curated Quality</div>
      <div style="font-size:12px;color:var(--gray);margin-top:2px;">Every item reviewed by our team</div>
    </div>
    <div style="text-align:center;">
      <div style="font-size:22px;margin-bottom:6px;">💬</div>
      <div style="font-size:13px;font-weight:600;color:var(--black);">Easy Ordering</div>
      <div style="font-size:12px;color:var(--gray);margin-top:2px;">Just message us on Facebook</div>
    </div>
    <div style="text-align:center;">
      <div style="font-size:22px;margin-bottom:6px;">♻️</div>
      <div style="font-size:13px;font-weight:600;color:var(--black);">Sustainable Shopping</div>
      <div style="font-size:12px;color:var(--gray);margin-top:2px;">Give pre-loved items a new home</div>
    </div>
  </div>
</div>

<!-- Shop by Category -->
<section class="cat-section" id="categories" aria-labelledby="catTitle">
  <div class="cat-head">
    <span class="cat-eyebrow">Collections</span>
    <h2 class="cat-title" id="catTitle">Shop by Category</h2>
    <p class="cat-sub">Find exactly what you&rsquo;re looking for</p>
    <div class="cat-rule"></div>
  </div>
  <div class="cat-grid">
    <?php foreach ($cat_rows as $c): $n = (int)$c['item_count']; $cv = $cat_covers[(int)$c['id']] ?? null; $cvImg = $cv['image'] ?? ''; ?>
      <a class="cat-card<?php echo $cvImg ? ' has-photo' : ''; ?>" href="shop.php?category=<?php echo (int)$c['id']; ?>" aria-label="Shop <?php echo htmlspecialchars($c['name']); ?>">
        <?php if ($cvImg): ?>
          <span class="cat-media"><img src="<?php echo htmlspecialchars($cvImg); ?>" alt="<?php echo htmlspecialchars($c['name'] . ' - ' . $cv['title']); ?>" loading="lazy" onerror="this.closest('.cat-card').classList.remove('has-photo');this.remove()"></span>
          <span class="cat-shade"></span>
        <?php endif; ?>
        <span class="cat-icon"><?php echo categoryIconSvg($c['name']); ?></span>
        <span class="cat-name"><?php echo htmlspecialchars($c['name']); ?></span>
        <span class="cat-count"><?php echo $n > 0 ? $n . ' item' . ($n !== 1 ? 's' : '') : 'Coming soon'; ?></span>
        <span class="cat-arrow">Shop <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
      </a>
    <?php endforeach; ?>
    <a class="cat-card cat-all" href="shop.php" aria-label="View all items">
      <span class="cat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg></span>
      <span class="cat-name">All Items</span>
      <span class="cat-count"><?php echo $cat_total; ?> piece<?php echo $cat_total !== 1 ? 's' : ''; ?> available</span>
      <span class="cat-arrow">Browse <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>
  </div>
</section>

<!-- Featured Items -->
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:28px;">
    <div class="section-title" style="margin-bottom:0;">Featured Items</div>
    <a href="shop.php" style="font-size:13px;font-weight:600;color:var(--black);text-decoration:underline;text-underline-offset:3px;">View all →</a>
  </div>

  <div class="product-grid">
    <?php if (count($items_rows) > 0): ?>
      <?php foreach($items_rows as $item): ?>
        <div class="product-card<?php echo ($item['status'] ?? '') === 'sold' ? ' is-sold' : ''; ?>" onclick="openDetail(<?php echo (int)$item['id']; ?>)">
          <div class="product-image">
            <?php echo renderCarousel($images_map[(int)$item['id']] ?? [], $item['title']); ?>
            <?php if (($item['status'] ?? '') === 'sold'): ?><div class="sold-overlay"><span>SOLD</span></div><?php endif; ?>
            <span class="item-condition"><?php echo htmlspecialchars($item['condition_status']); ?></span>
            <?php if (isset($newMap[(int)$item['id']])): ?><span class="new-tag">NEW</span><?php endif; ?>
          </div>
          <div class="product-info">
            <div class="product-category"><?php echo htmlspecialchars($item['category_name']); ?></div>
            <div class="product-title"><?php echo htmlspecialchars($item['title']); ?></div>
            <div class="item-footer">
              <div class="item-price">₱<?php echo number_format($item['price'],2); ?></div>
              <div class="item-seller">by <?php echo htmlspecialchars($item['seller_name']); ?></div>
            </div>
            <button class="btn-add-cart" onclick="event.stopPropagation();openDetail(<?php echo (int)$item['id']; ?>)"><?php echo ($item['status'] ?? '') === 'sold' ? 'Sold out' : 'How to Order'; ?></button>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="no-items">
        <h3>No items yet</h3>
        <p>Check back soon for amazing thrift finds!</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- CTA Banner -->
<div style="background:var(--black);color:var(--white);text-align:center;padding:72px 40px;margin-top:40px;">
  <div style="font-family:var(--font-display);font-size:clamp(24px,4vw,40px);font-weight:600;margin-bottom:14px;letter-spacing:-0.02em;">Ready to find your next treasure?</div>
  <p style="color:rgba(255,255,255,.5);font-size:15px;margin-bottom:30px;">Browse our full collection of pre-loved items</p>
  <a href="shop.php" class="hero-cta">Shop Now</a>
</div>

<!-- Item Detail Modal -->
<div class="modal" id="detailModal">
  <div class="modal-content detail-modal">
    <button class="close-detail" onclick="closeDetail()">×</button>
    <div class="detail-layout">
      <div class="detail-images" id="dMedia"></div>
      <div class="detail-info">
        <div class="detail-category" id="dCat"></div>
        <div class="detail-title" id="dTitle"></div>
        <div class="detail-price" id="dPrice"></div>
        <div class="detail-divider"></div>
        <div class="detail-meta">
          <div class="detail-meta-row"><span class="lbl">Condition</span><span class="val" id="dCond"></span></div>
          <div class="detail-meta-row"><span class="lbl">Seller</span><span class="val" id="dSeller"></span></div>
        </div>
        <p class="detail-desc" id="dDesc"></p>
        <?php if ($is_admin): ?>
        <div class="admin-actions" id="dAdmin">
          <div class="admin-actions-head">
            <span class="admin-actions-label">Admin controls</span>
            <span class="status-pill" id="dStatusPill"><i></i><b>Available</b></span>
          </div>
          <div class="admin-actions-row">
            <button type="button" class="act-btn act-sold" id="dSoldBtn" onclick="adminToggleSold()"></button>
            <button type="button" class="act-btn act-relist" id="dNewBtn" onclick="adminToggleNew()"></button>
            <button type="button" class="act-btn act-delete" id="dDelBtn" onclick="adminDelete()"></button>
          </div>
        </div>
        <?php endif; ?>
        <div class="sold-note" id="dSoldNote" style="display:none;">This item has been sold. New thrift finds are added often, so check back soon!</div>
        <div id="dOrder">
        <div class="how-to-order">
          <div class="how-to-order-heading">How to Order</div>
          <div class="hto-steps">
            <div class="hto-step"><span class="hto-num">1</span><span>Screenshot the item you want.</span></div>
            <div class="hto-step"><span class="hto-num">2</span><span>Send the screenshot to our official Facebook page <a href="https://www.facebook.com/suota.co" target="_blank" rel="noopener">Souta.co</a>.</span></div>
            <div class="hto-step"><span class="hto-num">3</span><span>Our team will assist you with the next steps to get your chosen items.</span></div>
          </div>
          <div class="free-ship">🎁 Bonus: FREE shipping on every item!</div>
        </div>
        <a href="https://www.facebook.com/suota.co" target="_blank" rel="noopener" class="btn btn-full" style="text-align:center;margin-top:4px;">Order via Facebook →</a>
        </div>
      </div>
    </div>
  </div>
</div>

<footer style="margin-top:0;">© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

<script src="carousel.js?v=<?php echo @filemtime(__DIR__ . '/carousel.js'); ?>"></script>
<script>
<?php
$js_items = [];
foreach ($items_rows as $it) {
  $js_items[(int)$it['id']] = [
    'title'  => $it['title'],
    'desc'   => $it['description'],
    'price'  => number_format($it['price'], 2),
    'cat'    => $it['category_name'] ?? '',
    'cond'   => $it['condition_status'],
    'seller' => $it['seller_name'] ?? '',
    'sold'   => ($it['status'] ?? '') === 'sold',
    'isNew'  => isset($newMap[(int)$it['id']]),
    'images' => $images_map[(int)$it['id']] ?? [],
  ];
}
?>
const ICON = {
  star:   '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7L12 3z"/></svg>',
  plus:   '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  check:  '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 9.5"/></svg>',
  undo:   '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>',
  trash:  '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>'
};
function newBtnHTML(on){ return on ? ICON.star + '<span>In New Arrivals · Remove</span>' : ICON.plus + '<span>Add to New Arrivals</span>'; }
function soldBtnHTML(sold){ return sold ? ICON.undo + '<span>Relist item</span>' : ICON.check + '<span>Mark as sold</span>'; }
let currentId = null;
const IS_ADMIN = <?php echo $is_admin ? 'true' : 'false'; ?>;
async function adminPost(url, body){
  try { const r = await fetch(url, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body)}); return await r.json(); }
  catch(e){ return {success:false, message:'Something went wrong. Please try again.'}; }
}
async function adminToggleSold(){
  const it = ITEMS[currentId]; if(!it) return;
  const btn = document.getElementById('dSoldBtn'); btn.disabled = true; btn.classList.add('is-loading');
  const d = await adminPost('admin/toggle_sold.php', {item_id: currentId, sold: it.sold ? 0 : 1});
  if(d.success) location.reload(); else { alert(d.message); btn.disabled = false; btn.classList.remove('is-loading'); }
}
async function adminToggleNew(){
  const it = ITEMS[currentId]; if(!it) return;
  const btn = document.getElementById('dNewBtn'); btn.disabled = true; btn.classList.add('is-loading');
  const d = await adminPost('admin/new_arrival_toggle.php', {item_id: currentId, value: it.isNew ? 0 : 1});
  if(d.success) location.reload(); else { alert(d.message); btn.disabled = false; btn.classList.remove('is-loading'); }
}
async function adminDelete(){
  const it = ITEMS[currentId]; if(!it) return;
  if(!confirm('Delete "'+it.title+'"?\n\nThis permanently removes the item and all its photos. This cannot be undone.')) return;
  const btn = document.getElementById('dDelBtn'); btn.disabled = true; btn.classList.add('is-loading');
  const d = await adminPost('admin/delete_item_admin.php', {item_id: currentId});
  if(d.success) location.reload(); else { alert(d.message || 'Could not delete the item.'); btn.disabled = false; btn.classList.remove('is-loading'); }
}
const ITEMS = <?php echo json_encode($js_items, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;
function openDetail(id){
  const it = ITEMS[id]; if(!it) return;
  document.getElementById('dCat').textContent    = it.cat;
  document.getElementById('dTitle').textContent  = it.title;
  document.getElementById('dPrice').textContent  = '₱'+it.price;
  document.getElementById('dCond').textContent   = it.cond;
  document.getElementById('dSeller').textContent = it.seller;
  document.getElementById('dDesc').textContent   = it.desc;
  const media = document.getElementById('dMedia');
  media.innerHTML = '';
  if(it.images && it.images.length){ media.appendChild(SoutaCarousel.build(it.images, it.title)); }
  else { media.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--gray);font-size:14px;">No Image</div>'; }
  currentId = id;
  const sold = !!it.sold;
  document.getElementById('dOrder').style.display    = sold ? 'none' : '';
  document.getElementById('dSoldNote').style.display = sold ? '' : 'none';
  if (IS_ADMIN) {
    const sb = document.getElementById('dSoldBtn');
    sb.innerHTML = soldBtnHTML(sold); sb.className = 'act-btn ' + (sold ? 'act-relist' : 'act-sold');
    document.getElementById('dDelBtn').innerHTML = ICON.trash + '<span>Delete</span>';
    document.getElementById('dNewBtn').innerHTML = newBtnHTML(!!it.isNew);
    const pill = document.getElementById('dStatusPill'); pill.className = 'status-pill' + (sold ? ' is-sold' : ''); pill.querySelector('b').textContent = sold ? 'Sold' : 'Available';
  }
  document.getElementById('detailModal').classList.add('active');
}
function closeDetail(){ document.getElementById('detailModal').classList.remove('active'); }
document.getElementById('detailModal').addEventListener('click',function(e){ if(e.target===this)closeDetail(); });
document.addEventListener('keydown',function(e){
  const m=document.getElementById('detailModal'); if(!m.classList.contains('active')) return;
  if(e.key==='Escape') closeDetail();
  else if(e.key==='ArrowLeft'||e.key==='ArrowRight'){
    const b=m.querySelector('.carousel-btn.'+(e.key==='ArrowLeft'?'prev':'next'));
    if(b && !b.disabled) b.click();
  }
});
</script>
</body>
</html>

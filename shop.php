<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
require_once 'item_helpers.php';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;   // no extra file needed

$items_query = "SELECT i.*, u.full_name as seller_name, c.name as category_name 
                FROM items i 
                LEFT JOIN users u ON i.user_id = u.id 
                LEFT JOIN categories c ON i.category_id = c.id 
                WHERE i.status IN ('approved','sold') ORDER BY i.created_at DESC";
$items_result = $conn->query($items_query);
$items_rows   = $items_result ? $items_result->fetch_all(MYSQLI_ASSOC) : [];
$__avail = []; $__sold = [];
foreach ($items_rows as $__r) { if (($__r['status'] ?? '') === 'sold') $__sold[] = $__r; else $__avail[] = $__r; }
$items_rows = array_merge($__avail, $__sold);   // sold items go to the end
$images_map   = getItemImagesMap($conn, $items_rows);
$newMap       = array_flip(getNewArrivalIds());

$categories_query = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn->query($categories_query);

// Category chosen from the home page (shop.php?category=ID)
$sel_cat = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sel_cat_name = '';
if ($sel_cat > 0) {
  $__s = $conn->prepare("SELECT name FROM categories WHERE id = ?");
  $__s->bind_param('i', $sel_cat); $__s->execute();
  $__r = $__s->get_result()->fetch_assoc();
  if ($__r) $sel_cat_name = $__r['name']; else $sel_cat = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $sel_cat_name ? htmlspecialchars($sel_cat_name) . ' — ' : ''; ?>Shop — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>

<nav>
  <div class="nav-container">
    <a href="index.php" class="logo">SOUTA.CO</a>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="shop.php" class="active">Shop</a>
      <a href="new_arrivals.php">New Arrivals</a>
      <a href="contact.php">Contact</a>
      <?php if ($is_admin): ?><a href="admin/dashboard.php" class="btn btn-sm" style="margin-left:8px;">Dashboard</a><?php else: ?><a href="login.php" class="btn btn-sm" style="margin-left:8px;">Login</a><?php endif; ?>
    </div>
  </div>
</nav>

<?php $banner = getBanner(); ?>
<div class="page-header<?php echo $banner ? ' has-media' : ''; ?>">
  <?php if ($banner) echo bannerMediaHTML($banner); ?>
  <?php if ($is_admin): ?><a href="admin/banner.php" class="hero-edit"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/></svg><?php echo $banner ? 'Change banner' : 'Add banner'; ?></a><?php endif; ?>
  <h1><?php echo $sel_cat_name ? htmlspecialchars($sel_cat_name) : 'Shop Thrift Items'; ?></h1>
  <p><?php echo $sel_cat_name ? 'Browse our pre-loved ' . htmlspecialchars(strtolower($sel_cat_name)) . ' collection' : 'Discover unique pre-loved treasures'; ?></p>
  <?php if ($sel_cat_name): ?><div class="cat-active-chip">Category: <?php echo htmlspecialchars($sel_cat_name); ?> <a href="shop.php" title="Clear category" aria-label="Clear category">&times;</a></div><?php endif; ?>
</div>

<div class="container">
  <!-- Filter Bar -->
  <div class="action-bar">
    <div class="filter-section">
      <select id="categoryFilter" onchange="filterItems()" style="width:auto;">
        <option value="">All Categories</option>
        <?php while($cat=$categories_result->fetch_assoc()): ?>
          <option value="<?php echo $cat['id']; ?>"<?php echo ((int)$cat['id'] === $sel_cat) ? ' selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
        <?php endwhile; ?>
      </select>
      <input type="text" id="searchInput" placeholder="Search items…" onkeyup="searchItems()" style="width:220px;">
    </div>
    <span id="countLabel" style="font-size:13px;color:var(--gray);"></span>
  </div>

  <!-- Grid -->
  <div class="items-grid" id="itemsGrid">
    <?php 
    $total = count($items_rows);
    if ($total > 0): ?>
      <?php foreach($items_rows as $item): ?>
        <div class="item-card<?php echo ($item['status'] ?? '') === 'sold' ? ' is-sold' : ''; ?>"
             data-category="<?php echo $item['category_id']; ?>"
             data-title="<?php echo htmlspecialchars(strtolower($item['title'])); ?>"
             onclick="openDetail(<?php echo (int)$item['id']; ?>)">
          <div class="item-image">
            <?php echo renderCarousel($images_map[(int)$item['id']] ?? [], $item['title']); ?>
            <?php if (($item['status'] ?? '') === 'sold'): ?><div class="sold-overlay"><span>SOLD</span></div><?php endif; ?>
            <span class="item-condition"><?php echo htmlspecialchars($item['condition_status']); ?></span>
            <?php if (isset($newMap[(int)$item['id']])): ?><span class="new-tag">NEW</span><?php endif; ?>
          </div>
          <div class="item-info">
            <div class="item-category"><?php echo htmlspecialchars($item['category_name']); ?></div>
            <h3 class="item-title"><?php echo htmlspecialchars($item['title']); ?></h3>
            <p class="item-description"><?php echo htmlspecialchars($item['description']); ?></p>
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
        <h3>No items available yet</h3>
        <p>Check back soon!</p>
      </div>
    <?php endif; ?>
  </div>

  <div id="noResults" style="display:none;text-align:center;padding:60px 20px;color:var(--gray);">
    <h3 style="font-family:var(--font-display);font-size:20px;color:var(--black);margin-bottom:8px;">No items match your search</h3>
    <p>Try a different keyword or category.</p>
  </div>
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

<footer>© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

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
const totalItems = <?php echo $total; ?>;
updateCount(totalItems);

function updateCount(n){
  document.getElementById('countLabel').textContent = n + ' item' + (n!==1?'s':'') + ' found';
}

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

function applyFilters(){
  const cat = document.getElementById('categoryFilter').value;
  const q   = document.getElementById('searchInput').value.toLowerCase().trim();
  const cards = document.querySelectorAll('.item-card');
  let visible = 0;
  cards.forEach(c=>{
    const matchCat = cat==='' || c.dataset.category===cat;
    const matchQ   = q==='' || c.dataset.title.includes(q);
    const show = matchCat && matchQ;
    c.style.display = show ? '' : 'none';
    if(show) visible++;
  });
  updateCount(visible);
  document.getElementById('noResults').style.display = visible===0 ? 'block' : 'none';
  document.getElementById('itemsGrid').style.display = visible===0 ? 'none' : '';
}

function filterItems(){
  applyFilters();
  // keep the address bar in sync so a filtered view can be shared / bookmarked
  const v = document.getElementById('categoryFilter').value;
  try { history.replaceState(null, '', v ? 'shop.php?category=' + encodeURIComponent(v) : 'shop.php'); } catch(e){}
}
function searchItems(){ applyFilters(); }
applyFilters();   // apply the category preselected via ?category=
</script>
</body>
</html>

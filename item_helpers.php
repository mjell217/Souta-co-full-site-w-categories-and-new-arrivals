<?php
/**
 * Item helpers: multi-photo support + condition list.
 * Requires config.php (for imgUrl()).
 */
require_once __DIR__ . '/config.php';

const ITEM_MAX_PHOTOS = 10;
const ITEM_CONDITIONS = ['Brand New', 'Like New', 'Lightly Used'];

/**
 * Returns [item_id => [full image URLs in display order]] for the given item rows.
 * Falls back to items.image_url if an item has no rows in item_images
 * (also keeps the site working before the migration has been run).
 */
function getItemImagesMap($conn, array $itemRows) {
    $map = [];
    $ids = [];
    foreach ($itemRows as $r) {
        $id = (int)$r['id'];
        $ids[] = $id;
        $map[$id] = [];
    }
    if ($ids) {
        try {
            $idList = implode(',', $ids);
            $res = $conn->query("SELECT item_id, image_url FROM item_images WHERE item_id IN ($idList) ORDER BY item_id, sort_order, id");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $map[(int)$row['item_id']][] = imgUrl($row['image_url']);
                }
            }
        } catch (Throwable $e) {
            // item_images table not created yet -> use the cover image only
        }
    }
    foreach ($itemRows as $r) {
        $id = (int)$r['id'];
        if (empty($map[$id]) && !empty($r['image_url'])) {
            $map[$id] = [imgUrl($r['image_url'])];
        }
    }
    return $map;
}

/** Server-side markup for a swipeable photo carousel (see carousel.js / style.css). */
function renderCarousel(array $images, $alt = '') {
    if (!$images) {
        return '<span style="color:var(--gray);font-size:13px;">No Image</span>';
    }
    $n   = count($images);
    $alt = htmlspecialchars((string)$alt, ENT_QUOTES, 'UTF-8');
    $h   = '<div class="carousel" data-count="' . $n . '"><div class="carousel-track">';
    foreach ($images as $i => $src) {
        $h .= '<div class="carousel-slide"><img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
            . '" alt="' . $alt . ($n > 1 ? ' - photo ' . ($i + 1) : '') . '" draggable="false"'
            . ($i > 0 ? ' loading="lazy"' : '') . '></div>';
    }
    $h .= '</div>';
    if ($n > 1) {
        $h .= '<button type="button" class="carousel-btn prev" aria-label="Previous photo">&#8249;</button>';
        $h .= '<button type="button" class="carousel-btn next" aria-label="Next photo">&#8250;</button>';
        $h .= '<div class="carousel-dots">' . str_repeat('<span class="dot"></span>', $n) . '</div>';
        $h .= '<span class="carousel-count">1/' . $n . '</span>';
    }
    return $h . '</div>';
}

/** Collect every stored photo path (cover + gallery) of an item. Call BEFORE deleting the item row. */
function collectItemImagePaths($conn, $item_id, $coverUrl = null) {
    $paths = [];
    if (!empty($coverUrl)) $paths[] = $coverUrl;
    try {
        $item_id = (int)$item_id;
        $res = $conn->query("SELECT image_url FROM item_images WHERE item_id = $item_id");
        if ($res) while ($row = $res->fetch_assoc()) $paths[] = $row['image_url'];
    } catch (Throwable $e) { /* table not created yet */ }
    return array_values(array_unique($paths));
}

/** Delete photo files from disk. Only touches files inside uploads/items/. */
function unlinkItemImages(array $paths) {
    foreach ($paths as $p) {
        $rel = ltrim(str_replace('\\', '/', (string)$p), '/');
        if (strpos($rel, 'uploads/items/') !== 0 || strpos($rel, '..') !== false) continue;
        $full = __DIR__ . '/' . $rel;
        if (is_file($full)) @unlink($full);
    }
}

/** Run a cleanup query and ignore failures (e.g. the optional `cart` table does not exist on this database). */
function tryQuery($conn, $sql) {
    try { $conn->query($sql); return true; }
    catch (Throwable $e) { return false; }
}


/* ───────── Shop banner (photo or video behind "Shop Thrift Items") ───────── */
function bannerDir() { return __DIR__ . '/uploads/banner/'; }

/** Current banner settings, or null if none / file missing. */
function getBanner() {
    $f = bannerDir() . 'banner.json';
    if (!is_file($f)) return null;
    $j = json_decode(@file_get_contents($f), true);
    if (!is_array($j) || empty($j['file'])) return null;
    $name = basename($j['file']);
    if (!is_file(bannerDir() . $name)) return null;
    return [
        'type'     => (($j['type'] ?? '') === 'video') ? 'video' : 'image',
        'file'     => $name,
        'url'      => 'uploads/banner/' . rawurlencode($name),   // file names are unique per upload, so no cache problems
        'overlay'  => max(0, min(85, (int)($j['overlay'] ?? 40))),
        'position' => in_array($j['position'] ?? 'center', ['top', 'center', 'bottom'], true) ? $j['position'] : 'center',
    ];
}

function bannerCssPosition($pos) { return $pos === 'top' ? 'center top' : ($pos === 'bottom' ? 'center bottom' : 'center center'); }

/** The media layer that sits behind the banner text (fills the whole banner). */
function bannerMediaHTML(array $b, $urlPrefix = '') {   // $urlPrefix = '../' when used from the admin folder
    $url = htmlspecialchars($urlPrefix . $b['url'], ENT_QUOTES, 'UTF-8');
    $h = '<div class="hero-media" style="--hero-pos:' . bannerCssPosition($b['position']) . '">';
    if ($b['type'] === 'video') {
        $h .= '<video src="' . $url . '" autoplay muted loop playsinline preload="auto" disablepictureinpicture aria-hidden="true"></video>';
    } else {
        $h .= '<img src="' . $url . '" alt="" aria-hidden="true">';
    }
    return $h . '<div class="hero-shade" style="opacity:' . ($b['overlay'] / 100) . '"></div></div>';
}


/* ───────── New Arrivals: ids the admin has pinned (newest pinned first) ───────── */
function newArrivalFile() { return __DIR__ . '/uploads/data/new_arrivals.json'; }

function getNewArrivalIds() {
    $f = newArrivalFile();
    if (!is_file($f)) return [];
    $j = json_decode(@file_get_contents($f), true);
    if (!is_array($j) || !isset($j['ids']) || !is_array($j['ids'])) return [];
    return array_values(array_unique(array_map('intval', $j['ids'])));
}

/** Pin ($on = true) or unpin an item. Pinned items go to the front of the list. */
function setNewArrival($item_id, $on = true) {
    $item_id = (int)$item_id;
    $dir = dirname(newArrivalFile());
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return false;
    $ids = array_values(array_filter(getNewArrivalIds(), function ($x) use ($item_id) { return $x !== $item_id; }));
    if ($on) array_unshift($ids, $item_id);
    return @file_put_contents(newArrivalFile(), json_encode(['ids' => $ids]), LOCK_EX) !== false;
}


/* ───────── Category covers: the item shown on each "Shop by Category" tile ─────────
   Stored in uploads/data/category_covers.json as {"covers":{"<category_id>":<item_id>}}.
   If the admin has not picked an item for a category, the newest approved item of that category is used. */
function categoryCoverFile() { return __DIR__ . '/uploads/data/category_covers.json'; }

function getCategoryCovers() {
    $f = categoryCoverFile();
    if (!is_file($f)) return [];
    $j = json_decode(@file_get_contents($f), true);
    if (!is_array($j) || !isset($j['covers']) || !is_array($j['covers'])) return [];
    $out = [];
    foreach ($j['covers'] as $cat => $item) { if ((int)$cat > 0 && (int)$item > 0) $out[(int)$cat] = (int)$item; }
    return $out;
}

/** Pin $item_id as the cover of $cat_id. Pass $item_id = 0 to go back to automatic (newest item). */
function setCategoryCover($cat_id, $item_id) {
    $cat_id = (int)$cat_id; $item_id = (int)$item_id;
    $dir = dirname(categoryCoverFile());
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return false;
    $covers = getCategoryCovers();
    if ($item_id > 0) $covers[$cat_id] = $item_id; else unset($covers[$cat_id]);
    return @file_put_contents(categoryCoverFile(), json_encode(['covers' => (object)$covers]), LOCK_EX) !== false;
}

/**
 * Returns [category_id => ['id','title','image','pinned']] - the item to show on each category tile.
 * Pinned item (if still approved/sold and still in that category) wins, otherwise newest approved item.
 */
function getCategoryCoverItems($conn) {
    $covers = getCategoryCovers();
    $out = [];
    if ($covers) {
        $ids = implode(',', array_map('intval', array_values($covers)));
        $res = $conn->query("SELECT id, category_id, title, image_url FROM items WHERE id IN ($ids) AND status IN ('approved','sold')");
        if ($res) while ($r = $res->fetch_assoc()) {
            $cat = (int)$r['category_id'];
            if (isset($covers[$cat]) && $covers[$cat] === (int)$r['id']) { $r['pinned'] = true; $out[$cat] = $r; }
        }
    }
    $res = $conn->query("SELECT id, category_id, title, image_url FROM items WHERE status = 'approved' AND category_id IS NOT NULL ORDER BY created_at DESC");
    if ($res) while ($r = $res->fetch_assoc()) {
        $cat = (int)$r['category_id'];
        if (!isset($out[$cat]) && !empty($r['image_url'])) { $r['pinned'] = false; $out[$cat] = $r; }
    }
    $map = getItemImagesMap($conn, array_values($out));
    foreach ($out as $cat => $r) $out[$cat]['image'] = $map[(int)$r['id']][0] ?? '';
    return $out;
}


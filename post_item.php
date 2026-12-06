<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
require_once 'item_helpers.php';

header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // always throw exceptions (PHP < 8.1 too)

requireLogin();

function fail($msg) {
    echo json_encode(['success' => false, 'message' => $msg]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Invalid request method');
}

// If the whole request exceeded the server's post_max_size, PHP empties $_POST and $_FILES
if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
    fail('Upload too large for the server (limit ' . ini_get('post_max_size') . '). Try fewer or smaller photos.');
}

$user_id          = $_SESSION['user_id'];
$title            = trim($_POST['title'] ?? '');
$category_id      = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? (int)$_POST['category_id'] : null;
$description      = trim($_POST['description'] ?? '');
$price            = $_POST['price'] ?? 0;
$condition_status = $_POST['condition_status'] ?? '';

// Validation
if (empty($title) || empty($description) || empty($price)) {
    fail('Please fill in all required fields');
}
if ($price < 0) {
    fail('Price must be a positive number');
}
if (!in_array($condition_status, ITEM_CONDITIONS, true)) {
    fail('Please choose a condition: Brand New, Like New, or Lightly Used');
}

// ── Collect + validate photos (item_images[], up to 10) ──────────────────────
$allowed_mimes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
$max_size = 5 * 1024 * 1024; // 5MB each
$photos   = [];

if (!empty($_FILES['item_images']['name'])) {
    $f = $_FILES['item_images'];
    $names = is_array($f['name']) ? array_keys($f['name']) : [];
    foreach ($names as $k) {
        $err = $f['error'][$k];
        if ($err === UPLOAD_ERR_NO_FILE) continue; // empty slot
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            fail('A photo is too large for the server. Maximum size is 5MB per photo.');
        }
        if ($err !== UPLOAD_ERR_OK) {
            fail('One of the photos failed to upload. Please try again.');
        }
        if ($f['size'][$k] > $max_size) {
            fail('File too large. Maximum size is 5MB per photo.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$k]);
        if (!isset($allowed_mimes[$mime])) {
            fail('Invalid file type. Only JPG, PNG, GIF, and WebP are allowed');
        }
        $photos[] = ['tmp' => $f['tmp_name'][$k], 'ext' => $allowed_mimes[$mime]];
    }
}

if (count($photos) > ITEM_MAX_PHOTOS) {
    fail('You can upload up to ' . ITEM_MAX_PHOTOS . ' photos per item.');
}

// ── Save files ───────────────────────────────────────────────────────────────
$upload_dir = 'uploads/items/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$saved = []; // relative paths, in display order (first = cover)
foreach ($photos as $i => $p) {
    $filename = 'item_' . $user_id . '_' . time() . '_' . uniqid() . '_' . ($i + 1) . '.' . $p['ext'];
    $filepath = $upload_dir . $filename;
    if (!move_uploaded_file($p['tmp'], $filepath)) {
        unlinkItemImages($saved);
        fail('Failed to upload image');
    }
    $saved[] = $filepath;
}
$image_url = $saved[0] ?? ''; // cover photo (kept in items.image_url for compatibility)

// If admin posts, auto-approve
$status      = isAdmin() ? 'approved' : 'pending';
$approved_by = isAdmin() ? $user_id : null;
$approved_at = isAdmin() ? date('Y-m-d H:i:s') : null;

// ── Insert item + photos together ────────────────────────────────────────────
try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("INSERT INTO items (user_id, category_id, title, description, price, condition_status, image_url, status, approved_by, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissdsssis", $user_id, $category_id, $title, $description, $price, $condition_status, $image_url, $status, $approved_by, $approved_at);
    $stmt->execute();
    $item_id = $conn->insert_id;
    $stmt->close();

    if ($saved) {
        try {
            $ins = $conn->prepare("INSERT INTO item_images (item_id, image_url, sort_order) VALUES (?, ?, ?)");
            foreach ($saved as $order => $path) {
                $ins->bind_param("isi", $item_id, $path, $order);
                $ins->execute();
            }
            $ins->close();
        } catch (mysqli_sql_exception $e) {
            // item_images table missing (migration not run yet): fall back to cover image only
            if ($e->getCode() == 1146) {
                unlinkItemImages(array_slice($saved, 1));
                $saved = array_slice($saved, 0, 1);
            } else {
                throw $e;
            }
        }
    }

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    unlinkItemImages($saved);
    fail('Failed to post item. Please try again.');
}

echo json_encode([
    'success' => true,
    'message' => isAdmin() ? 'Item posted successfully!' : 'Item submitted for approval! Admin will review it soon.'
]);

$conn->close();
?>

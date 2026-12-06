<?php
// Database configuration - InfinityFree
define('DB_HOST', 'sql102.infinityfree.com');
define('DB_USER', 'if0_41790081');
define('DB_PASS', 'Tuslobbuwa95');
define('DB_NAME', 'if0_41790081_souta_thriftshop');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to utf8mb4
mysqli_set_charset($conn, "utf8mb4");

// ── SITE BASE URL ─────────────────────────────────────────────────────────────
$protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$configDir = str_replace('\\', '/', dirname(__FILE__));
$docRoot   = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$basePath  = $docRoot ? '/' . trim(str_replace($docRoot, '', $configDir), '/') : '';

define('SITE_URL', $protocol . '://' . $host . rtrim($basePath, '/'));

/**
 * imgUrl($raw) - converts stored image path to full URL
 */
function imgUrl($raw) {
    if (empty($raw)) return '';
    if (strpos($raw, 'http://') === 0 || strpos($raw, 'https://') === 0) return $raw;
    return SITE_URL . '/' . ltrim(str_replace('\\', '/', $raw), '/');
}
?>

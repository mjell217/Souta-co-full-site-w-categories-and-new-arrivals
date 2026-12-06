<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
require_once 'item_helpers.php';

header('Content-Type: application/json');

requireLogin();

$json = file_get_contents('php://input');
$data = json_decode($json, true);

$item_id = $data['item_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if (empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid item ID']);
    exit();
}

// Check if item belongs to user and is pending
$stmt = $conn->prepare("SELECT id, image_url, status FROM items WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $item_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item not found or unauthorized']);
    exit();
}

$item = $result->fetch_assoc();

// Only allow deleting pending items
if ($item['status'] !== 'pending') {
    echo json_encode(['success' => false, 'message' => 'Only pending items can be deleted']);
    exit();
}

// Collect every photo path first (rows are removed with the item)
$photo_paths = collectItemImagePaths($conn, $item_id, $item['image_url']);

// Delete the item
$stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
$stmt->bind_param("i", $item_id);

if ($stmt->execute()) {
    // Delete all associated photo files
    unlinkItemImages($photo_paths);
    setNewArrival($item_id, false);
    
    echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete item']);
}

$stmt->close();
$conn->close();
?>
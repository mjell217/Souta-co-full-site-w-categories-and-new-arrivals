<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';

header('Content-Type: application/json');

requireLogin();

$json = file_get_contents('php://input');
$data = json_decode($json, true);

$user_id = $_SESSION['user_id'];
$item_id = $data['item_id'] ?? 0;

if (empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid item']);
    exit();
}

// Check if item exists and is approved
$stmt = $conn->prepare("SELECT id, user_id, status FROM items WHERE id = ? AND status = 'approved'");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item not available']);
    exit();
}

$item = $result->fetch_assoc();

// Check if user is trying to buy their own item
if ($item['user_id'] == $user_id) {
    echo json_encode(['success' => false, 'message' => 'You cannot buy your own item']);
    exit();
}

// Add to cart (or update if already exists)
$stmt = $conn->prepare("INSERT INTO cart (user_id, item_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE quantity = quantity");
$stmt->bind_param("ii", $user_id, $item_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Item added to cart']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add to cart']);
}

$stmt->close();
$conn->close();
?>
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

$stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND item_id = ?");
$stmt->bind_param("ii", $user_id, $item_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to remove item']);
}

$stmt->close();
$conn->close();
?>
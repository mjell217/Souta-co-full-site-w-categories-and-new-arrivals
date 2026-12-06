<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';

header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = trim($_POST['full_name'] ?? '');
$contact_number = trim($_POST['contact_number'] ?? '');

// Validation
if (empty($full_name) || empty($contact_number)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Validate contact number
if (!preg_match('/^[0-9+\s\-()]+$/', $contact_number)) {
    echo json_encode(['success' => false, 'message' => 'Invalid contact number format']);
    exit();
}

// Update database
$stmt = $conn->prepare("UPDATE users SET full_name = ?, contact_number = ? WHERE id = ?");
$stmt->bind_param("ssi", $full_name, $contact_number, $user_id);

if ($stmt->execute()) {
    // Update session
    $_SESSION['user_name'] = $full_name;
    
    echo json_encode([
        'success' => true,
        'message' => 'Contact information updated successfully!',
        'new_name' => $full_name
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update information']);
}

$stmt->close();
$conn->close();
?>
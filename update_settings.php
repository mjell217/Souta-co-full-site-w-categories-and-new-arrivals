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
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';

$reload_needed = false;
$updates = [];

// Validate basic info
if (empty($full_name) || empty($contact_number)) {
    echo json_encode(['success' => false, 'message' => 'Name and contact number are required']);
    exit();
}

// Validate contact number
if (!preg_match('/^[0-9+\s\-()]+$/', $contact_number)) {
    echo json_encode(['success' => false, 'message' => 'Invalid contact number format']);
    exit();
}

// Handle profile picture upload
$profile_picture_path = null;
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['profile_picture'];
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image type']);
        exit();
    }

    if ($file['size'] > $max_size) {
        echo json_encode(['success' => false, 'message' => 'Image too large (max 5MB)']);
        exit();
    }

    $upload_dir = 'uploads/profiles/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $profile_picture_path = $filepath;
        $updates[] = 'profile picture';
    }
}

// Handle password change
if (!empty($current_password) && !empty($new_password)) {
    // Get current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!password_verify($current_password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        exit();
    }

    // Validate new password
    if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit();
    }

    if (!preg_match('/[A-Z]/', $new_password)) {
        echo json_encode(['success' => false, 'message' => 'Password must contain uppercase letter']);
        exit();
    }

    if (!preg_match('/[0-9]/', $new_password)) {
        echo json_encode(['success' => false, 'message' => 'Password must contain number']);
        exit();
    }

    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
        echo json_encode(['success' => false, 'message' => 'Password must contain special character']);
        exit();
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashed_password, $user_id);
    $stmt->execute();
    
    $updates[] = 'password';
}

// Update contact information
$sql = "UPDATE users SET full_name = ?, contact_number = ?";
$params = [$full_name, $contact_number];
$types = "ss";

if ($profile_picture_path) {
    $sql .= ", profile_picture = ?";
    $params[] = $profile_picture_path;
    $types .= "s";
}

$sql .= " WHERE id = ?";
$params[] = $user_id;
$types .= "i";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    // Update session
    if ($full_name !== $_SESSION['user_name']) {
        $_SESSION['user_name'] = $full_name;
        $reload_needed = true;
    }
    
    $updates[] = 'contact information';
    
    $message = 'Successfully updated: ' . implode(', ', $updates);
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'reload' => $reload_needed
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update settings']);
}

$stmt->close();
$conn->close();
?>
<?php
session_start();
require_once 'config.php';
require_once 'admin_helper.php';
require_once 'send_email.php';

header('Content-Type: application/json');

requireLogin();

$user_id = $_SESSION['user_id'];

// Get buyer information
$buyer_stmt = $conn->prepare("SELECT full_name, email, contact_number FROM users WHERE id = ?");
$buyer_stmt->bind_param("i", $user_id);
$buyer_stmt->execute();
$buyer = $buyer_stmt->get_result()->fetch_assoc();

if (!$buyer) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
}

// Get cart items with seller details
$cart_query = "SELECT c.item_id, i.title, i.price, i.user_id as seller_id,
               u.full_name as seller_name, u.email as seller_email
               FROM cart c
               JOIN items i ON c.item_id = i.id
               JOIN users u ON i.user_id = u.id
               WHERE c.user_id = ? AND i.status = 'approved'";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if ($cart_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit();
}

$success_count = 0;
$total_items = $cart_result->num_rows;

// Process each item and send email to seller
while ($item = $cart_result->fetch_assoc()) {
    // Create transaction record
    $trans_stmt = $conn->prepare("INSERT INTO transactions (buyer_id, seller_id, item_id, buyer_name, buyer_email, buyer_contact, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $trans_stmt->bind_param("iiisss", $user_id, $item['seller_id'], $item['item_id'], $buyer['full_name'], $buyer['email'], $buyer['contact_number']);
    $trans_stmt->execute();
    
    // Send email to seller
    $subject = "🛒 New Buyer Interested in Your Item: " . $item['title'];
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='color: white; margin: 0;'>🎉 Great News!</h1>
                <p style='color: white; margin: 10px 0 0 0; opacity: 0.9;'>Someone wants to buy your item!</p>
            </div>
            
            <div style='background: white; padding: 30px; border: 1px solid #e1e8ed; border-top: none;'>
                <h2 style='color: #667eea; margin-top: 0;'>Item Details</h2>
                <div style='background: #f7f9fc; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>
                    <p style='margin: 5px 0;'><strong>Item:</strong> " . htmlspecialchars($item['title']) . "</p>
                    <p style='margin: 5px 0;'><strong>Price:</strong> ₱" . number_format($item['price'], 2) . "</p>
                </div>
                
                <h2 style='color: #667eea;'>Buyer Contact Information</h2>
                <div style='background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107;'>
                    <p style='margin: 8px 0;'><strong>👤 Name:</strong> " . htmlspecialchars($buyer['full_name']) . "</p>
                    <p style='margin: 8px 0;'><strong>📧 Email:</strong> <a href='mailto:" . htmlspecialchars($buyer['email']) . "'>" . htmlspecialchars($buyer['email']) . "</a></p>
                    <p style='margin: 8px 0;'><strong>📱 Contact:</strong> " . htmlspecialchars($buyer['contact_number']) . "</p>
                </div>
                
                <div style='background: #e7f3ff; padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #667eea;'>
                    <p style='margin: 0; font-size: 14px;'><strong>What to do next:</strong></p>
                    <ol style='margin: 10px 0; padding-left: 20px; font-size: 14px;'>
                        <li>Contact the buyer using the information above</li>
                        <li>Arrange payment and delivery details</li>
                        <li>Complete the transaction safely</li>
                    </ol>
                </div>
            </div>
            
            <div style='text-align: center; padding: 20px; color: #666; font-size: 12px;'>
                <p>This notification was sent by Souta.co Thrift Shop</p>
                <p style='margin-top: 10px;'>Thank you for being part of our community! 💚</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    if (sendEmail($item['seller_email'], $item['seller_name'], $subject, $message)) {
        $success_count++;
    }
}

// Clear cart
$clear_stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
$clear_stmt->bind_param("i", $user_id);
$clear_stmt->execute();

if ($success_count > 0) {
    echo json_encode([
        'success' => true,
        'message' => 'Checkout successful! ' . $success_count . ' seller(s) have been notified with your contact information. They will reach out to you soon!'
    ]);
} else {
    echo json_encode([
        'success' => true,
        'message' => 'Checkout completed! However, some emails may not have been sent. Please check your cart history.'
    ]);
}

$stmt->close();
$conn->close();
?>
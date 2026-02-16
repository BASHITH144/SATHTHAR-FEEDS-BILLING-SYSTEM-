<?php
session_start();
require_once __DIR__ . '/db_connect.php';

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin'] || !isset($_SESSION['customer_id'])) {
    $response['message'] = 'Unauthorized access.';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$order_id = isset($input['order_id']) ? (int)$input['order_id'] : 0;

if ($order_id <= 0) {
    $response['message'] = 'Invalid order ID.';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE notifications SET viewed = 1 WHERE user_id = ? AND order_id = ?");
    $stmt->execute([$_SESSION['customer_id'], $order_id]);
    
    if ($stmt->rowCount() > 0) {
        $response['success'] = true;
        $response['message'] = 'Notification marked as viewed.';
    } else {
        $response['message'] = 'No notification found for this order.';
    }
} catch (PDOException $e) {
    error_log("Clear notification failed: " . $e->getMessage());
    $response['message'] = 'Database error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
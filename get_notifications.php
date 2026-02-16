<?php
session_start();
require_once __DIR__ . '/db_connect.php';

$response = ['success' => false, 'message' => '', 'notifications' => [], 'count' => 0];

// Debug: Log session data
error_log("Session Data: " . print_r($_SESSION, true));

if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin'] || !isset($_SESSION['customer_id'])) {
    $response['message'] = 'Unauthorized access. Please log in.';
    error_log("Unauthorized access: loggedin=" . (isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : 'not set') . ", customer_id=" . (isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : 'not set'));
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

try {
    // Fetch all notifications for the user, ordered by created_at DESC
    $stmt = $pdo->prepare("SELECT id, user_id, message, order_id, order_status, created_at, viewed 
                           FROM notifications 
                           WHERE user_id = ? 
                           ORDER BY created_at DESC 
                           LIMIT 10");
    $stmt->execute([$_SESSION['customer_id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate count of unviewed notifications
    $unviewedCount = count(array_filter($notifications, fn($n) => !$n['viewed']));

    $response['success'] = true;
    $response['notifications'] = $notifications;
    $response['count'] = $unviewedCount;
    error_log("Notifications fetched for user {$_SESSION['customer_id']}: " . count($notifications) . " found, $unviewedCount unviewed");
} catch (PDOException $e) {
    error_log("Notification fetch failed for user {$_SESSION['customer_id']}: " . $e->getMessage());
    $response['message'] = 'Database error occurred: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
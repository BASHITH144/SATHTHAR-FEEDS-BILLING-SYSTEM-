<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

$response = ['success' => false, 'message' => ''];

if (empty($_SESSION['admin_loggedin']) || !$_SESSION['admin_loggedin']) {
    $response['message'] = 'Unauthorized access.';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

require_once __DIR__ . '/db_connect.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$request_id = isset($input['request_id']) ? (int)$input['request_id'] : 0;
$status = isset($input['status']) && in_array($input['status'], ['Approved', 'Rejected']) ? $input['status'] : '';

if ($request_id <= 0 || empty($status)) {
    $response['message'] = 'Invalid request ID or status.';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

try {
    // Begin transaction
    $pdo->beginTransaction();

    // Fetch the request to get customer_id and ensure it exists
    $stmt = $pdo->prepare("SELECT customer_id, status FROM requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $pdo->rollBack();
        $response['message'] = 'Request not found.';
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    if ($request['status'] !== 'Pending') {
        $pdo->rollBack();
        $response['message'] = 'Request is already processed.';
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // Update request status
    $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, $request_id]);

    // If approved, insert notification
    if ($status === 'Approved') {
        $message = "Your order has been successfully accepted. Please collect the invoice hard copy from the bill counter after the payment process.";
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, order_id, order_status, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$request['customer_id'], $message, $request_id, $status]);
    }

    // Commit transaction
    $pdo->commit();

    $response['success'] = true;
    $response['message'] = "Request #$request_id $status successfully!";
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Error processing request: " . $e->getMessage());
    $response['message'] = 'Database error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
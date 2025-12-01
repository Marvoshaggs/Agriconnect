<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || ($_SESSION['user_type'] ?? '') !== 'consumer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing order ID']);
    exit;
}

$userId = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT payment_status FROM orders WHERE id = ? AND consumer_id = ?');
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}
$row = $res->fetch_assoc();

echo json_encode(['success' => true, 'status' => $row['payment_status']]);
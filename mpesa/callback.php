<?php
// Safaricom will POST JSON to this endpoint. We'll update order payment_status.
require_once __DIR__ . '/../includes/config.php';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) { @mkdir($logDir, 0755, true); }
@file_put_contents($logDir . '/mpesa.log', '[' . date('Y-m-d H:i:s') . "] callback order=" . $orderId . " body=" . $raw . "\n", FILE_APPEND);

$httpCode = 200;
$resultCode = null;
if (is_array($data) && isset($data['Body']['stkCallback']['ResultCode'])) {
    $resultCode = (int)$data['Body']['stkCallback']['ResultCode'];
}

if ($orderId > 0) {
    if ($resultCode === 0) {
        // Success
        $conn->query("UPDATE orders SET payment_status='paid' WHERE id=" . (int)$orderId);
    } elseif ($resultCode !== null) {
        $conn->query("UPDATE orders SET payment_status='failed' WHERE id=" . (int)$orderId);
    }
}

http_response_code($httpCode);
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
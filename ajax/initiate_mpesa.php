<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || ($_SESSION['user_type'] ?? '') !== 'consumer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$rawPhone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

if ($orderId <= 0 || $rawPhone === '') {
    echo json_encode(['success' => false, 'message' => 'Missing order ID or phone']);
    exit;
}

// Normalize phone to 2547XXXXXXXX
$phone = preg_replace('/\D+/', '', $rawPhone);
if (preg_match('/^07\d{8}$/', $phone)) {
    $phone = '254' . substr($phone, 1);
}
if (!preg_match('/^2547\d{8}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone must be 2547XXXXXXXX']);
    exit;
}

// Load order and validate ownership
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT id, total_amount, payment_status FROM orders WHERE id = ? AND consumer_id = ?');
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}
$order = $res->fetch_assoc();
if ($order['payment_status'] === 'paid') {
    echo json_encode(['success' => false, 'message' => 'Order already paid']);
    exit;
}

// Ensure M-Pesa config present
if (!MPESA_CONSUMER_KEY || !MPESA_CONSUMER_SECRET || !MPESA_SHORTCODE || !MPESA_PASSKEY) {
    echo json_encode(['success' => false, 'message' => 'M-Pesa not configured']);
    exit;
}

// Helper: fetch OAuth token
function mpesa_get_token($key, $secret, $env) {
    $base = ($env === 'production') ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    $url = $base . '/oauth/v1/generate?grant_type=client_credentials';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . base64_encode($key . ':' . $secret)]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) return [false, $err];
    $data = json_decode($resp, true);
    return isset($data['access_token']) ? [true, $data['access_token']] : [false, 'Failed to get access token'];
}

// Update payment_status to pending
$conn->query("UPDATE orders SET payment_status='pending' WHERE id=" . (int)$orderId);

// Build STK push payload
date_default_timezone_set('Africa/Nairobi');
$timestamp = date('YmdHis');
$password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
$amount = (int)round((float)$order['total_amount']);
$accountReference = 'AG' . $orderId;
$callbackUrl = MPESA_CALLBACK_URL;
// Append order_id for mapping
$callbackUrl .= (strpos($callbackUrl, '?') === false ? '?' : '&') . 'order_id=' . urlencode($orderId);

list($ok, $tokenOrErr) = mpesa_get_token(MPESA_CONSUMER_KEY, MPESA_CONSUMER_SECRET, MPESA_ENV);
if (!$ok) {
    echo json_encode(['success' => false, 'message' => $tokenOrErr]);
    exit;
}
$accessToken = $tokenOrErr;

$base = (MPESA_ENV === 'production') ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
$url = $base . '/mpesa/stkpush/v1/processrequest';
$payload = [
    'BusinessShortCode' => MPESA_SHORTCODE,
    'Password' => $password,
    'Timestamp' => $timestamp,
    'TransactionType' => 'CustomerPayBillOnline',
    'Amount' => $amount,
    'PartyA' => $phone,
    'PartyB' => MPESA_SHORTCODE,
    'PhoneNumber' => $phone,
    'CallBackURL' => $callbackUrl,
    'AccountReference' => $accountReference,
    'TransactionDesc' => 'Agriconnect Order ' . $orderId,
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken,
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode(['success' => false, 'message' => 'Curl error: ' . $error]);
    exit;
}

$data = json_decode($response, true);
if (!is_array($data) || !isset($data['ResponseCode'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid response from M-Pesa']);
    exit;
}

if ((string)$data['ResponseCode'] !== '0') {
    $msg = $data['errorMessage'] ?? $data['ResponseDescription'] ?? 'Failed to initiate';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Success
// Optionally log checkout ID for diagnostics
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) { @mkdir($logDir, 0755, true); }
@file_put_contents($logDir . '/mpesa.log', '[' . date('Y-m-d H:i:s') . "] order=" . $orderId . " checkout=" . ($data['CheckoutRequestID'] ?? '-') . "\n", FILE_APPEND);

echo json_encode(['success' => true, 'message' => 'STK push sent']);
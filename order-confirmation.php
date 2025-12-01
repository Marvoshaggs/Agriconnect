<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in and is a consumer
if (!isLoggedIn()) {
    setFlashMessage('error', 'You must be logged in to view order confirmation');
    redirect('login.php');
    exit();
}

if ($_SESSION['user_type'] != 'consumer') {
    setFlashMessage('error', 'Only consumers can view order confirmation');
    redirect('marketplace.php');
    exit();
}

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Invalid order ID');
    redirect('marketplace.php');
    exit();
}

$orderId = $_GET['id'];
$userId = $_SESSION['user_id'];

// Get order details
$query = "SELECT * FROM orders WHERE id = ? AND consumer_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $orderId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    setFlashMessage('error', 'Order not found or you do not have permission to view it');
    redirect('marketplace.php');
    exit();
}

$order = $result->fetch_assoc();

// Compute derived display values
$paymentMethodCode = strtolower(trim($order['payment_method'] ?? ''));
$paymentLabel = ($paymentMethodCode === 'mpesa') ? 'M-Pesa' : (($paymentMethodCode === 'bank_transfer') ? 'Bank Transfer' : 'Cash on Delivery');
$deliveryAddress = $order['delivery_address'] ?? '';
$deliveryNotes = $order['delivery_notes'] ?? '';
$deliveryPhone = '';
$deliveryMethodLabel = '';
$additionalNotes = '';
if (preg_match('/Phone:\s*([^|]+)/i', $deliveryNotes, $m)) { $deliveryPhone = trim($m[1]); }
if (preg_match('/Method:\s*([^|]+)/i', $deliveryNotes, $m)) { $deliveryMethodLabel = trim($m[1]); }
if (preg_match('/Notes:\s*(.+)$/i', $deliveryNotes, $m)) { $additionalNotes = trim($m[1]); }
$deliveryCity = '';
if (!empty($deliveryAddress)) { $parts = explode(',', $deliveryAddress); $deliveryCity = trim(end($parts)); }

// Calculate items total and delivery fee
// Fetch order items joined with products and farmer user
$stmt = $conn->prepare("\n    SELECT oi.*, p.name AS product_name, p.unit, p.farmer_id,\n           CONCAT(u.first_name, ' ', u.last_name) AS farmer_name,\n           (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image_url\n    FROM order_items oi\n    JOIN products p ON oi.product_id = p.id\n    JOIN users u ON p.farmer_id = u.id\n    WHERE oi.order_id = ?\n");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$itemsResult = $stmt->get_result();

$orderItems = [];
$farmerGroups = [];

while ($item = $itemsResult->fetch_assoc()) {
    // Normalize display prices to use stored order item values
    $unitPrice = isset($item['unit_price']) ? (float)$item['unit_price'] : (float)$item['price'];
    $itemSubtotal = isset($item['subtotal']) ? (float)$item['subtotal'] : ($unitPrice * (int)$item['quantity']);
    $item['display_unit_price'] = $unitPrice;
    $item['display_subtotal'] = $itemSubtotal;
    $orderItems[] = $item;
    // Group by farmer
    if (!isset($farmerGroups[$item['farmer_id']])) {
        $farmerGroups[$item['farmer_id']] = [ 'farmer_name' => $item['farmer_name'], 'items' => [] ];
    }
    $farmerGroups[$item['farmer_id']]['items'][] = $item;
}
$itemsTotal = 0.0;
foreach ($orderItems as $it) { $itemsTotal += (float)$it['display_subtotal']; }
$deliveryFee = max(0.0, (float)$order['total_amount'] - $itemsTotal);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Agriconnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .order-confirmation-container { padding: 24px 0; }
        .confirmation-header { text-align:center; margin-bottom:16px; }
        .confirmation-icon { font-size:42px; color:#2e7d32; margin-bottom:8px; }
        .order-details { display:grid; grid-template-columns: 1fr; gap:16px; }
        .order-info-section, .shipping-info-section, .order-items-section, .payment-instructions { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; }
        .info-grid { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
        .info-item { display:flex; justify-content:space-between; }
        .info-item.full-width { grid-column: 1 / -1; }
        .order-items .order-item { display:grid; grid-template-columns: 72px 1fr auto; gap:12px; align-items:center; border-bottom:1px solid #f1f5f9; padding:8px 0; }
        .order-items .order-item:last-child { border-bottom:none; }
        .order-items .item-image img { width:72px; height:72px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb; }
        .order-totals { margin-top:12px; border-top:1px solid #e5e7eb; padding-top:12px; }
        .order-totals .total-row { display:flex; justify-content:space-between; padding:6px 0; }
        .order-totals .grand-total { font-weight:700; }
        .confirmation-actions { display:flex; gap:12px; margin-top:12px; }
        @media (max-width: 768px) { .info-grid { grid-template-columns: 1fr; } }
        /* M-Pesa UI */
        .mpesa-box { background:#f8fafc; border:1px dashed #cbd5e1; padding:12px; border-radius:8px; margin-top:8px; }
        .mpesa-controls { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .mpesa-controls input { padding:8px; border:1px solid #cbd5e1; border-radius:6px; }
        .status-line { margin-top:8px; font-size:0.95rem; }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>
<div class="order-confirmation-container">
    <div class="confirmation-header">
        <div class="confirmation-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h1>Order Confirmed!</h1>
        <p>Your order has been placed successfully. Thank you for shopping with Agriconnect!</p>
    </div>
    <div class="order-details">
        <div class="order-info-section">
            <h2>Order Information</h2>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Order Number:</span><span class="info-value">#<?php echo $orderId; ?></span></div>
                <div class="info-item"><span class="info-label">Order Date:</span><span class="info-value"><?php echo date('F d, Y h:i A', strtotime($order['order_date'])); ?></span></div>
                <div class="info-item"><span class="info-label">Payment Method:</span><span class="info-value"><?php echo htmlspecialchars($paymentLabel); ?></span></div>
                <div class="info-item"><span class="info-label">Delivery Method:</span><span class="info-value"><?php echo htmlspecialchars($deliveryMethodLabel ?: '-'); ?><?php echo $deliveryMethodLabel ? ' Delivery' : ''; ?></span></div>
            </div>
        </div>
        <div class="shipping-info-section">
            <h2>Shipping Information</h2>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Address:</span><span class="info-value"><?php echo htmlspecialchars($deliveryAddress ?: '-'); ?></span></div>
                <div class="info-item"><span class="info-label">City:</span><span class="info-value"><?php echo htmlspecialchars($deliveryCity ?: '-'); ?></span></div>
                <div class="info-item"><span class="info-label">Phone:</span><span class="info-value"><?php echo htmlspecialchars($deliveryPhone ?: '-'); ?></span></div>
                <?php if (!empty($additionalNotes)): ?>
                    <div class="info-item full-width"><span class="info-label">Notes:</span><span class="info-value"><?php echo htmlspecialchars($additionalNotes); ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="order-items-section">
            <h2>Order Summary</h2>
            <?php foreach ($farmerGroups as $farmerId => $farmerGroup): ?>
                <div class="farmer-group">
                    <h3>From: <?php echo htmlspecialchars($farmerGroup['farmer_name']); ?></h3>
                    <div class="order-items">
                        <?php foreach ($farmerGroup['items'] as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php 
                                        $imgUrl = resolveImagePath($item['image_url'], 'root');
                                        if (empty($imgUrl)) { $imgUrl = 'Images/istockphoto-518782849-612x612.jpg'; }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                </div>
                                <div class="item-details">
                                    <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                    <p>KSh <?php echo number_format($item['display_unit_price'], 2); ?> / <?php echo htmlspecialchars($item['unit']); ?></p>
                                    <p>Quantity: <?php echo (int)$item['quantity']; ?></p>
                                </div>
                                <div class="item-price">
                                    <p>KSh <?php echo number_format($item['display_subtotal'], 2); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="order-totals">
                <div class="total-row"><span>Subtotal:</span><span>KSh <?php echo number_format($itemsTotal, 2); ?></span></div>
                <div class="total-row"><span>Delivery Fee:</span><span>KSh <?php echo number_format($deliveryFee, 2); ?></span></div>
                <div class="total-row grand-total"><span>Total:</span><span>KSh <?php echo number_format($order['total_amount'], 2); ?></span></div>
            </div>
        </div>
        <div class="payment-instructions">
            <h2>Payment Instructions</h2>
            <?php if ($paymentMethodCode === 'mpesa'): ?>
                <div class="payment-method-instructions">
                    <h3>M-Pesa Payment</h3>
                    <ol>
                        <li>Go to M-Pesa on your phone</li>
                        <li>Select "Lipa na M-Pesa"</li>
                        <li>Select "Pay Bill"</li>
                        <li>Enter Business Number: <strong><?php echo getenv('MPESA_SHORTCODE') ?: '123456'; ?></strong></li>
                        <li>Enter Account Number: <strong>AG<?php echo $orderId; ?></strong></li>
                        <li>Enter Amount: <strong>KSh <?php echo number_format($order['total_amount'], 2); ?></strong></li>
                        <li>Enter your M-Pesa PIN</li>
                        <li>Confirm the transaction</li>
                    </ol>
                    <div class="mpesa-box">
                        <div class="mpesa-controls">
                            <input type="text" id="mpesa-phone" placeholder="Enter M-Pesa phone (2547XXXXXXXX or 07XXXXXXXX)" value="<?php echo htmlspecialchars(preg_replace('/\D+/', '', $deliveryPhone)); ?>" />
                            <button class="btn btn-primary" id="mpesa-pay-btn"><i class="fas fa-mobile-alt"></i> Pay via M-Pesa</button>
                        </div>
                        <div class="status-line" id="mpesa-status">Ready to initiate STK push.</div>
                    </div>
                </div>
            <?php elseif ($paymentMethodCode === 'bank_transfer'): ?>
                <div class="payment-method-instructions">
                    <h3>Bank Transfer</h3>
                    <p>Please transfer the total amount to our bank account:</p>
                    <div class="bank-details">
                        <p><strong>Bank Name:</strong> Kenya Commercial Bank</p>
                        <p><strong>Account Name:</strong> Agriconnect Ltd</p>
                        <p><strong>Account Number:</strong> 1234567890</p>
                        <p><strong>Branch:</strong> Nairobi</p>
                        <p><strong>Reference:</strong> AG<?php echo $orderId; ?></p>
                        <p><strong>Amount:</strong> KSh <?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                </div>
            <?php endif; ?>
            <div class="payment-note"><p><i class="fas fa-info-circle"></i> Your order will be processed once payment is confirmed.</p></div>
        </div>
        <div class="confirmation-actions">
            <a href="marketplace.php" class="btn btn-secondary"><i class="fas fa-shopping-basket"></i> Continue Shopping</a>
            <a href="#" class="btn btn-primary print-order"><i class="fas fa-print"></i> Print Order</a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const printBtn = document.querySelector('.print-order');
        if (printBtn) {
            printBtn.addEventListener('click', function(e) { e.preventDefault(); window.print(); });
        }
        const payBtn = document.getElementById('mpesa-pay-btn');
        const phoneInput = document.getElementById('mpesa-phone');
        const statusEl = document.getElementById('mpesa-status');
        if (payBtn) {
            payBtn.addEventListener('click', async function() {
                let phone = (phoneInput.value || '').trim();
                // Normalize: strip non-digits, convert common formats
                phone = phone.replace(/\D+/g, '');
                if (/^07\d{8}$/.test(phone)) { phone = '254' + phone.substring(1); }
                // Accept +2547XXXXXXXX (after digit-only normalization becomes 2547XXXXXXXX)
                if (!/^2547\d{8}$/.test(phone)) {
                    statusEl.textContent = 'Use 2547XXXXXXXX or 07XXXXXXXX';
                    return;
                }
                statusEl.textContent = 'Initiating STK push...';
                try {
                    const res = await fetch('ajax/initiate_mpesa.php', {
                        method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `order_id=<?php echo (int)$orderId; ?>&phone=${encodeURIComponent(phone)}`
                    });
                    const data = await res.json();
                    if (!data.success) { statusEl.textContent = data.message || 'Failed to initiate M-Pesa'; return; }
                    statusEl.textContent = 'STK push sent. Awaiting confirmation...';
                    // Poll payment status every 5s
                    let attempts = 0;
                    const poll = async () => {
                        const r = await fetch('ajax/check_payment_status.php?order_id=<?php echo (int)$orderId; ?>');
                        const j = await r.json();
                        if (j.status === 'paid') { statusEl.textContent = 'Payment confirmed. Thank you!'; return; }
                        if (j.status === 'failed') { statusEl.textContent = 'Payment failed. Please retry.'; return; }
                        attempts++;
                        if (attempts < 24) { setTimeout(poll, 5000); } else { statusEl.textContent = 'Still pending. You may retry.'; }
                    };
                    setTimeout(poll, 5000);
                } catch (e) { statusEl.textContent = 'Error: ' + e.message; }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'You must be logged in to view your profile');
    redirect('login.php');
}

if (isFarmer()) {
    redirect('farmer/profile.php');
}

if (isConsumer()) {
    // Render consumer dashboard with purchases
    $userId = $_SESSION['user_id'];
    // Fetch consumer orders summary
    $orders = [];
    $stmt = $conn->prepare("SELECT o.id, o.order_date, o.status, o.payment_status, COALESCE(SUM(oi.subtotal),0) as total_amount FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id WHERE o.consumer_id = ? GROUP BY o.id ORDER BY o.order_date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $orders[] = $row; }
    // Recommended products (recent available)
    $recommended = [];
    $recRes = $conn->query("SELECT id, name, price, image, status FROM products WHERE status = 'available' ORDER BY date_added DESC LIMIT 8");
    if ($recRes) { while ($r = $recRes->fetch_assoc()) { $recommended[] = $r; } }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Dashboard - Agriconnect</title>
        <link rel="stylesheet" href="assets/css/style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    </head>
    <body>
    <?php include_once 'includes/header.php'; ?>
    <main>
        <section class="dashboard">
            <div class="container">
                <h2>My Purchases</h2>
                <?php if (empty($orders)): ?>
                    <p>You have not made any purchases yet.</p>
                <?php else: ?>
                    <div class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-summary">
                                    <span class="order-id">Order #<?php echo (int)$order['id']; ?></span>
                                    <span class="order-date"><?php echo htmlspecialchars(date('M d, Y', strtotime($order['order_date']))); ?></span>
                                    <span class="order-status">Status: <?php echo htmlspecialchars(ucfirst($order['status'])); ?></span>
                                    <span class="order-total">Total: KSh <?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                                <div class="order-actions">
                                    <a class="btn btn-outline" href="order-confirmation.php?id=<?php echo (int)$order['id']; ?>">View Details</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="dashboard-actions" style="margin-top:1rem;">
                    <a href="marketplace.php" class="btn btn-primary">Browse Marketplace</a>
                    <a href="cart.php" class="btn btn-outline">View Cart</a>
                </div>
                <hr style="margin:2rem 0;">
                <h3>Recommended Products</h3>
                <?php if (empty($recommended)): ?>
                    <p>No products available right now. Check back soon.</p>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($recommended as $prod): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if (!empty($prod['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>">
                                    <?php else: ?>
                                        <img src="uploads/products/Tomatoes.webp" alt="Tomatoes">
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h4><?php echo htmlspecialchars($prod['name']); ?></h4>
                                    <p class="price">KSh <?php echo number_format($prod['price'], 2); ?></p>
                                    <div class="actions">
                                        <a class="btn btn-outline" href="product.php?id=<?php echo (int)$prod['id']; ?>">View</a>
                                        <button class="btn btn-primary add-to-cart" data-product-id="<?php echo (int)$prod['id']; ?>">Add to Cart</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include_once 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
    <script>
      // Hook add-to-cart buttons (reuse existing AJAX endpoint)
      document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.add-to-cart').forEach(function(btn) {
          btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-product-id');
            fetch('ajax/add_to_cart.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ product_id: productId, quantity: 1 })
            }).then(r => r.json()).then(data => {
              alert(data.message || (data.success ? 'Added to cart' : 'Could not add to cart'));
            }).catch(() => alert('Network error adding to cart'));
          });
        });
      });
    </script>
    <?php exit(); }

if (isAdmin()) {
    setFlashMessage('info', 'Admin dashboard is not available yet.');
    redirect('index.php');
}

redirect('index.php');
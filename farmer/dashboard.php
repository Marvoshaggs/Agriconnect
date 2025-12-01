<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a farmer
if (!isLoggedIn() || $_SESSION['user_type'] != 'farmer') {
    setFlashMessage('error', 'You must be logged in as a farmer to access this page');
    redirect('../login.php');
    exit();
}

$farmerId = $_SESSION['user_id'];
$farmerName = '';
$totalProducts = countFarmerProducts($farmerId);
$totalOrders = countFarmerOrders($farmerId);
$totalRevenue = calculateFarmerRevenue($farmerId);
$unreadMessages = getUnreadMessagesCount($farmerId);

// Get farmer display name: prefer farm_name, fallback to user's full name
$query = "SELECT farm_name FROM farmer_profiles WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $farmerId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    // Decode any stored HTML entities to avoid showing Marvine&#039;s Farm
    $farmerName = html_entity_decode($row['farm_name'], ENT_QUOTES);
} else {
    $user = getUserById($farmerId);
    if ($user) {
        $farmerName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }
}

// Ensure user is available for avatar rendering
$user = isset($user) && $user ? $user : getUserById($farmerId);


// Get recent orders
$recentOrders = getFarmerOrders($farmerId, 5);

// Get low stock products (less than 10 units) aligned to schema
$lowStockProducts = [];
$query = "SELECT id, name, price, quantity_available FROM products 
          WHERE farmer_id = ? AND quantity_available < 10 
          ORDER BY quantity_available ASC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $farmerId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lowStockProducts[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="../css/farmer-dashboard.css">
</head>
<body>
<?php include '../includes/header.php'; ?>


<div class="dashboard-container no-sidebar">
    <div class="dashboard-sidebar">
        <div class="farmer-profile">
            <div class="farmer-avatar">
                <?php 
                    $profileImgSrc = '';
                    if (!empty($user['profile_image'])) {
                        $profileImgSrc = resolveImagePath($user['profile_image'], 'farmer');
                    }
                ?>
                <?php if (!empty($profileImgSrc)): ?>
                    <img src="<?php echo htmlspecialchars($profileImgSrc); ?>" alt="<?php echo htmlspecialchars($farmerName); ?>" class="avatar-img">
                <?php else: ?>
                    <i class="fas fa-user-circle"></i>
                <?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($farmerName); ?></h3>
            <p>Farmer</p>
            <button type="button" class="profile-toggle" aria-expanded="false" aria-controls="profile-dropdown">
                <i class="fas fa-ellipsis-v"></i>
            </button>
            <div id="profile-dropdown" class="profile-dropdown" hidden>
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="messages.php"><i class="fas fa-envelope"></i> Messages</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        <nav class="dashboard-nav">
            <ul>
                <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-leaf"></i> My Products</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-basket"></i> Orders</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages 
                    <?php if ($unreadMessages > 0): ?>
                        <span class="badge"><?php echo $unreadMessages; ?></span>
                    <?php endif; ?>
                </a></li>
            </ul>
        </nav>
    </div>
    
    <div class="dashboard-content">
        <div class="content-header">
            <h1>Farmer Dashboard</h1>
            <div class="content-avatar">
                <?php 
                    $profileImgSrc = '';
                    if (!empty($user['profile_image'])) {
                        $profileImgSrc = resolveImagePath($user['profile_image'], 'farmer');
                    }
                ?>
                <?php if (!empty($profileImgSrc)): ?>
                    <img src="<?php echo htmlspecialchars($profileImgSrc); ?>" alt="<?php echo htmlspecialchars($farmerName); ?>">
                <?php else: ?>
                    <i class="fas fa-user-circle" style="font-size:48px;color:#9aa0a6;"></i>
                <?php endif; ?>
                <span class="name"><?php echo htmlspecialchars($farmerName); ?></span>
            </div>
        </div>
        
        <div class="dashboard-stats">
            <a href="products.php" class="stat-card" style="text-decoration:none;color:inherit;">
                <div class="stat-icon products-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Products</h3>
                    <p class="stat-number"><?php echo $totalProducts; ?></p>
                </div>
            </a>
            
            <a href="orders.php" class="stat-card" style="text-decoration:none;color:inherit;">
                <div class="stat-icon orders-icon">
                    <i class="fas fa-shopping-basket"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Orders</h3>
                    <p class="stat-number"><?php echo $totalOrders; ?></p>
                </div>
            </a>
            
            <a href="orders.php?status=delivered" class="stat-card" style="text-decoration:none;color:inherit;">
                <div class="stat-icon revenue-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Revenue</h3>
                    <p class="stat-number">KSh <?php echo number_format($totalRevenue, 2); ?></p>
                </div>
            </a>
            
            <a href="messages.php" class="stat-card" style="text-decoration:none;color:inherit;">
                <div class="stat-icon messages-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-details">
                    <h3>Messages</h3>
                    <p class="stat-number"><?php echo $unreadMessages; ?> unread</p>
                </div>
            </a>
        </div>
        
        <div class="dashboard-sections">
            <div class="dashboard-section">
                <h2>Recent Orders</h2>
                <?php if (empty($recentOrders)): ?>
                    <p class="no-data">No recent orders found.</p>
                <?php else: ?>
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars(trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? ''))); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>KSh <?php echo number_format($order['subtotal'], 2); ?></td>
                                    <td><span class="status-badge status-<?php echo strtolower($order['order_status']); ?>"><?php echo $order['order_status']; ?></span></td>
                                    <td><span class="status-badge status-<?php echo strtolower($order['payment_status']); ?>"><?php echo htmlspecialchars(ucfirst($order['payment_status'])); ?></span></td>
                                    <td><a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn-small">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="view-all">
                        <a href="orders.php" class="btn-text">View All Orders <i class="fas fa-arrow-right"></i></a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="dashboard-section">
                <h2>Low Stock Products</h2>
                <?php if (empty($lowStockProducts)): ?>
                    <p class="no-data">No low stock products.</p>
                <?php else: ?>
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>KSh <?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <span class="stock-level <?php echo (int)$product['quantity_available'] <= 5 ? 'critical' : 'warning'; ?>">
                                            <?php echo (int)$product['quantity_available']; ?> left
                                        </span>
                                    </td>
                                    <td><a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn-small">Update</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="view-all">
                        <a href="products.php?filter=low_stock" class="btn-text">View All Low Stock <i class="fas fa-arrow-right"></i></a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="dashboard-section">
                <h2>My Products</h2>
                <?php
                    $myProducts = [];
                    $query = "SELECT p.id, p.name, p.price, p.quantity_available,
                              (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_path
                              FROM products p
                              WHERE p.farmer_id = ?
                              ORDER BY p.last_updated DESC, p.date_added DESC
                              LIMIT 6";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("i", $farmerId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $myProducts[] = $row;
                    }
                ?>
                <?php if (empty($myProducts)): ?>
                    <p class="no-data">You have not added any products yet.</p>
                    <a href="add-product.php" class="btn-small">Add Product</a>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($myProducts as $product): ?>
                            <div class="product-card">
                                <div class="product-thumb">
                                    <?php
                                        $rawPath = $product['image_path'] ?? '';
                                        $imgSrc = '';
                                        if (!empty($rawPath)) {
                                            $normalized = str_replace('\\', '/', $rawPath);
                                            if (stripos($normalized, 'http://') === 0 || stripos($normalized, 'https://') === 0) {
                                                $imgSrc = $normalized;
                                            } else {
                                                if (stripos($normalized, 'Agriconnect/uploads/') !== false) {
                                                    $normalized = substr($normalized, stripos($normalized, 'uploads/'));
                                                }
                                                if (stripos($normalized, 'uploads/') !== false) {
                                                    $normalized = substr($normalized, stripos($normalized, 'uploads/'));
                                                }
                                                $webRelative = ltrim($normalized, '/');
                                                $fsPath = dirname(__DIR__) . '/' . $webRelative; // e.g. c:/xampp/htdocs/Agriconnect/uploads/...
                                                if (!empty($webRelative) && file_exists($fsPath)) {
                                                    $imgSrc = '../' . $webRelative; // dashboard is under farmer/, so prepend ../
                                                }
                                            }
                                        }

                                        if (empty($imgSrc)) {
                                            // Fallback chain
                                            $fallbacks = [
                                                'uploads/products/Tomatoes.webp',
                                                'assets/images/placeholder-product.png'
                                            ];
                                            foreach ($fallbacks as $f) {
                                                $fs = dirname(__DIR__) . '/' . $f;
                                                if (file_exists($fs)) { $imgSrc = '../' . $f; break; }
                                            }
                                        }
                                    ?>
                                    <?php if (!empty($imgSrc)): ?>
                                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-image" style="font-size:32px;color:#9aa0a6;"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p>KSh <?php echo number_format($product['price'], 2); ?></p>
                                    <p class="stock">Stock: <?php echo (float)$product['quantity_available']; ?></p>
                                    <div class="actions">
                                        <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn-small">Edit</a>
                                        <a href="products.php" class="btn-text">View all</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="dashboard-sections">
            <div class="dashboard-section full-width">
                <h2>Quick Actions</h2>
                <div class="quick-actions">
                    <a href="add-product.php" class="quick-action-card">
                        <div class="quick-action-icon">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <h3>Add New Product</h3>
                        <p>List a new product for sale</p>
                    </a>
                    
                    <a href="profile.php" class="quick-action-card">
                        <div class="quick-action-icon">
                            <i class="fas fa-user-edit"></i>
                        </div>
                        <h3>Update Profile</h3>
                        <p>Edit your farm details</p>
                    </a>
                    
                    <a href="messages.php" class="quick-action-card">
                        <div class="quick-action-icon">
                            <i class="fas fa-envelope-open-text"></i>
                        </div>
                        <h3>Check Messages</h3>
                        <p>Respond to customer inquiries</p>
                    </a>
                    
                    <a href="../marketplace.php" class="quick-action-card">
                        <div class="quick-action-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <h3>Visit Marketplace</h3>
                        <p>See how your products appear</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Add any dashboard-specific JavaScript here
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar profile dropdown toggle
        var profile = document.querySelector('.dashboard-sidebar .farmer-profile');
        if (profile) {
            var toggle = profile.querySelector('.profile-toggle');
            var dropdown = profile.querySelector('#profile-dropdown');
            if (toggle && dropdown) {
                toggle.addEventListener('click', function() {
                    var isOpen = toggle.getAttribute('aria-expanded') === 'true';
                    toggle.setAttribute('aria-expanded', (!isOpen).toString());
                    dropdown.hidden = isOpen;
                });
                document.addEventListener('click', function(e) {
                    if (!profile.contains(e.target)) {
                        toggle.setAttribute('aria-expanded', 'false');
                        dropdown.hidden = true;
                    }
                });
            }
        }

        // Example: Auto-refresh dashboard stats every 5 minutes
        setInterval(function() {
            console.log('Dashboard stats would refresh here');
        }, 300000); // 5 minutes
    });
</script>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
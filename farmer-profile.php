<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Public farmer profile view
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('marketplace.php');
}

$farmerId = (int)$_GET['id'];
$farmer = getUserById($farmerId);
$profile = getFarmerProfile($farmerId);

if (!$farmer || !$profile) {
    setFlashMessage('error', 'Farmer profile not found');
    redirect('marketplace.php');
}

$fullName = trim(($farmer['first_name'] ?? '') . ' ' . ($farmer['last_name'] ?? ''));
$avatarPath = !empty($farmer['profile_image']) ? resolveImagePath($farmer['profile_image'], 'root') : '';

// Fetch farmer products (publicly visible)
$products = [];
// Use farmer_id which matches current schema to avoid unknown column errors
$stmt = $conn->prepare("SELECT p.id, p.name, p.price, p.status, p.category_id FROM products p WHERE p.farmer_id = ? ORDER BY p.id DESC");
$stmt->bind_param("i", $farmerId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $products[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile['farm_name'] ?: $fullName); ?> - Farmer Profile</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="css/farmer-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<main>
    <section class="profile-public">
        <div class="container">
            <div class="profile-header-card">
                <div class="avatar-circle">
                    <?php if ($avatarPath): ?>
                        <img src="<?php echo htmlspecialchars($avatarPath); ?>" alt="<?php echo htmlspecialchars($fullName); ?>">
                    <?php else: ?>
                        <i class="fas fa-user-circle"></i>
                    <?php endif; ?>
                </div>
                <h1><?php echo htmlspecialchars($fullName); ?></h1>
                <?php if (!empty($profile['farm_name'])): ?>
                    <p class="farm-name"><?php echo htmlspecialchars(htmlspecialchars_decode($profile['farm_name'])); ?></p>
                <?php endif; ?>
                <div class="profile-meta">
                    <?php if (!empty($profile['farm_location'])): ?>
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($profile['farm_location']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($farmer['phone'])): ?>
                        <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($farmer['phone']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($farmer['email'])): ?>
                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($farmer['email']); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-body">
                <?php if (!empty($profile['farm_description'])): ?>
                    <div class="card">
                        <h2>About The Farm</h2>
                        <p><?php echo nl2br(htmlspecialchars($profile['farm_description'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['farming_practices'])): ?>
                    <div class="card">
                        <h2>Farming Practices</h2>
                        <p><?php echo nl2br(htmlspecialchars($profile['farming_practices'])); ?></p>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2>Products</h2>
                    <?php if (empty($products)): ?>
                        <p>No products listed yet.</p>
                    <?php else: ?>
                        <div class="product-grid">
                            <?php foreach ($products as $prod): ?>
                                <div class="product-card">
                                    <div class="product-card-body">
                                        <h3><?php echo htmlspecialchars($prod['name']); ?></h3>
                                        <p class="price">KSh <?php echo number_format($prod['price'], 2); ?></p>
                                        <p class="status <?php echo htmlspecialchars($prod['status']); ?>">Status: <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $prod['status']))); ?></p>
                                    </div>
                                    <div class="product-card-actions">
                                        <a class="btn btn-outline" href="product.php?id=<?php echo (int)$prod['id']; ?>">View Product</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
<?php include 'includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
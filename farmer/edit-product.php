<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Only farmers can access
if (!isLoggedIn() || !isFarmer()) {
    setFlashMessage('error', 'You must be logged in as a farmer to edit products');
    redirect('../login.php');
}

$farmerId = $_SESSION['user_id'];
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($productId <= 0) {
    setFlashMessage('error', 'Invalid product ID');
    redirect('products.php');
}

// Fetch product
$stmt = $conn->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN product_categories c ON p.category_id = c.id WHERE p.id = ? AND p.farmer_id = ?");
$stmt->bind_param('ii', $productId, $farmerId);
$stmt->execute();
$productRes = $stmt->get_result();
if ($productRes->num_rows === 0) {
    setFlashMessage('error', 'Product not found');
    redirect('products.php');
}
$product = $productRes->fetch_assoc();
$stmt->close();

// Fetch categories
$categories = [];
$res = $conn->query("SELECT id, name FROM product_categories ORDER BY name");
while ($row = $res->fetch_assoc()) { $categories[] = $row; }

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $unit = sanitizeInput($_POST['unit'] ?? 'kg');
    $quantity_available = floatval($_POST['quantity_available'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $location = sanitizeInput($_POST['location'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? 'available');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    if ($name === '' || $description === '' || $price <= 0 || $quantity_available < 0 || $category_id <= 0 || $location === '') {
        setFlashMessage('error', 'Please fill in all required fields with valid values');
    } else {
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, unit = ?, quantity_available = ?, category_id = ?, location = ?, status = ?, is_featured = ? WHERE id = ? AND farmer_id = ?");
        $stmt->bind_param('ssdsdiissii', $name, $description, $price, $unit, $quantity_available, $category_id, $location, $status, $is_featured, $productId, $farmerId);

        if ($stmt->execute()) {
            // Handle image uploads (optional)
            if (!empty($_FILES['images']['name'][0])) {
                // Use filesystem path for saving, store web-relative path in DB
                $filesystemDir = PRODUCT_IMG_DIR; // from includes/config.php
                if (!is_dir($filesystemDir)) { @mkdir($filesystemDir, 0777, true); }
                foreach ($_FILES['images']['name'] as $idx => $imgName) {
                    if ($_FILES['images']['error'][$idx] === UPLOAD_ERR_OK) {
                        $tmpPath = $_FILES['images']['tmp_name'][$idx];
                        $ext = pathinfo($imgName, PATHINFO_EXTENSION);
                        $safeName = uniqid('prod_') . '.' . strtolower($ext);
                        $destPath = rtrim($filesystemDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;
                        $webPath = 'uploads/products/' . $safeName;
                        if (move_uploaded_file($tmpPath, $destPath)) {
                            $isPrimary = (isset($_POST['primary_image']) && intval($_POST['primary_image']) === $idx) ? 1 : 0;
                            $stmtImg = $conn->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)");
                            $stmtImg->bind_param('isi', $productId, $webPath, $isPrimary);
                            $stmtImg->execute();
                            $stmtImg->close();
                            if ($isPrimary) {
                                // sync main product image with same web path
                                $stmtUpd = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
                                $stmtUpd->bind_param('si', $webPath, $productId);
                                $stmtUpd->execute();
                                $stmtUpd->close();
                            }
                        }
                    }
                }
            }
            setFlashMessage('success', 'Product updated successfully');
            redirect('products.php');
        } else {
            setFlashMessage('error', 'Failed to update product: ' . $conn->error);
        }
    }
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<main>
    <section class="container">
        <h2>Edit Product</h2>
        <form action="" method="POST" enctype="multipart/form-data" class="form">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="price">Price (KSh)</label>
                    <input type="number" step="0.01" id="price" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="unit">Unit</label>
                    <input type="text" id="unit" name="unit" value="<?php echo htmlspecialchars($product['unit']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="quantity_available">Available Quantity</label>
                    <input type="number" step="0.01" id="quantity_available" name="quantity_available" value="<?php echo htmlspecialchars($product['quantity_available']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($product['location']); ?>" required>
                </div>
                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php $statuses = ['available', 'low_stock', 'out_of_stock', 'hidden']; ?>
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo $product['status'] === $st ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_',' ', $st)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" name="is_featured" value="1" <?php echo $product['is_featured'] ? 'checked' : ''; ?>>
                        <span>Feature this product</span>
                    </label>
                </div>
                <div class="form-group full">
                    <label for="images">Add Images</label>
                    <input type="file" id="images" name="images[]" accept="image/*" multiple>
                    <small>You can upload multiple images. Select one as primary below.</small>
                    <div class="form-group">
                        <label for="primary_image">Primary Image Index</label>
                        <input type="number" id="primary_image" name="primary_image" min="0" step="1" placeholder="0">
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="update_product" class="btn btn-primary">Save Changes</button>
                <a href="products.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
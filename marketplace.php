<?php
session_start();
include_once 'includes/config.php';
include_once 'includes/functions.php';

// Get categories for filter
$categories = getProductCategories();

// Handle filtering and pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Products per page
$offset = ($page - 1) * $limit;

// Default query parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search_term = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';

// Build query conditions
$conditions = [];
$params = [];
$types = '';

if ($category_id > 0) {
    $conditions[] = "p.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

if (!empty($search_term)) {
    $search_term = "%$search_term%";
    $conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

// Only show active products
// Show available/low_stock products
$conditions[] = "p.status IN ('available','low_stock')";

// Build the WHERE clause
$where_clause = !empty($conditions) ? "WHERE " . implode(' AND ', $conditions) : '';

// Build the ORDER BY clause
switch ($sort_by) {
    case 'price_low':
        $order_by = "ORDER BY p.price ASC";
        break;
    case 'price_high':
        $order_by = "ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $order_by = "ORDER BY p.name ASC";
        break;
    case 'name_desc':
        $order_by = "ORDER BY p.name DESC";
        break;
    case 'oldest':
        $order_by = "ORDER BY p.date_added ASC";
        break;
    case 'newest':
    default:
        $order_by = "ORDER BY p.date_added DESC";
        break;
}

// Count total products for pagination
$count_sql = "SELECT COUNT(*) as total FROM products p $where_clause";
$stmt = $conn->prepare($count_sql);

if (!empty($params)) {
    // Fix: Use bind_param with individual parameters instead of spread operator
    $ref_params = array();
    $ref_params[] = &$types;
    for($i = 0; $i < count($params); $i++) {
        $ref_params[] = &$params[$i];
    }
    call_user_func_array(array($stmt, 'bind_param'), $ref_params);
}

$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_products = $total_result['total'];
$total_pages = ceil($total_products / $limit);

// Get products
$sql = "SELECT p.*, c.name as category_name, u.first_name, u.last_name, 
        (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image_src,
        (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count
        FROM products p
        LEFT JOIN product_categories c ON p.category_id = c.id
        LEFT JOIN users u ON p.farmer_id = u.id
        $where_clause
        $order_by
        LIMIT ?, ?";

$stmt = $conn->prepare($sql);

// Add limit and offset to params
$params[] = $offset;
$params[] = $limit;
$types .= 'ii';

// Fix: Use bind_param with individual parameters instead of spread operator
$ref_params = array();
$ref_params[] = &$types;
for($i = 0; $i < count($params); $i++) {
    $ref_params[] = &$params[$i];
}
call_user_func_array(array($stmt, 'bind_param'), $ref_params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace - Agriconnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php include_once 'includes/header.php'; ?>
    
    <main>
        <section class="marketplace-header">
            <div class="container">
                <h1>Marketplace</h1>
                <p>Browse fresh produce directly from Kenyan farmers</p>
            </div>
        </section>
        
        <section class="marketplace-filters">
            <div class="container">
                <form action="marketplace.php" method="get" class="filter-form">
                    <div class="search-box">
                        <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search_term); ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </div>
                    
                    <div class="filter-options">
                        <div class="filter-group">
                            <label for="category">Category:</label>
                            <select name="category" id="category" onchange="this.form.submit()">
                                <option value="0">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sort">Sort By:</label>
                            <select name="sort" id="sort" onchange="this.form.submit()">
                                <option value="newest" <?php echo ($sort_by == 'newest') ? 'selected' : ''; ?>>Newest First</option>
                                <option value="oldest" <?php echo ($sort_by == 'oldest') ? 'selected' : ''; ?>>Oldest First</option>
                                <option value="price_low" <?php echo ($sort_by == 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo ($sort_by == 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name_asc" <?php echo ($sort_by == 'name_asc') ? 'selected' : ''; ?>>Name: A to Z</option>
                                <option value="name_desc" <?php echo ($sort_by == 'name_desc') ? 'selected' : ''; ?>>Name: Z to A</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </section>
        
        <section class="products-grid">
            <div class="container">
                <?php if (empty($products)): ?>
                    <div class="no-products">
                        <h3>No products found</h3>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>
                <?php else: ?>
                    <div class="products-container">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php 
                                            // Normalize image paths to web-relative and validate existence
                                            $root = realpath(__DIR__);
                                            $normalize = function($src) {
                                                $srcNorm = trim($src);
                                                // Strip leading ./ and any leading slashes before uploads/
                                                if (stripos($srcNorm, './') === 0) {
                                                    $srcNorm = substr($srcNorm, 2);
                                                }
                                                if (stripos($srcNorm, '/uploads/') === 0) {
                                                    $srcNorm = substr($srcNorm, 1); // remove leading slash
                                                }
                                                // Normalize Windows backslashes
                                                $srcNorm = str_replace('\\', '/', $srcNorm);
                                                // Remove Agriconnect/ prefix when present
                                                if (stripos($srcNorm, 'Agriconnect/uploads/') === 0) {
                                                    $srcNorm = substr($srcNorm, strlen('Agriconnect/'));
                                                }
                                                // If not starting with uploads/, but contains it, cut from there
                                                if (stripos($srcNorm, 'uploads/') !== 0) {
                                                    $pos = stripos($srcNorm, 'uploads/');
                                                    if ($pos !== false) {
                                                        $srcNorm = substr($srcNorm, $pos);
                                                    }
                                                }
                                                return $srcNorm;
                                            };
                                            $isValid = function($src) use ($root) {
                                                if (empty($src)) return false;
                                                if (stripos($src, 'http://') === 0 || stripos($src, 'https://') === 0) return true;
                                                if (strpos($src, 'uploads/') === 0) {
                                                    $fs = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $src);
                                                    return file_exists($fs);
                                                }
                                                return false;
                                            };

                                            $img = '';
                                            if (!empty($product['image_src'])) {
                                                $img = $normalize($product['image_src']);
                                            } elseif (!empty($product['image'])) {
                                                $candidate = $normalize($product['image']);
                                                if (strpos($candidate, 'uploads/products/') !== 0 && !(stripos($candidate, 'http://') === 0 || stripos($candidate, 'https://') === 0)) {
                                                    $candidate = 'uploads/products/' . ltrim($candidate, '/\\');
                                                }
                                                $img = $candidate;
                                            }

                                            // Finalize: if invalid, use neutral placeholder fallback
                                            if (empty($img) || !$isValid($img)) {
                                                $fallbackLocal = 'Images/istockphoto-518782849-612x612.jpg';
                                                $fsFallback = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fallbackLocal);
                                                $img = file_exists($fsFallback) ? $fallbackLocal : 'uploads/products/Tomatoes.webp';
                                            }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                </div>
                                <div class="product-info">
                                    <h3><a href="product.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                                    <div class="product-meta">
                                        <span class="category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                        <span class="farmer">By <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></span>
                                    </div>
                                    <div class="product-rating">
                                        <?php 
                                        $rating = round($product['avg_rating'] ?? 0);
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $rating) {
                                                echo '<i class="fas fa-star"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                        <span class="review-count">(<?php echo $product['review_count'] ?? 0; ?>)</span>
                                    </div>
                                    <div class="product-price">
                                        <span class="price"><?php echo formatPrice($product['price']); ?></span>
                                        <span class="unit">per <?php echo htmlspecialchars($product['unit']); ?></span>
                                    </div>
                                    <div class="product-actions">
                                        <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline">View Details</a>
                                        <?php if (($product['quantity_available'] ?? 0) > 0): ?>
                                            <button class="btn btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart
                                            </button>
                                            <button class="btn btn-success buy-now" data-product-id="<?php echo $product['id']; ?>">
                                                <i class="fas fa-bolt"></i> Buy Now
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-disabled" disabled>Out of Stock</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php echo getPaginationLinks($page, $total_pages, "marketplace.php?category=$category_id&search=" . urlencode($search_term) . "&sort=$sort_by&page=%d"); ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <?php include_once 'includes/footer.php'; ?>
    
    <script src="assets/js/main.js"></script>
    <script>
        // Add to cart functionality
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                
                // Send AJAX request to add item to cart
                fetch('ajax/add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}&quantity=1`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update cart count in header
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.cart_count;
                        }
                        
                        // Show success message
                        alert('Product added to cart!');
                    } else {
                        alert(data.message || 'Failed to add product to cart');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            });
        });

        // Buy Now functionality: add one item then go to checkout
        document.querySelectorAll('.buy-now').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                fetch('ajax/add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}&quantity=1`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'checkout.php';
                    } else if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        alert(data.message || 'Unable to start checkout.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            });
        });
    </script>
</body>
</html>
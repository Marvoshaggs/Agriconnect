<?php
    if (!isset($base)) {
        $isSubdirContext = (strpos($_SERVER['REQUEST_URI'], '/farmer/') !== false)
                        || (strpos($_SERVER['REQUEST_URI'], '/consumer/') !== false)
                        || (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false);
        $base = $isSubdirContext ? '../' : '';
    }
?>
<footer>
    <div class="container">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Agriconnect</h3>
                <p>Connecting Kenyan farmers directly with consumers for fair, transparent agricultural trade.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="<?php echo $base; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $base; ?>marketplace.php">Marketplace</a></li>
                    <li><a href="<?php echo $base; ?>about.php">About Us</a></li>
                    <li><a href="<?php echo $base; ?>contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>For Farmers</h3>
                <ul>
                    <li><a href="<?php echo $base; ?>register.php?type=farmer">Join as Farmer</a></li>
                    <li><a href="<?php echo $base; ?>farmer/dashboard.php">Farmer Dashboard</a></li>
                    <li><a href="<?php echo $base; ?>farmer/add-product.php">Add Products</a></li>
                    <li><a href="<?php echo $base; ?>farmer/orders.php">Manage Orders</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>For Consumers</h3>
                <ul>
                    <li><a href="<?php echo $base; ?>register.php?type=consumer">Join as Consumer</a></li>
                    <li><a href="<?php echo $base; ?>marketplace.php">Browse Products</a></li>
                    <li><a href="<?php echo $base; ?>cart.php">View Cart</a></li>
                    <li><a href="<?php echo $base; ?>index.php">Home</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Agriconnect. All rights reserved.</p>
        </div>
    </div>
</footer>
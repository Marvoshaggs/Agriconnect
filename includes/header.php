<?php
    // Determine base path for links depending on current directory (farmer, consumer or admin subfolders)
    if (!isset($base)) {
        $isSubdirContext = (strpos($_SERVER['REQUEST_URI'], '/farmer/') !== false)
                        || (strpos($_SERVER['REQUEST_URI'], '/consumer/') !== false)
                        || (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false);
        $base = $isSubdirContext ? '../' : '';
    }
    $isLoggedIn = isLoggedIn();
?>
<header>
    <div class="container header-container">
        <div class="logo">
            <a href="<?php echo $base; ?>index.php">
                <img src="<?php echo $base; ?>Images/Green and White Organic Agriculture Logo.png" alt="Agriconnect Logo">
                <h1>Agriconnect</h1>
            </a>
        </div>
        
        <?php if ($isLoggedIn): ?>
            <!-- Hamburger moved to auth buttons on the right -->
        <?php endif; ?>
        
        <nav>
            <ul class="main-nav">
                <li class="desktop-only"><a href="<?php echo $base; ?>index.php">Home</a></li>
                <li class="desktop-only"><a href="<?php echo $base; ?>marketplace.php">Marketplace</a></li>
                <li class="desktop-only"><a href="<?php echo $base; ?>about.php">About Us</a></li>
                <li class="desktop-only"><a href="<?php echo $base; ?>contact.php">Contact</a></li>
                <?php if (isLoggedIn() && isFarmer()): ?>
                    <li class="desktop-only"><a href="<?php echo $base; ?>farmer/dashboard.php">Farmer Dashboard</a></li>
                <?php endif; ?>
            </ul>
            <?php if (isLoggedIn()): ?>
                <ul class="user-menu">
                    <li class="menu-header">
                        <img src="<?php echo $base . htmlspecialchars(getUserAvatarPath($_SESSION['user_id'])); ?>" alt="Avatar" style="width:28px;height:28px;border-radius:50%;object-fit:cover;margin-right:8px;vertical-align:middle;">
                        <?php echo htmlspecialchars(trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''))); ?>
                    </li>
                    <?php if (isFarmer()): ?>
                        <li><a href="<?php echo $base; ?>farmer/dashboard.php">Dashboard</a></li>
                        <li><a href="<?php echo $base; ?>farmer/messages.php">Messages</a></li>
                    <?php elseif (isConsumer()): ?>
                        <li><a href="<?php echo $base; ?>profile.php">Dashboard</a></li>
                        <li><a href="<?php echo $base; ?>profile.php?tab=messages">Messages</a></li>
                        <li><a href="<?php echo $base; ?>consumer/edit-profile.php">Edit Profile</a></li>
                    <?php elseif (isAdmin()): ?>
                        <li><a href="<?php echo $base; ?>admin/dashboard.php">Admin Dashboard</a></li>
                        <li><a href="<?php echo $base; ?>admin/users.php">Manage Users</a></li>
                        <li><a href="<?php echo $base; ?>admin/complaints.php">Complaints</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $base; ?>logout.php">Logout</a></li>
                </ul>
            <?php endif; ?>
        </nav>
        
        <div class="auth-buttons">
            <?php if (isLoggedIn()): ?>
                <div class="mobile-menu-btn" aria-label="Open user menu" title="Menu">
                    <i class="fas fa-bars"></i>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline">Login</a>
                <a href="register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php echo displayFlashMessage(); ?>

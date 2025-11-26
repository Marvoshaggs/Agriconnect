<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Agriconnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php include_once 'includes/header.php'; ?>

    <main>
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1>Contact Us</h1>
                    <p>We’d love to hear from you. Reach out with any questions.</p>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <div class="feature-grid">
                    <div class="feature-card">
                        <i class="fas fa-envelope"></i>
                        <h3>Email</h3>
                        <p>support@agriconnect.example</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-phone"></i>
                        <h3>Phone</h3>
                        <p>+254 700 000 000</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h3>Address</h3>
                        <p>Nairobi, Kenya</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include_once 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
</body>
</html>
<?php
session_start();
include_once 'includes/config.php';
include_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Agriconnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php include_once 'includes/header.php'; ?>

    <main>
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1>About Agriconnect</h1>
                    <p>Connecting Kenyan farmers and consumers through a trusted digital marketplace.</p>
                </div>
            </div>
        </section>

        <section class="about-content">
            <div class="container">
                <h2>Our Story</h2>
                <p>
                    Agriconnect bridges the gap between smallholder farmers and consumers by making fresh, affordable produce easily accessible. We empower farmers with fair and direct market access, helping them earn more from their hard work. At the same time, consumers benefit from greater transparency, reliable quality, and a clearer understanding of where their food comes from. Through this connection, we create a fairer, healthier, and more sustainable food ecosystem for everyone.
                </p>

                <div class="image-grid">
                    <div class="grid-item">
                        <img src="Images/istockphoto-518782849-612x612.jpg" alt="Kenyan farmers and consumers">
                    </div>
                    <div class="grid-item">
                        <img src="Images/autonomous-agriculture.webp" alt="Autonomous agriculture innovations">
                    </div>
                </div>

                <h2 style="margin-top:2rem;">Mission & Vision</h2>
                <p>
                    Our mission is to strengthen food systems by creating direct, efficient supply chains.
                    Our vision is a connected Kenya where every farmer thrives and every consumer has access to fresh produce.
                </p>

                <h2 style="margin-top:2rem;">Our Values</h2>
                <div class="values-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                    <div class="value-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3>Transparency and Trust</h3>
                        <p>We operate with honesty and open communication at every stage. By sharing information clearly and acting with integrity, we build strong, reliable relationships with everyone involved.</p>
                    </div>
                    <div class="value-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3>Fair Pricing and Inclusivity</h3>
                        <p>We ensure our services remain affordable and accessible to all. By promoting fairness and removing barriers, we create an inclusive space where every person feels valued and able to participate.</p>
                    </div>
                    <div class="value-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3>Sustainability and Innovation</h3>
                        <p>We commit to environmentally responsible practices while constantly improving our methods. By pairing sustainability with creative innovation, we deliver solutions that meet today’s needs and protect the future.</p>
                    </div>
                </div>

                <h2 style="margin-top:2rem;">Our Team</h2>
                <p>
                    We are a passionate team of technologists, farmers, and community advocates working to transform agriculture in Kenya.
                </p>
            </div>
        </section>
    </main>

    <?php include_once 'includes/footer.php'; ?>
</body>
</html>
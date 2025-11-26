<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('error', 'You must be logged in as admin to access this page');
    redirect('../login.php');
    exit();
}

// Stats
function _count($sql) {
    global $conn; $n = 0; $res = $conn->query($sql); if ($res) { $row = $res->fetch_row(); $n = (int)$row[0]; } return $n;
}
$farmerCount   = _count("SELECT COUNT(*) FROM users WHERE user_type='farmer'");
$consumerCount = _count("SELECT COUNT(*) FROM users WHERE user_type='consumer'");
$pendingVerify = _count("SELECT COUNT(*) FROM users WHERE is_verified = 0 AND user_type <> 'admin'");
$inactiveUsers = _count("SELECT COUNT(*) FROM users WHERE status <> 'active' AND user_type <> 'admin'");

// Complaints count with table existence guard
$complaintsOpen = 0;
$tbl = $conn->query("SHOW TABLES LIKE 'complaints'");
if ($tbl && $tbl->num_rows > 0) {
    $res = $conn->query("SELECT COUNT(*) FROM complaints WHERE status IN ('open','pending')");
    if ($res) { $row = $res->fetch_row(); $complaintsOpen = (int)$row[0]; }
} else {
    // Attempt to create table to avoid fatal errors in fresh environments
    $sql = "CREATE TABLE IF NOT EXISTS complaints (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        reporter_id INT(11) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('open','pending','resolved','closed') DEFAULT 'open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL,
        FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    $res = $conn->query("SELECT COUNT(*) FROM complaints WHERE status IN ('open','pending')");
    if ($res) { $row = $res->fetch_row(); $complaintsOpen = (int)$row[0]; }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php $base = '../'; include_once '../includes/header.php'; ?>
    <main>
        <section class="dashboard">
            <div class="container">
                <h1>Admin Dashboard</h1>
                <p>Manage users, approvals, and system issues.</p>
                <div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:16px;">
                    <div class="stat-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3><i class="fas fa-user-tie"></i> Farmers</h3>
                        <p class="stat-number" style="font-size:24px;"><?php echo $farmerCount; ?></p>
                    </div>
                    <div class="stat-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3><i class="fas fa-user"></i> Consumers</h3>
                        <p class="stat-number" style="font-size:24px;"><?php echo $consumerCount; ?></p>
                    </div>
                    <div class="stat-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3><i class="fas fa-check-circle"></i> Pending Verification</h3>
                        <p class="stat-number" style="font-size:24px;"><?php echo $pendingVerify; ?></p>
                    </div>
                    <div class="stat-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3><i class="fas fa-user-slash"></i> Inactive/Suspended</h3>
                        <p class="stat-number" style="font-size:24px;"><?php echo $inactiveUsers; ?></p>
                    </div>
                    <div class="stat-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <h3><i class="fas fa-exclamation-circle"></i> Open Complaints</h3>
                        <p class="stat-number" style="font-size:24px;"><?php echo $complaintsOpen; ?></p>
                    </div>
                </div>
                <div class="quick-actions" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-top:24px;">
                    <a class="quick-action-card" href="users.php" style="display:block;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;text-decoration:none;color:#111;">
                        <h3><i class="fas fa-users-cog"></i> Manage Users</h3>
                        <p>Approve/verify, suspend or remove accounts.</p>
                    </a>
                    <a class="quick-action-card" href="complaints.php" style="display:block;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;text-decoration:none;color:#111;">
                        <h3><i class="fas fa-tools"></i> Handle Complaints</h3>
                        <p>Track issues and resolve system problems.</p>
                    </a>
                </div>
            </div>
        </section>
    </main>
    <?php include_once '../includes/footer.php'; ?>
</body>
</html>
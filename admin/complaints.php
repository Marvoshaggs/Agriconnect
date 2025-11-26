<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('error', 'You must be logged in as admin to access this page');
    redirect('../login.php');
    exit();
}

function s($v){ return isset($v) ? htmlspecialchars($v) : ''; }

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($action === 'create') {
        $subject = sanitize($_POST['subject']);
        $message = sanitize($_POST['message']);
        $stmt = $conn->prepare("INSERT INTO complaints (reporter_id, subject, message, status, created_at) VALUES (?, ?, ?, 'open', NOW())");
        $rid = $_SESSION['user_id'];
        $stmt->bind_param("iss", $rid, $subject, $message);
        $stmt->execute();
        setFlashMessage('success','Complaint recorded.');
    } elseif ($action === 'resolve' && $id) {
        $stmt = $conn->prepare("UPDATE complaints SET status='resolved', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        setFlashMessage('success','Complaint resolved.');
    } elseif ($action === 'close' && $id) {
        $stmt = $conn->prepare("UPDATE complaints SET status='closed', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        setFlashMessage('success','Complaint closed.');
    } elseif ($action === 'delete' && $id) {
        $stmt = $conn->prepare("DELETE FROM complaints WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        setFlashMessage('success','Complaint deleted.');
    }
    redirect('complaints.php');
    exit();
}

// Fetch complaints (if table exists)
$complaints = [];
$res = $conn->query("SELECT c.*, CONCAT(u.first_name,' ',u.last_name) AS reporter_name FROM complaints c LEFT JOIN users u ON c.reporter_id = u.id ORDER BY c.id DESC");
if ($res) { while ($row = $res->fetch_assoc()) { $complaints[] = $row; } }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaints - Admin - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php $base = '../'; include_once '../includes/header.php'; ?>
    <main>
        <section class="admin-complaints">
            <div class="container">
                <h1>Complaints & System Issues</h1>
                <p>Log, track, and resolve reported issues.</p>

                <div class="report-form" style="margin:16px 0;padding:16px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;">
                    <h3>Log a new issue</h3>
                    <form method="post">
                        <input type="hidden" name="action" value="create">
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="message" class="form-control" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject</th>
                                <th>Reporter</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($complaints)): ?>
                            <tr><td colspan="6">No complaints found.</td></tr>
                        <?php else: foreach ($complaints as $c): ?>
                            <tr>
                                <td><?php echo (int)$c['id']; ?></td>
                                <td><?php echo s($c['subject']); ?></td>
                                <td><?php echo s($c['reporter_name']); ?></td>
                                <td><?php echo s(ucfirst($c['status'])); ?></td>
                                <td><?php echo s($c['created_at']); ?></td>
                                <td>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="btn btn-outline" name="action" value="resolve">Resolve</button>
                                    </form>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="btn btn-outline" name="action" value="close">Close</button>
                                    </form>
                                    <form method="post" style="display:inline-block;" onsubmit="return confirm('Delete this complaint?');">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="btn btn-danger" name="action" value="delete">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <?php include_once '../includes/footer.php'; ?>
</body>
</html>
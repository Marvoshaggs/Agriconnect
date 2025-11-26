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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    $action = $_POST['action'];

    // Do not allow acting on admin accounts (except verify/activate self)
    $uRes = $conn->prepare("SELECT user_type FROM users WHERE id = ?");
    $uRes->bind_param("i", $uid); $uRes->execute(); $uRow = $uRes->get_result()->fetch_assoc();
    $uType = $uRow ? $uRow['user_type'] : null;
    if ($uType === 'admin') { setFlashMessage('error','Cannot modify admin accounts.'); redirect('users.php'); exit(); }

    if ($action === 'verify') {
        $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        setFlashMessage('success','User verified.');
    } elseif ($action === 'activate') {
        $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        setFlashMessage('success','User activated.');
    } elseif ($action === 'suspend') {
        $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        setFlashMessage('success','User suspended.');
    } elseif ($action === 'deactivate') {
        $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        setFlashMessage('success','User deactivated.');
    } elseif ($action === 'delete') {
        // Delete user and cascade to related records if FKs exist
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        setFlashMessage('success','User removed.');
    }
    redirect('users.php');
    exit();
}

$type = isset($_GET['type']) && in_array($_GET['type'], ['farmer','consumer']) ? $_GET['type'] : '';
$status = isset($_GET['status']) && in_array($_GET['status'], ['active','inactive','suspended']) ? $_GET['status'] : '';
$verify = isset($_GET['verify']) && in_array($_GET['verify'], ['0','1']) ? $_GET['verify'] : '';

$where = [];
if ($type) { $where[] = "user_type='" . $conn->real_escape_string($type) . "'"; }
if ($status) { $where[] = "status='" . $conn->real_escape_string($status) . "'"; }
if ($verify !== '') { $where[] = "is_verified=" . ($verify === '1' ? '1' : '0'); }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT id, user_type, first_name, last_name, email, phone, status, is_verified, last_login FROM users " . $whereSql . " ORDER BY user_type ASC, id DESC";
$res = $conn->query($sql);
$users = [];
if ($res) { while ($row = $res->fetch_assoc()) { $users[] = $row; } }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php $base = '../'; include_once '../includes/header.php'; ?>
    <main>
        <section class="admin-users">
            <div class="container">
                <h1>Manage Users</h1>
                <form method="get" class="filters" style="display:flex;gap:12px;align-items:center;margin:12px 0;">
                    <label>Type
                        <select name="type">
                            <option value="">All</option>
                            <option value="farmer" <?php echo $type==='farmer'?'selected':''; ?>>Farmer</option>
                            <option value="consumer" <?php echo $type==='consumer'?'selected':''; ?>>Consumer</option>
                        </select>
                    </label>
                    <label>Status
                        <select name="status">
                            <option value="">All</option>
                            <option value="active" <?php echo $status==='active'?'selected':''; ?>>Active</option>
                            <option value="inactive" <?php echo $status==='inactive'?'selected':''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $status==='suspended'?'selected':''; ?>>Suspended</option>
                        </select>
                    </label>
                    <label>Verified
                        <select name="verify">
                            <option value="">All</option>
                            <option value="1" <?php echo $verify==='1'?'selected':''; ?>>Verified</option>
                            <option value="0" <?php echo $verify==='0'?'selected':''; ?>>Not Verified</option>
                        </select>
                    </label>
                    <button type="submit" class="btn btn-outline">Apply</button>
                    <a href="users.php" class="btn btn-text">Clear</a>
                </form>

                <div class="table-responsive">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Verified</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="8">No users found.</td></tr>
                        <?php else: foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo (int)$u['id']; ?></td>
                                <td><?php echo s(($u['first_name']??'') . ' ' . ($u['last_name']??'')); ?></td>
                                <td><?php echo s($u['email']); ?></td>
                                <td><?php echo s(ucfirst($u['user_type'])); ?></td>
                                <td><?php echo s(ucfirst($u['status'])); ?></td>
                                <td><?php echo $u['is_verified'] ? 'Yes' : 'No'; ?></td>
                                <td><?php echo s($u['last_login']); ?></td>
                                <td>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                        <button class="btn btn-outline" name="action" value="verify" <?php echo $u['is_verified']?'disabled':''; ?>>Verify</button>
                                    </form>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                        <button class="btn btn-outline" name="action" value="activate">Activate</button>
                                    </form>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                        <button class="btn btn-outline" name="action" value="suspend">Suspend</button>
                                    </form>
                                    <form method="post" style="display:inline-block;" onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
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
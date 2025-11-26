<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isConsumer()) {
    redirect('../login.php');
}

// Base path for assets since this page is under the consumer subdirectory
$base = '../';

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);
if (!$user) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'User not found.'];
    redirect('../profile.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name'] ?? $user['first_name']);
    $last_name = sanitize($_POST['last_name'] ?? $user['last_name']);
    $phone = sanitize($_POST['phone'] ?? $user['phone']);
    $bio = sanitize($_POST['bio'] ?? ($user['bio'] ?? ''));
    $location = sanitize($_POST['location'] ?? ($user['location'] ?? ''));
    $county = sanitize($_POST['county'] ?? ($user['county'] ?? ''));

    $profile_image = $user['profile_image'];

    // Selected image from existing uploads
    if (!empty($_POST['selected_image'])) {
        $candidate = trim($_POST['selected_image']);
        // verify file exists within project root
        $candidateFs = realpath(__DIR__ . '/../' . $candidate);
        if ($candidateFs && file_exists($candidateFs)) {
            $profile_image = str_replace(realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR, '', $candidateFs);
        }
    }

    // Optional new upload
    if (!empty($_FILES['profile_upload']['name']) && $_FILES['profile_upload']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/profiles/Consumers/' . trim($first_name . ' ' . $last_name);
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $tmp = $_FILES['profile_upload']['tmp_name'];
        $origName = basename($_FILES['profile_upload']['name']);
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
        $destPath = $uploadDir . '/' . $safeName;
        if (@move_uploaded_file($tmp, $destPath)) {
            $profile_image = str_replace(realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR, '', realpath($destPath));
        }
    }

    // Update user
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, bio = ?, location = ?, county = ?, profile_image = ? WHERE id = ?");
    $stmt->bind_param('sssssssi', $first_name, $last_name, $phone, $bio, $location, $county, $profile_image, $user_id);
    if ($stmt->execute()) {
        // Update session display values
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Profile updated successfully.'];
        redirect('../profile.php');
    } else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Failed to update profile: ' . $conn->error];
    }
}

// Discover available images for selection
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$root = realpath(__DIR__ . '/..');
$candidates = [];
$bases = [
    $root . '/uploads/profiles/Consumers/' . $fullName,
    $root . '/uploads/profiles/Consumers',
];
$variants = [$fullName, str_replace(' ', '_', $fullName), strtolower(str_replace(' ', '_', $fullName)), str_replace(' ', '-', $fullName)];
$exts = ['jpg', 'jpeg', 'png', 'webp'];

foreach ($bases as $baseDir) {
    if (is_dir($baseDir)) {
        // inside named dir
        foreach ($exts as $ext) {
            foreach (glob($baseDir . '/*.' . $ext) as $f) {
                $real = realpath($f);
                if ($real) {
                    $candidates[] = str_replace($root . DIRECTORY_SEPARATOR, '', $real);
                }
            }
        }
    } else {
        // direct files matching variants under base
        foreach ($variants as $nv) {
            foreach ($exts as $ext) {
                $f = $baseDir . '/' . $nv . '.' . $ext;
                if (file_exists($f)) {
                    $real = realpath($f);
                    if ($real) {
                        $candidates[] = str_replace($root . DIRECTORY_SEPARATOR, '', $real);
                    }
                }
            }
        }
    }
}

// Ensure unique candidates
$candidates = array_values(array_unique($candidates));

?>
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .profile-edit-grid { display:grid; grid-template-columns: 0.9fr 1.1fr; gap:24px; }
        .profile-card { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; }
        .avatar-preview { display:flex; align-items:center; gap:12px; margin-bottom:12px; }
        .avatar-preview img { width:72px; height:72px; border-radius:50%; object-fit:cover; border:1px solid #e5e7eb; }
        .image-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap:12px; }
        .image-grid label { display:flex; flex-direction:column; align-items:center; gap:6px; cursor:pointer; }
        .image-grid input[type="radio"] { display:none; }
        .image-grid img { width:100px; height:100px; object-fit:cover; border-radius:8px; border:2px solid transparent; }
        .image-grid input[type="radio"]:checked + img { border-color: var(--primary-color); }
        .profile-form .form-actions { display:flex; gap:10px; margin-top:12px; }
        @media (max-width: 768px) { .profile-edit-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main class="container">
    <h2>Edit Profile</h2>
    <div class="profile-edit-grid">
        <div class="profile-card">
            <h3>Profile Picture</h3>
            <div class="avatar-preview">
                <img src="<?php echo $base . htmlspecialchars(getUserAvatarPath($user_id)); ?>" alt="Current Avatar">
                <div>
                    <strong><?php echo htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))); ?></strong>
                    <div class="text-muted" style="color:#6b7280;">Preview of your current avatar</div>
                </div>
            </div>
            <p>Choose from existing images or upload a new one.</p>
            <?php if (!empty($candidates)): ?>
                <div class="image-grid">
                    <?php foreach ($candidates as $img): ?>
                        <label>
                            <input type="radio" name="selected_image" value="<?php echo htmlspecialchars($img); ?>" form="profile-form" <?php echo (!empty($user['profile_image']) && $user['profile_image'] === $img) ? 'checked' : ''; ?>>
                            <img src="<?php echo $base . htmlspecialchars($img); ?>" alt="Avatar option">
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted" style="color:#6b7280;">No existing images detected in <code>uploads/profiles/Consumers</code>.</p>
            <?php endif; ?>
            <div class="form-group" style="margin-top:12px;">
                <label for="profile_upload">Upload New Image</label>
                <input type="file" id="profile_upload" name="profile_upload" accept="image/*" form="profile-form">
                <small class="form-text">Accepted: JPG, PNG, WEBP</small>
            </div>
        </div>

        <div class="profile-card">
            <h3>Personal Information</h3>
            <form method="post" enctype="multipart/form-data" id="profile-form" class="profile-form">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input class="form-control" type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input class="form-control" type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input class="form-control" type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <input class="form-control" type="text" id="location" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="county">County</label>
                    <input class="form-control" type="text" id="county" name="county" value="<?php echo htmlspecialchars($user['county'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea class="form-control" id="bio" name="bio" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="../profile.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
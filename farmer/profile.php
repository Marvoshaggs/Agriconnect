<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a farmer
if (!isLoggedIn() || $_SESSION['user_type'] != 'farmer') {
    setFlashMessage('You must be logged in as a farmer to access this page', 'error');
    redirect('../login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Get farmer profile data
$query = "SELECT u.*, f.* FROM users u 
          JOIN farmer_profiles f ON u.id = f.user_id 
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    setFlashMessage('Farmer profile not found', 'error');
    redirect('../logout.php');
    exit();
}

$farmer = $result->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $farm_name = sanitizeInput($_POST['farm_name']);
    $farm_location = sanitizeInput($_POST['farm_location']);
    $farm_description = sanitizeInput($_POST['farm_description']);
    $farming_practices = sanitizeInput($_POST['farming_practices']);
    
    // Validate inputs
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($farm_name)) {
        $errors[] = "Farm name is required";
    }
    
    if (empty($farm_location)) {
        $errors[] = "Farm location is required";
    }
    
    // Check if email already exists for another user
    if ($email != $farmer['email']) {
        $query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Email already in use by another account";
        }
    }
    
    // If no errors, update profile
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Split full name into first_name and last_name
            $nameParts = preg_split('/\s+/', trim($username));
            $first_name = $nameParts[0] ?? '';
            $last_name = '';
            if (count($nameParts) > 1) {
                $last_name = trim(implode(' ', array_slice($nameParts, 1)));
            }
            // Update user table
            $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $first_name, $last_name, $email, $phone, $userId);
            $stmt->execute();
            
            // Update farmer_profiles table
            $query = "UPDATE farmer_profiles SET farm_name = ?, farm_location = ?, farm_description = ?, farming_practices = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $farm_name, $farm_location, $farm_description, $farming_practices, $userId);
            $stmt->execute();
            
            // Handle profile image upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['profile_image']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                
                if (in_array(strtolower($filetype), $allowed)) {
                    $new_filename = 'farmer_' . $userId . '_' . time() . '.' . strtolower($filetype);
                    $upload_path = '../uploads/profiles/' . $new_filename;
                    
                    // Create directory if it doesn't exist
                    if (!file_exists('../uploads/profiles/')) {
                        mkdir('../uploads/profiles/', 0777, true);
                    }
                    
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                        // Update profile image in database
                        $image_path = 'uploads/profiles/' . $new_filename;
                        $query = "UPDATE users SET profile_image = ? WHERE id = ?";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("si", $image_path, $userId);
                        $stmt->execute();
                    }
                }
            }
            
            $conn->commit();
            setFlashMessage('Profile updated successfully', 'success');
            redirect('profile.php');
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            setFlashMessage('Failed to update profile: ' . $e->getMessage(), 'error');
        }
    } else {
        // Set error messages
        foreach ($errors as $error) {
            setFlashMessage($error, 'error');
        }
    }
}

// Handle password update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Validate inputs
    if (empty($current_password)) {
        $errors[] = "Current password is required";
    }
    
    if (empty($new_password)) {
        $errors[] = "New password is required";
    } elseif (strlen($new_password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if ($new_password != $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    // Verify current password
    if (empty($errors)) {
        $query = "SELECT password FROM users WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = "Current password is incorrect";
        }
    }
    
    // Update password if no errors
    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $hashed_password, $userId);
        
        if ($stmt->execute()) {
            setFlashMessage('Password updated successfully', 'success');
            redirect('profile.php');
            exit();
        } else {
            setFlashMessage('Failed to update password', 'error');
        }
    } else {
        // Set error messages
        foreach ($errors as $error) {
            setFlashMessage($error, 'error');
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Profile - Agriconnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="../css/farmer-dashboard.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container no-sidebar">
    <div class="dashboard-sidebar">
        <div class="farmer-profile">
            <div class="farmer-avatar">
                <?php if (!empty($farmer['profile_image'])): ?>
                    <?php $avatarPath = resolveImagePath($farmer['profile_image'], 'farmer'); ?>
                    <img src="<?php echo htmlspecialchars($avatarPath); ?>" alt="Profile Image">
                <?php else: ?>
                    <i class="fas fa-user-circle"></i>
                <?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars(trim(($farmer['first_name'] ?? '') . ' ' . ($farmer['last_name'] ?? ''))); ?></h3>
            <p>Farmer</p>
        </div>
        <nav class="dashboard-nav">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-leaf"></i> My Products</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-basket"></i> Orders</a></li>
                <li class="active"><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="dashboard-content">
        <div class="content-header">
            <h1>My Profile</h1>
        </div>
        
        <?php echo displayFlashMessage(); ?>
        
        <div class="profile-container">
            <div class="profile-section">
                <h2>Personal Information</h2>
                <form action="" method="POST" enctype="multipart/form-data" class="profile-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username">Full Name</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars(trim(($farmer['first_name'] ?? '') . ' ' . ($farmer['last_name'] ?? ''))); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($farmer['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($farmer['phone']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="profile_image">Profile Image</label>
                            <div class="image-upload-container">
                                <div class="current-image">
                                    <?php if (!empty($farmer['profile_image'])): ?>
                                        <img src="<?php echo '../' . htmlspecialchars($farmer['profile_image']); ?>" alt="Current Profile Image" id="profile-preview">
                                    <?php else: ?>
                                        <div class="no-image" id="profile-preview-placeholder">
                                            <i class="fas fa-user"></i>
                                            <p>No Image</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <input type="file" id="profile_image" name="profile_image" accept="image/*">
                                <label for="profile_image" class="file-upload-btn">Choose Image</label>
                            </div>
                        </div>
                    </div>
                    
                    <h2>Farm Information</h2>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="farm_name">Farm Name</label>
<?php $farmNameDisplay = htmlspecialchars(html_entity_decode($farmer['farm_name'] ?? '', ENT_QUOTES)); ?>
<input type="text" id="farm_name" name="farm_name" value="<?php echo $farmNameDisplay; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="farm_location">Farm Location</label>
                            <input type="text" id="farm_location" name="farm_location" value="<?php echo htmlspecialchars($farmer['farm_location']); ?>" required>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="farm_description">Farm Description</label>
                            <textarea id="farm_description" name="farm_description" rows="4"><?php echo htmlspecialchars($farmer['farm_description']); ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="farming_practices">Farming Practices</label>
                            <textarea id="farming_practices" name="farming_practices" rows="4"><?php echo htmlspecialchars($farmer['farming_practices']); ?></textarea>
                            <small>Describe your farming methods, sustainability practices, certifications, etc.</small>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
            
            <div class="profile-section">
                <h2>Change Password</h2>
                <form action="" method="POST" class="password-form">
                    <div class="form-group password-field">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                        <button class="password-toggle-btn" type="button" data-toggle="password" data-target="#current_password" aria-label="Show password" title="Show password"><i class="fas fa-eye-slash"></i></button>
                    </div>
                    
                    <div class="form-group password-field">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                        <button class="password-toggle-btn" type="button" data-toggle="password" data-target="#new_password" aria-label="Show password" title="Show password"><i class="fas fa-eye-slash"></i></button>
                        <small>Password must be at least 8 characters long</small>
                    </div>
                    
                    <div class="form-group password-field">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <button class="password-toggle-btn" type="button" data-toggle="password" data-target="#confirm_password" aria-label="Show password" title="Show password"><i class="fas fa-eye-slash"></i></button>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_password" class="btn btn-secondary">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Image preview functionality
    document.addEventListener('DOMContentLoaded', function() {
        const profileImageInput = document.getElementById('profile_image');
        const profilePreview = document.getElementById('profile-preview');
        const profilePreviewPlaceholder = document.getElementById('profile-preview-placeholder');
        
        if (profileImageInput) {
            profileImageInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (profilePreview) {
                            profilePreview.src = e.target.result;
                            profilePreview.style.display = 'block';
                        }
                        
                        if (profilePreviewPlaceholder) {
                            profilePreviewPlaceholder.style.display = 'none';
                        }
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
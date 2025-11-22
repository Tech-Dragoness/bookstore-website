<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Get user data
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        
        $errors = [];
        
        if (empty($full_name)) {
            $errors[] = 'Full name is required';
        }
        
        if (!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = 'Invalid phone number (10 digits required)';
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            try {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']]);
                
                $_SESSION['full_name'] = $full_name;
                $user['full_name'] = $full_name;
                $user['phone'] = $phone;
                $user['address'] = $address;
                
                $success = 'Profile updated successfully!';
            } catch (PDOException $e) {
                $error = 'Failed to update profile. Please try again.';
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        if (empty($current_password)) {
            $errors[] = 'Current password is required';
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = 'Current password is incorrect';
        }
        
        if (empty($new_password)) {
            $errors[] = 'New password is required';
        } elseif (!isValidPassword($new_password)) {
            $errors[] = getPasswordStrengthMessage();
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                
                $success = 'Password changed successfully!';
            } catch (PDOException $e) {
                $error = 'Failed to change password. Please try again.';
            }
        }
    }
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>My Profile</h1>
            <p>Manage your account settings</p>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="order-detail-layout">
            <div class="info-card">
                <h3>Profile Information</h3>
                <form method="POST" action="" novalidate>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input 
                            type="text" 
                            id="username"
                            value="<?php echo htmlspecialchars($user['username']); ?>"
                            disabled>
                        <small>Username cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input 
                            type="email" 
                            id="email"
                            value="<?php echo htmlspecialchars($user['email']); ?>"
                            disabled>
                        <small>Email cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input 
                            type="text" 
                            id="full_name"
                            name="full_name" 
                            value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                            required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            id="phone"
                            name="phone" 
                            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                            pattern="[0-9]{10}"
                            placeholder="10-digit mobile number">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea 
                            id="address"
                            name="address" 
                            rows="4"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            
            <div class="info-card">
                <h3>Change Password</h3>
                <form method="POST" action="" novalidate>
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input 
                            type="password" 
                            id="current_password"
                            name="current_password" 
                            required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input 
                            type="password" 
                            id="new_password"
                            name="new_password" 
                            minlength="8"
                            required>
                        <small><?php echo getPasswordStrengthMessage(); ?></small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input 
                            type="password" 
                            id="confirm_password"
                            name="confirm_password" 
                            minlength="8"
                            required>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary">Change Password</button>
                </form>
            </div>
        </div>
        
        <div class="info-card">
            <h3>Account Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Account Role:</span>
                    <span class="role-badge <?php echo $user['role']; ?>">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Member Since:</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Account Status:</span>
                    <span class="info-value"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
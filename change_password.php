<?php
session_start();
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Check if password change is required
$needsPasswordChange = $_SESSION['needs_password_change'] ?? false;

$error = '';
$success = '';

// Handle password change form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate required fields based on whether password change is forced
    if ($needsPasswordChange) {
        // For forced password change, only new password and confirm are required
        if (empty($newPassword) || empty($confirmPassword)) {
            $error = 'Please fill in all fields.';
        }
    } else {
        // For voluntary password change, all fields including current password are required
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'Please fill in all fields.';
        }
    }
    
    // Additional validation
    if (empty($error)) {
        if ($newPassword !== $confirmPassword) {
            $error = 'New passwords do not match.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            $userId = $_SESSION['user_id'];
            $conn = getConnection();
            
            // Verify current password (if not forced change)
            if (!$needsPasswordChange) {
                $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                if (!$user) {
                    $error = 'User not found. Please try logging in again.';
                } elseif (empty($user['password_hash'])) {
                    // If no password hash exists, allow password change without verification
                    $error = null;
                } elseif (!password_verify($currentPassword, $user['password_hash'])) {
                    $error = 'Current password is incorrect.';
                }
            }
            
            if (empty($error)) {
                // Update password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("si", $hashedPassword, $userId);
                
                if ($stmt->execute()) {
                    // Clear the needs_password_change flag
                    unset($_SESSION['needs_password_change']);
                    $success = 'Password changed successfully! Redirecting to home page...';
                    
                    // Redirect to home after 2 seconds
                    header("Refresh: 2; url=home.php");
                } else {
                    $error = 'Failed to change password. Please try again.';
                    error_log("Password update error: " . $stmt->error);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - NetSa Bingo</title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a1628 0%, #1a4a6b 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: #1e3a5f;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        h1 {
            text-align: center;
            margin-bottom: 10px;
            color: #22c55e;
        }
        .subtitle {
            text-align: center;
            color: #a0aec0;
            margin-bottom: 30px;
        }
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.2);
            color: #f56565;
        }
        .alert-success {
            background: rgba(72, 187, 120, 0.1);
            border: 1px solid rgba(72, 187, 120, 0.2);
            color: #48bb78;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #e0e0e0;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px;
            background: #1a4a6b;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            color: #ffffff;
            font-size: 1rem;
        }
        input:focus {
            outline: none;
            border-color: #1f9345;
        }
        input::placeholder {
            color: #718096;
        }
        .password-toggle {
            position: relative;
        }
        .password-toggle input {
            padding-right: 40px;
        }
        .password-toggle .toggle-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #a0aec0;
            font-size: 1.1rem;
        }
        .password-toggle .toggle-icon:hover {
            color: #ffffff;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #00572d 0%, #1f9345 50%, #22c55e 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .help-text {
            font-size: 0.8rem;
            color: #a0aec0;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-lock"></i> Change Password</h1>
        <p class="subtitle"><?php echo $needsPasswordChange ? 'Please set a new password to continue' : 'Update your account password'; ?></p>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <?php if (!$needsPasswordChange): ?>
            <div class="form-group">
                <label for="current_password">
                    <i class="fas fa-lock"></i> Current Password
                </label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="new_password">
                    <i class="fas fa-key"></i> New Password
                </label>
                <div class="password-toggle">
                    <input type="password" id="new_password" name="new_password" minlength="6" required placeholder="Enter new password">
                    <span class="toggle-icon" onclick="togglePassword('new_password', this)">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>
                <p class="help-text">Password must be at least 6 characters long</p>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">
                    <i class="fas fa-key"></i> Confirm New Password
                </label>
                <div class="password-toggle">
                    <input type="password" id="confirm_password" name="confirm_password" minlength="6" required placeholder="Confirm new password">
                    <span class="toggle-icon" onclick="togglePassword('confirm_password', this)">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>
                <p class="help-text" id="password-match" style="display: none; color: #f56565;"></p>
            </div>
            
            <button type="submit" class="btn">
                <i class="fas fa-check"></i> Change Password
            </button>
        </form>
    </div>
</body>
</html>


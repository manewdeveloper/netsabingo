<?php
session_start();
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/otp_system.php';
require_once 'config/telegram_auth.php';

// Check if user is already logged in
if (isLoggedIn()) {
    trackLogin('standard');
header("Location: home.php");
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both phone number and password.';
    } else {
        // Normalize phone number for login (handle multiple formats)
        $normalizedPhone = normalizePhoneForLogin($username);
        
        // Try authentication with normalized phone first (most common case)
        $user = authenticateUser($normalizedPhone, $password);
        
        // If not found with normalized, try original format
        if (!$user && $normalizedPhone !== $username) {
            $user = authenticateUser($username, $password);
        }
        
        // Also try with phone number variations (without leading 0, etc.)
        if (!$user) {
            // Try without leading 0 if normalized has it
            if (preg_match('/^09/', $normalizedPhone)) {
                $phoneWithoutZero = substr($normalizedPhone, 1);
                $user = authenticateUser($phoneWithoutZero, $password);
            }
        }
        
        if ($user) {
            // Check if user needs to change password (check if password is the generated one)
            // We'll check this by seeing if password_hash matches a generated password pattern
            // For now, we'll check if user has a flag or check password format
            $needsPasswordChange = false;
            
            // Check if password is the generated 6-digit password (simple check)
            // If password is exactly 6 digits, it's likely the generated one
            if (preg_match('/^\d{6}$/', $password)) {
                $needsPasswordChange = true;
            }
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'] ?? '';
            $_SESSION['phone'] = $user['phone'] ?? $username;
            $_SESSION['role'] = $user['role'] ?? 'player';
            $_SESSION['logged_in'] = true;
            $_SESSION['needs_password_change'] = $needsPasswordChange;
            
            // If password needs to be changed, redirect to password change page
            if ($needsPasswordChange) {
                header("Location: change_password.php");
                exit();
            }
            
            // Redirect based on user role
            redirectByRole($user['role'] ?? 'player');
        } else {
            $error = 'Invalid phone number or password. If you don\'t have a password, please share your contact on Telegram to generate one.';
        }
    }
}

// Handle forget password form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'forget_password') {
    $phone = trim($_POST['forget_phone'] ?? '');
    
    if (empty($phone)) {
        $error = 'Please enter your phone number.';
    } else {
        // Normalize phone number
        $normalizedPhone = normalizePhoneForLogin($phone);
        
        if (empty($normalizedPhone) || !preg_match('/^09[0-9]{8,9}$/', $normalizedPhone)) {
            $error = 'Please enter a valid Ethiopian phone number (supports +251, 251, 09, or 9XXXXXXXX format).';
        } else {
            try {
                // Check if phone exists in database (try both normalized and original formats)
                $conn = getConnection();
                
                // Try to select telegram_id and email, but handle if column doesn't exist
                try {
                    $stmt = $conn->prepare("SELECT id, telegram_id, phone, email FROM users WHERE phone = ? OR phone = ? OR username = ? OR username = ?");
                    $stmt->bind_param("ssss", $normalizedPhone, $phone, $normalizedPhone, $phone);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                } catch (Exception $e) {
                    // If telegram_id or email column doesn't exist, try without them
                    error_log("Error selecting telegram_id/email: " . $e->getMessage());
                    try {
                        $stmt = $conn->prepare("SELECT id, phone, email FROM users WHERE phone = ? OR phone = ? OR username = ? OR username = ?");
                        $stmt->bind_param("ssss", $normalizedPhone, $phone, $normalizedPhone, $phone);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();
                        if ($user) {
                            $user['telegram_id'] = null; // Set to null if column doesn't exist
                        }
                    } catch (Exception $e2) {
                        // If email also doesn't exist, try without it
                        error_log("Error selecting email: " . $e2->getMessage());
                        $stmt = $conn->prepare("SELECT id, phone FROM users WHERE phone = ? OR phone = ? OR username = ? OR username = ?");
                        $stmt->bind_param("ssss", $normalizedPhone, $phone, $normalizedPhone, $phone);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();
                        if ($user) {
                            $user['telegram_id'] = null;
                            $user['email'] = null;
                        }
                    }
                }
                
                if ($user) {
                    // Check if user has telegram_id
                    $telegramId = $user['telegram_id'] ?? null;
                    
                    // If telegram_id is not set, try to extract it from email pattern (telegram_{id}@temp.local)
                    if (empty($telegramId)) {
                        // Get email from user array or query database
                        $email = $user['email'] ?? null;
                        
                        if (empty($email)) {
                            // Query email if not in result
                            try {
                                $emailStmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
                                $emailStmt->bind_param("i", $user['id']);
                                $emailStmt->execute();
                                $emailResult = $emailStmt->get_result();
                                $emailRow = $emailResult->fetch_assoc();
                                $emailStmt->close();
                                $email = $emailRow['email'] ?? null;
                            } catch (Exception $e) {
                                error_log("Error getting email: " . $e->getMessage());
                            }
                        }
                        
                        if ($email) {
                            // Check if email matches telegram pattern: telegram_{id}@temp.local
                            if (preg_match('/^telegram_(\d+)@temp\.local$/', $email, $matches)) {
                                $telegramId = (int)$matches[1]; // Extract telegram_id from email
                                error_log("Extracted telegram_id from email: {$telegramId} for user ID: {$user['id']}, email: {$email}");
                                
                                // Try to update telegram_id in database if column exists
                                try {
                                    $updateStmt = $conn->prepare("UPDATE users SET telegram_id = ? WHERE id = ?");
                                    $updateStmt->bind_param("ii", $telegramId, $user['id']);
                                    $updateStmt->execute();
                                    $updateStmt->close();
                                    error_log("Updated telegram_id for user ID: {$user['id']}");
                                } catch (Exception $e) {
                                    // Column might not exist, that's OK - we'll use the extracted value
                                    error_log("Could not update telegram_id column (might not exist): " . $e->getMessage());
                                }
                            } else {
                                error_log("Email does not match telegram pattern for user ID: {$user['id']}, email: {$email}");
                            }
                        } else {
                            error_log("No email found for user ID: {$user['id']}");
                        }
                    }
                    
                    if (empty($telegramId)) {
                        $error = 'Phone number found but not linked to a Telegram account. Please share your contact on Telegram first to link your account.';
                    } else {
                        // Generate OTP
                        $otp = generateOTP();
                        
                        // Store OTP in session
                        $_SESSION['forget_password_otp'] = $otp;
                        $_SESSION['forget_password_phone'] = $normalizedPhone;
                        $_SESSION['forget_password_user_id'] = $user['id'];
                        $_SESSION['forget_password_telegram_id'] = $telegramId;
                        $_SESSION['forget_password_expires'] = time() + 300; // 5 minutes
                        
                        // Store OTP in database - set global $conn for storeOTP function
                        global $conn;
                        $conn = getConnection(); // Set global connection
                        storeOTP($normalizedPhone, $otp, $user['id']);
                
                        // Send OTP via Telegram bot
                        $otpSent = false;
                
                        // Method 1: Try PHP API endpoint (most reliable)
                        $apiEndpoint = __DIR__ . '/api/send_otp.php';
                        if (file_exists($apiEndpoint)) {
                            // Use full URL path for API call
                            $apiUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/api/send_otp.php';
                            
                            $ch = curl_init();
                            curl_setopt($ch, CURLOPT_URL, $apiUrl);
                            curl_setopt($ch, CURLOPT_POST, true);
                            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                                'telegram_id' => $telegramId,
                                'otp_code' => $otp
                            ]));
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            $response = @curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            $curlError = curl_error($ch);
                            curl_close($ch);
                            
                            if ($httpCode === 200 && $response) {
                                $result = json_decode($response, true);
                                $otpSent = isset($result['success']) && $result['success'] === true;
                            } else {
                                error_log("API send_otp.php failed: HTTP {$httpCode}, Error: {$curlError}, Response: {$response}");
                            }
                        }
                        
                        // Method 2: Direct Telegram API call (fallback)
                        if (!$otpSent) {
                            // Get bot token from PHP bot config
                            $phpConfig = __DIR__ . '/telegram_bot_php/config.php';
                            $bot_token = '8237184223:AAGArpFFh1FQ9Vvf1vp_cITaTx2WFM-dVwA'; // Default fallback
                            if (file_exists($phpConfig)) {
                                require_once $phpConfig;
                                if (defined('BOT_TOKEN')) {
                                    $bot_token = BOT_TOKEN;
                                }
                            }
                            
                            $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
                            
                            $message = "🔐 <b>Password Reset OTP</b>\n\n";
                            $message .= "Your one-time password (OTP) for password reset is:\n\n";
                            $message .= "<b><code>{$otp}</code></b>\n\n";
                            $message .= "⏰ This OTP is valid for 5 minutes.\n\n";
                            $message .= "⚠️ <i>Do not share this code with anyone.</i>\n\n";
                            $message .= "If you didn't request this, please ignore this message.";
                            
                            $data = [
                                'chat_id' => $telegramId,
                                'text' => $message,
                                'parse_mode' => 'HTML'
                            ];
                            
                            $ch = curl_init();
                            curl_setopt($ch, CURLOPT_URL, $api_url);
                            curl_setopt($ch, CURLOPT_POST, true);
                            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                            $response = @curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            $curlError = curl_error($ch);
                            curl_close($ch);
                            
                            if ($httpCode === 200) {
                                $result = json_decode($response, true);
                                $otpSent = isset($result['ok']) && $result['ok'] === true;
                            } else {
                                error_log("Direct Telegram API failed: HTTP {$httpCode}, Error: {$curlError}, Response: {$response}");
                            }
                        }
                        
                        // Log for debugging if all methods fail
                        if (!$otpSent) {
                            error_log("Password Reset OTP for Telegram ID {$telegramId} (Phone: {$normalizedPhone}): {$otp}");
                        }
                        
                        $success = "OTP has been sent to your Telegram inbox. Please check your Telegram bot messages. If you don't receive it, check the server logs.";
                        // Show OTP tab and switch to it
                        echo '<script>
                            document.getElementById("otpTabBtn").style.display = "block";
                            switchTab("otp_verify");
                        </script>';
                    }
                } else {
                    $error = 'Phone number not found. Please make sure you have registered via Telegram bot first.';
                }
            } catch (Exception $e) {
                error_log("Password reset error: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                $error = 'An error occurred while processing your request. Please try again later.';
            }
        }
    }
}

// Handle OTP verification for password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_otp_reset') {
    $otp = trim($_POST['otp_code'] ?? '');
    $phone = $_SESSION['forget_password_phone'] ?? '';
    
    if (empty($otp)) {
        $error = 'Please enter the OTP code.';
    } elseif (strlen($otp) !== 6) {
        $error = 'OTP must be 6 digits.';
    } elseif (time() > ($_SESSION['forget_password_expires'] ?? 0)) {
        $error = 'OTP has expired. Please request a new one.';
    } else {
        // Verify OTP
        $userId = verifyOTP($phone, $otp);
        
        if ($userId !== false || (isset($_SESSION['forget_password_otp']) && $_SESSION['forget_password_otp'] === $otp)) {
            // OTP verified, allow password reset
            $_SESSION['otp_verified'] = true;
            $success = 'OTP verified successfully! Please enter your new password.';
            echo '<script>
                document.getElementById("resetPasswordTabBtn").style.display = "block";
                switchTab("reset_password");
            </script>';
        } else {
            $error = 'Invalid or expired OTP code. Please check the code and try again.';
        }
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) {
        $error = 'Please verify OTP first.';
    } elseif (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Please enter both password fields.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Reset password
        $userId = $_SESSION['forget_password_user_id'] ?? null;
        
        if ($userId) {
            $conn = getConnection();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $hashedPassword, $userId);
            
            if ($stmt->execute()) {
                    // Clear session data
                unset($_SESSION['forget_password_otp']);
                unset($_SESSION['forget_password_phone']);
                unset($_SESSION['forget_password_user_id']);
                unset($_SESSION['forget_password_telegram_id']);
                unset($_SESSION['forget_password_expires']);
                unset($_SESSION['otp_verified']);
                
                $success = 'Password reset successfully! You can now login with your new password.';
                    echo '<script>switchTab("login");</script>';
                } else {
                $error = 'Failed to reset password. Please try again.';
                }
            } else {
            $error = 'Session expired. Please start the password reset process again.';
        }
    }
}

// Handle OTP resend
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend_otp') {
    $phone = $_SESSION['otp_phone'] ?? '';
    
    if (empty($phone)) {
        $error = 'Session expired. Please start registration again.';
    } elseif (!canSendOTP($phone)) {
        $error = 'Please wait 1 minute before requesting another OTP.';
    } else {
        $otp = generateOTP();
        
        if (sendOTPSMS($phone, $otp) && storeOTP($phone, $otp)) {
            $success = "New OTP sent to $phone. For development: OTP is $otp";
        } else {
            $error = 'Failed to resend OTP. Please try again.';
        }
    }
}

// Handle Telegram authentication
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'telegram_auth') {
    $telegramData = json_decode($_POST['telegram_data'] ?? '{}', true);
    
    if (empty($telegramData)) {
        $error = 'Invalid Telegram authentication data.';
    } else {
        // Verify Telegram data
        $verification = verifyTelegramAuth($telegramData);
        
        if ($verification['success']) {
            // Register or login user
            $result = registerOrLoginViaTelegram($verification);
            
            if ($result['success']) {
                if ($result['action'] === 'register') {
                    $success = $result['message'];
                }
                
                // Redirect to home page
                header("Location: home.php");
                exit();
            } else {
                $error = $result['message'];
            }
        } else {
            $error = $verification['message'];
        }
    }
}

// Get referral code from URL if present
$referralCode = $_GET['ref'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo Login - Ethiopian Online Bingo Account Registration & Sign In</title>

    <!-- Logo Meta Tag -->
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- SEO Meta Tags -->
    <meta name="description" content="Login to NetSa Bingo or create your Ethiopian bingo account. Secure registration with OTP verification, Telegram integration, and instant access to online bingo games with real money prizes.">
    <meta name="keywords" content="NetSa Bingo login, Ethiopian bingo registration, online bingo account, Ethiopian gaming login, OTP verification Ethiopia, Telegram bingo registration, Ethiopian online gaming account">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English, Amharic">
    <meta name="geo.region" content="ET">
    <meta name="geo.country" content="Ethiopia">

    <!-- Open Graph Tags -->
    <meta property="og:title" content="NetSa Bingo Login - Ethiopian Online Bingo Account Registration">
    <meta property="og:description" content="Login to NetSa Bingo or create your Ethiopian bingo account with secure OTP verification and Telegram integration.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/login">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NetSa Bingo">
    <meta property="og:locale" content="en_US">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="NetSa Bingo Login - Ethiopian Online Bingo Account">
    <meta name="twitter:description" content="Login to NetSa Bingo or create your Ethiopian bingo account with secure registration.">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional SEO Tags -->
    <link rel="canonical" href="https://netsabingo.com/login">
    <meta name="theme-color" content="#22c55e">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables - Ethiopian Flag Colors */
        :root {
            --primary-green: #00572d;
            --button-green: #1f9345;
            --accent-yellow: #f3c300;
            --accent-red: #e74c3c;
            --light-background: #f8fafc;
            --white: #ffffff;
            --dark-text: #1a202c;
            --light-text: #718096;
            --border-color: #e2e8f0;
            --success: #48bb78;
            --warning: #ed8936;
            --error: #f56565;
            --info: #4299e1;
            
            /* Dark theme colors */
            --bg-primary: #0a1628;
            --bg-secondary: #1a4a6b;
            --bg-card: #1e3a5f;
            --text-primary: #ffffff;
            --text-secondary: #e0e0e0;
            --text-muted: #a0aec0;
            
            /* Enhanced colors */
            --gradient-primary: linear-gradient(135deg, #00572d 0%, #1f9345 50%, #22c55e 100%);
            --gradient-secondary: linear-gradient(135deg, #f3c300 0%, #fbbf24 50%, #f59e0b 100%);
            --gradient-card: linear-gradient(145deg, #1a4a6b 0%, #1e3a5f 100%);
            
            /* Shadows */
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 40px rgba(0, 0, 0, 0.15);
            
            /* Spacing */
            --spacing-xs: 4px;
            --spacing-sm: 8px;
            --spacing-md: 16px;
            --spacing-lg: 24px;
            --spacing-xl: 32px;
            --spacing-2xl: 48px;
            
            /* Border radius */
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
        }

        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--spacing-md);
        }

        /* Main Container */
        .auth-container {
            width: 100%;
            max-width: 1200px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            min-height: 600px;
        }

        /* Left Panel - Branding */
        .brand-panel {
            background: var(--gradient-primary);
            padding: var(--spacing-2xl);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .brand-panel::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .brand-content {
            position: relative;
            z-index: 1;
        }

        .brand-logo {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-lg);
            font-size: 60px;
            color: white;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .brand-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: var(--spacing-md);
            line-height: 1.2;
        }

        .brand-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: var(--spacing-lg);
            font-weight: 400;
        }

        .brand-features {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-md);
            margin-top: var(--spacing-lg);
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.95rem;
        }

        .feature-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        /* Right Panel - Forms */
        .form-panel {
            padding: var(--spacing-2xl);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            text-align: center;
            margin-bottom: var(--spacing-xl);
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--spacing-sm);
        }

        .form-subtitle {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        /* Tab Navigation */
        .tab-nav {
            display: flex;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            padding: var(--spacing-xs);
            margin-bottom: var(--spacing-xl);
        }

        .tab-btn {
            flex: 1;
            padding: var(--spacing-md);
            border: none;
            background: transparent;
            color: var(--text-secondary);
            font-weight: 500;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: var(--gradient-primary);
            color: white;
        }

        .tab-btn:hover:not(.active) {
            color: var(--text-primary);
            background: rgba(255, 255, 255, 0.05);
        }

        /* Form Styles */
        .form-tab {
            display: none;
        }

        .form-tab.active {
            display: block;
        }

        .form-group {
            margin-bottom: var(--spacing-lg);
        }

        .form-label {
            display: block;
            margin-bottom: var(--spacing-sm);
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: var(--spacing-md);
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--button-green);
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        /* Button Styles */
        .btn {
            width: 100%;
            padding: var(--spacing-md);
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--spacing-sm);
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(31, 147, 69, 0.3);
        }

        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--bg-primary);
            border-color: var(--button-green);
        }

        /* Alert Styles */
        .alert {
            padding: var(--spacing-md);
            border-radius: var(--radius-md);
            margin-bottom: var(--spacing-lg);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.2);
            color: var(--accent-red);
        }

        .alert-success {
            background: rgba(72, 187, 120, 0.1);
            border: 1px solid rgba(72, 187, 120, 0.2);
            color: var(--success);
        }

        /* OTP Verification Styles */
        .otp-header {
            text-align: center;
            margin-bottom: var(--spacing-xl);
        }

        .otp-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-md);
            font-size: 36px;
            color: white;
        }

        .otp-input {
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 8px;
            font-weight: 600;
        }

        .otp-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-md);
            margin-bottom: var(--spacing-lg);
        }

        /* Footer Links */
        .form-footer {
            text-align: center;
            margin-top: var(--spacing-xl);
            padding-top: var(--spacing-lg);
            border-top: 1px solid var(--border-color);
        }

        .form-footer a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .form-footer a:hover {
            color: var(--button-green);
        }

        /* Help Text */
        .help-text {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: var(--spacing-xs);
        }

        /* Responsive Design */
        @media (max-width: 968px) {
            .auth-container {
                grid-template-columns: 1fr;
                max-width: 500px;
            }

            .brand-panel {
                padding: var(--spacing-xl);
                min-height: 200px;
            }

            .brand-logo {
                width: 80px;
                height: 80px;
                font-size: 40px;
            }

            .brand-title {
                font-size: 2rem;
            }

            .brand-features {
                display: none;
            }

            .form-panel {
                padding: var(--spacing-xl);
            }
        }

        @media (max-width: 480px) {
            body {
                padding: var(--spacing-sm);
            }

            .auth-container {
                border-radius: var(--radius-lg);
            }

            .brand-panel {
                padding: var(--spacing-lg);
            }

            .brand-logo {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }

            .brand-title {
                font-size: 1.5rem;
            }

            .form-panel {
                padding: var(--spacing-lg);
            }

            .form-title {
                font-size: 1.5rem;
            }

            .tab-btn {
                font-size: 0.8rem;
                padding: var(--spacing-sm);
            }

            .otp-buttons {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 360px) {
            .form-panel {
                padding: var(--spacing-md);
            }

            .form-title {
                font-size: 1.3rem;
            }

            .btn {
                padding: var(--spacing-sm);
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Left Panel - Branding -->
        <div class="brand-panel">
            <div class="brand-content">
                <div class="brand-logo">
                    <i class="fas fa-dice"></i>
                </div>
                <h1 class="brand-title">NetSa Bingo</h1>
                <p class="brand-subtitle">Your Ultimate Gaming Experience</p>
                
                <div class="brand-features">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <span>Exciting Bingo Games</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <span>Real Money Prizes</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <span>Secure & Fair Gaming</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <span>Join Thousands of Players</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel - Forms -->
        <div class="form-panel">
            <div class="form-header">
                <h2 class="form-title">Welcome Back</h2>
                <p class="form-subtitle">Sign in to your account to continue playing</p>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-nav">
                <button class="tab-btn active" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
                <button class="tab-btn" onclick="switchTab('forget_password')">
                    <i class="fas fa-key"></i> Forgot Password
                </button>
                <button class="tab-btn" onclick="switchTab('otp_verify')" id="otpTabBtn" style="display: none;">
                    <i class="fas fa-mobile-alt"></i> Verify OTP
                </button>
                <button class="tab-btn" onclick="switchTab('reset_password')" id="resetPasswordTabBtn" style="display: none;">
                    <i class="fas fa-lock"></i> Reset Password
                </button>
            </div>

            <!-- Alerts -->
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

            <!-- Login Form -->
            <form id="loginForm" class="form-tab active" method="POST">
                <div class="form-group">
                    <label class="form-label" for="username">
                        <i class="fas fa-phone"></i> Phone Number
                    </label>
                    <input type="tel" id="username" name="username" class="form-input" 
                           placeholder="+251951518794 or 0951518794" required>
                    <p class="help-text">Enter your phone number (supports +251, 251, 09, or 9XXXXXXXX format)</p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" id="password" name="password" class="form-input" 
                           placeholder="Enter your password" required>
                    <p class="help-text">Don't have a password? Share your contact on Telegram to generate one.</p>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Login to Your Account
                </button>
            </form>

            <!-- Forget Password Form -->
            <form id="forgetPasswordForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="forget_password">
                
                <div class="form-group">
                    <label class="form-label" for="forget_phone">
                        <i class="fas fa-mobile-alt"></i> Phone Number
                    </label>
                    <input type="tel" id="forget_phone" name="forget_phone" class="form-input" 
                           placeholder="+251951518794 or 0951518794" required>
                    <p class="help-text">Enter your registered phone number. OTP will be sent to your Telegram inbox. (supports +251, 251, 09, or 9XXXXXXXX format)</p>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    Send OTP to Telegram
                </button>
            </form>

            <!-- OTP Verification Form -->
            <form id="otpVerifyForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="verify_otp_reset">
                
                <div class="otp-header">
                    <div class="otp-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 style="color: var(--text-primary); margin-bottom: var(--spacing-sm);">Verify OTP</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">
                        Enter the 6-digit OTP sent to your Telegram inbox
                    </p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="otp_code">
                        <i class="fas fa-key"></i> OTP Code
                    </label>
                    <input type="text" id="otp_code" name="otp_code" class="form-input otp-input" 
                           placeholder="000000" pattern="[0-9]{6}" maxlength="6" required>
                    <p class="help-text">OTP expires in 5 minutes</p>
                </div>

                <div class="otp-buttons">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i>
                        Verify OTP
                    </button>
                    
                    <button type="button" class="btn btn-secondary" onclick="resendOTP()">
                        <i class="fas fa-redo"></i>
                        Resend
                    </button>
                </div>

                <div style="text-align: center;">
                    <button type="button" class="btn btn-secondary" onclick="switchTab('forget_password')" style="width: auto; padding: var(--spacing-sm) var(--spacing-lg);">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                </div>
            </form>

            <!-- Reset Password Form -->
            <form id="resetPasswordForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="reset_password">
                
                <div class="form-group">
                    <label class="form-label" for="new_password">
                        <i class="fas fa-lock"></i> New Password
                    </label>
                    <input type="password" id="new_password" name="new_password" class="form-input" 
                           placeholder="Enter new password (min 6 chars)" minlength="6" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">
                        <i class="fas fa-lock"></i> Confirm Password
                    </label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                           placeholder="Confirm new password" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i>
                    Reset Password
                </button>

                <div style="text-align: center; margin-top: var(--spacing-md);">
                    <button type="button" class="btn btn-secondary" onclick="switchTab('login')" style="width: auto; padding: var(--spacing-sm) var(--spacing-lg);">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </button>
                </div>
            </form>


            <!-- Telegram Registration Info -->
            <div style="margin-top: var(--spacing-xl); padding-top: var(--spacing-lg); border-top: 1px solid var(--border-color);">
                <div style="text-align: center;">
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: var(--spacing-md);">
                        <i class="fas fa-info-circle"></i> Don't have an account?
                    </p>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: var(--spacing-lg);">
                        Share your contact on Telegram to create an account and get your login credentials.
                    </p>
                
                <!-- Telegram Share Contact Button -->
                    <div id="telegram-login-container" style="display: flex; justify-content: center; margin-bottom: var(--spacing-md);">
                    <button onclick="openTelegramBot()" class="btn btn-secondary" style="background: #0088cc; color: white; width: auto; padding: var(--spacing-md) var(--spacing-xl);">
                        <i class="fab fa-telegram"></i>
                            Share Contact on Telegram
                    </button>
                </div>
                
                    <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem;">
                    New users get 20 birr welcome bonus!
                </p>
                </div>
            </div>

            <!-- Footer Links -->
            <div class="form-footer">
                <a href="index.php">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        // Tab Switching
        function switchTab(tabName) {
            // Remove active class from all tabs and buttons
            document.querySelectorAll('.form-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Map tab names to form IDs
            const formIdMap = {
                'login': 'loginForm',
                'forget_password': 'forgetPasswordForm',
                'otp_verify': 'otpVerifyForm',
                'reset_password': 'resetPasswordForm'
            };
            
            const formId = formIdMap[tabName] || (tabName + 'Form');
            const formElement = document.getElementById(formId);
            
            if (formElement) {
                formElement.classList.add('active');
            }
            
            // Find and activate the corresponding button
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                const btnText = btn.textContent.toLowerCase();
                const btnOnClick = btn.getAttribute('onclick') || '';
                
                // Check if button's onclick matches this tab
                if (btnOnClick.includes(`switchTab('${tabName}')`) || 
                    btnOnClick.includes(`switchTab("${tabName}")`) ||
                    (tabName === 'forget_password' && (btnText.includes('forgot') || btnText.includes('forget'))) ||
                    (tabName === 'login' && btnText.includes('login'))) {
                    btn.classList.add('active');
                }
            });

            // Update form header
            const formTitle = document.querySelector('.form-title');
            const formSubtitle = document.querySelector('.form-subtitle');
            
            if (tabName === 'login') {
                formTitle.textContent = 'Welcome Back';
                formSubtitle.textContent = 'Sign in to your account to continue playing';
            } else if (tabName === 'forget_password') {
                formTitle.textContent = 'Forgot Password';
                formSubtitle.textContent = 'Enter your phone number to receive OTP via Telegram';
            } else if (tabName === 'otp_verify') {
                formTitle.textContent = 'Verify OTP';
                formSubtitle.textContent = 'Enter the OTP sent to your Telegram inbox';
            } else if (tabName === 'reset_password') {
                formTitle.textContent = 'Reset Password';
                formSubtitle.textContent = 'Enter your new password';
            }
        }

        // Show OTP tab
        function showOTPTab() {
            const otpTabBtn = document.getElementById('otpTabBtn');
            if (otpTabBtn) {
                otpTabBtn.style.display = 'block';
            }
            switchTab('otp_verify');
        }
        
        // Show Reset Password tab
        function showResetPasswordTab() {
            const resetTabBtn = document.getElementById('resetPasswordTabBtn');
            if (resetTabBtn) {
                resetTabBtn.style.display = 'block';
            }
            switchTab('reset_password');
        }

        // Resend OTP for password reset
        function resendOTP() {
            // Get the phone number from session or form
            const phone = '<?php echo htmlspecialchars($_SESSION['forget_password_phone'] ?? '', ENT_QUOTES); ?>';
            if (phone) {
                // Create a form to resend OTP
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="forget_password"><input type="hidden" name="forget_phone" value="' + phone + '">';
                document.body.appendChild(form);
                form.submit();
            } else {
                // If no phone in session, go back to forget password form
                switchTab('forget_password');
            }
        }

        // Auto-format phone number input for login
        document.getElementById('username')?.addEventListener('input', function(e) {
            let value = e.target.value;
            // Allow + at the start
            if (value.startsWith('+')) {
                // Keep + and format the rest
                let digits = value.substring(1).replace(/\D/g, '');
                if (digits.startsWith('251')) {
                    e.target.value = '+' + digits;
                } else {
                    e.target.value = '+' + digits;
                }
            } else {
                // Format without +
                let digits = value.replace(/\D/g, '');
                if (digits.startsWith('251')) {
                    e.target.value = '+' + digits;
                } else if (digits.startsWith('09')) {
                    e.target.value = digits.substring(0, 10);
                } else if (digits.startsWith('9') && digits.length <= 9) {
                    e.target.value = '0' + digits;
                } else {
                    e.target.value = digits;
                }
            }
        });

        // Auto-format phone number input for forget password
        document.getElementById('forget_phone')?.addEventListener('input', function(e) {
            let value = e.target.value;
            // Allow + at the start
            if (value.startsWith('+')) {
                // Keep + and format the rest
                let digits = value.substring(1).replace(/\D/g, '');
                if (digits.startsWith('251')) {
                    e.target.value = '+' + digits;
                } else {
                    e.target.value = '+' + digits;
                }
            } else {
                // Format without +
                let digits = value.replace(/\D/g, '');
                if (digits.startsWith('251')) {
                    e.target.value = '+' + digits;
                } else if (digits.startsWith('09')) {
                    e.target.value = digits.substring(0, 10);
                } else if (digits.startsWith('9') && digits.length <= 9) {
                    e.target.value = '0' + digits;
                } else {
                    e.target.value = digits;
                }
            }
        });

        // Auto-focus OTP input
        document.getElementById('otp_code')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
            if (e.target.value.length === 6) {
                // Auto-submit when 6 digits entered
                const otpForm = document.getElementById('otpVerifyForm');
                if (otpForm) {
                    otpForm.submit();
                }
            }
        });

        // Form Submission Loading
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.type === 'submit') {
                    this.classList.add('loading');
                }
            });
        });

        // Input Validation for reset password
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Open Telegram Bot for Contact Sharing
        function openTelegramBot() {
            // Get referral code from URL if present
            const urlParams = new URLSearchParams(window.location.search);
            const referralCode = urlParams.get('ref') || '';

            // Create Telegram bot URL with start parameter for referral
            const botUsername = 'netsabingobot';
            let botUrl = `https://t.me/${botUsername}`;

            if (referralCode) {
                botUrl += `?start=ref_${referralCode}`;
            } else {
                botUrl += '?start=register';
            }

            // Open Telegram bot in new window/tab
            window.open(botUrl, '_blank');

            // Show instruction message
            alert('📱 Please open Telegram and share your contact with @netsabingobot to complete registration!\n\nThe bot will automatically register your account.');
        }
    </script>
  
    <!-- Telegram Widget Script -->
    <script async src="https://telegram.org/js/telegram-widget.js?22"></script>


   

 
</body>
</html>

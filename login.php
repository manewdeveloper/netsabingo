<?php
require_once 'config/database.php';
require_once 'config/otp_system.php';

// Check if user is already logged in
if (isLoggedIn()) {
    header("Location: home.php");
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Attempt to login user
        $user = authenticateUser($username, $password);
        
        if ($user) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'] ?? 'player';
            $_SESSION['logged_in'] = true;
            
            // Redirect based on user role
            redirectByRole($user['role'] ?? 'player');
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = trim($_POST['reg_username'] ?? '');
    $phone = trim($_POST['reg_phone'] ?? '');
    $password = $_POST['reg_password'] ?? '';
    $confirmPassword = $_POST['reg_confirm_password'] ?? '';
    
    if (empty($username) || empty($phone) || empty($password) || empty($confirmPassword)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!$validatedPhone = validateEthiopianPhone($phone)) {
        $error = 'Please enter a valid Ethiopian phone number (09XXXXXXXX).';
    } elseif (usernameExists($username)) {
        $error = 'Username already exists.';
    } elseif (phoneExists($validatedPhone)) {
        $error = 'Phone number already registered.';
    } else {
        // Generate and send OTP
        $otp = generateOTP();
        
        if (sendOTPSMS($validatedPhone, $otp) && storeOTP($validatedPhone, $otp)) {
            // Store registration data in session for OTP verification
            $_SESSION['pending_registration'] = [
                'username' => $username,
                'phone' => $validatedPhone,
                'password' => $password
            ];
            $_SESSION['otp_phone'] = $validatedPhone;
            
            // For development: Show OTP in message
            $success = "OTP sent to $validatedPhone. For development: OTP is $otp";
            
            // Switch to OTP verification tab
            echo '<script>switchTab("otp");</script>';
        } else {
            $error = 'Failed to send OTP. Please try again.';
        }
    }
}

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
    $otp = trim($_POST['otp_code'] ?? '');
    $phone = $_SESSION['otp_phone'] ?? '';
    
    if (empty($otp)) {
        $error = 'Please enter the OTP code.';
    } elseif (strlen($otp) !== 6) {
        $error = 'OTP must be 6 digits.';
    } else {
        $userId = verifyOTP($phone, $otp);
        
        if ($userId !== false) {
            // OTP verified, create user account
            $pendingData = $_SESSION['pending_registration'] ?? [];
            
            if (!empty($pendingData)) {
                $newUserId = createUserWithPhone(
                    $pendingData['username'],
                    $pendingData['phone'],
                    $pendingData['password']
                );
                
                if ($newUserId) {
                    // Clear session data
                    unset($_SESSION['pending_registration']);
                    unset($_SESSION['otp_phone']);
                    
                    $success = 'Account created successfully! You can now login.';
                    echo '<script>switchTab("login");</script>';
                } else {
                    $error = 'Failed to create account. Please try again.';
                }
            } else {
                $error = 'Registration session expired. Please try again.';
            }
        } else {
            $error = 'Invalid or expired OTP code.';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: rgba(30, 41, 59, 0.95);
            --text-primary: #ffffff;
            --text-secondary: #94a3b8;
            --accent-green: #10b981;
            --accent-red: #ef4444;
            --accent-gold: #f59e0b;
            --accent-blue: #3b82f6;
            --accent-purple: #8b5cf6;
            --border-color: rgba(255, 255, 255, 0.1);
            --wave-primary: #1e3a8a;
            --wave-secondary: #3b82f6;
            --wave-tertiary: #60a5fa;
            --gradient-primary: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
            --gradient-secondary: linear-gradient(135deg, #10b981 0%, #3b82f6 100%);
        }

        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Wave Background */
        .wave-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: var(--bg-primary);
            overflow: hidden;
        }

        /* NetSaBingo Letter Background */
        .netsabingo-text {
            position: absolute;
            top: 15%;
            left: 50%;
            transform: translateX(-50%);
            font-family: 'Poppins', sans-serif;
            font-size: clamp(60px, 8vw, 120px);
            font-weight: 900;
            color: rgba(221, 19, 4, 0.03);
            letter-spacing: -2px;
            text-align: center;
            pointer-events: none;
            z-index: 1;
            white-space: nowrap;
        }

        .wave {
            position: absolute;
            width: 200%;
            height: 100%;
            top: 0;
            left: 0;
        }

        .wave-1 {
            background: linear-gradient(135deg, var(--wave-primary) 0%, var(--wave-secondary) 50%, var(--wave-tertiary) 100%);
            clip-path: polygon(
                0 55%,
                10% 52%,
                20% 48%,
                30% 45%,
                40% 43%,
                50% 42%,
                60% 43%,
                70% 45%,
                80% 48%,
                90% 52%,
                100% 55%,
                100% 100%,
                0 100%
            );
            opacity: 0.8;
        }

        .wave-2 {
            background: linear-gradient(135deg, var(--wave-secondary) 0%, var(--wave-tertiary) 50%, var(--accent-blue) 100%);
            clip-path: polygon(
                0 65%,
                15% 62%,
                25% 58%,
                35% 55%,
                45% 53%,
                55% 52%,
                65% 53%,
                75% 55%,
                85% 58%,
                95% 62%,
                100% 65%,
                100% 100%,
                0 100%
            );
            opacity: 0.6;
        }

        .wave-3 {
            background: linear-gradient(135deg, var(--accent-purple) 0%, var(--accent-blue) 50%, var(--accent-green) 100%);
            clip-path: polygon(
                0 75%,
                12% 72%,
                24% 68%,
                36% 65%,
                48% 63%,
                60% 62%,
                72% 63%,
                84% 65%,
                96% 68%,
                100% 70%,
                100% 100%,
                0 100%
            );
            opacity: 0.4;
        }

        .wave-4 {
            background: linear-gradient(135deg, var(--accent-gold) 0%, var(--accent-green) 50%, var(--wave-primary) 100%);
            clip-path: polygon(
                0 85%,
                10% 82%,
                20% 78%,
                30% 75%,
                40% 73%,
                50% 72%,
                60% 73%,
                70% 75%,
                80% 78%,
                90% 82%,
                100% 85%,
                100% 100%,
                0 100%
            );
            opacity: 0.3;
        }

        /* Login Container */
        .login-container {
            position: absolute;
            top: 158px;
            left: 32px;
            width: 337px;
            height: 596px;
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        /* Login Card */
        .login-card {
            background: transparent;
            backdrop-filter: none;
            border: none;
            border-radius: 0;
            padding: 0;
            width: 100%;
            max-width: 100%;
            box-shadow: none;
            position: relative;
            overflow: visible;
        }

        .login-card::before {
            display: none;
        }

        /* Logo Section */
        .logo-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo {
            width: 100px;
            height: 100px;
            background: var(--gradient-primary);
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 48px;
            color: white;
            font-weight: 800;
            box-shadow: 0 10px 30px rgba(59, 130, 246, 0.3);
            position: relative;
        }

        .logo::after {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: var(--gradient-secondary);
            border-radius: 24px;
            z-index: -1;
            opacity: 0.7;
        }

        .logo h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 42px;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .logo p {
            color: var(--text-secondary);
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .logo .tagline {
            color: var(--accent-gold);
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Tab Navigation */
        .tab-nav {
            display: flex;
            background: var(--bg-secondary);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 32px;
        }

        .tab-btn {
            flex: 1;
            padding: 14px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
        }

        .tab-btn.active {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .tab-btn:hover:not(.active) {
            color: var(--text-primary);
            background: rgba(255, 255, 255, 0.05);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 16px 18px;
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            border-radius: 14px;
            color: var(--text-primary);
            font-size: 16px;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .form-input::placeholder {
            color: var(--text-secondary);
            opacity: 0.6;
        }

        /* Button Styles */
        .btn {
            width: 100%;
            padding: 18px;
            border: none;
            border-radius: 14px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--bg-primary);
            border-color: var(--accent-blue);
        }

        /* Alert Styles */
        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--accent-red);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: var(--accent-green);
        }

        /* Divider */
        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--border-color);
        }

        .divider span {
            background: var(--bg-card);
            padding: 0 16px;
            color: var(--text-secondary);
            font-size: 14px;
            position: relative;
        }

        /* Footer Links */
        .footer-links {
            text-align: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
        }

        .footer-links a:hover {
            color: var(--accent-blue);
        }

        /* Form Tabs */
        .form-tab {
            display: none;
        }

        .form-tab.active {
            display: block;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .netsabingo-text {
                font-size: clamp(50px, 6vw, 100px);
                top: 12%;
            }
            
            .wave-1, .wave-2, .wave-3, .wave-4 {
                width: 250%;
            }
            
            .login-container {
                position: absolute;
                top: 158px;
                left: 32px;
                width: 337px;
                height: 596px;
            }
        }

        @media (max-width: 768px) {
            .netsabingo-text {
                font-size: clamp(40px, 5vw, 80px);
                top: 10%;
                letter-spacing: -1px;
            }
            
            .wave-1, .wave-2, .wave-3, .wave-4 {
                width: 300%;
            }
            
            .login-container {
                position: absolute;
                top: 158px;
                left: 32px;
                width: 337px;
                height: 596px;
            }
            
            .wave-1 {
                clip-path: polygon(
                    0 50%,
                    8% 47%,
                    16% 44%,
                    24% 42%,
                    32% 40%,
                    40% 39%,
                    48% 40%,
                    56% 42%,
                    64% 44%,
                    72% 47%,
                    80% 50%,
                    100% 55%,
                    100% 100%,
                    0 100%
                );
            }
            
            .wave-2 {
                clip-path: polygon(
                    0 60%,
                    10% 57%,
                    20% 54%,
                    30% 52%,
                    40% 50%,
                    50% 49%,
                    60% 50%,
                    70% 52%,
                    80% 54%,
                    90% 57%,
                    100% 60%,
                    100% 100%,
                    0 100%
                );
            }
            
            .wave-3 {
                clip-path: polygon(
                    0 70%,
                    12% 67%,
                    24% 64%,
                    36% 62%,
                    48% 60%,
                    60% 59%,
                    72% 60%,
                    84% 62%,
                    96% 64%,
                    100% 67%,
                    100% 100%,
                    0 100%
                );
            }
            
            .wave-4 {
                clip-path: polygon(
                    0 80%,
                    15% 77%,
                    30% 74%,
                    45% 72%,
                    60% 70%,
                    75% 69%,
                    90% 70%,
                    100% 72%,
                    100% 100%,
                    0 100%
                );
            }
        }

        @media (max-width: 480px) {
            .netsabingo-text {
                font-size: clamp(30px, 4vw, 60px);
                top: 8%;
                letter-spacing: 0;
            }
            
            .wave-1, .wave-2, .wave-3, .wave-4 {
                width: 400%;
            }
            
            .login-container {
                position: absolute;
                top: 158px;
                left: 32px;
                width: 337px;
                height: 596px;
            }
            
            .login-card {
                padding: 0;
                margin: 0;
            }

            .logo h1 {
                font-size: 32px;
            }

            .logo {
                width: 70px;
                height: 70px;
                font-size: 35px;
            }
        }

        @media (max-width: 360px) {
            .netsabingo-text {
                font-size: clamp(25px, 3.5vw, 50px);
                top: 6%;
            }
            
            .login-container {
                position: absolute;
                top: 158px;
                left: 32px;
                width: 337px;
                height: 596px;
            }
            
            .login-card {
                padding: 0;
                margin: 0;
            }
        }

        /* Loading Spinner */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            margin: 0 auto;
        }

        .btn.loading .spinner {
            display: block;
        }

        .btn.loading .btn-text {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Wave Background -->
    <div class="wave-background">
        <!-- NetSaBingo Letter Background -->
        <div class="netsabingo-text">NetSaBingo</div>
        
        <!-- Wave Layers -->
        <div class="wave wave-1"></div>
        <div class="wave wave-2"></div>
        <div class="wave wave-3"></div>
        <div class="wave wave-4"></div>
    </div>

    <div class="login-container">
        <div class="login-card">
            <!-- Logo Section -->
            <div class="logo-section">
                <div class="logo">
                    <i class="fas fa-dice"></i>
                </div>
                <h1>NetSa Bingo</h1>
                <p>Your Ultimate Gaming Experience</p>
                <div class="tagline">Play • Win • Enjoy</div>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-nav">
                <button class="tab-btn active" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
                <button class="tab-btn" onclick="switchTab('register')">
                    <i class="fas fa-user-plus"></i> Register
                </button>
                <button class="tab-btn" onclick="switchTab('otp')" id="otpTabBtn" style="display: none;">
                    <i class="fas fa-mobile-alt"></i> Verify OTP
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
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text" id="username" name="username" class="form-input" 
                           placeholder="Enter your username" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" id="password" name="password" class="form-input" 
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <span class="btn-text">
                        <i class="fas fa-sign-in-alt"></i> Login to Your Account
                    </span>
                    <div class="spinner"></div>
                </button>
            </form>

            <!-- Register Form -->
            <form id="registerForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label class="form-label" for="reg_username">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text" id="reg_username" name="reg_username" class="form-input" 
                           placeholder="Choose a username" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_phone">
                        <i class="fas fa-mobile-alt"></i> Phone Number
                    </label>
                    <input type="tel" id="reg_phone" name="reg_phone" class="form-input" 
                           placeholder="09XXXXXXXX (Ethiopian number)" pattern="09[0-9]{8,9}" required>
                    <small style="color: var(--text-secondary); font-size: 12px; margin-top: 4px; display: block;">
                        Enter your Ethiopian phone number (e.g., 0912345678)
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" id="reg_password" name="reg_password" class="form-input" 
                           placeholder="Create a password (min 6 chars)" minlength="6" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_confirm_password">
                        <i class="fas fa-lock"></i> Confirm Password
                    </label>
                    <input type="password" id="reg_confirm_password" name="reg_confirm_password" class="form-input" 
                           placeholder="Confirm your password" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <span class="btn-text">
                        <i class="fas fa-mobile-alt"></i> Send OTP & Register
                    </span>
                    <div class="spinner"></div>
                </button>
            </form>

            <!-- OTP Verification Form -->
            <form id="otpForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="verify_otp">
                
                <div style="text-align: center; margin-bottom: 24px;">
                    <i class="fas fa-mobile-alt" style="font-size: 48px; color: var(--accent-blue); margin-bottom: 12px;"></i>
                    <h3 style="color: var(--text-primary); margin-bottom: 8px;">Verify Your Phone</h3>
                    <p style="color: var(--text-secondary); font-size: 14px;">
                        Enter the 6-digit OTP sent to your phone
                    </p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="otp_code">
                        <i class="fas fa-key"></i> OTP Code
                    </label>
                    <input type="text" id="otp_code" name="otp_code" class="form-input" 
                           placeholder="Enter 6-digit OTP" pattern="[0-9]{6}" maxlength="6" required
                           style="text-align: center; font-size: 24px; letter-spacing: 8px; font-weight: bold;">
                    <small style="color: var(--text-secondary); font-size: 12px; margin-top: 4px; display: block;">
                        OTP expires in 5 minutes
                    </small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                    <button type="submit" class="btn btn-primary">
                        <span class="btn-text">
                            <i class="fas fa-check"></i> Verify
                        </span>
                        <div class="spinner"></div>
                    </button>
                    
                    <button type="button" class="btn btn-secondary" onclick="resendOTP()">
                        <span class="btn-text">
                            <i class="fas fa-redo"></i> Resend
                        </span>
                    </button>
                </div>

                <div style="text-align: center;">
                    <button type="button" class="btn btn-secondary" onclick="switchTab('register')" style="width: auto; padding: 12px 24px;">
                        <i class="fas fa-arrow-left"></i> Back to Register
                    </button>
                </div>
            </form>

            <!-- Footer Links -->
            <div class="footer-links">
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

            // Add active class to selected tab and button
            document.getElementById(tabName + 'Form').classList.add('active');
            
            // Find and activate the corresponding button
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                if (btn.textContent.toLowerCase().includes(tabName)) {
                    btn.classList.add('active');
                }
            });
        }

        // Show OTP tab
        function showOTPTab() {
            document.getElementById('otpTabBtn').style.display = 'block';
            switchTab('otp');
        }

        // Resend OTP
        function resendOTP() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="resend_otp">';
            document.body.appendChild(form);
            form.submit();
        }

        // Auto-format phone number input
        document.getElementById('reg_phone')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value.length > 0 && !value.startsWith('0')) {
                value = '0' + value;
            }
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            e.target.value = value;
        });

        // Auto-focus OTP input
        document.getElementById('otp_code')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
            if (e.target.value.length === 6) {
                // Auto-submit when 6 digits entered
                document.getElementById('otpForm').submit();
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

        // Input Validation
        document.getElementById('reg_confirm_password').addEventListener('input', function() {
            const password = document.getElementById('reg_password').value;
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
    </script>
</body>
</html>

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
                <button class="tab-btn" onclick="switchTab('register')">
                    <i class="fas fa-user-plus"></i> Register
                </button>
                <button class="tab-btn" onclick="switchTab('otp')" id="otpTabBtn" style="display: none;">
                    <i class="fas fa-mobile-alt"></i> Verify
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
                    <i class="fas fa-sign-in-alt"></i>
                    Login to Your Account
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
                           placeholder="09XXXXXXXX" pattern="09[0-9]{8,9}" required>
                    <p class="help-text">Enter your Ethiopian phone number (e.g., 0912345678)</p>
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
                    <i class="fas fa-mobile-alt"></i>
                    Send OTP & Register
                </button>
            </form>

            <!-- OTP Verification Form -->
            <form id="otpForm" class="form-tab" method="POST">
                <input type="hidden" name="action" value="verify_otp">
                
                <div class="otp-header">
                    <div class="otp-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 style="color: var(--text-primary); margin-bottom: var(--spacing-sm);">Verify Your Phone</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">
                        Enter the 6-digit OTP sent to your phone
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
                        Verify
                    </button>
                    
                    <button type="button" class="btn btn-secondary" onclick="resendOTP()">
                        <i class="fas fa-redo"></i>
                        Resend
                    </button>
                </div>

                <div style="text-align: center;">
                    <button type="button" class="btn btn-secondary" onclick="switchTab('register')" style="width: auto; padding: var(--spacing-sm) var(--spacing-lg);">
                        <i class="fas fa-arrow-left"></i> Back to Register
                    </button>
                </div>
            </form>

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

            // Add active class to selected tab and button
            document.getElementById(tabName + 'Form').classList.add('active');
            
            // Find and activate the corresponding button
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                if (btn.textContent.toLowerCase().includes(tabName)) {
                    btn.classList.add('active');
                }
            });

            // Update form header
            const formTitle = document.querySelector('.form-title');
            const formSubtitle = document.querySelector('.form-subtitle');
            
            if (tabName === 'login') {
                formTitle.textContent = 'Welcome Back';
                formSubtitle.textContent = 'Sign in to your account to continue playing';
            } else if (tabName === 'register') {
                formTitle.textContent = 'Create Account';
                formSubtitle.textContent = 'Join NetSa Bingo and start winning today';
            } else if (tabName === 'otp') {
                formTitle.textContent = 'Verify Phone';
                formSubtitle.textContent = 'Complete your registration with OTP verification';
            }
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
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0 && !value.startsWith('09')) {
                value = '09' + value.substring(2);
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

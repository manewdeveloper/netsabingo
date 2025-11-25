<?php
/**
 * Real-Time OTP Verification Page
 * Standalone page for phone verification with real-time notifications
 */

require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/otp_system.php';

session_start();

$error = '';
$success = '';
$phoneVerified = false;

// Check if phone is already verified
if (isset($_SESSION['phone_verified']) && $_SESSION['phone_verified']) {
    $phoneVerified = true;
}

// Handle OTP sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_otp') {
    $phone = trim($_POST['phone_number'] ?? '');
    
    if (empty($phone)) {
        $error = 'Please enter your phone number.';
    } elseif (!$validatedPhone = validateEthiopianPhone($phone)) {
        $error = 'Please enter a valid Ethiopian phone number (09XXXXXXXX).';
    } elseif (!canSendOTP($validatedPhone)) {
        $error = 'Please wait 1 minute before requesting another OTP.';
    } else {
        $otp = generateOTP();
        
        if (sendOTPSMS($validatedPhone, $otp) && storeOTP($validatedPhone, $otp)) {
            $_SESSION['otp_phone'] = $validatedPhone;
            $_SESSION['otp_sent_time'] = time();
            
            // For development: Show OTP
            $success = "OTP sent to $validatedPhone. For development: OTP is $otp";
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
            $_SESSION['phone_verified'] = true;
            $_SESSION['verified_phone'] = $phone;
            $_SESSION['verification_time'] = time();
            
            $success = 'Phone number verified successfully!';
            $phoneVerified = true;
        } else {
            $error = 'Invalid or expired OTP code.';
        }
    }
}

// Handle verification reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_verification') {
    unset($_SESSION['phone_verified']);
    unset($_SESSION['verified_phone']);
    unset($_SESSION['verification_time']);
    unset($_SESSION['otp_phone']);
    unset($_SESSION['otp_sent_time']);
    $phoneVerified = false;
    $success = 'Verification reset. You can verify again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phone OTP Verification - NetSa Bingo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: rgba(30, 41, 59, 0.95);
            --text-primary: #ffffff;
            --text-secondary: #94a3b8;
            --accent-green: #10b981;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-purple: #8b5cf6;
            --border-color: rgba(255, 255, 255, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .bg-animation::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.3) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }

        /* Main Container */
        .verification-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 48px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .verification-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple), var(--accent-green));
            animation: shimmer 2s linear infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .icon-large {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 36px;
            color: white;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header p {
            color: var(--text-secondary);
            font-size: 16px;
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
            padding: 16px 20px;
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .otp-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 8px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
        }

        /* Button Styles */
        .btn {
            width: 100%;
            padding: 16px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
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

        .btn-success {
            background: linear-gradient(135deg, var(--accent-green), #059669);
            color: white;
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
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--accent-red);
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--accent-green);
        }

        /* Success State */
        .success-state {
            text-align: center;
            padding: 40px 0;
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--accent-green), #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 48px;
            color: white;
            animation: successPulse 2s ease-in-out infinite;
        }

        @keyframes successPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .verification-info {
            background: var(--bg-secondary);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .info-value {
            color: var(--text-primary);
            font-weight: 600;
        }

        /* Timer */
        .timer {
            text-align: center;
            margin: 16px 0;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .timer-expired {
            color: var(--accent-red);
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .verification-container {
                margin: 20px;
                padding: 32px 24px;
            }

            .header h1 {
                font-size: 24px;
            }

            .otp-input {
                font-size: 20px;
                letter-spacing: 6px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-animation"></div>
    
    <div class="verification-container">
        <div class="header">
            <div class="icon-large">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <h1>Phone Verification</h1>
            <p>Verify your phone number with OTP</p>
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

        <?php if ($phoneVerified): ?>
            <!-- Success State -->
            <div class="success-state">
                <div class="success-icon">
                    <i class="fas fa-check"></i>
                </div>
                <h2 style="margin-bottom: 16px;">Phone Verified!</h2>
                <p style="color: var(--text-secondary); margin-bottom: 24px;">
                    Your phone number has been successfully verified.
                </p>
                
                <div class="verification-info">
                    <div class="info-item">
                        <span class="info-label">Phone Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($_SESSION['verified_phone'] ?? ''); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Verified At</span>
                        <span class="info-value"><?php echo date('Y-m-d H:i:s', $_SESSION['verification_time'] ?? time()); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="info-value" style="color: var(--accent-green);">✅ Verified</span>
                    </div>
                </div>

                <form method="POST" style="margin-top: 24px;">
                    <input type="hidden" name="action" value="reset_verification">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Verify Another Number
                    </button>
                </form>
            </div>
        <?php else: ?>
            <!-- OTP Verification Form -->
            <?php if (isset($_SESSION['otp_phone']) && $_SESSION['otp_phone']): ?>
                <!-- OTP Input Form -->
                <form method="POST">
                    <input type="hidden" name="action" value="verify_otp">
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-key"></i> Enter OTP Code
                        </label>
                        <input type="text" name="otp_code" class="form-input otp-input" 
                               placeholder="000000" pattern="[0-9]{6}" maxlength="6" required
                               autofocus>
                    </div>

                    <div class="timer" id="otpTimer">
                        <i class="fas fa-clock"></i> 
                        OTP expires in <span id="timeRemaining">5:00</span>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Verify OTP
                    </button>

                    <div style="text-align: center; margin-top: 16px;">
                        <button type="button" class="btn btn-secondary" onclick="resendOTP()" style="width: auto; padding: 12px 24px;">
                            <i class="fas fa-redo"></i> Resend OTP
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <!-- Phone Number Form -->
                <form method="POST">
                    <input type="hidden" name="action" value="send_otp">
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-mobile-alt"></i> Phone Number
                        </label>
                        <input type="tel" name="phone_number" class="form-input" 
                               placeholder="09XXXXXXXX (Ethiopian number)" 
                               pattern="09[0-9]{8,9}" required>
                        <small style="color: var(--text-secondary); font-size: 12px; margin-top: 4px; display: block;">
                            Enter your Ethiopian phone number (e.g., 0912345678)
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Send OTP
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        // Auto-format phone number
        document.querySelector('input[name="phone_number"]')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value.length > 0 && !value.startsWith('0')) {
                value = '0' + value;
            }
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            e.target.value = value;
        });

        // Auto-format OTP input
        document.querySelector('input[name="otp_code"]')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
            if (e.target.value.length === 6) {
                // Auto-submit when 6 digits entered
                e.target.form.submit();
            }
        });

        // OTP Timer
        function startOTPTimer() {
            const sentTime = <?php echo $_SESSION['otp_sent_time'] ?? '0'; ?>;
            const timeLimit = 300; // 5 minutes in seconds
            
            if (sentTime === 0) return;
            
            const timer = setInterval(() => {
                const elapsed = Math.floor(Date.now() / 1000) - sentTime;
                const remaining = Math.max(0, timeLimit - elapsed);
                
                if (remaining === 0) {
                    document.getElementById('otpTimer').classList.add('timer-expired');
                    document.getElementById('timeRemaining').textContent = 'Expired';
                    clearInterval(timer);
                } else {
                    const minutes = Math.floor(remaining / 60);
                    const seconds = remaining % 60;
                    document.getElementById('timeRemaining').textContent = 
                        `${minutes}:${seconds.toString().padStart(2, '0')}`;
                }
            }, 1000);
        }

        // Resend OTP
        function resendOTP() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="send_otp"><input type="hidden" name="phone_number" value="<?php echo htmlspecialchars($_SESSION['otp_phone'] ?? ''); ?>">';
            document.body.appendChild(form);
            form.submit();
        }

        // Start timer on page load
        startOTPTimer();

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

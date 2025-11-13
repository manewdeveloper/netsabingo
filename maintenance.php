<?php
// User-facing Maintenance Page
// This page is displayed when the website is in maintenance mode

require_once __DIR__ . '/config/database.php';

// Get maintenance settings
function getMaintenanceSettings() {
    $conn = getConnection();
    $settings = [];
    
    try {
        // Get maintenance mode
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $settings['maintenance_mode'] = $row['setting_value'] ?? 'false';
        
        // Get maintenance message
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_message'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $settings['maintenance_message'] = $row['setting_value'] ?? 'The website is currently under maintenance. Please check back later.';
        
        // Get maintenance end time
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_end_time'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $settings['end_time'] = $row['setting_value'] ?? null;
        
    } catch (Exception $e) {
        $settings['maintenance_mode'] = 'true';
        $settings['maintenance_message'] = 'The website is currently under maintenance. Please check back later.';
        $settings['end_time'] = null;
    }
    
    return $settings;
}

// Get maintenance settings
$maintenance = getMaintenanceSettings();

// Check if maintenance is actually active
if ($maintenance['maintenance_mode'] !== 'true') {
    // If maintenance is not active, redirect to home
    header('Location: login.php');
    exit();
}

// Check for admin bypass
function isUserAdmin() {
    return isLoggedIn() && (hasRole('admin') || hasRole('superadmin'));
}

// Check if user wants to bypass maintenance
if (isUserAdmin() && isset($_GET['bypass']) && $_GET['bypass'] === 'true') {
    $_SESSION['maintenance_bypass'] = true;
    header('Location: index.php?bypass_maintenance=true');
    exit();
}

// Check if admin has active bypass
if (isUserAdmin() && isset($_SESSION['maintenance_bypass']) && $_SESSION['maintenance_bypass'] === true) {
    header('Location: index.php?bypass_maintenance=true');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Mode - NetSa Bingo</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow-x: hidden;
        }

        /* Animated background */
        .bg-animation {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .bg-animation::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,133.3C960,128,1056,96,1152,90.7C1248,85,1344,107,1392,117.3L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }

        /* Floating particles */
        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .particle:nth-child(1) { width: 80px; height: 80px; left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { width: 60px; height: 60px; left: 20%; animation-delay: 2s; }
        .particle:nth-child(3) { width: 40px; height: 40px; left: 35%; animation-delay: 4s; }
        .particle:nth-child(4) { width: 100px; height: 100px; left: 50%; animation-delay: 0s; }
        .particle:nth-child(5) { width: 50px; height: 50px; left: 65%; animation-delay: 3s; }
        .particle:nth-child(6) { width: 70px; height: 70px; left: 80%; animation-delay: 1s; }
        .particle:nth-child(7) { width: 30px; height: 30px; left: 90%; animation-delay: 5s; }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-100px) rotate(180deg); }
        }

        /* Main container */
        .maintenance-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 600px;
            width: 90%;
            text-align: center;
            animation: slideInUp 0.8s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Icon animation */
        .maintenance-icon {
            font-size: 5rem;
            margin-bottom: 2rem;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Title */
        .maintenance-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(45deg, #ffffff, #f0f0f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Message */
        .maintenance-message {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            line-height: 1.6;
            opacity: 0.9;
        }

        /* Progress bar */
        .progress-container {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 4px;
            margin-bottom: 2rem;
        }

        .progress-bar {
            background: linear-gradient(90deg, #22c55e, #10b981);
            height: 8px;
            border-radius: 50px;
            animation: progress 3s ease-in-out infinite;
        }

        @keyframes progress {
            0% { width: 0%; }
            50% { width: 70%; }
            100% { width: 100%; }
        }

        /* Countdown */
        .countdown {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .countdown-title {
            font-size: 1rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }

        .countdown-timer {
            font-size: 2rem;
            font-weight: 700;
            font-family: 'Courier New', monospace;
        }

        /* Contact info */
        .contact-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .contact-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .contact-item:last-child {
            margin-bottom: 0;
        }

        /* Admin bypass */
        .admin-bypass {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 1rem;
            margin-top: 2rem;
            font-size: 0.9rem;
        }

        .admin-bypass a {
            color: #fca5a5;
            text-decoration: none;
            font-weight: 500;
        }

        .admin-bypass a:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        /* Social links */
        .social-links {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
        }

        .social-link {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: white;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .maintenance-container {
                padding: 2rem;
                margin: 1rem;
            }
            
            .maintenance-title {
                font-size: 2rem;
            }
            
            .maintenance-message {
                font-size: 1rem;
            }
            
            .countdown-timer {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Animated background -->
    <div class="bg-animation">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <!-- Main container -->
    <div class="maintenance-container">
        <!-- Maintenance icon -->
        <div class="maintenance-icon">
            <i class="fas fa-tools"></i>
        </div>

        <!-- Title -->
        <h1 class="maintenance-title">
            Under Maintenance
        </h1>

        <!-- Message -->
        <div class="maintenance-message">
            <?php echo htmlspecialchars($maintenance['maintenance_message']); ?>
        </div>

        <!-- Progress bar -->
        <div class="progress-container">
            <div class="progress-bar"></div>
        </div>

        <!-- Countdown timer -->
        <?php if ($maintenance['end_time']): ?>
            <div class="countdown">
                <div class="countdown-title">
                    <i class="fas fa-clock me-2"></i>
                    Expected to be back in:
                </div>
                <div class="countdown-timer" id="countdown">
                    Calculating...
                </div>
            </div>
        <?php endif; ?>

        <!-- Contact information -->
        <div class="contact-info">
            <div class="contact-item">
                <i class="fas fa-envelope"></i>
                <span>support@netsabingo.com</span>
            </div>
            <div class="contact-item">
                <i class="fas fa-phone"></i>
                <span>+251 9XX XXX XXX</span>
            </div>
            <div class="contact-item">
                <i class="fas fa-globe"></i>
                <span>www.netsabingo.com</span>
            </div>
        </div>

        <!-- Social links -->
        <div class="social-links">
            <a href="#" class="social-link" title="Facebook">
                <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" class="social-link" title="Twitter">
                <i class="fab fa-twitter"></i>
            </a>
            <a href="#" class="social-link" title="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
            <a href="#" class="social-link" title="Telegram">
                <i class="fab fa-telegram"></i>
            </a>
        </div>

        <!-- Admin bypass -->
        <?php if (isLoggedIn() && (hasRole('admin') || hasRole('superadmin'))): ?>
            <div class="admin-bypass">
                <i class="fas fa-user-shield me-2"></i>
                Admin Access: <a href="?bypass=true">Bypass Maintenance</a>
            </div>
        <?php endif; ?>

        <!-- Auto refresh info -->
        <div class="mt-3" style="opacity: 0.7; font-size: 0.9rem;">
            <i class="fas fa-sync-alt me-2"></i>
            This page will automatically refresh every 5 minutes
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Countdown timer
        <?php if ($maintenance['end_time']): ?>
        const endTime = new Date('<?php echo htmlspecialchars($maintenance['end_time']); ?>').getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = endTime - now;
            
            if (distance < 0) {
                document.getElementById('countdown').innerHTML = 'Loading soon...';
                // Refresh page every 30 seconds if end time has passed
                setTimeout(() => {
                    window.location.reload();
                }, 30000);
                return;
            }
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            let countdownText = '';
            if (days > 0) countdownText += days + 'd ';
            if (hours > 0) countdownText += hours + 'h ';
            if (minutes > 0) countdownText += minutes + 'm ';
            countdownText += seconds + 's';
            
            document.getElementById('countdown').innerHTML = countdownText;
        }
        
        // Update countdown every second
        updateCountdown();
        setInterval(updateCountdown, 1000);
        <?php endif; ?>

        // Auto refresh page every 5 minutes
        setTimeout(() => {
            window.location.reload();
        }, 300000);

        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add ripple effect to social links
            const socialLinks = document.querySelectorAll('.social-link');
            socialLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Create ripple effect
                    const ripple = document.createElement('span');
                    ripple.style.position = 'absolute';
                    ripple.style.width = '100%';
                    ripple.style.height = '100%';
                    ripple.style.background = 'rgba(255, 255, 255, 0.3)';
                    ripple.style.borderRadius = '50%';
                    ripple.style.transform = 'scale(0)';
                    ripple.style.animation = 'ripple 0.6s ease-out';
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // Add ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/../config/database.php';

// Check if SuperAdmin is already logged in
if (isset($_SESSION['superadmin_session']) && $_SESSION['superadmin_session'] === true) {
    header('Location: dashboard.php');
    exit;
}

// Enable debug mode if URL parameter is set
$debugMode = isset($_GET['debug']) && $_GET['debug'] === '1';

// Handle login form submission
if ($_POST && isset($_POST['login'])) {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
        if ($debugMode) {
            $_SESSION['superadmin_debug']['validation_error'] = 'Empty username or password';
            $_SESSION['superadmin_debug']['provided_username'] = $username;
            $_SESSION['superadmin_debug']['password_provided'] = !empty($password);
        }
    } else {
        // Authenticate SuperAdmin
        $user = authenticateSuperAdmin($username, $password);
        
        if ($user) {
            // Set session variables
            $_SESSION['superadmin_session'] = true;
            $_SESSION['superadmin_user_id'] = $user['id'];
            $_SESSION['superadmin_username'] = $user['username'];
            $_SESSION['superadmin_role'] = $user['role'];
            
            // Log successful login
            logActivity($user['id'], 'admin', 'info', 'SuperAdmin login successful via dedicated page');
            
            // Clear debug on successful login
            unset($_SESSION['superadmin_debug']);
            
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials or insufficient permissions';
            if ($debugMode) {
                $error .= ' (Check debug info below for hints)';
            }
            logActivity(null, 'security', 'warning', "Failed SuperAdmin login attempt for username: $username");
        }
    }
}

// Add environment debug information if debug mode is enabled
if ($debugMode) {
    $_SESSION['superadmin_debug']['environment'] = [
        'php_version' => PHP_VERSION,
        'server_time' => date('Y-m-d H:i:s'),
        'session_status' => session_status(),
        'session_id' => session_id(),
        'post_data' => $_POST,
        'debug_mode' => 'enabled'
    ];
    
    // Test database connection
    try {
        $conn = getConnection();
        $_SESSION['superadmin_debug']['environment']['database_connection'] = 'Successful';
        
        // Count users in database
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $result = $stmt->get_result();
        $_SESSION['superadmin_debug']['environment']['total_users'] = $result->fetch_assoc()['total'];
        
        // Count superadmin users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'superadmin'");
        $stmt->execute();
        $result = $stmt->get_result();
        $_SESSION['superadmin_debug']['environment']['superadmin_users'] = $result->fetch_assoc()['total'];
        
        // List all superadmin usernames (without passwords)
        $stmt = $conn->prepare("SELECT id, username, email, status FROM users WHERE role = 'superadmin'");
        $stmt->execute();
        $result = $stmt->get_result();
        $_SESSION['superadmin_debug']['environment']['superadmin_list'] = $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        $_SESSION['superadmin_debug']['environment']['database_connection'] = 'Failed: ' . $e->getMessage();
    }
}

function authenticateSuperAdmin(string $username, string $password): ?array {
    $debug = [];
    $conn = getConnection();
    
    try {
        $debug['connection'] = 'Database connection successful';
        
        // Find user by username with superadmin role
        $stmt = $conn->prepare("
            SELECT id, username, email, password_hash, role, status 
            FROM users 
            WHERE username = ? AND role = 'superadmin' AND status = 'active'
            LIMIT 1
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $debug['query_executed'] = 'User query executed successfully';
        $debug['username_searched'] = $username;
        
        if ($result->num_rows === 0) {
            $debug['user_found'] = 'No user found with superadmin role and active status';
            
            // Check if user exists at all
            $stmt2 = $conn->prepare("SELECT id, username, role, status FROM users WHERE username = ?");
            $stmt2->bind_param("s", $username);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            if ($result2->num_rows > 0) {
                $user = $result2->fetch_assoc();
                $debug['user_exists'] = 'User found but role/status mismatch';
                $debug['actual_role'] = $user['role'];
                $debug['actual_status'] = $user['status'];
                $debug['suggestion'] = 'Check if user has superadmin role and active status';
            } else {
                $debug['user_exists'] = 'User does not exist in database';
                $debug['suggestion'] = 'Try username: cherean (this is the correct SuperAdmin username)';
            }
            
            $_SESSION['superadmin_debug'] = $debug;
            return null;
        }
        
        $user = $result->fetch_assoc();
        $debug['user_found'] = 'User found successfully';
        $debug['user_id'] = $user['id'];
        $debug['user_role'] = $user['role'];
        $debug['user_status'] = $user['status'];
        $debug['password_hash_prefix'] = substr($user['password_hash'], 0, 20) . '...';
        
        // Test password verification
        $debug['password_test'] = 'Testing password verification';
        
        if (password_verify($password, $user['password_hash'])) {
            $debug['password_result'] = 'Password verification successful';
            unset($user['password_hash']);
            $_SESSION['superadmin_debug'] = $debug;
            return $user;
        } else {
            $debug['password_result'] = 'Password verification failed';
            
            // Test with common passwords for debugging
            $commonPasswords = ['password', 'admin', '123456', 'superadmin', 'cherean'];
            $debug['common_passwords_test'] = [];
            foreach ($commonPasswords as $testPass) {
                if (password_verify($testPass, $user['password_hash'])) {
                    $debug['common_passwords_test'][] = "✅ '$testPass' matches";
                    $debug['actual_password_hint'] = "Try password: '$testPass'";
                    break;
                } else {
                    $debug['common_passwords_test'][] = "❌ '$testPass' - no match";
                }
            }
            
            // Show password hash info
            $hashInfo = password_get_info($user['password_hash']);
            $debug['hash_info'] = $hashInfo;
            
            $_SESSION['superadmin_debug'] = $debug;
            return null;
        }
        
    } catch (Exception $e) {
        $debug['exception'] = 'Database error: ' . $e->getMessage();
        $debug['trace'] = $e->getTraceAsString();
        $_SESSION['superadmin_debug'] = $debug;
        error_log("Authenticate superadmin error: " . $e->getMessage());
        return null;
    }
}

function logActivity(?int $userId, string $scope, string $level, string $message): void {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO activity_log (actor_user_id, scope, level, message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("isss", $userId, $scope, $level, $message);
        $stmt->execute();
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin Login - NetSA Bingo</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #dc2626;
            --secondary-color: #991b1b;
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
            position: relative;
            overflow: hidden;
        }

        /* Background Animation */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,112C1248,107,1344,117,1392,122.7L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .login-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            opacity: 0.9;
            margin: 0;
            font-size: 0.9rem;
        }

        .shield-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #fbbf24;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .login-body {
            padding: 3rem 2rem 2rem;
        }

        .form-floating {
            margin-bottom: 1.5rem;
        }

        .form-control {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            height: auto;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(220, 38, 38, 0.25);
        }

        .form-floating label {
            padding: 1rem;
            color: #6b7280;
        }

        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            color: var(--primary-color);
        }

        .input-group-text {
            background: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
            border-radius: 0 10px 10px 0;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 1rem;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.3);
            color: white;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }

        .security-notice {
            background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1.5rem;
            border-left: 4px solid #f59e0b;
        }

        .security-notice h6 {
            color: #92400e;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .security-notice p {
            color: #78350f;
            margin: 0;
            font-size: 0.9rem;
        }

        .back-link {
            text-align: center;
            margin-top: 2rem;
        }

        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        .password-toggle {
            cursor: pointer;
            color: #6b7280;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        @media (max-width: 576px) {
            .login-container {
                margin: 1rem;
            }
            
            .login-body {
                padding: 2.5rem 1.5rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-user-shield shield-icon"></i>
            <h2>SuperAdmin Access</h2>
            <p>NetSA Bingo System Control</p>
            <?php if ($debugMode): ?>
                <div class="badge bg-warning text-dark mt-2">
                    <i class="fas fa-bug me-1"></i>Debug Mode Active
                </div>
            <?php endif; ?>
        </div>
        
        <div class="login-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['superadmin_debug'])): ?>
                <div class="alert alert-warning" role="alert">
                    <h6><i class="fas fa-bug me-2"></i>Debug Information:</h6>
                    <pre style="font-size: 0.8rem; max-height: 300px; overflow-y: auto;"><?php 
                        echo htmlspecialchars(print_r($_SESSION['superadmin_debug'], true)); 
                    ?></pre>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="clearDebug()">
                        <i class="fas fa-trash me-1"></i>Clear Debug
                    </button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="login" value="1">
                
                <div class="form-floating">
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                    <label for="username">
                        <i class="fas fa-user me-2"></i>Username
                    </label>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                    <label for="password">
                        <i class="fas fa-lock me-2"></i>Password
                    </label>
                </div>
                
                <button type="submit" class="btn btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>
                    Access SuperAdmin Panel
                </button>
            </form>
            
            <div class="security-notice">
                <h6><i class="fas fa-exclamation-triangle me-2"></i>Security Notice</h6>
                <p>This area provides full system administrative access. Unauthorized access attempts are logged and monitored.</p>
            </div>
            
            <div class="back-link">
                <a href="../admin/dashboard.php">
                    <i class="fas fa-arrow-left me-1"></i>
                    Back to Admin Panel
                </a>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Password visibility toggle
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const passwordLabel = passwordInput.nextElementSibling;
            
            // Add toggle button to password field
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'btn btn-outline-secondary position-absolute';
            toggleBtn.style.cssText = 'right: 10px; top: 50%; transform: translateY(-50%); z-index: 10; border-radius: 5px; padding: 0.25rem 0.5rem;';
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            
            passwordInput.parentElement.style.position = 'relative';
            passwordInput.parentElement.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
            
            // Auto-focus username field
            document.getElementById('username').focus();
            
            // Add loading state to form
            const form = document.querySelector('form');
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('.btn-login');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Authenticating...';
                submitBtn.disabled = true;
            });
        });
        
        // Clear debug information
        function clearDebug() {
            if (confirm('Clear debug information?')) {
                // Clear via AJAX to avoid page reload
                fetch('clear_debug.php')
                    .then(() => {
                        // Remove the debug alert
                        const debugAlert = document.querySelector('.alert-warning');
                        if (debugAlert) {
                            debugAlert.remove();
                        }
                    })
                    .catch(error => console.error('Error clearing debug:', error));
            }
        }
        
        // Toggle debug mode (add debug parameter to URL)
        function toggleDebug() {
            const currentUrl = new URL(window.location);
            if (currentUrl.searchParams.has('debug')) {
                currentUrl.searchParams.delete('debug');
            } else {
                currentUrl.searchParams.set('debug', '1');
            }
            window.location.href = currentUrl.toString();
        }
        
        // Add debug toggle button to header
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.login-header h2');
            if (header) {
                const debugToggle = document.createElement('button');
                debugToggle.className = 'btn btn-sm btn-outline-light ms-2';
                debugToggle.innerHTML = '<i class="fas fa-bug"></i>';
                debugToggle.title = 'Toggle Debug Mode';
                debugToggle.style.cssText = 'font-size: 0.6rem; padding: 0.2rem 0.5rem;';
                debugToggle.onclick = toggleDebug;
                header.appendChild(debugToggle);
            }
        });
    </script>
</body>
</html>

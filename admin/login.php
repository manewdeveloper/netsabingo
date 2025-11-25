<?php
/**
 * Admin Login Page with Security Questions
 * NetSa Bingo Admin Panel
 */

declare(strict_types=1);

// Start session
session_start();

// Include database functions
require_once '../config/database.php';

// Redirect if already logged in as admin
if (isLoggedIn() && isAdmin()) {
    header("Location: dashboard.php");
    exit();
}

// Handle login form submission
$loginError = '';
$securityError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1: Security Question
    if (isset($_POST['security_answer'])) {
        $securityAnswer = sanitizeInput($_POST['security_answer']);

        if (strtolower(trim($securityAnswer)) === 'cherean') {
            // Security question passed, show login form
            $_SESSION['security_verified'] = true;
        } else {
            $securityError = 'Incorrect answer to security question.';
        }
    }

    // Step 2: Login Form
    elseif (isset($_POST['username']) && isset($_POST['password'])) {
        if (!isset($_SESSION['security_verified']) || $_SESSION['security_verified'] !== true) {
            $loginError = 'Please answer the security question first.';
        } else {
            $username = sanitizeInput($_POST['username']);
            $password = $_POST['password']; // Don't sanitize password

            // Authenticate user
            $user = authenticateUser($username, $password);

            if ($user && isAdmin()) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Log admin login
                logAdminActivity($user['id'], 'login', 'Admin login successful', getClientIp());

                // Clear security verification
                unset($_SESSION['security_verified']);

                // Redirect to dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $loginError = 'Invalid username or password, or insufficient privileges.';
                logAdminActivity(0, 'login_failed', 'Failed admin login attempt', getClientIp());
            }
        }
    }
}

// Check if security question is verified
$showLoginForm = isset($_SESSION['security_verified']) && $_SESSION['security_verified'] === true;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .login-container {
            max-width: 400px;
            margin: 5rem auto;
            padding: 2rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 10px;
            background: white;
        }
        .security-question {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #007bff;
        }
        .admin-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .admin-header h2 {
            color: #007bff;
            font-weight: bold;
        }
        .form-step {
            display: none;
        }
        .form-step.active {
            display: block;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="login-container">
            <div class="admin-header">
                <h2>🔐 NetSa Bingo Admin</h2>
                <p class="text-muted">Secure Administrative Access</p>
            </div>

            <?php if ($securityError): ?>
                <div class="alert alert-danger">
                    <strong>Security Error:</strong> <?php echo htmlspecialchars($securityError); ?>
                </div>
            <?php endif; ?>

            <?php if ($loginError): ?>
                <div class="alert alert-danger">
                    <strong>Login Error:</strong> <?php echo htmlspecialchars($loginError); ?>
                </div>
            <?php endif; ?>

            <!-- Security Question Step -->
            <div class="form-step <?php echo !$showLoginForm ? 'active' : ''; ?>" id="security-step">
                <div class="security-question">
                    <h5>🔒 Security Verification</h5>
                    <p class="mb-2"><strong>Question:</strong> Who developed this bot?</p>
                    <p class="text-muted small">This security measure ensures only authorized personnel can access the admin panel.</p>
                </div>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="security_answer" class="form-label">Your Answer:</label>
                        <input type="text"
                               class="form-control"
                               id="security_answer"
                               name="security_answer"
                               required
                               placeholder="Enter the developer name"
                               autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        ✅ Verify Answer
                    </button>
                </form>
            </div>

            <!-- Login Form Step -->
            <div class="form-step <?php echo $showLoginForm ? 'active' : ''; ?>" id="login-step">
                <div class="alert alert-success">
                    <strong>✅ Security Verified!</strong> Please enter your admin credentials.
                </div>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Admin Username:</label>
                        <input type="text"
                               class="form-control"
                               id="username"
                               name="username"
                               required
                               placeholder="Enter admin username"
                               autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Admin Password:</label>
                        <input type="password"
                               class="form-control"
                               id="password"
                               name="password"
                               required
                               placeholder="Enter admin password"
                               autocomplete="current-password">
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success w-100">
                            🚀 Login to Admin Panel
                        </button>
                        <button type="button" class="btn btn-outline-secondary w-100" onclick="goBack()">
                            🔙 Back to Security Question
                        </button>
                    </div>
                </form>
            </div>

            <div class="text-center mt-3">
                <small class="text-muted">
                    NetSa Bingo Admin Panel v2.0<br>
                    Access restricted to authorized administrators only.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function goBack() {
            // Clear security verification and reload page
            fetch('login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'clear_security=1'
            }).then(() => {
                window.location.reload();
            });
        }

        // Auto-focus on active input
        document.addEventListener('DOMContentLoaded', function() {
            const activeStep = document.querySelector('.form-step.active');
            if (activeStep) {
                const input = activeStep.querySelector('input');
                if (input) {
                    input.focus();
                }
            }
        });
    </script>

    <?php
    // Handle clear security request
    if (isset($_POST['clear_security'])) {
        unset($_SESSION['security_verified']);
        exit();
    }
    ?>
</body>
</html>
<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user has superadmin session
function isSuperAdmin() {
    return (session_status() === PHP_SESSION_NONE ? session_start() : true) && 
           (isset($_SESSION['superadmin_session']) || 
            (isset($_COOKIE['superadmin_session']) && $_COOKIE['superadmin_session'] === 'true'));
}

// If not superadmin, redirect to login
if (!isSuperAdmin()) {
    header('Location: ../../login.php');
    exit;
}
?>

    </div><!-- Main Content -->

    <!-- SuperAdmin Footer -->
    <footer class="superadmin-footer">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">
                        <i class="fas fa-user-shield me-1"></i>
                        SuperAdmin Panel &copy; <?php echo date('Y'); ?> NetSA Bingo
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt me-1"></i>
                        Restricted Access • System Administration
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <style>
        .superadmin-footer {
            background: linear-gradient(135deg, #343a40 0%, #212529 100%);
            color: white;
            padding: 1rem 0;
            margin-left: var(--sidebar-width);
            margin-top: auto;
        }

        @media (max-width: 992px) {
            .superadmin-footer {
                margin-left: 0;
            }
        }
    </style>

    <script>
        // Auto-logout after inactivity (30 minutes)
        let inactivityTimer;
        
        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                Swal.fire({
                    title: 'Session Expired',
                    text: 'You have been logged out due to inactivity.',
                    icon: 'warning',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    window.location.href = '../../logout.php';
                });
            }, 30 * 60 * 1000); // 30 minutes
        }

        // Reset timer on user activity
        document.addEventListener('mousemove', resetInactivityTimer);
        document.addEventListener('keypress', resetInactivityTimer);
        document.addEventListener('click', resetInactivityTimer);
        document.addEventListener('scroll', resetInactivityTimer);

        // Initialize timer
        resetInactivityTimer();

        // System monitoring
        function checkSystemHealth() {
            fetch('ajax/system_health.php')
                .then(response => response.json())
                .then(data => {
                    if (data.critical_issues > 0) {
                        Swal.fire({
                            title: 'System Alert',
                            text: `There are ${data.critical_issues} critical issues that need attention.`,
                            icon: 'warning',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => {
                    console.error('System health check failed:', error);
                });
        }

        // Check system health every 5 minutes
        setInterval(checkSystemHealth, 5 * 60 * 1000);

        // Initialize system health check
        setTimeout(checkSystemHealth, 5000);
    </script>
</body>
</html>

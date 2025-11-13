<?php
/**
 * NetSabingo Test Runner
 * Quick access to all testing suites
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSabingo - Test Runner</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #00572d;
            --button-green: #1f9345;
            --accent-yellow: #f3c300;
            --bg-primary: #0a1628;
            --bg-secondary: #1a4a6b;
            --text-primary: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 40px;
            background: linear-gradient(135deg, var(--primary-green), var(--button-green));
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .test-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .test-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .test-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-yellow), var(--button-green));
        }

        .test-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            background: rgba(255, 255, 255, 0.15);
        }

        .test-card h3 {
            color: var(--accent-yellow);
            font-size: 1.4rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .test-card p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .test-btn {
            background: var(--button-green);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .test-btn:hover {
            background: var(--primary-green);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(31, 147, 69, 0.4);
        }

        .test-btn.secondary {
            background: var(--accent-yellow);
            color: var(--bg-primary);
        }

        .test-btn.secondary:hover {
            background: #e6b000;
        }

        .quick-actions {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }

        .quick-actions h2 {
            color: var(--accent-yellow);
            margin-bottom: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .status-indicator {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #666;
        }

        .status-indicator.ready {
            background: var(--button-green);
            box-shadow: 0 0 10px rgba(31, 147, 69, 0.6);
        }

        @media (max-width: 768px) {
            .test-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-rocket"></i> NetSabingo Test Runner</h1>
            <p>Comprehensive testing suite for deployment readiness</p>
        </div>

        <div class="quick-actions">
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
            <div class="action-buttons">
                <a href="tests/backend-tests.php" class="test-btn" target="_blank">
                    <i class="fas fa-server"></i> Run Backend Tests
                </a>
                <a href="tests/index.html" class="test-btn secondary" target="_blank">
                    <i class="fas fa-desktop"></i> Frontend Test Suite
                </a>
                <a href="home.php" class="test-btn" target="_blank">
                    <i class="fas fa-home"></i> Test Live Site
                </a>
            </div>
        </div>

        <div class="test-grid">
            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-code"></i> Backend Testing</h3>
                <p>Test PHP backend functionality, database connections, security measures, and server performance.</p>
                <a href="tests/backend-tests.php" class="test-btn" target="_blank">
                    Run Backend Tests
                </a>
            </div>

            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-paint-brush"></i> Frontend Testing</h3>
                <p>Comprehensive JavaScript-based testing for UI functionality, user interactions, and client-side features.</p>
                <a href="tests/index.html" class="test-btn" target="_blank">
                    Open Frontend Tests
                </a>
            </div>

            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-mobile-alt"></i> Responsive Testing</h3>
                <p>Advanced responsive design testing with viewport simulation, touch target validation, and cross-device compatibility.</p>
                <a href="javascript:void(0)" onclick="openResponsiveTest()" class="test-btn secondary">
                    Start Responsive Tests
                </a>
            </div>

            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-tachometer-alt"></i> Performance Testing</h3>
                <p>Measure page load speeds, resource optimization, and overall application performance metrics.</p>
                <a href="javascript:void(0)" onclick="runPerformanceTest()" class="test-btn">
                    Test Performance
                </a>
            </div>

            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-shield-alt"></i> Security Testing</h3>
                <p>Validate security headers, authentication systems, input validation, and protection against common vulnerabilities.</p>
                <a href="javascript:void(0)" onclick="runSecurityTest()" class="test-btn">
                    Security Audit
                </a>
            </div>

            <div class="test-card">
                <div class="status-indicator ready"></div>
                <h3><i class="fas fa-list-check"></i> Deployment Checklist</h3>
                <p>Complete pre-deployment checklist to ensure all requirements are met before going live.</p>
                <a href="tests/deployment-checklist.md" class="test-btn secondary" target="_blank">
                    View Checklist
                </a>
            </div>
        </div>

        <div style="background: rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 25px; text-align: center;">
            <h3 style="color: var(--accent-yellow); margin-bottom: 15px;">
                <i class="fas fa-info-circle"></i> Testing Instructions
            </h3>
            <p style="margin-bottom: 15px;">
                1. Start with <strong>Backend Tests</strong> to ensure server functionality<br>
                2. Run <strong>Frontend Tests</strong> for client-side validation<br>
                3. Use <strong>Responsive Testing</strong> to check mobile compatibility<br>
                4. Complete the <strong>Deployment Checklist</strong> before going live
            </p>
            <p style="color: var(--accent-yellow); font-weight: 600;">
                🎯 Aim for 90%+ test pass rate before deployment
            </p>
        </div>
    </div>

    <script>
        function openResponsiveTest() {
            const newWindow = window.open('home.php', 'ResponsiveTest', 'width=1200,height=800');
            
            // Inject responsive tester after page loads
            newWindow.addEventListener('load', function() {
                const link = newWindow.document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'tests/responsive-test.css';
                newWindow.document.head.appendChild(link);
                
                const script = newWindow.document.createElement('script');
                script.src = 'tests/responsive-tester.js';
                newWindow.document.head.appendChild(script);
            });
        }
        
        function runPerformanceTest() {
            const startTime = performance.now();
            
            // Test multiple pages
            const pages = ['home.php', 'login.php', 'game.php'];
            let results = [];
            
            Promise.all(pages.map(page => {
                return fetch(page).then(response => {
                    const loadTime = performance.now() - startTime;
                    return { page, loadTime, status: response.status };
                });
            })).then(results => {
                const avgTime = results.reduce((sum, r) => sum + r.loadTime, 0) / results.length;
                alert(`Performance Test Results:\nAverage Load Time: ${avgTime.toFixed(2)}ms\n${results.map(r => `${r.page}: ${r.loadTime.toFixed(2)}ms`).join('\n')}`);
            });
        }
        
        function runSecurityTest() {
            const tests = [
                'Checking HTTPS...',
                'Validating security headers...',
                'Testing input sanitization...',
                'Checking session security...'
            ];
            
            let results = [];
            
            // Check HTTPS
            results.push(`HTTPS: ${location.protocol === 'https:' ? '✅ Enabled' : '⚠️ Not enabled (development)'}`);
            
            // Check security headers (basic client-side check)
            fetch(location.href).then(response => {
                const headers = response.headers;
                results.push(`X-Frame-Options: ${headers.has('x-frame-options') ? '✅ Present' : '❌ Missing'}`);
                results.push(`X-Content-Type-Options: ${headers.has('x-content-type-options') ? '✅ Present' : '❌ Missing'}`);
                
                alert('Security Test Results:\n' + results.join('\n') + '\n\nFor complete security audit, run backend tests.');
            });
        }
        
        // Auto-check if XAMPP is running
        window.addEventListener('load', function() {
            fetch('home.php')
                .then(response => {
                    if (response.ok) {
                        console.log('✅ Server is running and accessible');
                    } else {
                        console.warn('⚠️ Server response issue:', response.status);
                    }
                })
                .catch(error => {
                    console.error('❌ Server connection failed:', error);
                    alert('⚠️ Make sure XAMPP is running and the website is accessible at localhost/website/netsabingo/');
                });
        });
    </script>
</body>
</html>

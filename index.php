<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Check user role and redirect if not player
$userRole = $currentUser['role'] ?? 'player';
if ($userRole !== 'player') {
    // Redirect to appropriate dashboard
    redirectByRole($userRole);
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-card: rgba(23, 42, 69, 0.8);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-glow: 0 0 30px rgba(34, 197, 94, 0.3);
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
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* Header Navigation */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(10, 25, 47, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            z-index: 1000;
            padding: 20px 0;
        }

        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo-circle {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            color: white;
            box-shadow: var(--shadow-glow);
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            gap: 40px;
            list-style: none;
        }

        .nav-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            transition: color 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--text-secondary);
        }

        .nav-link.active {
            text-decoration: underline;
            text-decoration-color: var(--accent-green);
            text-underline-offset: 8px;
        }

        /* Right Side Actions */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        /* Language Selector */
        .lang-selector {
            background: transparent;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lang-selector:hover {
            border-color: var(--text-secondary);
            color: var(--text-secondary);
        }

        /* User Profile */
        .profile-btn {
            background: transparent;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-btn:hover {
            border-color: var(--text-secondary);
            color: var(--text-secondary);
        }

        .user-avatar {
            width: 24px;
            height: 24px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: var(--bg-primary);
        }

        /* Balance Button */
        .balance-btn {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }

        .balance-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }

        /* Main Content */
        main {
            margin-top: 80px;
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center;
            width: 100%;
        }

        /* Left Side - Game Card */
        .game-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 60px 40px;
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .game-card:hover {
            transform: translateY(-5px);
        }

        .bingo-number {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-size: 72px;
            font-weight: 700;
            color: white;
            margin: 0 auto 40px;
            box-shadow: var(--shadow-glow);
            position: relative;
            overflow: hidden;
        }

        .bingo-number::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .game-title {
            font-family: 'Poppins', sans-serif;
            font-size: 36px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .game-title-amharic {
            font-size: 24px;
            color: var(--text-secondary);
            margin-bottom: 40px;
            font-weight: 500;
        }

        .play-btn {
            background: white;
            color: var(--bg-primary);
            border: none;
            padding: 16px 48px;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px rgba(255, 255, 255, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .play-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(255, 255, 255, 0.3);
            background: linear-gradient(135deg, #ffffff, #f8fafc);
        }

        .play-btn:active {
            transform: translateY(-1px);
        }

        /* Right Side - 3D Graphic */
        .graphic-container {
            position: relative;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bingo-balls {
            position: relative;
            width: 300px;
            height: 300px;
        }

        .ball {
            position: absolute;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                inset -10px -10px 20px rgba(0, 0, 0, 0.3),
                inset 10px 10px 20px rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease;
        }

        .ball:hover {
            transform: scale(1.05);
        }

        .ball-green {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            top: 50px;
            left: 30px;
            animation: float-green 4s ease-in-out infinite;
        }

        .ball-red {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            top: 80px;
            right: 30px;
            animation: float-red 4s ease-in-out infinite;
        }

        @keyframes float-green {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        @keyframes float-red {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(-5deg); }
        }

        .ball-number {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-size: 48px;
            font-weight: 700;
            color: var(--bg-primary);
            box-shadow: inset 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        /* Gold Coins Stack */
        .coins-stack {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .coin {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            margin-bottom: -15px;
            box-shadow: 
                0 4px 12px rgba(251, 191, 36, 0.4),
                inset -3px -3px 6px rgba(0, 0, 0, 0.2),
                inset 3px 3px 6px rgba(255, 255, 255, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.2);
            animation: shimmer 2s ease-in-out infinite;
        }

        .coin:nth-child(1) { z-index: 3; }
        .coin:nth-child(2) { z-index: 2; margin-left: 5px; }
        .coin:nth-child(3) { z-index: 1; margin-left: -5px; }

        @keyframes shimmer {
            0%, 100% { 
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                transform: rotateX(0deg);
            }
            50% { 
                background: linear-gradient(135deg, #fbbf24, #f59e0b);
                transform: rotateX(10deg);
            }
        }

        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
        }

        .profile-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            min-width: 160px;
            z-index: 1001;
            margin-top: 8px;
            display: none;
        }

        .profile-menu-item {
            display: block;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            transition: background 0.3s ease;
            font-size: 14px;
        }

        .profile-menu-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .content-container {
                gap: 60px;
            }
            
            .game-card {
                padding: 40px 30px;
            }
            
            .bingo-number {
                width: 100px;
                height: 100px;
                font-size: 60px;
            }
            
            .game-title {
                font-size: 32px;
            }
            
            .graphic-container {
                height: 350px;
            }
            
            .ball {
                width: 100px;
                height: 100px;
            }
            
            .ball-number {
                width: 70px;
                height: 70px;
                font-size: 40px;
            }
        }

        @media (max-width: 768px) {
            nav {
                padding: 0 20px;
            }
            
            .nav-links {
                gap: 20px;
            }
            
            .nav-link {
                font-size: 14px;
            }
            
            .nav-actions {
                gap: 16px;
            }
            
            main {
                padding: 40px 20px;
            }
            
            .content-container {
                grid-template-columns: 1fr;
                gap: 40px;
                text-align: center;
            }
            
            .game-card {
                padding: 30px 20px;
                max-width: 400px;
                margin: 0 auto;
            }
            
            .bingo-number {
                width: 80px;
                height: 80px;
                font-size: 48px;
                margin-bottom: 30px;
            }
            
            .game-title {
                font-size: 28px;
            }
            
            .game-title-amharic {
                font-size: 20px;
            }
            
            .play-btn {
                padding: 14px 36px;
                font-size: 16px;
            }
            
            .graphic-container {
                height: 300px;
            }
            
            .ball {
                width: 80px;
                height: 80px;
            }
            
            .ball-number {
                width: 56px;
                height: 56px;
                font-size: 32px;
            }
            
            .ball-green {
                top: 40px;
                left: 50%;
                transform: translateX(-80px);
            }
            
            .ball-red {
                top: 60px;
                right: auto;
                left: 50%;
                transform: translateX(20px);
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            .game-card {
                padding: 20px;
            }
            
            .bingo-number {
                width: 60px;
                height: 60px;
                font-size: 36px;
            }
            
            .game-title {
                font-size: 24px;
            }
            
            .game-title-amharic {
                font-size: 18px;
            }
            
            .play-btn {
                padding: 12px 28px;
                font-size: 14px;
            }
        }

        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        button:focus-visible {
            outline: 2px solid var(--accent-green);
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="home.php" class="nav-link active">Home</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="#" class="nav-link">Leaderboard</a></li>
                <li><a href="#" class="nav-link">How To Play</a></li>
            </ul>

            <!-- Right Side Actions -->
            <div class="nav-actions">
                <!-- Language Selector -->
                <button class="lang-selector" onclick="toggleLanguage()">
                    <i class="fas fa-globe"></i>
                    <span id="currentLang">ENG</span>
                    <i class="fas fa-chevron-down"></i>
                </button>

                <!-- User Profile -->
                <div class="profile-dropdown">
                    <button class="profile-btn" onclick="toggleProfile()">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['username'] ?? 'cheream1'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div id="profileMenu" class="profile-menu">
                        <a href="#" class="profile-menu-item">Wallet</a>
                        <a href="#" class="profile-menu-item">Profile</a>
                        <a href="#" class="profile-menu-item">History</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Left Side - Game Card -->
            <div class="game-card">
                <div class="bingo-number">8</div>
                <h1 class="game-title">Bingo Game</h1>
                <div class="game-title-amharic">ቢንጎ ጌም</div>
                <button class="play-btn" onclick="playGame()">
                    <i class="fas fa-play"></i>
                    Play
                </button>
            </div>

            <!-- Right Side - 3D Graphic -->
            <div class="graphic-container">
                <div class="bingo-balls">
                    <!-- Green Ball -->
                    <div class="ball ball-green">
                        <div class="ball-number">3</div>
                    </div>
                    
                    <!-- Red Ball -->
                    <div class="ball ball-red">
                        <div class="ball-number">0</div>
                    </div>
                    
                    <!-- Gold Coins Stack -->
                    <div class="coins-stack">
                        <div class="coin"></div>
                        <div class="coin"></div>
                        <div class="coin"></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Profile Dropdown Toggle
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Language Toggle
        function toggleLanguage() {
            const langElement = document.getElementById('currentLang');
            langElement.textContent = langElement.textContent === 'ENG' ? 'Amh' : 'ENG';
        }

        // Play Game Function
        function playGame() {
            // Add click animation
            const playBtn = document.querySelector('.play-btn');
            playBtn.style.transform = 'scale(0.95)';
            
            setTimeout(() => {
                playBtn.style.transform = '';
                // Redirect to bet selection or game start
                window.location.href = 'betamount.php';
            }, 200);
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Add subtle parallax effect on mouse move
        document.addEventListener('mousemove', function(event) {
            const balls = document.querySelectorAll('.ball');
            const x = (event.clientX / window.innerWidth - 0.5) * 20;
            const y = (event.clientY / window.innerHeight - 0.5) * 20;
            
            balls.forEach((ball, index) => {
                const speed = (index + 1) * 0.5;
                ball.style.transform = `translate(${x * speed}px, ${y * speed}px)`;
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' && event.target.classList.contains('play-btn')) {
                playGame();
            }
        });
    </script>
</body>
</html>

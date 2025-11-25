<?php
/**
 * NetSa Bingo - Contact Page
 * 
 * Contact form and support information
 */

// Include database configuration
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';

// Get current user if logged in
$currentUser = getCurrentUser();
$userWallet = $currentUser ? getUserWallet($currentUser['id']) : null;

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'submit_contact') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $message = sanitizeInput($_POST['message'] ?? '');
        
        $errors = [];
        
        // Validate inputs
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!isValidEmail($email)) {
            $errors[] = "Invalid email address";
        }
        
        if (empty($subject)) {
            $errors[] = "Subject is required";
        }
        
        if (empty($message)) {
            $errors[] = "Message is required";
        } elseif (strlen($message) < 10) {
            $errors[] = "Message must be at least 10 characters";
        }
        
        if (empty($errors)) {
            try {
                // Save contact message to database
                $stmt = $conn->prepare("
                    INSERT INTO contact_messages (name, email, phone, subject, message, user_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $userId = $currentUser ? $currentUser['id'] : null;
                $stmt->bind_param("sssssi", $name, $email, $phone, $subject, $message, $userId);
                $stmt->execute();
                
                // Log activity if user is logged in
                if ($currentUser) {
                    logUserActivity($currentUser['id'], 'contact_form_submitted', [
                        'subject' => $subject
                    ]);
                }
                
                $success = "Your message has been sent successfully! We'll get back to you soon.";
                
                // Clear form
                $_POST = [];
                
            } catch (Exception $e) {
                error_log("Contact form error: " . $e->getMessage());
                $errors[] = "Failed to send message. Please try again.";
            }
        }
    }
}

// Get FAQ questions
function getFAQQuestions(): array {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM faq 
            WHERE status = 'active' 
            ORDER BY sort_order ASC, created_at ASC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $faqs = [];
        while ($row = $result->fetch_assoc()) {
            $faqs[] = $row;
        }
        
        return $faqs;
        
    } catch (Exception $e) {
        error_log("Get FAQ error: " . $e->getMessage());
        return [];
    }
}

$faqs = getFAQQuestions();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact NetSa Bingo - Ethiopian Online Bingo Support</title>

    <!-- SEO Meta Tags - English -->
    <meta name="description" content="Contact NetSa Bingo support team for Ethiopian online bingo games. Get help with accounts, payments, technical issues, or send us your suggestions. 24/7 support available.">
    <meta name="keywords" content="NetSa Bingo contact, Ethiopian bingo support, online bingo help, bingo customer service, Ethiopian gaming support, bingo FAQ, contact bingo Ethiopia">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English, Amharic">

    <!-- Open Graph Tags - English -->
    <meta property="og:title" content="Contact NetSa Bingo - Ethiopian Online Bingo Support">
    <meta property="og:description" content="Get in touch with NetSa Bingo support team for Ethiopian online bingo games. 24/7 support available.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/contact">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NetSa Bingo">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Contact NetSa Bingo - Ethiopian Online Bingo Support">
    <meta name="twitter:description" content="Get in touch with NetSa Bingo support team for Ethiopian online bingo games. 24/7 support available.">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional SEO Tags -->
    <link rel="canonical" href="https://netsabingo.com/contact">
    <meta name="theme-color" content="#007bff">

    <!-- SEO Meta Tags - Amharic -->
    <meta name="description" lang="am" content="ኔትሳ ቢንጎ የኢትዮጵያ ኦንላይን ቢንጎ ጌሞች ድጋፍ ቡድን ያግኙ። ከመለያዎች፣ ከክፍያዎች፣ ከቴክኒካል ችግሮች ወይም አስተያየቶችን ያስተላልፉ። 24/7 ድጋፍ ይገኛል።">
    <meta name="keywords" lang="am" content="ኔትሳ ቢንጎ እውቂያ, የኢትዮጵያ ቢንጎ ድጋፍ, ኦንላይን ቢንጎ እርዳታ, ቢንጎ የደንበኞች አገልግሎት, የኢትዮጵያ ጌሚንግ ድጋፍ, ቢንጎ FAQ, ቢንጎ ኢትዮጵያ እውቂያ">

    <!-- Open Graph Tags - Amharic -->
    <meta property="og:title" lang="am" content="ኔትሳ ቢንጎ እውቂያ - የኢትዮጵያ ኦንላይን ቢንጎ ድጋፍ">
    <meta property="og:description" lang="am" content="ኔትሳ ቢንጎ የኢትዮጵያ ኦንላይን ቢንጎ ጌሞች ድጋፍ ቡድን ያግኙ። 24/7 ድጋፍ ይገኛል።">
    <meta property="og:locale" content="am_ET">
    <meta property="og:locale:alternate" content="en_US">

    <!-- Alternate Language Links -->
    <link rel="alternate" hreflang="en" href="https://netsabingo.com/contact">
    <link rel="alternate" hreflang="am" href="https://netsabingo.com/contact?lang=am">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "ContactPage",
      "name": "NetSa Bingo Contact",
      "description": "Contact NetSa Bingo support team for Ethiopian online bingo games",
      "url": "https://netsabingo.com/contact.php",
      "mainEntity": {
        "@type": "Organization",
        "name": "NetSa Bingo",
        "contactPoint": [
          {
            "@type": "ContactPoint",
            "telephone": "+251911234567",
            "contactType": "customer service",
            "availableLanguage": ["English", "Amharic"],
            "hoursAvailable": {
              "@type": "OpeningHoursSpecification",
              "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
              "opens": "09:00",
              "closes": "20:00"
            }
          },
          {
            "@type": "ContactPoint",
            "email": "support@netsabingo.com",
            "contactType": "customer service",
            "availableLanguage": ["English", "Amharic"]
          }
        ]
      }
    }
    </script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Contact specific styles */
        .contact-info {
            padding: var(--spacing-xl) 0;
            background: var(--gradient-primary);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
        }

        .info-card {
            background: var(--gradient-card);
            border-radius: var(--radius-lg);
            padding: var(--spacing-xl);
            text-align: center;
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .info-icon {
            width: 60px;
            height: 60px;
            background: var(--bg-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-lg) auto;
            color: var(--accent-yellow);
            font-size: 24px;
        }

        .info-card h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-md) 0;
        }

        .info-card p {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-xs) 0;
            font-weight: 500;
        }

        .info-card small {
            color: var(--text-secondary);
            font-size: 12px;
        }

        /* Contact Content */
        .contact-content {
            padding: var(--spacing-xl) 0;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-xl);
        }

        .contact-form-section, .faq-section {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: var(--spacing-xl);
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .contact-form-section h2, .faq-section h2 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-lg) 0;
        }

        .contact-form {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-lg);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-lg);
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: var(--text-primary);
            margin-bottom: var(--spacing-sm);
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: var(--spacing-md);
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-yellow);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group small {
            color: var(--text-muted);
            font-size: 12px;
            margin-top: var(--spacing-xs);
        }

        .form-actions {
            display: flex;
            gap: var(--spacing-md);
        }

        /* FAQ */
        .faq-list {
            margin-bottom: var(--spacing-xl);
        }

        .faq-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: var(--spacing-md) 0;
        }

        .faq-item:last-child {
            border-bottom: none;
        }

        .faq-question {
            font-family: var(--font-primary);
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--spacing-sm);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--spacing-sm);
        }

        .faq-question:hover {
            color: var(--accent-yellow);
        }

        .faq-toggle {
            transition: transform 0.3s ease;
        }

        .faq-question.active .faq-toggle {
            transform: rotate(180deg);
        }

        .faq-answer {
            color: var(--text-secondary);
            font-size: 16px;
            line-height: 1.6;
            display: none;
        }

        .faq-answer.active {
            display: block;
        }

        .empty-faq {
            text-align: center;
            padding: var(--spacing-xl);
            color: var(--text-secondary);
        }

        .empty-faq i {
            margin-bottom: var(--spacing-md);
            opacity: 0.5;
        }

        .faq-help {
            background: var(--bg-secondary);
            border-radius: var(--radius-sm);
            padding: var(--spacing-lg);
            text-align: center;
        }

        .faq-help h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-sm) 0;
        }

        .faq-help p {
            color: var(--text-secondary);
            margin: 0 0 var(--spacing-lg) 0;
        }

        .help-actions {
            display: flex;
            gap: var(--spacing-md);
            justify-content: center;
        }

        /* Social Media */
        .social-section {
            padding: var(--spacing-xl) 0;
            background: var(--bg-secondary);
        }

        .social-section h2 {
            color: var(--text-primary);
            text-align: center;
            margin-bottom: var(--spacing-sm);
        }

        .social-section > div > p {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: var(--spacing-xl);
        }

        .social-links {
            display: flex;
            justify-content: center;
            gap: var(--spacing-lg);
            flex-wrap: wrap;
        }

        .social-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-lg);
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .social-link:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .social-link i {
            font-size: 24px;
        }

        .social-link.facebook i { color: #1877f2; }
        .social-link.telegram i { color: #0088cc; }
        .social-link.twitter i { color: #1da1f2; }
        .social-link.instagram i { color: #e4405f; }
        .social-link.youtube i { color: #ff0000; }

        /* Alerts */
        .alert {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-md);
            border-radius: var(--radius-sm);
            margin-bottom: var(--spacing-lg);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--accent-red);
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .contact-grid {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .help-actions {
                flex-direction: column;
            }

            .social-links {
                grid-template-columns: repeat(2, 1fr);
                width: 100%;
            }
        }
    </style>
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">

    <!-- Social Sharing Module -->
    <script src="assets/js/social-sharing.js"></script>
</head>
<body>
    <!-- Header Navigation -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <!-- Logo -->
                <div class="nav-brand">
                    <a href="index.php" class="logo">
                        <div class="logo-icon">
                            <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
                                <circle cx="20" cy="20" r="18" fill="#00572d"/>
                                <path d="M15 15 L25 15 L25 25 L15 25 Z" fill="#f3c300"/>
                                <path d="M15 20 L25 20" fill="#e74c3c"/>
                                <path d="M18 12 L22 12 L20 18 Z" fill="white"/>
                                <circle cx="20" cy="8" r="2" fill="#22c55e"/>
                            </svg>
                        </div>
                        <div class="logo-text">
                            <span class="logo-main">NETSA BINGO</span>
                        </div>
                    </a>
                </div>
                
                <!-- Navigation Menu -->
                <div class="nav-menu">
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="betamount.php" class="nav-link">Play</a>
                    <a href="contact.php" class="nav-link active">Contact</a>
                    <a href="leaderboard.php" class="nav-link">Leaderboard</a>
                    <a href="how-to-play.php" class="nav-link">How To Play</a>
                    <a href="referral.php" class="nav-link">Referral Income</a>
                </div>
                
                <!-- Navigation Actions -->
                <div class="nav-actions">
                    <!-- Theme Toggle -->
                    <div class="theme-toggle">
                        <label class="switch">
                            <input type="checkbox" id="themeToggle" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <!-- Balance Button -->
                    <?php if ($userWallet): ?>
                        <button class="balance-btn" onclick="showWalletDetails()">
                            <i class="fas fa-wallet"></i>
                            <?php echo formatCurrency($userWallet['balance']); ?>
                        </button>
                    <?php else: ?>
                        <button class="balance-btn" onclick="showLoginPrompt()">
                            <i class="fas fa-wallet"></i>
                            ETB 0.00
                        </button>
                    <?php endif; ?>
                    
                    <!-- Language Selector -->
                    <div class="lang-dropdown">
                        <button class="lang-btn" onclick="toggleLanguageDropdown()">
                            <i class="fas fa-globe"></i>
                            <span id="currentLang">ENG</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="lang-menu" id="langMenu">
                            <a href="#" onclick="changeLanguage('en')">English</a>
                            <a href="#" onclick="changeLanguage('am')">አማርኛ</a>
                            <a href="#" onclick="changeLanguage('or')">Afaan Oromoo</a>
                        </div>
                    </div>
                    
                    <!-- User Profile -->
                    <?php if ($currentUser): ?>
                        <div class="profile-dropdown">
                            <button class="profile-btn" onclick="toggleProfileDropdown()">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($currentUser['username'], 0, 2)); ?>
                                </div>
                                <span class="username"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="profile-menu" id="profileMenu">
                                <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                                <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
                                <a href="history.php"><i class="fas fa-history"></i> Game History</a>
                                <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button class="login-btn" onclick="showLoginModal()">
                            <i class="fas fa-user"></i>
                            Login
                        </button>
                        <button class="register-btn" onclick="showRegisterModal()">
                            <i class="fas fa-user-plus"></i>
                            Register
                        </button>
                    <?php endif; ?>
                    
                    <!-- Mobile Menu Toggle -->
                    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </div>
        </nav>
    </header>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <div class="page-header-content">
                    <div class="breadcrumb">
                        <a href="index.php">Home</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Contact Us</span>
                    </div>
                    <h1 class="page-title">Contact Us</h1>
                    <p class="page-subtitle">We're here to help! Get in touch with our support team</p>
                </div>
            </div>
        </section>
        
        <!-- Contact Information -->
        <section class="contact-info">
            <div class="container">
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <h3>Phone Support</h3>
                        <p>+251 911 234 567</p>
                        <p>+251 922 345 678</p>
                        <small>Mon-Sat: 9AM - 8PM</small>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h3>Email Support</h3>
                        <p>support@netsabingo.com</p>
                        <p>help@netsabingo.com</p>
                        <small>24/7 Response</small>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h3>Office Location</h3>
                        <p>Bole, Addis Ababa</p>
                        <p>Ethiopia</p>
                        <small>Visit us Mon-Fri</small>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3>Live Chat</h3>
                        <p>Available 24/7</p>
                        <button class="btn-secondary" onclick="startLiveChat()">Start Chat</button>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Contact Form and FAQ -->
        <section class="contact-content">
            <div class="container">
                <div class="contact-grid">
                    <!-- Contact Form -->
                    <div class="contact-form-section">
                        <h2>Send us a Message</h2>
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i>
                                <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($errors) && !empty($errors)): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php foreach ($errors as $error): ?>
                                    <?php echo $error; ?><br>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="contact.php" class="contact-form">
                            <input type="hidden" name="action" value="submit_contact">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name">Full Name *</label>
                                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ($currentUser['username'] ?? '')); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ($currentUser['email'] ?? '')); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ($currentUser['phone'] ?? '')); ?>" placeholder="+251 9xx xxx xxx">
                            </div>
                            
                            <div class="form-group">
                                <label for="subject">Subject *</label>
                                <select id="subject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="general" <?php echo (($_POST['subject'] ?? '') === 'general') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="technical" <?php echo (($_POST['subject'] ?? '') === 'technical') ? 'selected' : ''; ?>>Technical Support</option>
                                    <option value="payment" <?php echo (($_POST['subject'] ?? '') === 'payment') ? 'selected' : ''; ?>>Payment Issues</option>
                                    <option value="account" <?php echo (($_POST['subject'] ?? '') === 'account') ? 'selected' : ''; ?>>Account Problems</option>
                                    <option value="suggestion" <?php echo (($_POST['subject'] ?? '') === 'suggestion') ? 'selected' : ''; ?>>Suggestions</option>
                                    <option value="complaint" <?php echo (($_POST['subject'] ?? '') === 'complaint') ? 'selected' : ''; ?>>Complaints</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="message">Message *</label>
                                <textarea id="message" name="message" rows="6" required placeholder="Describe your issue or question in detail..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                                <small>Minimum 10 characters</small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-paper-plane"></i> Send Message
                                </button>
                                <button type="button" class="btn-secondary" onclick="resetForm()">Clear</button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- FAQ Section -->
                    <div class="faq-section">
                        <h2>Frequently Asked Questions</h2>
                        <div class="faq-list">
                            <?php if (empty($faqs)): ?>
                                <div class="empty-faq">
                                    <i class="fas fa-question-circle fa-2x"></i>
                                    <p>No FAQ items available</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($faqs as $index => $faq): ?>
                                    <div class="faq-item">
                                        <button class="faq-question" onclick="toggleFAQ(<?php echo $index; ?>)">
                                            <span><?php echo htmlspecialchars($faq['question']); ?></span>
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                        <div class="faq-answer" id="faq-answer-<?php echo $index; ?>">
                                            <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="faq-help">
                            <h3>Still need help?</h3>
                            <p>Can't find the answer you're looking for? Our support team is here to help!</p>
                            <div class="help-actions">
                                <button class="btn-primary" onclick="scrollToForm()">Send Message</button>
                                <button class="btn-secondary" onclick="startLiveChat()">Live Chat</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Social Media Sharing Section -->
        <section class="social-sharing-section">
            <div class="container">
                <h2>Share NetSa Bingo</h2>
                <p>Join the fun! Share NetSa Bingo with friends and family.</p>
                <div class="social-share-buttons">
                    <!-- Facebook -->
                    <button class="share-btn facebook" data-share-platform="facebook" aria-label="Share on Facebook" tabindex="0">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        <span>Facebook</span>
                    </button>

                    <!-- Telegram -->
                    <button class="share-btn telegram" data-share-platform="telegram" aria-label="Share on Telegram" tabindex="0">
                        <i class="fab fa-telegram" aria-hidden="true"></i>
                        <span>Telegram</span>
                    </button>

                    <!-- Instagram -->
                    <button class="share-btn instagram" data-share-platform="instagram" aria-label="Share on Instagram" tabindex="0">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                        <span>Instagram</span>
                    </button>

                    <!-- TikTok -->
                    <button class="share-btn tiktok" data-share-platform="tiktok" aria-label="Share on TikTok" tabindex="0">
                        <i class="fab fa-tiktok" aria-hidden="true"></i>
                        <span>TikTok</span>
                    </button>

                    <!-- Twitter/X -->
                    <button class="share-btn twitter" data-share-platform="twitter" aria-label="Share on Twitter" tabindex="0">
                        <i class="fab fa-twitter" aria-hidden="true"></i>
                        <span>Twitter</span>
                    </button>

                    <!-- WhatsApp -->
                    <button class="share-btn whatsapp" data-share-platform="whatsapp" aria-label="Share on WhatsApp" tabindex="0">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <span>WhatsApp</span>
                    </button>

                    <!-- Copy Link -->
                    <button class="share-btn copy-link" data-share-platform="copy-link" aria-label="Copy link" tabindex="0">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span>Copy Link</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Social Media -->
        <section class="social-section">
            <div class="container">
                <h2>Connect With Us</h2>
                <p>Follow us on social media for updates, promotions, and community events</p>
                <div class="social-links">
                    <a href="#" class="social-link facebook">
                        <i class="fab fa-facebook-f"></i>
                        <span>Facebook</span>
                    </a>
                    <a href="#" class="social-link telegram">
                        <i class="fab fa-telegram"></i>
                        <span>Telegram</span>
                    </a>
                    <a href="#" class="social-link twitter">
                        <i class="fab fa-twitter"></i>
                        <span>Twitter</span>
                    </a>
                    <a href="#" class="social-link instagram">
                        <i class="fab fa-instagram"></i>
                        <span>Instagram</span>
                    </a>
                    <a href="#" class="social-link youtube">
                        <i class="fab fa-youtube"></i>
                        <span>YouTube</span>
                    </a>
                </div>
            </div>
        </section>
    </main>
    
    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <a href="index.php" class="bottom-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="betamount.php" class="bottom-nav-item">
            <i class="fas fa-play"></i>
            <span>Play</span>
        </a>
        <?php if ($currentUser): ?>
            <a href="wallet.php" class="bottom-nav-item">
                <i class="fas fa-wallet"></i>
                <span>Wallet</span>
            </a>
            <a href="profile.php" class="bottom-nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="bottom-nav-item">
                <i class="fas fa-sign-in-alt"></i>
                <span>Login</span>
            </a>
            <a href="register.php" class="bottom-nav-item">
                <i class="fas fa-user-plus"></i>
                <span>Register</span>
            </a>
        <?php endif; ?>
    </nav>
    
    <style>
        /* Contact specific styles */
        .contact-info {
            padding: var(--spacing-xl) 0;
            background: var(--gradient-primary);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
        }
        
        .info-card {
            background: var(--gradient-card);
            border-radius: var(--radius-lg);
            padding: var(--spacing-xl);
            text-align: center;
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .info-icon {
            width: 60px;
            height: 60px;
            background: var(--bg-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-lg) auto;
            color: var(--accent-yellow);
            font-size: 24px;
        }
        
        .info-card h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-md) 0;
        }
        
        .info-card p {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-xs) 0;
            font-weight: 500;
        }
        
        .info-card small {
            color: var(--text-secondary);
            font-size: 12px;
        }
        
        /* Contact Content */
        .contact-content {
            padding: var(--spacing-xl) 0;
        }
        
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-xl);
        }
        
        .contact-form-section, .faq-section {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: var(--spacing-xl);
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .contact-form-section h2, .faq-section h2 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-lg) 0;
        }
        
        .contact-form {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-lg);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-lg);
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            color: var(--text-primary);
            margin-bottom: var(--spacing-sm);
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: var(--spacing-md);
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-yellow);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-group small {
            color: var(--text-muted);
            font-size: 12px;
            margin-top: var(--spacing-xs);
        }
        
        .form-actions {
            display: flex;
            gap: var(--spacing-md);
        }
        
        /* FAQ */
        .faq-list {
            margin-bottom: var(--spacing-xl);
        }
        
        .faq-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: var(--spacing-md);
        }
        
        .faq-item:last-child {
            border-bottom: none;
        }
        
        .faq-question {
            width: 100%;
            background: none;
            border: none;
            color: var(--text-primary);
            padding: var(--spacing-md) 0;
            text-align: left;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .faq-question:hover {
            color: var(--accent-yellow);
        }
        
        .faq-question i {
            transition: transform 0.3s ease;
        }
        
        .faq-question.active i {
            transform: rotate(180deg);
        }
        
        .faq-answer {
            color: var(--text-secondary);
            line-height: 1.6;
            padding: 0 0 var(--spacing-md) 0;
            display: none;
        }
        
        .faq-answer.show {
            display: block;
        }
        
        .empty-faq {
            text-align: center;
            padding: var(--spacing-xl);
            color: var(--text-secondary);
        }
        
        .empty-faq i {
            margin-bottom: var(--spacing-md);
            opacity: 0.5;
        }
        
        .faq-help {
            background: var(--bg-secondary);
            border-radius: var(--radius-sm);
            padding: var(--spacing-lg);
            text-align: center;
        }
        
        .faq-help h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-sm) 0;
        }
        
        .faq-help p {
            color: var(--text-secondary);
            margin: 0 0 var(--spacing-lg) 0;
        }
        
        .help-actions {
            display: flex;
            gap: var(--spacing-md);
            justify-content: center;
        }
        
        /* Social Media */
        .social-section {
            padding: var(--spacing-xl) 0;
            background: var(--bg-secondary);
        }
        
        .social-section h2 {
            color: var(--text-primary);
            text-align: center;
            margin-bottom: var(--spacing-sm);
        }
        
        .social-section > div > p {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: var(--spacing-xl);
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            gap: var(--spacing-lg);
            flex-wrap: wrap;
        }
        
        .social-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-lg);
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .social-link:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .social-link i {
            font-size: 24px;
        }
        
        .social-link.facebook i { color: #1877f2; }
        .social-link.telegram i { color: #0088cc; }
        .social-link.twitter i { color: #1da1f2; }
        .social-link.instagram i { color: #e4405f; }
        .social-link.youtube i { color: #ff0000; }
        
        /* Alerts */
        .alert {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-md);
            border-radius: var(--radius-sm);
            margin-bottom: var(--spacing-lg);
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--accent-red);
            border: 1px solid rgba(231, 76, 60, 0.3);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .help-actions {
                flex-direction: column;
            }
            
            .social-links {
                grid-template-columns: repeat(2, 1fr);
                width: 100%;
            }
        }
    </style>
    
    <script>
        // FAQ toggle
        function toggleFAQ(index) {
            const answer = document.getElementById(`faq-answer-${index}`);
            const question = answer.previousElementSibling;
            
            answer.classList.toggle('show');
            question.classList.toggle('active');
        }
        
        // Scroll to form
        function scrollToForm() {
            document.querySelector('.contact-form').scrollIntoView({ 
                behavior: 'smooth',
                block: 'center'
            });
        }
        
        // Start live chat
        function startLiveChat() {
            showToast('Live chat feature coming soon!', 'info');
        }
        
        // Reset form
        function resetForm() {
            if (confirm('Are you sure you want to clear the form?')) {
                document.querySelector('.contact-form').reset();
            }
        }
        
        // Toast notification
        function showToast(message, type = 'info') {
            // Create toast if it doesn't exist
            let toast = document.getElementById('toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'toast';
                toast.className = 'toast';
                toast.innerHTML = `
                    <div class="toast-content">
                        <span class="toast-message" id="toastMessage"></span>
                        <button class="toast-close" onclick="hideToast()">&times;</button>
                    </div>
                `;
                document.body.appendChild(toast);
                
                // Add styles
                const style = document.createElement('style');
                style.textContent = `
                    .toast {
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: var(--bg-card);
                        border: 1px solid var(--border-color);
                        border-radius: var(--radius-sm);
                        padding: var(--spacing-md);
                        box-shadow: var(--shadow-card);
                        z-index: 1000;
                        transform: translateX(400px);
                        transition: transform 0.3s ease;
                    }
                    .toast.show {
                        transform: translateX(0);
                    }
                    .toast-content {
                        display: flex;
                        align-items: center;
                        gap: var(--spacing-sm);
                    }
                    .toast-message {
                        color: var(--text-primary);
                    }
                    .toast-close {
                        background: none;
                        border: none;
                        color: var(--text-secondary);
                        cursor: pointer;
                        font-size: 18px;
                    }
                `;
                document.head.appendChild(style);
            }
            
            const toastMessage = document.getElementById('toastMessage');
            toastMessage.textContent = message;
            toast.classList.add('show');
            
            setTimeout(() => {
                hideToast();
            }, 3000);
        }
        
        function hideToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.remove('show');
            }
        }
        
        // Language and profile dropdowns (reuse from other pages)
        function toggleLanguageDropdown() {
            document.getElementById('langMenu').classList.toggle('show');
        }
        
        function toggleProfileDropdown() {
            document.getElementById('profileMenu').classList.toggle('show');
        }
        
        function changeLanguage(lang) {
            const langMap = {
                'en': 'ENG',
                'am': 'አማ',
                'or': 'Afa'
            };
            
            document.getElementById('currentLang').textContent = langMap[lang] || 'ENG';
            document.getElementById('langMenu').classList.remove('show');
            
            const url = new URL(window.location);
            url.searchParams.set('lang', lang);
            window.location.href = url.toString();
        }
        
        function toggleMobileMenu() {
            const navMenu = document.querySelector('.nav-menu');
            const navActions = document.querySelector('.nav-actions');
            
            navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
            navActions.style.display = navActions.style.display === 'flex' ? 'none' : 'flex';
        }
        
        function showWalletDetails() {
            <?php if ($currentUser): ?>
                window.location.href = 'wallet.php';
            <?php else: ?>
                showLoginModal();
            <?php endif; ?>
        }
        
        function showLoginModal() {
            showToast('Redirecting to login...', 'info');
            setTimeout(() => {
                window.location.href = 'login.php?redirect=contact.php';
            }, 1000);
        }
        
        function showRegisterModal() {
            showToast('Redirecting to registration...', 'info');
            setTimeout(() => {
                window.location.href = 'register.php';
            }, 1000);
        }
        
        // Theme toggle
        document.getElementById('themeToggle').addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.remove('light-theme');
                localStorage.setItem('theme', 'dark');
            } else {
                document.body.classList.add('light-theme');
                localStorage.setItem('theme', 'light');
            }
        });
        
        // Load saved theme
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            document.body.classList.add('light-theme');
            document.getElementById('themeToggle').checked = false;
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.lang-dropdown')) {
                document.getElementById('langMenu').classList.remove('show');
            }
            if (!event.target.closest('.profile-dropdown')) {
                document.getElementById('profileMenu').classList.remove('show');
            }
        });

    </script>

    <style>
        /* Social Media Sharing Styles */
        .social-sharing-section {
            padding: 60px 20px;
            background: var(--bg-secondary);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 40px;
        }

        .social-sharing-section h2 {
            color: var(--text-primary);
            text-align: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .social-sharing-section > div > p {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .social-share-buttons {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
            max-width: 800px;
            margin: 0 auto;
        }

        .share-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 16px 20px;
            background: var(--bg-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 80px;
            font-size: 14px;
            font-weight: 500;
        }

        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            border-color: var(--accent-green);
        }

        .share-btn i {
            font-size: 20px;
            margin-bottom: 4px;
        }

        .share-btn.facebook { color: #1877f2; }
        .share-btn.facebook:hover { background: rgba(24, 119, 242, 0.1); }

        .share-btn.telegram { color: #0088cc; }
        .share-btn.telegram:hover { background: rgba(0, 136, 204, 0.1); }

        .share-btn.instagram { color: #e4405f; }
        .share-btn.instagram:hover { background: rgba(228, 64, 95, 0.1); }

        .share-btn.tiktok { color: #000000; }
        .share-btn.tiktok:hover { background: rgba(0, 0, 0, 0.1); }

        .share-btn.twitter { color: #1da1f2; }
        .share-btn.twitter:hover { background: rgba(29, 161, 242, 0.1); }

        .share-btn.whatsapp { color: #25d366; }
        .share-btn.whatsapp:hover { background: rgba(37, 211, 102, 0.1); }

        .share-btn.copy-link { color: var(--accent-green); }
        .share-btn.copy-link:hover { background: rgba(34, 197, 94, 0.1); }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .social-share-buttons {
                gap: 12px;
                padding: 0 20px;
            }

            .share-btn {
                padding: 12px 16px;
                min-width: 70px;
                font-size: 12px;
            }

            .share-btn i {
                font-size: 18px;
            }

            .share-btn span {
                font-size: 11px;
            }
        }

        @media (max-width: 480px) {
            .social-share-buttons {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            .share-btn {
                padding: 10px 12px;
                min-width: auto;
                flex: 1;
            }

            .share-btn span {
                display: none;
            }
        }
    </style>
</body>
</html>

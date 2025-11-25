<?php
/**
 * Social Media Share Page for Referral Codes
 * This page allows users to share their referral code on all social media platforms
 */

session_start();
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';

// Get referral code from URL or current user
$referralCode = $_GET['code'] ?? '';

// If no code in URL and user is logged in, get their code
if (empty($referralCode) && isLoggedIn()) {
    $currentUser = getCurrentUser();
    if ($currentUser) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
        $stmt->bind_param("i", $currentUser['id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $referralCode = $result['referral_code'] ?? '';
    }
}

// Base URL for sharing
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$shareUrl = $baseUrl . "/login.php?ref=" . urlencode($referralCode);

// Telegram bot link with referral code
$telegramBotUsername = 'netsabingobot'; // Update with your actual bot username
$telegramLink = "https://t.me/{$telegramBotUsername}?start=ref_" . urlencode($referralCode);

// Share text
$shareTitle = "🎮 Join NetSa Bingo - Win Big!";
$shareDescription = "Join me on NetSa Bingo, the exciting online bingo game! Use my referral code {$referralCode} to get started and win amazing prizes! 🎯";
$shareText = $shareTitle . "\n\n" . $shareDescription . "\n\n🔗 Start here: " . $telegramLink . "\n\n💎 Play bingo, win prizes, and have fun!";

// Website info
$websiteName = "NetSa Bingo";
$websiteDescription = "Join NetSa Bingo and experience the thrill of online bingo gaming. Win amazing prizes with your referral code!";
$logoUrl = $baseUrl . "/assets/images/logo.png"; // Update with your logo path

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shareTitle); ?> - NetSa Bingo</title>
    
    <!-- Open Graph Meta Tags for Facebook, LinkedIn, etc. -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($shareUrl); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($logoUrl); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($websiteName); ?>">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo htmlspecialchars($shareUrl); ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($logoUrl); ?>">
    
    <!-- WhatsApp, Telegram Meta Tags -->
    <meta property="og:image:type" content="image/png">
    <meta name="description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logoUrl); ?>">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a192f 0%, #1a4a6b 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .share-container {
            background: rgba(23, 42, 69, 0.95);
            border-radius: 24px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: block;
            box-shadow: 0 10px 30px rgba(34, 197, 94, 0.3);
            border: 4px solid rgba(34, 197, 94, 0.3);
        }
        
        .share-title {
            font-size: 32px;
            font-weight: 700;
            color: #22c55e;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .share-description {
            font-size: 16px;
            color: #8892b0;
            text-align: center;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        
        .referral-code-box {
            background: rgba(34, 197, 94, 0.1);
            border: 2px solid #22c55e;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .referral-label {
            font-size: 14px;
            color: #8892b0;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .referral-code {
            font-size: 36px;
            font-weight: 700;
            color: #22c55e;
            font-family: 'Courier New', monospace;
            letter-spacing: 4px;
            margin-bottom: 15px;
        }
        
        .copy-btn {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .copy-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }
        
        .copy-btn.copied {
            background: #16a34a;
        }
        
        .social-share-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .share-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .share-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 16px;
            text-decoration: none;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        
        .share-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: #22c55e;
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        }
        
        .share-btn i {
            font-size: 32px;
        }
        
        .share-btn.facebook { border-color: #1877f2; }
        .share-btn.facebook:hover { background: rgba(24, 119, 242, 0.2); }
        
        .share-btn.telegram { border-color: #0088cc; }
        .share-btn.telegram:hover { background: rgba(0, 136, 204, 0.2); }
        
        .share-btn.whatsapp { border-color: #25d366; }
        .share-btn.whatsapp:hover { background: rgba(37, 211, 102, 0.2); }
        
        .share-btn.twitter { border-color: #1da1f2; }
        .share-btn.twitter:hover { background: rgba(29, 161, 242, 0.2); }
        
        .share-btn.linkedin { border-color: #0077b5; }
        .share-btn.linkedin:hover { background: rgba(0, 119, 181, 0.2); }
        
        .share-btn.reddit { border-color: #ff4500; }
        .share-btn.reddit:hover { background: rgba(255, 69, 0, 0.2); }
        
        .share-btn.pinterest { border-color: #bd081c; }
        .share-btn.pinterest:hover { background: rgba(189, 8, 28, 0.2); }
        
        .share-btn.copy-link { border-color: #64748b; }
        .share-btn.copy-link:hover { background: rgba(100, 116, 139, 0.2); }
        
        .telegram-direct-section {
            background: rgba(0, 136, 204, 0.1);
            border: 2px solid #0088cc;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .telegram-btn {
            background: linear-gradient(135deg, #0088cc, #006699);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
        }
        
        .telegram-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 136, 204, 0.4);
        }
        
        .share-preview {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .preview-title {
            font-size: 14px;
            color: #8892b0;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .preview-text {
            font-size: 14px;
            color: #ffffff;
            line-height: 1.6;
            white-space: pre-line;
        }
        
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #22c55e;
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            display: none;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }
        
        .toast.show {
            display: flex;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) {
            .share-container {
                padding: 24px;
            }
            
            .share-title {
                font-size: 24px;
            }
            
            .referral-code {
                font-size: 28px;
            }
            
            .share-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="share-container">
        <!-- Logo Section -->
        <div class="logo-section">
            <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="NetSa Bingo Logo" class="logo-image" onerror="this.style.display='none'">
            <h1 class="share-title">🎮 Join NetSa Bingo!</h1>
            <p class="share-description">
                Invite your friends to join NetSa Bingo and win amazing prizes together! 
                Share your referral code and let the fun begin! 🎯
            </p>
        </div>
        
        <!-- Referral Code Box -->
        <?php if (!empty($referralCode)): ?>
        <div class="referral-code-box">
            <div class="referral-label">Your Referral Code</div>
            <div class="referral-code" id="referralCode"><?php echo htmlspecialchars($referralCode); ?></div>
            <button class="copy-btn" onclick="copyReferralCode()">
                <i class="fas fa-copy"></i>
                <span id="copyBtnText">Copy Code</span>
            </button>
        </div>
        
        <!-- Telegram Direct Link -->
        <div class="telegram-direct-section">
            <h3 style="color: #ffffff; margin-bottom: 15px; font-size: 18px;">
                <i class="fab fa-telegram"></i> Start on Telegram
            </h3>
            <p style="color: #8892b0; margin-bottom: 20px; font-size: 14px;">
                Click below to start the bot and use your referral code automatically!
            </p>
            <a href="<?php echo htmlspecialchars($telegramLink); ?>" target="_blank" class="telegram-btn">
                <i class="fab fa-telegram"></i>
                Open Telegram Bot
            </a>
        </div>
        
        <!-- Social Share Buttons -->
        <div class="social-share-section">
            <h2 class="section-title">Share on Social Media</h2>
            <div class="share-buttons">
                <!-- Facebook -->
                <a href="#" onclick="shareOnFacebook(event)" class="share-btn facebook">
                    <i class="fab fa-facebook-f"></i>
                    <span>Facebook</span>
                </a>
                
                <!-- Telegram -->
                <a href="#" onclick="shareOnTelegram(event)" class="share-btn telegram">
                    <i class="fab fa-telegram"></i>
                    <span>Telegram</span>
                </a>
                
                <!-- WhatsApp -->
                <a href="#" onclick="shareOnWhatsApp(event)" class="share-btn whatsapp">
                    <i class="fab fa-whatsapp"></i>
                    <span>WhatsApp</span>
                </a>
                
                <!-- Twitter/X -->
                <a href="#" onclick="shareOnTwitter(event)" class="share-btn twitter">
                    <i class="fab fa-twitter"></i>
                    <span>Twitter/X</span>
                </a>
                
                <!-- LinkedIn -->
                <a href="#" onclick="shareOnLinkedIn(event)" class="share-btn linkedin">
                    <i class="fab fa-linkedin-in"></i>
                    <span>LinkedIn</span>
                </a>
                
                <!-- Reddit -->
                <a href="#" onclick="shareOnReddit(event)" class="share-btn reddit">
                    <i class="fab fa-reddit"></i>
                    <span>Reddit</span>
                </a>
                
                <!-- Pinterest -->
                <a href="#" onclick="shareOnPinterest(event)" class="share-btn pinterest">
                    <i class="fab fa-pinterest"></i>
                    <span>Pinterest</span>
                </a>
                
                <!-- Copy Link -->
                <button onclick="copyShareLink()" class="share-btn copy-link">
                    <i class="fas fa-link"></i>
                    <span>Copy Link</span>
                </button>
            </div>
        </div>
        
        <!-- Share Preview -->
        <div class="share-preview">
            <div class="preview-title">Preview of what will be shared:</div>
            <div class="preview-text" id="sharePreview"><?php echo htmlspecialchars($shareText); ?></div>
        </div>
        
        <?php else: ?>
        <div class="referral-code-box" style="border-color: #ef4444; background: rgba(239, 68, 68, 0.1);">
            <div style="color: #ef4444; font-size: 18px; text-align: center;">
                <i class="fas fa-exclamation-triangle"></i>
                <p style="margin-top: 10px;">No referral code found. Please log in to get your referral code.</p>
                <a href="login.php" style="color: #22c55e; text-decoration: none; margin-top: 15px; display: inline-block;">
                    Go to Login
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Copied!</span>
    </div>
    
    <script>
        // Share URLs and text
        const shareUrl = <?php echo json_encode($shareUrl); ?>;
        const telegramLink = <?php echo json_encode($telegramLink); ?>;
        const shareText = <?php echo json_encode($shareText); ?>;
        const shareTitle = <?php echo json_encode($shareTitle); ?>;
        const referralCode = <?php echo json_encode($referralCode); ?>;
        const logoUrl = <?php echo json_encode($logoUrl); ?>;
        
        // Copy referral code
        function copyReferralCode() {
            const code = referralCode;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(() => {
                    showToast('Referral code copied!');
                    document.getElementById('copyBtnText').textContent = 'Copied!';
                    setTimeout(() => {
                        document.getElementById('copyBtnText').textContent = 'Copy Code';
                    }, 2000);
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = code;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Referral code copied!');
            }
        }
        
        // Copy share link
        function copyShareLink() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(shareUrl).then(() => {
                    showToast('Share link copied!');
                });
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = shareUrl;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Share link copied!');
            }
        }
        
        // Share on Facebook
        function shareOnFacebook(e) {
            e.preventDefault();
            const url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`;
            window.open(url, 'facebook-share', 'width=600,height=400');
        }
        
        // Share on Telegram
        function shareOnTelegram(e) {
            e.preventDefault();
            // For Telegram web
            const url = `https://t.me/share/url?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(shareText)}`;
            window.open(url, 'telegram-share', 'width=600,height=400');
        }
        
        // Share on WhatsApp
        function shareOnWhatsApp(e) {
            e.preventDefault();
            const url = `https://wa.me/?text=${encodeURIComponent(shareText + '\n\n' + shareUrl)}`;
            window.open(url, 'whatsapp-share', 'width=600,height=400');
        }
        
        // Share on Twitter/X
        function shareOnTwitter(e) {
            e.preventDefault();
            const url = `https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(shareUrl)}`;
            window.open(url, 'twitter-share', 'width=600,height=400');
        }
        
        // Share on LinkedIn
        function shareOnLinkedIn(e) {
            e.preventDefault();
            const url = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl)}`;
            window.open(url, 'linkedin-share', 'width=600,height=400');
        }
        
        // Share on Reddit
        function shareOnReddit(e) {
            e.preventDefault();
            const url = `https://reddit.com/submit?title=${encodeURIComponent(shareTitle)}&text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(shareUrl)}`;
            window.open(url, 'reddit-share', 'width=600,height=400');
        }
        
        // Share on Pinterest
        function shareOnPinterest(e) {
            e.preventDefault();
            const url = `https://pinterest.com/pin/create/button/?url=${encodeURIComponent(shareUrl)}&media=${encodeURIComponent(logoUrl)}&description=${encodeURIComponent(shareDescription)}`;
            window.open(url, 'pinterest-share', 'width=600,height=400');
        }
        
        // Show toast notification
        function showToast(message) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMessage').textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
        
        // Native sharing (for mobile devices)
        function shareNative() {
            if (navigator.share) {
                navigator.share({
                    title: shareTitle,
                    text: shareText,
                    url: shareUrl
                }).then(() => {
                    console.log('Shared successfully');
                }).catch((error) => {
                    console.log('Error sharing', error);
                });
            }
        }
        
        // Check if native sharing is available
        if (navigator.share) {
            // Add native share button
            const shareButtons = document.querySelector('.share-buttons');
            if (shareButtons) {
                const nativeBtn = document.createElement('button');
                nativeBtn.className = 'share-btn copy-link';
                nativeBtn.innerHTML = '<i class="fas fa-share-alt"></i><span>Share</span>';
                nativeBtn.onclick = shareNative;
                shareButtons.appendChild(nativeBtn);
            }
        }
    </script>
</body>
</html>


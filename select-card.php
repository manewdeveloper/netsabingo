<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/game_functions.php';
require_once 'config/confirm_card_functions.php';
require_once 'config/timer_system.php';
require_once 'config/card_functions.php';
require_once 'config/pregenerated_card_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get game data from session (POST method)
if (!isset($_SESSION['current_game'])) {
    header("Location: betamount.php");
    exit();
}

$currentGame = $_SESSION['current_game'];
$gameId = $currentGame['game_id'];
$cardPrice = $currentGame['stake_amount'];
$possibleWin = $currentGame['possible_win'];

// Use timer data from session (passed from betamount.php)
$remainingSeconds = isset($currentGame['timer_target_time']) ? 
    max(0, $currentGame['timer_target_time'] - time()) : 50;
$gameStatus = $remainingSeconds > 0 ? 'waiting' : 'ready';

// Get game details and timer settings
$game = getGameByIdWithTimer($gameId);
$gameTimerSettings = getGameTimerSettings();
$allSelectedNumbers = getAllSelectedNumbers($gameId);
$userSelectedNumber = getUserSelectedNumber($gameId, $currentUser['id']);

// If timer expired, show game starting animation (handled by JavaScript)
if ($remainingSeconds <= 0) {
    // Don't redirect here - let JavaScript handle the animation and redirect
    $gameStatus = 'starting';
} else {
    // If no first_player_joined time, set it now and start timer
    if ($game) {
        try {
            $pdo = getPDOConnection();
            $sql = "UPDATE games SET first_player_joined = NOW() WHERE id = ? AND first_player_joined IS NULL";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId]);
        } catch (Exception $e) {
            error_log("Failed to update first_player_joined: " . $e->getMessage());
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'save_selection':
                $selectedNumber = (int)$_POST['number'];
                $success = saveSelectedNumber($gameId, $currentUser['id'], $selectedNumber);
                
                // Update session with current timer data for confirm-card.php
                $_SESSION['current_game']['timer_target_time'] = isset($currentGame['timer_target_time']) ? 
                    $currentGame['timer_target_time'] : (time() + $remainingSeconds);
                $_SESSION['current_game']['time_remaining'] = $remainingSeconds;
                
                echo json_encode(['success' => $success]);
                exit;
                
            case 'clear_selection':
                $success = clearUserSelection($gameId, $currentUser['id']);
                echo json_encode(['success' => $success]);
                exit;
                
            case 'confirm_selection':
                $selectedNumber = (int)$_POST['number'];
                
                // Validate card number range (1-150)
                if (!isValidCardNumber($selectedNumber)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid card number. Please select 1-150.']);
                    exit;
                }
                
                // Fetch pre-generated card data from database
                $cardData = getPregeneratedCardData($selectedNumber);
                if (!$cardData) {
                    echo json_encode(['success' => false, 'message' => 'Card not found in database. Please contact support.']);
                    exit;
                }
                
                // Use actual remaining time from this page for confirmation countdown
                $confirmationTime = max(0, $remainingSeconds);
                $_SESSION['current_game']['confirm_timer_target_time'] = time() + $confirmationTime;
                $_SESSION['current_game']['last_confirm_time_left'] = $confirmationTime;
                echo json_encode([
                    'success' => true, 
                    'message' => 'Card ready for confirmation',
                    'redirect_url' => "confirm-card.php?game=$gameId&stake=$cardPrice&possiblewin=$possibleWin&number=$selectedNumber&time=$confirmationTime"
                ]);
                exit;
                
            case 'auto_confirm_selection':
                $selectedNumber = (int)$_POST['number'];
                
                // Validate card number range (1-150)
                if (!isValidCardNumber($selectedNumber)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid card number. Please select between 1-150.'
                    ]);
                    exit;
                }
                
                // Check if timer has expired
                $currentTimer = getSynchronizedTimer($gameId);
                if ($currentTimer['time_remaining'] <= 0) {
                    echo json_encode([
                        'success' => false,
                        'time_expired' => true,
                        'message' => 'Time has expired. Game is starting...'
                    ]);
                    exit;
                }
                
                // Fetch pre-generated card from database
                $pregeneratedCard = getPregeneratedCardData($selectedNumber);
                if (!$pregeneratedCard) {
                    echo json_encode([
                        'success' => false,
                        'message' => "Card #$selectedNumber not found in database. Please contact support."
                    ]);
                    exit;
                }
                
                // Check if user already confirmed this card for this game
                $existingCard = getCardBySelectedNumber($gameId, $selectedNumber);
                
                if ($existingCard) {
                    // Card exists, redirect to display page
                    $confirmationTime = max(0, $remainingSeconds);
                    $_SESSION['current_game']['confirm_timer_target_time'] = time() + $confirmationTime;
                    $_SESSION['current_game']['last_confirm_time_left'] = $confirmationTime;
                    echo json_encode([
                        'success' => true, 
                        'message' => "Card #$selectedNumber found!",
                        'redirect_url' => "display-card.php?game=$gameId&stake=$cardPrice&possiblewin=$possibleWin&number=$selectedNumber&time=$confirmationTime&card_id=" . $existingCard['id']
                    ]);
                } else {
                    // Redirect to confirmation page with pre-generated card
                    $confirmationTime = max(0, $remainingSeconds);
                    $_SESSION['current_game']['confirm_timer_target_time'] = time() + $confirmationTime;
                    $_SESSION['current_game']['last_confirm_time_left'] = $confirmationTime;
                    echo json_encode([
                        'success' => true, 
                        'message' => "Card #$selectedNumber ready for confirmation",
                        'redirect_url' => "confirm-card.php?game=$gameId&stake=$cardPrice&possiblewin=$possibleWin&number=$selectedNumber&time=$confirmationTime"
                    ]);
                }
                exit;
                
            case 'get_other_selections':
                $selections = getAllSelectedNumbers($gameId);
                // Separate current user's selections and other players' selections
                $currentUserSelections = [];
                $otherSelections = [];
                
                foreach ($selections as $sel) {
                    if ($sel['user_id'] == $currentUser['id']) {
                        $currentUserSelections[] = $sel;
                    } else {
                        $otherSelections[] = $sel;
                    }
                }
                
                echo json_encode([
                    'success' => true, 
                    'current_user_selections' => $currentUserSelections,
                    'other_selections' => $otherSelections
                ]);
                exit;
                
            case 'clear_all_selections':
                // Clear all user selections for this game when timer expires
                try {
                    $pdo = getPDOConnection();
                    $sql = "DELETE FROM select_cards WHERE game_id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$gameId]);
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
                
            case 'check_confirmed_cards':
                // Check if user has any confirmed cards
                try {
                    $pdo = getPDOConnection();
                    $sql = "SELECT COUNT(*) as card_count FROM confirmed_cards WHERE game_id = ? AND user_id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$gameId, $currentUser['id']]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $hasConfirmedCards = $result['card_count'] > 0;
                    
                    echo json_encode([
                        'success' => true,
                        'has_confirmed_cards' => $hasConfirmedCards,
                        'card_count' => $result['card_count']
                    ]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
                
            case 'get_confirmed_cards_for_shading':
                // Get all confirmed cards for shading (current user green, others blue)
                try {
                    $confirmedCards = getConfirmedCardsForGame($gameId);
                    $currentUserConfirmed = [];
                    $otherUsersConfirmed = [];
                    
                    foreach ($confirmedCards as $card) {
                        if ($card['user_id'] == $currentUser['id']) {
                            $currentUserConfirmed[] = $card['selected_number'];
                        } else {
                            $otherUsersConfirmed[] = $card['selected_number'];
                        }
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'current_user_confirmed' => $currentUserConfirmed,
                        'other_users_confirmed' => $otherUsersConfirmed
                    ]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Select Your Card</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-grid: #e7edf4;
            --bg-button: #64748b;
            --bg-button-hover: #475569;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-button: #ffffff;
            --accent-green: #22c55e;
            --accent-blue: #3b82f6;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-card: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-button: 0 4px 16px rgba(0, 0, 0, 0.2);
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
            background: linear-gradient(135deg, #1e293b, #334155);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid var(--accent-green);
            z-index: 1000;
            padding: 16px 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-circle {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--accent-green), #10b981);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 20px;
            color: white;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.4);
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            gap: 32px;
            list-style: none;
        }

        .nav-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            padding: 8px 16px;
            border-radius: 8px;
            position: relative;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent-green);
            color: var(--accent-green);
        }

        .nav-link.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        /* Right Side Actions */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* Language Selector */
        .lang-selector {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lang-selector:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
        }

        /* User Profile */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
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
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            color: var(--bg-primary);
            border: 2px solid rgba(251, 191, 36, 0.3);
            padding: 12px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(251, 191, 36, 0.3);
        }

        .balance-btn:hover {
            background: linear-gradient(135deg, #f59e0b, #d97706);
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

        /* Main Content */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            width: 100%;
            max-width: 1000px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Card Price Banner - Desktop */
        .card-price-banner {
            background: #dee1e6;
            color: #1a202c;
            padding: 16px 24px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 1000px;
        }

        @media (max-width: 768px) {
            .card-price-banner {
                background: #dee1e6;
            }
        }

        .banner-left {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #1a202c;
            font-weight: 600;
        }

        .back-btn {
            display: none; /* Hide back button on desktop banner */
        }

        .stake-amount {
            color: #f30505ff;
            font-weight: 600;
            font-size: 16px;
        }

        .banner-center {
            display: none; /* Hide countdown on desktop banner */
        }

        .banner-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .shuffle-btn {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #eb4b0cff;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .shuffle-btn:hover {
            background: #f1f5f9;
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .possible-win {
            display: none; /* Hide on desktop banner */
        }

        .close-icon {
            display: none; /* Hide on desktop banner */
        }

        @media (max-width: 768px) {
            .back-btn {
                display: flex; /* Show back button on mobile */
            }
            .banner-center {
                display: flex; /* Show countdown on mobile */
            }
            .possible-win {
                display: block; /* Show on mobile */
            }
            .close-icon {
                display: block; /* Show on mobile */
            }
            .shuffle-btn {
                display: none; /* Hide shuffle on mobile */
            }
        }

        /* Number Grid Container - Desktop */
        .number-grid-container {
            background: #352e754f;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(130, 120, 228, 0.2);
            width: 100%;
            max-width: 1200px;
        }

        /* Number Grid - Desktop: 17 columns */
        .numbers-grid {
            display: grid;
            grid-template-columns: repeat(17, 1fr);
            gap: 6px;
            width: 100%;
        }

        @media (max-width: 768px) {
            .number-grid-container {
                background: #0f274b;
                padding: 16px;
            }
            .numbers-grid {
                grid-template-columns: repeat(10, 1fr);
                gap: 4px;
            }
        }

        .number-btn {
            aspect-ratio: 1;
           
            background: #e2e8f0;
            border: 2px solid #104488ff;
            border-radius: 6px;
            color: #1a202c;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
        }

        @media (max-width: 768px) {
            .number-btn {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 4px;
                font-size: 10px;
                min-height: 24px;
            }
        }

        .number-btn:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .number-btn.selected {
            background: var(--accent-green);
            color: white;
            font-weight: 600;
            transform: scale(1.05);
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.4);
            border-color: var(--accent-green);
        }

        .number-btn.current-user-selected {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            font-weight: 700;
            border-color: var(--accent-green);
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.6);
            position: relative;
            transform: scale(1.05);
            animation: confirmedPulse 2s infinite;
        }

        .number-btn.current-user-selected::after {
            content: '✓';
            position: absolute;
            top: 2px;
            right: 4px;
            font-size: 10px;
            font-weight: bold;
        }

        .number-btn.current-user-selected::before {
            content: 'CONFIRMED';
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 8px;
            font-weight: 600;
            color: var(--accent-green);
            background: rgba(34, 197, 94, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
            white-space: nowrap;
        }

        @keyframes confirmedPulse {
            0%, 100% { 
                box-shadow: 0 4px 16px rgba(34, 197, 94, 0.6);
                transform: scale(1.05);
            }
            50% { 
                box-shadow: 0 6px 20px rgba(34, 197, 94, 0.8);
                transform: scale(1.08);
            }
        }

        .number-btn.other-selected {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            font-weight: 600;
            opacity: 0.85;
            border-color: var(--accent-blue);
            pointer-events: none;
            position: relative;
            transform: scale(1.03);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.4);
        }

        .number-btn.other-selected::after {
            content: '👤';
            position: absolute;
            top: 2px;
            right: 2px;
            font-size: 8px;
        }

        .number-btn.other-selected::before {
            content: 'TAKEN';
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 8px;
            font-weight: 600;
            color: var(--accent-blue);
            background: rgba(59, 130, 246, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
            white-space: nowrap;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
            width: 100%;
            max-width: 500px;
        }

        .action-btn {
            background: var(--bg-button);
            color: var(--text-button);
            border: none;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .action-btn:hover {
            background: var(--bg-button-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
        }

        .action-btn.primary:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }

        /* Notification System */
        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            z-index: 2000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 350px;
            backdrop-filter: blur(10px);
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-success {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(22, 163, 74, 0.1));
            border-color: var(--accent-green);
        }

        .notification-success .notification-content i {
            color: var(--accent-green);
        }

        .notification-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border-color: var(--accent-red);
        }

        .notification-error .notification-content i {
            color: var(--accent-red);
        }

        .notification-info {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(37, 99, 235, 0.1));
            border-color: var(--accent-blue);
        }

        .notification-info .notification-content i {
            color: var(--accent-blue);
        }

        .notification-content span {
            color: var(--text-primary);
            font-size: 14px;
            font-weight: 500;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .numbers-grid {
                grid-template-columns: repeat(10, 1fr);
                gap: 6px;
            }
            
            .number-btn {
                font-size: 12px;
                min-height: 36px;
            }
            
            .card-price-banner {
                max-width: 100%;
            }
            
            .notification {
                right: 10px;
                max-width: 300px;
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
                margin-top: 64px;
                margin-bottom: 100px;
                padding: 0;
                background: #0a192f;
            }
            
            .content-container {
                padding: 0;
                max-width: 100%;
            }
            
            .card-price-banner {
                padding: 12px 20px;
                font-size: 16px;
                margin-bottom: 30px;
                flex-direction: column;
                gap: 12px;
            }
            
            .banner-left,
            .banner-center,
            .banner-right {
                width: 100%;
                justify-content: center;
            }
            
            /* Card Price Banner */
            .card-price-banner {
                position: relative;
                margin: 14px;
                background: #dee1e6;
                border-radius: 16px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
                padding: 16px;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 8px;
            }

            .banner-left,
            .banner-center,
            .banner-right {
                width: 100%;
                justify-content: center;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .back-btn {
                background: rgba(255, 255, 255, 0.9);
                color: #0f274b;
                border: 1px solid rgba(15, 39, 75, 0.2);
                padding: 8px 16px;
                border-radius: 8px;
                font-size: 14px;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .stake-amount {
                font-size: 20px;
                font-weight: 700;
                color: #22c55e;
            }

            .countdown-display {
                font-size: 18px;
                font-weight: 600;
                color: #ef4444;
            }

            .possible-win {
                font-size: 16px;
                font-weight: 600;
                color: #22c55e;
            }

            /* Number Grid Container */
            .number-grid-container {
                position: relative;
                margin: 8px;
                background: #0f274b;
                border-radius: 10px;
                padding: 16px;
                min-height: 363px;
            }
            
            .numbers-grid {
                display: grid;
                grid-template-columns: repeat(10, 1fr);
                gap: 4px;
                width: 100%;
            }
            
            .number-btn {
                aspect-ratio: 1;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 4px;
                color: #000000;
                font-family: 'Inter', sans-serif;
                font-size: 10px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s ease;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 24px;
                padding: 2px;
            }
            
            .action-buttons {
                margin: 16px;
                display: flex;
                flex-direction: column;
                gap: 12px;
                max-width: 100%;
            }

            .action-buttons button {
                width: 100%;
                padding: 14px;
                font-size: 16px;
                border-radius: 8px;
            }
            
            .notification {
                top: 80px;
                right: 10px;
                left: 10px;
                max-width: none;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            .card-price-banner {
                padding: 10px 16px;
                font-size: 14px;
            }
            
            .banner-left {
                flex-direction: column;
                gap: 8px;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
            
            .number-grid-container {
                padding: 12px;
                margin: 8px;
            }
            
            .numbers-grid {
                display: grid;
                grid-template-columns: repeat(10, 1fr);
                gap: 3px;
            }
            
            .number-btn {
                font-size: 9px;
                min-height: 22px;
                padding: 1px;
            }
            
            .action-btn {
                padding: 12px 20px;
                font-size: 14px;
            }
            
            .notification {
                top: 70px;
                padding: 12px 16px;
            }
            
            .notification-content {
                gap: 10px;
            }
            
            .notification-content span {
                font-size: 13px;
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

        /* Game Starting Animation Overlay */
        .game-starting-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(10, 25, 47, 0.98);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 30px;
        }

        .game-starting-overlay.show {
            display: flex;
        }

        .game-starting-text {
            font-size: 48px;
            font-weight: 700;
            color: var(--accent-green);
            text-transform: uppercase;
            letter-spacing: 4px;
            animation: fadeInOut 2s ease-in-out infinite;
            text-shadow: 0 0 30px rgba(34, 197, 94, 0.6);
        }

        .game-starting-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(34, 197, 94, 0.2);
            border-top-color: var(--accent-green);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes fadeInOut {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 1; }
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .game-starting-text {
                font-size: 32px;
                letter-spacing: 2px;
            }
        }
        /* Hide mobile elements on desktop by default */
        .mobile-header,
        .mobile-bottom-nav {
            display: none;
        }

    /* Mobile Responsive */
        @media (max-width: 768px) {
            /* Show mobile elements */
            .mobile-header,
            .mobile-bottom-nav {
                display: flex;
            }
            /* Remove scrollbar */
            html, body {
                overflow-x: hidden;
                -ms-overflow-style: none;
                scrollbar-width: none;
            }

            html::-webkit-scrollbar,
            body::-webkit-scrollbar {
                display: none;
                width: 0;
                height: 0;
            }

            /* Mobile Header */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                background: #1e3a5f;
                z-index: 999;
                padding: 16px 20px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .mobile-header-left {
                display: flex;
                align-items: center;
                gap: 16px;
            }
            
            .hamburger-btn {
                background: none;
                border: none;
                color: white;
                font-size: 24px;
                cursor: pointer;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-balance-display {
                font-family: 'Inter', sans-serif;
                font-size: 18px;
                font-weight: 700;
                color: white;
                letter-spacing: 0.5px;
            }
            
            .mobile-header-right {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            
            .mobile-lang-btn {
                background: none;
                border: none;
                color: white;
                font-size: 20px;
                cursor: pointer;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-profile-btn {
                background: none;
                border: none;
                cursor: pointer;
                padding: 0;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-user-avatar {
                width: 36px;
                height: 36px;
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: 600;
                color: var(--bg-primary);
                border: 2px solid rgba(255, 255, 255, 0.3);
            }
            
            /* Hide desktop header */
            header {
                display: none !important;
            }

            /* Side Drawer Menu */
            .side-drawer {
                position: fixed;
                top: 0;
                left: -280px;
                width: 223px;
                height: 100vh;
                background: #172a45;
                z-index: 2001;
                padding: 102px 0 20px 0;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
                transition: left 0.3s ease;
                overflow-y: auto;
                display: block;
            }
            
            .side-drawer.open {
                left: 0;
            }
            
            .drawer-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.7);
                z-index: 2000;
                display: none;
                backdrop-filter: blur(2px);
            }
            
            .drawer-overlay.active {
                display: block;
            }
            
            .drawer-menu-item {
                padding: 16px 24px;
                display: flex;
                align-items: center;
                justify-content: left;
                color: #565d6d;
                background: transparent;
                text-decoration: none;
                font-family: 'Inter', sans-serif;
                font-size: 14px;
                line-height: 22px;
                font-weight: 400;
                gap: 8px;
                cursor: pointer;
                white-space: nowrap;
                border: none;
                width: 100%;
                position: relative;
                transition: all 0.2s ease;
            }
            
            .drawer-menu-item:hover,
            .drawer-menu-item.active {
                font-weight: 700;
                color: #193ce6;
                background: transparent;
            }
            
            .drawer-menu-item.active::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 4px;
                height: 100%;
                background: #193ce6;
                border-radius: 0;
            }
            
            .drawer-menu-item i {
                width: 24px;
                height: 24px;
                font-size: 18px;
                text-align: center;
            }
            
            .drawer-divider {
                height: 1px;
                background: rgba(255, 255, 255, 0.1);
                margin: 12px 24px;
            }
            
            /* Mobile Bottom Navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 8px;
                left: 8px;
                right: 8px;
                background: #172a45;
                z-index: 1000;
                padding: 16px 0;
                border-radius: 16px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
                display: flex;
                justify-content: space-around;
                align-items: center;
            }
            
            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 2px 19.3px;
                flex: 1 1 0px;
                background: transparent;
                border: none;
                transition: all 0.2s ease;
                position: relative;
                text-decoration: none;
                cursor: pointer;
            }
            
            .mobile-nav-item.active .mobile-nav-icon {
                color: #22c55e;
            }
            
            .mobile-nav-icon {
                width: 24px;
                height: 24px;
                font-size: 24px;
                color: #565d6d;
                transition: color 0.2s ease;
            }
            
            .mobile-nav-item:hover .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.8);
            }
            
            .mobile-nav-text {
                display: none;
            }
            
            .mobile-nav-item.active .mobile-nav-text {
                color: white;
            }
            
            /* Mobile Balance Display */
            .mobile-balance {
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                color: var(--bg-primary);
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 4px;
                cursor: pointer;
            }
            
            .mobile-balance:hover {
                background: linear-gradient(135deg, #f59e0b, #d97706);
            }
            
            main {
                margin-top: 60px !important;
                margin-bottom: 80px !important;
                padding: 40px 20px;
            }
        }

        @media (max-width: 480px) {
            .mobile-nav-text {
                font-size: 10px;
            }
            
            .mobile-nav-item {
                min-width: 50px;
                padding: 6px 8px;
            }
            
            .mobile-nav-icon {
                font-size: 16px;
            }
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
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="leaderboard.php" class="nav-link active">Leaderboards</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="referrals.php" class="nav-link">Referrals</a></li>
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
                        <a href="wallet.php" class="profile-menu-item">Wallet</a>
                        <a href="profile.php" class="profile-menu-item">Profile</a>
                        <a href="history.php" class="profile-menu-item">History</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn" onclick="goToWallet()">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

  <!-- Mobile Header -->
    <div class="mobile-header">
        <!-- Left Side -->
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-balance-display">ETB <?php echo number_format($balance, 2); ?></div>
        </div>

        <!-- Right Side -->
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()" aria-label="Change language">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="goToProfile()" aria-label="Profile">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Side Drawer Menu -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="side-drawer" id="sideDrawer">
        <a href="home.php" class="drawer-menu-item active">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-play-circle"></i>
            <span>How to play</span>
        </a>
        <a href="history.php" class="drawer-menu-item">
            <i class="fas fa-history"></i>
            <span>History</span>
        </a>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-question-circle"></i>
            <span>help</span>
        </a>
        <div class="drawer-divider"></div>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-user-shield"></i>
            <span>Change moderator</span>
        </a>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        <a href="logout.php" class="drawer-menu-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Game Starting Overlay -->
    <div class="game-starting-overlay" id="gameStartingOverlay">
        <div class="game-starting-text">Game Starting...</div>
        <div class="game-starting-spinner"></div>
    </div>

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Card Price Banner -->
            <div class="card-price-banner">
                <div class="banner-left">
                    <button class="back-btn" onclick="goBack()">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back</span>
                    </button>
                    <span><?php echo $cardPrice; ?> Birr Per Card</span>
                </div>
                <div class="banner-center">
                    <div class="countdown-display" id="countdownTimer">
                        <?php echo floor($remainingSeconds / 60); ?>:<?php echo str_pad($remainingSeconds % 60, 2, '0', STR_PAD_LEFT); ?>
                    </div>
                </div>
                <div class="banner-right">
                    <span class="possible-win">Win: <?php echo $possibleWin; ?> ETB</span>
                    <button class="shuffle-btn" onclick="shuffleNumbers()" title="Shuffle">
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                    <i class="fas fa-times close-icon" onclick="resetSelection()"></i>
                </div>
            </div>

            <!-- Number Grid Container -->
            <div class="number-grid-container">
                <div class="numbers-grid" id="numbersGrid">
                    <!-- Numbers 1-150 will be generated by JavaScript -->
                </div>
            </div>
        </div>
    </main>
      <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Trophy -->
        <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Chart/Stats -->
        <a href="game.php" class="mobile-nav-item active" aria-label="Game" aria-current="page">
            <i class="fas fa-chart-line mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Gift -->
        <a href="referrals.php" class="mobile-nav-item" aria-label="Referrals">
            <i class="fas fa-gift mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Phone -->
        <a href="contact.php" class="mobile-nav-item" aria-label="Contact">
            <i class="fas fa-phone mobile-nav-icon" aria-hidden="true"></i>
        </a>
    </nav>

    <script>
        // Go back function
        function goBack() {
            window.location.href = 'game.php?game=<?php echo $gameId; ?>&stake=<?php echo $cardPrice; ?>&possiblewin=<?php echo $possibleWin; ?>';
        }

        // Shuffle numbers function
        function shuffleNumbers() {
            const grid = document.getElementById('numbersGrid');
            const buttons = Array.from(grid.querySelectorAll('.number-btn'));
            const numbers = buttons.map(btn => parseInt(btn.textContent));
            
            // Shuffle array
            for (let i = numbers.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [numbers[i], numbers[j]] = [numbers[j], numbers[i]];
            }
            
            // Update button text and onclick handlers
            buttons.forEach((btn, index) => {
                const num = numbers[index];
                btn.textContent = num;
                btn.onclick = () => selectNumber(btn, num);
            });
        }

        // Reset selection function
        function resetSelection() {
            document.querySelectorAll('.number-btn.selected').forEach(btn => {
                btn.classList.remove('selected');
            });
        }

        // Side Drawer Toggle
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
            
            // Prevent body scroll when drawer is open
            if (drawer.classList.contains('open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        // Countdown timer
        let timeLeft = <?php echo $remainingSeconds; ?>;
        const countdownElement = document.getElementById('countdownTimer');
        let timerExpired = false;
        let timerInterval = null;

        console.log('Timer initialized with:', timeLeft, 'seconds');

        function updateCountdown() {
            console.log('Updating countdown, timeLeft:', timeLeft);
            
            if (timeLeft > 0) {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                timeLeft--;
            } else if (!timerExpired) {
                // Timer just reached zero
                console.log('Timer reached zero - clearing selections and showing game starting animation');
                timerExpired = true;
                countdownElement.textContent = '0:00';
                countdownElement.style.color = '#ef4444';
                
                // Clear the interval
                if (timerInterval) {
                    clearInterval(timerInterval);
                }
                
                // Clear all user selections
                clearAllSelections();
                
                // Show game starting animation and redirect to game.php
                showGameStartingAnimation();
            }
        }
        
        // Clear all user selections when timer expires
        function clearAllSelections() {
            console.log('Clearing all user selections');
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=clear_all_selections'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('All selections cleared successfully');
                    // Immediately clear all selection styling from UI
                    document.querySelectorAll('.number-btn.selected, .number-btn.current-user-selected, .number-btn.other-selected').forEach(btn => {
                        btn.classList.remove('selected', 'current-user-selected', 'other-selected');
                        btn.disabled = false;
                        btn.style.pointerEvents = '';
                        btn.style.cursor = '';
                        // Reset button text in case it was changed
                        const number = Array.from(btn.parentNode.children).indexOf(btn) + 1;
                        btn.textContent = number;
                    });
                } else {
                    console.log('Failed to clear selections');
                }
            })
            .catch(error => {
                console.error('Error clearing selections:', error);
            });
        }
        
        // Show game starting animation
        function showGameStartingAnimation() {
            console.log('Showing game starting animation');
            const overlay = document.getElementById('gameStartingOverlay');
            overlay.classList.add('show');
            
            // Check if user has confirmed any cards
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=check_confirmed_cards'
            })
            .then(response => response.json())
            .then(data => {
                console.log('Confirmed cards check:', data);
                
                // Redirect after 3 seconds
                setTimeout(() => {
                    if (data.success && data.has_confirmed_cards) {
                        // User has confirmed cards - go to game
                        console.log(`User has ${data.card_count} confirmed card(s) - redirecting to game.php`);
                        window.location.href = 'game.php';
                    } else {
                        // User has no confirmed cards - go back to bet amount
                        console.log('User has no confirmed cards - redirecting to betamount.php');
                        window.location.href = 'betamount.php';
                    }
                }, 3000);
            })
            .catch(error => {
                console.error('Error checking confirmed cards:', error);
                // Default to betamount.php on error
                setTimeout(() => {
                    window.location.href = 'betamount.php';
                }, 3000);
            });
        }

        // Initial display and start timer
        if (timeLeft > 0) {
            console.log('Starting timer with', timeLeft, 'seconds');
            updateCountdown(); // Show initial time immediately
            timerInterval = setInterval(updateCountdown, 1000);
        } else {
            console.log('Timer is at zero or less, showing 0:00');
            countdownElement.textContent = '0:00';
            countdownElement.style.color = '#ef4444';
            timerExpired = true;
        }

        // Generate numbers 1-150
        function generateNumbers() {
            const grid = document.getElementById('numbersGrid');
            grid.innerHTML = '';
            
            for (let i = 1; i <= 150; i++) {
                const button = document.createElement('button');
                button.className = 'number-btn';
                button.textContent = i;
                button.onclick = () => selectNumber(button, i);
                grid.appendChild(button);
            }
        }

        // Single number selection with automatic redirect
        function selectNumber(button, number) {
            // Check if button is disabled (confirmed card)
            if (button.disabled || button.style.pointerEvents === 'none') {
                if (button.classList.contains('current-user-selected')) {
                    showNotification('You have already confirmed this card!', 'info');
                } else if (button.classList.contains('other-selected')) {
                    showNotification('This card has been taken by another player!', 'error');
                }
                return;
            }

            // Clear any previous selection
            document.querySelectorAll('.number-btn.selected').forEach(btn => {
                btn.classList.remove('selected');
            });

            // Select the new number and immediately shade it green for current user
            button.classList.add('selected', 'current-user-selected');

            // Add selection animation
            button.style.transform = 'scale(0.95)';
            setTimeout(() => {
                button.style.transform = '';
            }, 100);

            // Check time remaining
            if (timeLeft <= 0) {
                showNotification('Time has expired. Please select a new game.', 'error');
                setTimeout(() => {
                    window.location.href = 'betamount.php';
                }, 2000);
                return;
            }

            // Show loading state
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            // Save selection and redirect to confirmation page
            saveSelectionAndRedirect(number);
        }

        // Save selection and redirect to confirmation page
        function saveSelectionAndRedirect(number) {
            console.log('Saving selection and redirecting:', number);
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=auto_confirm_selection&number=${number}`
            })
            .then(response => response.json())
            .then(data => {
                console.log('Auto confirm response:', data);
                if (data.success) {
                    showNotification(`Number ${number} selected! Redirecting...`, 'success');
                    // Redirect to the confirmation page
                    setTimeout(() => {
                        window.location.href = data.redirect_url;
                    }, 1000);
                } else if (data.time_expired) {
                    // Time has expired - show game starting animation
                    showNotification('Time expired! Game is starting...', 'info');
                    setTimeout(() => {
                        showGameStartingAnimation();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Failed to process selection', 'error');
                    // Reset button state on error
                    const button = document.querySelector(`.number-btn:nth-child(${number})`);
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = number;
                        button.classList.remove('selected');
                    }
                }
            })
            .catch(error => {
                console.error('Error processing selection:', error);
                showNotification('Connection error', 'error');
                // Reset button state on error
                const button = document.querySelector(`.number-btn:nth-child(${number})`);
                if (button) {
                    button.disabled = false;
                    button.innerHTML = number;
                    button.classList.remove('selected');
                }
            });
        }

        // Save selection to backend
        function saveSelectionToBackend(number) {
            console.log('Saving selection:', number);
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=save_selection&number=${number}`
            })
            .then(response => response.json())
            .then(data => {
                console.log('Save selection response:', data);
                if (data.success) {
                    console.log('Selection saved successfully');
                } else {
                    console.log('Failed to save selection, but keeping UI selection');
                    // Don't show error notification - allow user to change selection
                    // showNotification('Failed to save selection', 'error');
                }
            })
            .catch(error => {
                console.error('Error saving selection:', error);
                // Don't show error notification - allow user to change selection
                // showNotification('Connection error', 'error');
            });
        }

        // Load current user's and other players' selections and confirmed cards
        function loadOtherSelections() {
            // Load regular selections
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_other_selections'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Clear previous shading
                    document.querySelectorAll('.number-btn.other-selected, .number-btn.current-user-selected').forEach(btn => {
                        btn.classList.remove('other-selected', 'current-user-selected');
                    });

                    // Apply green shading to current user's selections
                    if (data.current_user_selections) {
                        data.current_user_selections.forEach(selection => {
                            const button = document.querySelector(`.number-btn:nth-child(${selection.selected_number})`);
                            if (button) {
                                button.classList.add('current-user-selected');
                            }
                        });
                    }

                    // Apply blue shading to other players' selections
                    if (data.other_selections) {
                        data.other_selections.forEach(selection => {
                            const button = document.querySelector(`.number-btn:nth-child(${selection.selected_number})`);
                            if (button) {
                                button.classList.add('other-selected');
                            }
                        });
                    }

                    // Disable buttons for other players' selections to prevent selection
                    if (data.other_selections) {
                        data.other_selections.forEach(selection => {
                            const button = document.querySelector(`.number-btn:nth-child(${selection.selected_number})`);
                            if (button && !button.classList.contains('current-user-selected')) {
                                button.disabled = true;
                                button.style.pointerEvents = 'none';
                                button.style.cursor = 'not-allowed';
                            }
                        });
                    }

                    // Ensure current user's selections are enabled
                    if (data.current_user_selections) {
                        data.current_user_selections.forEach(selection => {
                            const button = document.querySelector(`.number-btn:nth-child(${selection.selected_number})`);
                            if (button) {
                                button.disabled = false;
                                button.style.pointerEvents = '';
                                button.style.cursor = '';
                            }
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Error loading selections:', error);
            });

            // Load confirmed cards for permanent shading
            loadConfirmedCardsForShading();
        }
        
        // Load confirmed cards for shading (green for current user, blue for others)
        function loadConfirmedCardsForShading() {
            fetch('select-card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_confirmed_cards_for_shading'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Apply permanent green shading to current user's confirmed cards
                    if (data.current_user_confirmed) {
                        data.current_user_confirmed.forEach(number => {
                            const button = document.querySelector(`.number-btn:nth-child(${number})`);
                            if (button) {
                                button.classList.add('current-user-selected');
                                // Disable interaction with confirmed cards
                                button.style.pointerEvents = 'none';
                                button.style.cursor = 'not-allowed';
                            }
                        });
                    }
                    
                    // Apply permanent blue shading to other users' confirmed cards
                    if (data.other_users_confirmed) {
                        data.other_users_confirmed.forEach(number => {
                            const button = document.querySelector(`.number-btn:nth-child(${number})`);
                            if (button) {
                                button.classList.add('other-selected');
                                // Disable interaction with taken cards
                                button.style.pointerEvents = 'none';
                                button.style.cursor = 'not-allowed';
                            }
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Error loading confirmed cards for shading:', error);
            });
        }

        // Notification system
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            const existingNotification = document.querySelector('.notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-content">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;
            
            // Add to page
            document.body.appendChild(notification);
            
            // Show animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            // Auto hide after 3 seconds
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 300);
            }, 3000);
        }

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

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                clearSelection();
            }
        });

        // Sync timer with server (only if timer is not running or expired)
        function syncTimerWithServer() {
            // Don't sync if timer is actively running
            if (timeLeft > 0 && !timerExpired) {
                console.log('Timer is running, skipping server sync');
                return;
            }
            
            fetch('game-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=get_timer&game_id=<?php echo $gameId; ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.time_remaining >= 0) {
                    console.log('Server sync received time:', data.time_remaining);
                    // Only update if local timer is expired or not running
                    if (timeLeft <= 0 || timerExpired) {
                        timeLeft = data.time_remaining;
                        timerExpired = false;
                        console.log('Restarting timer with server time:', timeLeft);
                        updateCountdown();
                        if (!timerInterval) {
                            timerInterval = setInterval(updateCountdown, 1000);
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error syncing timer:', error);
            });
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            generateNumbers();
            
            // Load confirmed cards for shading immediately
            loadConfirmedCardsForShading();
            
            // Check if returning from confirm-card page with success
            const urlParams = new URLSearchParams(window.location.search);
            const confirmedNumber = urlParams.get('confirmed');
            if (confirmedNumber) {
                showNotification(`Card #${confirmedNumber} confirmed successfully! You can select another number.`, 'success');
                // Clean URL
                window.history.replaceState({}, document.title, window.location.pathname);
                // Reload confirmed cards after returning
                setTimeout(loadConfirmedCardsForShading, 500);
            }
            
            // Check if game is starting (timer expired on page load)
            <?php if ($gameStatus === 'starting'): ?>
                console.log('Game status is starting - showing animation');
                showGameStartingAnimation();
                return; // Don't initialize timer or other features
            <?php endif; ?>
            
            // Don't sync immediately - let local timer run
            console.log('Page loaded, using local timer');
            
            // Sync timer only if local timer fails (every 10 seconds instead of 5)
            setInterval(syncTimerWithServer, 10000);
            
            // Load other players' selections immediately
            loadOtherSelections();

            // Refresh other players' selections every 1 second for immediate feedback
            setInterval(loadOtherSelections, 1000);
            
            // Refresh confirmed cards every 5 seconds
            setInterval(loadConfirmedCardsForShading, 5000);
            
            // Load user's existing selection if any
            <?php if ($userSelectedNumber): ?>
                const existingButton = document.querySelector(`.number-btn:nth-child(<?php echo $userSelectedNumber; ?>)`);
                if (existingButton) {
                    existingButton.classList.add('selected');
                }
            <?php endif; ?>
        });

        // Enhanced keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key >= '1' && event.key <= '9') {
                // Quick number selection with number keys
                const num = parseInt(event.key);
                const btn = document.querySelector(`.number-btn:nth-child(${num})`);
                if (btn) {
                    selectNumber(btn, num);
                }
            }
        });

        // Touch support for mobile
        let touchStartX = 0;
        let touchStartY = 0;

        document.addEventListener('touchstart', function(event) {
            touchStartX = event.touches[0].clientX;
            touchStartY = event.touches[0].clientY;
        });

        document.addEventListener('touchend', function(event) {
            const touchEndX = event.changedTouches[0].clientX;
            const touchEndY = event.changedTouches[0].clientY;
            const deltaX = touchEndX - touchStartX;
            const deltaY = touchEndY - touchStartY;
            
            // Swipe left to go back
            if (Math.abs(deltaX) > Math.abs(deltaY) && deltaX > 50) {
                goBack();
            }
        });
    </script>


 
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

    // Mobile Menu Toggle
    function toggleMobileMenu() {
        // Create mobile menu overlay if it doesn't exist
        let mobileMenu = document.getElementById('mobileMenuOverlay');
        if (!mobileMenu) {
            mobileMenu = document.createElement('div');
            mobileMenu.id = 'mobileMenuOverlay';
            mobileMenu.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.9);
                z-index: 2000;
                display: none;
                padding: 60px 20px;
            `;
            
            mobileMenu.innerHTML = `
                <div style="display: flex; flex-direction: column; gap: 20px; max-width: 300px; margin: 0 auto;">
                    <a href="home.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Home</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Contact</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Leaderboard</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">How To Play</a>
                    <a href="referral.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Referral</a>
                    <a href="wallet.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Wallet</a>
                    <a href="profile.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Profile</a>
                    <a href="history.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">History</a>
                    <a href="logout.php" style="color: #ef4444; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(239,68,68,0.1); border-radius: 8px;">Log out</a>
                    <button onclick="toggleMobileMenu()" style="background: var(--accent-green); color: white; border: none; padding: 15px; border-radius: 8px; font-size: 18px; cursor: pointer;">Close</button>
                </div>
            `;
            document.body.appendChild(mobileMenu);
        }
        
        mobileMenu.style.display = mobileMenu.style.display === 'none' ? 'block' : 'none';
    }

    // Go to Wallet (Mobile Balance Click)
    function goToWallet() {
        window.location.href = 'wallet.php';
    }

    // Go to Referral (Mobile Referral Click)
    function goToReferral() {
        window.location.href = 'referral.php';
    }

    // Go to Profile (Mobile Profile Click)
    function goToProfile() {
        window.location.href = 'profile.php';
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const profileDropdown = document.querySelector('.profile-dropdown');
        if (!profileDropdown.contains(event.target)) {
            document.getElementById('profileMenu').style.display = 'none';
        }
    });
    </script>
</body>
</html>


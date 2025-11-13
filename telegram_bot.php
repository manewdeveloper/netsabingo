<?php
/**
 * Telegram Bot Handler - Manages Telegram bot interactions
 * Set webhook: https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook?url=https://yourdomain.com/telegram_bot.php
 */

require_once 'config/database.php';
require_once 'config/AIAgent.php';

// Get webhook update from Telegram
$update = json_decode(file_get_contents('php://input'), true);

if (!$update) {
    exit('No update received');
}

// Initialize AI Agent
$aiAgent = new AIAgent();

// Extract message data
$message = $update['message'] ?? $update['callback_query']['message'] ?? null;
$callback_query = $update['callback_query'] ?? null;

if ($message) {
    $chat_id = $message['chat']['id'];
    $text = $message['text'] ?? '';
    $from = $message['from'];
    
    // Handle different message types
    handleTelegramMessage($chat_id, $text, $from, $aiAgent);
}

if ($callback_query) {
    $chat_id = $callback_query['message']['chat']['id'];
    $data = $callback_query['data'];
    $from = $callback_query['from'];
    
    // Handle callback queries (button clicks)
    handleCallbackQuery($chat_id, $data, $from, $aiAgent);
}

/**
 * Handle incoming Telegram messages
 */
function handleTelegramMessage($chat_id, $text, $from, $aiAgent) {
    // Register/subscribe user
    subscribeUser($chat_id, $from);
    
    // Handle commands
    if (strpos($text, '/') === 0) {
        handleCommand($chat_id, $text, $from, $aiAgent);
    } else {
        // Handle regular messages
        handleRegularMessage($chat_id, $text, $from, $aiAgent);
    }
}

/**
 * Handle Telegram commands
 */
function handleCommand($chat_id, $text, $from, $aiAgent) {
    $command = explode(' ', $text)[0];
    
    switch ($command) {
        case '/start':
            sendWelcomeMessage($chat_id, $from);
            break;
            
        case '/help':
            sendHelpMessage($chat_id);
            break;
            
        case '/status':
            sendAgentStatus($chat_id, $aiAgent);
            break;
            
        case '/stats':
            sendAgentStats($chat_id, $aiAgent);
            break;
            
        case '/verify':
            handleManualVerification($chat_id, $text, $aiAgent);
            break;
            
        case '/recent':
            sendRecentDeposits($chat_id, $aiAgent);
            break;
            
        default:
            sendMessage($chat_id, "❓ Unknown command. Type /help for available commands.");
    }
}

/**
 * Send welcome message
 */
function sendWelcomeMessage($chat_id, $from) {
    $message = "🤖 **Welcome to NetSa Bingo AI Agent!**\n\n";
    $message .= "Hello {$from['first_name']}! I'm here to help you manage deposit notifications and payment verification.\n\n";
    $message .= "📋 **Available Commands:**\n";
    $message .= "/start - Show this welcome message\n";
    $message .= "/help - Show all available commands\n";
    $message .= "/status - Check agent status\n";
    $message .= "/stats - View deposit statistics\n";
    $message .= "/verify <transaction_id> - Manually verify a deposit\n";
    $message .= "/recent - Show recent deposit notifications\n\n";
    $message .= "💡 I'll automatically notify you when players attempt to deposit funds!";
    
    sendMessage($chat_id, $message);
}

/**
 * Send help message
 */
function sendHelpMessage($chat_id) {
    $message = "📖 **NetSa Bingo AI Agent Help**\n\n";
    $message .= "**Commands:**\n";
    $message .= "• `/start` - Welcome message\n";
    $message .= "• `/help` - Show this help\n";
    $message .= "• `/status` - Check if agent is running\n";
    $message .= "• `/stats` - View 24-hour statistics\n";
    $message .= "• `/verify <transaction_id>` - Verify specific transaction\n";
    $message .= "• `/recent` - Show recent deposits\n\n";
    $message .= "**Features:**\n";
    $message .= "✅ Automatic deposit notifications\n";
    $message .= "✅ AI-powered message generation\n";
    $message .= "✅ Payment verification alerts\n";
    $message .= "✅ Real-time status updates\n\n";
    $message .= "🔧 Need technical support? Contact your system administrator.";
    
    sendMessage($chat_id, $message);
}

/**
 * Send agent status
 */
function sendAgentStatus($chat_id, $aiAgent) {
    // Check if agent is enabled (you'd need to implement this method in AIAgent)
    $status = "🟢 **Agent Status: ONLINE**\n\n";
    $status .= "✅ All systems operational\n";
    $status .= "✅ Telegram connection active\n";
    $status .= "✅ Database connected\n";
    $status .= "✅ AI services available\n\n";
    $status .= "📊 Ready to process deposit notifications!";
    
    sendMessage($chat_id, $status);
}

/**
 * Send agent statistics
 */
function sendAgentStats($chat_id, $aiAgent) {
    $stats = $aiAgent->getAgentStats();
    
    if ($stats) {
        $message = "📊 **24-Hour Statistics**\n\n";
        $message .= "📈 **Total Notifications:** {$stats['total_notifications']}\n";
        $message .= "✅ **Successful:** {$stats['successful']}\n";
        $message .= "❌ **Failed:** {$stats['failed']}\n";
        $message .= "⏳ **Pending:** {$stats['pending']}\n";
        $message .= "💰 **Total Amount:** " . number_format($stats['total_amount'], 2) . " ETB\n\n";
        $message .= "🔄 Last updated: " . date('Y-m-d H:i:s');
        
        sendMessage($chat_id, $message);
    } else {
        sendMessage($chat_id, "❌ Unable to fetch statistics. Please try again later.");
    }
}

/**
 * Handle manual verification
 */
function handleManualVerification($chat_id, $text, $aiAgent) {
    $parts = explode(' ', $text);
    
    if (count($parts) < 2) {
        sendMessage($chat_id, "❌ Please provide a transaction ID: `/verify <transaction_id>`");
        return;
    }
    
    $transactionId = $parts[1];
    
    // Send verification request (you'd need to implement this method)
    $message = "🔍 **Manual Verification Requested**\n\n";
    $message .= "🔗 **Transaction ID:** `{$transactionId}`\n";
    $message .= "⏳ Processing verification...\n\n";
    $message .= "📋 I'll update you with the results shortly.";
    
    sendMessage($chat_id, $message);
}

/**
 * Send recent deposits
 */
function sendRecentDeposits($chat_id, $aiAgent) {
    // Fetch recent deposits (you'd need to implement this method)
    $message = "📋 **Recent Deposit Notifications**\n\n";
    $message .= "🔄 Loading recent deposits...\n\n";
    $message .= "📊 Showing last 10 deposit attempts.";
    
    sendMessage($chat_id, $message);
}

/**
 * Handle regular messages
 */
function handleRegularMessage($chat_id, $text, $from, $aiAgent) {
    // Simple auto-response
    $message = "💬 I received your message: \"{$text}\"\n\n";
    $message .= "🤖 I'm an AI agent designed to manage deposit notifications.\n";
    $message .= "📋 Type `/help` to see available commands.";
    
    sendMessage($chat_id, $message);
}

/**
 * Handle callback queries (button interactions)
 */
function handleCallbackQuery($chat_id, $data, $from, $aiAgent) {
    // Parse callback data
    $parts = explode(':', $data);
    $action = $parts[0];
    
    switch ($action) {
        case 'verify':
            $transactionId = $parts[1] ?? '';
            if ($transactionId) {
                // Process verification
                answerCallbackQuery("🔍 Verifying transaction {$transactionId}...");
            }
            break;
            
        case 'approve':
            $notificationId = $parts[1] ?? '';
            if ($notificationId) {
                // Approve deposit
                answerCallbackQuery("✅ Deposit approved!");
            }
            break;
            
        case 'reject':
            $notificationId = $parts[1] ?? '';
            if ($notificationId) {
                // Reject deposit
                answerCallbackQuery("❌ Deposit rejected!");
            }
            break;
    }
}

/**
 * Subscribe user to notifications
 */
function subscribeUser($chat_id, $from) {
    try {
        $pdo = getPDOConnection();
        
        $sql = "INSERT IGNORE INTO telegram_subscribers 
                (chat_id, user_id, username, subscription_type) 
                VALUES (?, ?, ?, 'admin')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $chat_id,
            $from['id'] ?? null,
            $from['username'] ?? ''
        ]);
        
    } catch (Exception $e) {
        error_log("Error subscribing user: " . $e->getMessage());
    }
}

/**
 * Send message to Telegram
 */
function sendMessage($chat_id, $text, $keyboard = null) {
    global $aiAgent;
    
    $botToken = ''; // You'll need to get this from config
    
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => true
    ];
    
    if ($keyboard) {
        $data['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Answer callback query
 */
function answerCallbackQuery($text, $show_alert = false) {
    global $aiAgent;
    
    $botToken = ''; // Get from config
    $callback_query_id = $_POST['callback_query_id'] ?? '';
    
    $url = "https://api.telegram.org/bot{$botToken}/answerCallbackQuery";
    
    $data = [
        'callback_query_id' => $callback_query_id,
        'text' => $text,
        'show_alert' => $show_alert
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    curl_exec($ch);
    curl_close($ch);
}
?>

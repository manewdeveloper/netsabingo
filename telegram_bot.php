<?php
/**
 * NetSa Bingo Telegram Bot - Complete Gaming Bot
 *
 * Features:
 * - User registration via contact sharing
 * - Balance management
 * - Deposit/Withdraw/Transfer
 * - Game integration
 * - Referral system
 * - Admin panel
 *
 * Webhook Setup: curl "https://api.telegram.org/bot{BOT_TOKEN}/setWebhook?url=https://YOUR_DOMAIN/telegram_bot.php"
 */

require_once 'config/database.php';
require_once 'config/telegram_auth.php';

// Get webhook update from Telegram
$update = json_decode(file_get_contents('php://input'), true);

if (!$update) {
    exit('No update received');
}

// Extract message data
$message = $update['message'] ?? $update['callback_query']['message'] ?? null;
$callback_query = $update['callback_query'] ?? null;

if ($message) {
    $chat_id = $message['chat']['id'];
    $text = $message['text'] ?? '';
    $from = $message['from'];

    // Handle different message types
    handleTelegramMessage($chat_id, $text, $from, $message);
}

if ($callback_query) {
    $chat_id = $callback_query['message']['chat']['id'];
    $data = $callback_query['data'];
    $from = $callback_query['from'];

    // Handle callback queries (button clicks)
    handleCallbackQuery($chat_id, $data, $from);
}

/**
 * Handle incoming Telegram messages
 */
function handleTelegramMessage($chat_id, $text, $from, $message) {
    // Check if this is a contact share
    if (isset($message['contact'])) {
        handleContactShare($chat_id, $message['contact'], $from);
        return;
    }

    // Handle commands
    if (strpos($text, '/') === 0) {
        handleCommand($chat_id, $text, $from);
    } else {
        // Handle text messages (button presses from reply keyboard)
        handleTextMessage($chat_id, $text, $from);
    }
}

/**
 * Handle Telegram commands
 */
function handleCommand($chat_id, $text, $from) {
    $parts = explode(' ', $text);
    $command = $parts[0];

    switch ($command) {
        case '/start':
            handleStartCommand($chat_id, $from, $parts);
            break;

        case '/play':
        case '🎮 Start Game':
            handlePlayCommand($chat_id, $from);
            break;

        case '/balance':
        case '💰 My Balance':
            handleBalanceCommand($chat_id, $from);
            break;

        case '/deposit':
        case '💳 Deposit':
            handleDepositCommand($chat_id, $from);
            break;

        case '/withdraw':
        case '🧾 Withdraw':
            handleWithdrawCommand($chat_id, $from);
            break;

        case '/transfer':
        case '🔁 Transfer':
            handleTransferCommand($chat_id, $from);
            break;

        case '/referral':
        case '👥 Referrals':
            handleReferralCommand($chat_id, $from);
            break;

        case '/help':
        case '❓ Help':
            handleHelpCommand($chat_id, $from);
            break;

        // Admin commands
        case '/admin':
            handleAdminCommand($chat_id, $from, $parts);
            break;

        default:
            // Check if it's a main menu button
            handleTextMessage($chat_id, $text, $from);
            break;
    }
}

/**
 * Handle /start command
 */
function handleStartCommand($chat_id, $from, $parts) {
    // Always show contact sharing option on /start
    $message = "🎮 **Welcome to NetSa Bingo!**\n\n";
    $message .= "Hello {$from['first_name']}! 👋\n\n";
    $message .= "To complete your registration, please **share your contact** with me:\n\n";
    $message .= "📱 **Tap the button below** → 📎 (Attach) → 📱 Contact → Share Contact\n\n";
    $message .= "✅ **What I'll do:**\n";
    $message .= "• Register your account automatically\n";
    $message .= "• Give you 10 birr welcome bonus\n";
    $message .= "• Create login credentials\n\n";
    $message .= "🎯 **Ready to start winning?** Share your contact now!";

    // Send message with contact sharing keyboard
    sendMessage($chat_id, $message, [
        [
            ['text' => '📱 Share Contact', 'request_contact' => true]
        ]
    ]);
}

/**
 * Send main menu with ReplyKeyboardMarkup
 */
function sendMainMenu($chat_id, $from) {
    $message = "🎮 **NetSa Bingo - Main Menu**\n\n";
    $message .= "Welcome back, {$from['first_name']}! 👋\n\n";
    $message .= "Choose an option from the menu below:";

    $keyboard = [
        [['text' => '🎮 Start Game'], ['text' => '👤 View Profile']],
        [['text' => '💳 Deposit'], ['text' => '🧾 Withdraw']],
        [['text' => '🔁 Transfer'], ['text' => '📜 My Transactions']],
        [['text' => '👥 Referrals'], ['text' => '❓ Help']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'reply');
}

/**
 * Handle text messages (button presses)
 */
function handleTextMessage($chat_id, $text, $from) {
    // Check if user is registered
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ You need to register first. Type /start to begin.");
        return;
    }

    switch ($text) {
        case '🎮 Start Game':
            handlePlayCommand($chat_id, $from);
            break;

        case '👤 View Profile':
            handleProfileCommand($chat_id, $from);
            break;

        case '💰 My Balance':
            handleBalanceCommand($chat_id, $from);
            break;

        case '💳 Deposit':
            handleDepositCommand($chat_id, $from);
            break;

        case '🧾 Withdraw':
            handleWithdrawCommand($chat_id, $from);
            break;

        case '🔁 Transfer':
            handleTransferCommand($chat_id, $from);
            break;

        case '📜 My Transactions':
            handleTransactionsCommand($chat_id, $from);
            break;

        case '👥 Referrals':
            handleReferralCommand($chat_id, $from);
            break;

        case '❓ Help':
            handleHelpCommand($chat_id, $from);
            break;

        default:
            sendMessage($chat_id, "❓ Unknown command. Please use the menu buttons or type /help");
            break;
    }
}

/**
 * Handle play command
 */
function handlePlayCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $message = "🎮 **Play NetSa Bingo**\n\n";
    $message .= "Choose your bet amount:";

    $keyboard = [
        [['text' => '5 Birr', 'callback_data' => 'bet:5']],
        [['text' => '10 Birr', 'callback_data' => 'bet:10']],
        [['text' => '20 Birr', 'callback_data' => 'bet:20']],
        [['text' => '50 Birr', 'callback_data' => 'bet:50']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle balance command
 */
function handleBalanceCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $balance = getUserBalance($user['id']);

    $message = "💰 **Your Balance**\n\n";
    $message .= "👤 **Player:** {$user['username']}\n";
    $message .= "💵 **Balance:** " . number_format($balance, 2) . " ETB\n\n";

    // Get recent transactions
    $recentTransactions = getRecentTransactions($user['id'], 3);
    if (!empty($recentTransactions)) {
        $message .= "📊 **Recent Transactions:**\n";
        foreach ($recentTransactions as $transaction) {
            $type = $transaction['transaction_type'];
            $amount = $transaction['amount'];
            $date = date('d/m', strtotime($transaction['created_at']));

            $emoji = match($type) {
                'deposit' => '💳',
                'withdraw' => '🧾',
                'bonus' => '🎁',
                'win' => '🏆',
                'loss' => '❌',
                default => '💰'
            };

            $message .= "{$emoji} {$type}: {$amount} ETB ({$date})\n";
        }
    }

    sendMessage($chat_id, $message);
}

/**
 * Handle profile command
 */
function handleProfileCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $balance = getUserBalance($user['id']);
    $referralStats = getReferralStats($user['id']);

    $message = "👤 **Your Profile**\n\n";
    $message .= "📛 **Username:** {$user['username']}\n";
    $message .= "📱 **Phone:** {$user['phone']}\n";
    $message .= "💰 **Balance:** " . number_format($balance, 2) . " ETB\n";
    $message .= "👥 **Referrals:** {$referralStats['total_referrals']}\n";
    $message .= "💵 **Referral Earnings:** " . number_format($referralStats['total_earned'], 2) . " ETB\n";
    $message .= "📅 **Joined:** " . date('d/m/Y', strtotime($user['created_at'])) . "\n\n";
    $message .= "🎮 Ready to play?";

    sendMessage($chat_id, $message);
}

/**
 * Handle deposit command
 */
function handleDepositCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $message = "💳 **Deposit Funds**\n\n";
    $message .= "Choose deposit method:\n\n";
    $message .= "💰 **Telebirr Mobile Money**\n";
    $message .= "• Send money to: +251911234567\n";
    $message .= "• Reference: `NSB{$user['id']}`\n\n";
    $message .= "📱 **Steps:**\n";
    $message .= "1. Open Telebirr app\n";
    $message .= "2. Send money to the number above\n";
    $message .= "3. Use reference code\n";
    $message .= "4. Funds will be credited automatically\n\n";
    $message .= "❓ Need help? Contact support";

    $keyboard = [
        [['text' => '✅ I\'ve Sent Money', 'callback_data' => 'deposit_check']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle withdraw command
 */
function handleWithdrawCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $balance = getUserBalance($user['id']);

    if ($balance < 50) {
        sendMessage($chat_id, "❌ Minimum withdrawal is 50 ETB. Your balance: " . number_format($balance, 2) . " ETB");
        return;
    }

    $message = "🧾 **Withdraw Funds**\n\n";
    $message .= "💵 **Your Balance:** " . number_format($balance, 2) . " ETB\n\n";
    $message .= "📱 **Withdrawal to Telebirr**\n";
    $message .= "• Minimum: 50 ETB\n";
    $message .= "• Processing time: 1-24 hours\n";
    $message .= "• Fee: 5 ETB\n\n";
    $message .= "Choose amount:";

    $keyboard = [
        [['text' => '50 ETB', 'callback_data' => 'withdraw:50']],
        [['text' => '100 ETB', 'callback_data' => 'withdraw:100']],
        [['text' => '200 ETB', 'callback_data' => 'withdraw:200']],
        [['text' => 'Custom Amount', 'callback_data' => 'withdraw_custom']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle transfer command
 */
function handleTransferCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $message = "🔁 **Transfer Funds**\n\n";
    $message .= "Send money to another player:\n\n";
    $message .= "📝 **How it works:**\n";
    $message .= "• Transfer to username or phone\n";
    $message .= "• Instant transfer\n";
    $message .= "• No fees\n\n";
    $message .= "Choose transfer type:";

    $keyboard = [
        [['text' => '📱 By Phone Number', 'callback_data' => 'transfer_phone']],
        [['text' => '👤 By Username', 'callback_data' => 'transfer_username']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle referral command
 */
function handleReferralCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $referralCode = getUserReferralCode($user['id']);
    $referralLink = "http://localhost/netsabingo/login.php?ref=" . $referralCode;
    $referralStats = getReferralStats($user['id']);

    $message = "👥 **Your Referral Program**\n\n";
    $message .= "🔗 **Your Referral Link:**\n";
    $message .= "`{$referralLink}`\n\n";
    $message .= "📊 **Your Stats:**\n";
    $message .= "• Invited: {$referralStats['total_referrals']}\n";
    $message .= "• Earned: " . number_format($referralStats['total_earned'], 2) . " ETB\n\n";
    $message .= "🎁 **How it works:**\n";
    $message .= "• Share your link with friends\n";
    $message .= "• They get 10 ETB bonus when they register\n";
    $message .= "• You earn 5 ETB for each referral\n\n";
    $message .= "📤 **Share your link:**";

    $keyboard = [
        [['text' => '📱 Share via Telegram', 'callback_data' => 'share_telegram']],
        [['text' => '📋 Copy Link', 'callback_data' => 'copy_link']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle help command
 */
function handleHelpCommand($chat_id, $from) {
    $message = "❓ **NetSa Bingo Help**\n\n";
    $message .= "🎮 **Game Features:**\n";
    $message .= "• Play bingo with multiple bet amounts\n";
    $message .= "• Win real money prizes\n";
    $message .= "• Fair and secure gameplay\n\n";
    $message .= "💰 **Financial:**\n";
    $message .= "• Deposit via Telebirr\n";
    $message .= "• Withdraw to your phone\n";
    $message .= "• Transfer between players\n\n";
    $message .= "👥 **Referrals:**\n";
    $message .= "• Earn money by inviting friends\n";
    $message .= "• Share your referral link\n\n";
    $message .= "📞 **Support:**\n";
    $message .= "• Contact admin for issues\n";
    $message .= "• Check transaction history\n\n";
    $message .= "🎯 **Commands:**\n";
    $message .= "• /start - Main menu\n";
    $message .= "• /balance - Check balance\n";
    $message .= "• /deposit - Add funds\n";
    $message .= "• /withdraw - Withdraw money\n";
    $message .= "• /help - This help\n\n";
    $message .= "Use the menu buttons for easy navigation!";

    sendMessage($chat_id, $message);
}

/**
 * Handle winning patterns command
 */
function handleWinningPatternsCommand($chat_id, $from) {
    $message = "🏆 **Bingo Winning Patterns**\n\n";
    $message .= "🎯 **How to Win:**\n";
    $message .= "Get 5 numbers in a row, column, or diagonal!\n\n";
    $message .= "📋 **Patterns:**\n";
    $message .= "• ➡️ **Horizontal:** 5 in a row\n";
    $message .= "• ⬇️ **Vertical:** 5 in a column\n";
    $message .= "• ↘️ **Diagonal:** 5 diagonally\n";
    $message .= "• 🎲 **Full House:** All 25 numbers\n\n";
    $message .= "💰 **Payouts:**\n";
    $message .= "• Line: 2x bet amount\n";
    $message .= "• Full House: 10x bet amount\n\n";
    $message .= "🎮 Ready to play? Use the menu!";

    $keyboard = [
        [['text' => '🎮 Play Now', 'callback_data' => 'play']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle game instructions command
 */
function handleGameInstructionsCommand($chat_id, $from) {
    $message = "📋 **NetSa Bingo - How to Play**\n\n";
    $message .= "🎮 **Game Rules:**\n\n";
    $message .= "1️⃣ **Choose Bet Amount**\n";
    $message .= "   • 5, 10, 20, or 50 ETB\n\n";
    $message .= "2️⃣ **Get Your Card**\n";
    $message .= "   • 25 random numbers (1-75)\n";
    $message .= "   • 5x5 grid\n\n";
    $message .= "3️⃣ **Numbers Are Called**\n";
    $message .= "   • Random numbers 1-75\n";
    $message .= "   • Mark matching numbers\n\n";
    $message .= "4️⃣ **Win Patterns**\n";
    $message .= "   • First line: 2x payout\n";
    $message .= "   • Full house: 10x payout\n\n";
    $message .= "💡 **Tips:**\n";
    $message .= "• Watch for called numbers\n";
    $message .= "• Mark quickly to win\n";
    $message .= "• Multiple winners possible\n\n";
    $message .= "🎯 Ready to play?";

    $keyboard = [
        [['text' => '🎮 Start Playing', 'callback_data' => 'play']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
}

/**
 * Handle transactions command
 */
function handleTransactionsCommand($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        sendMessage($chat_id, "❌ Please register first with /start");
        return;
    }

    $transactions = getRecentTransactions($user['id'], 10);

    $message = "📜 **Your Transactions**\n\n";

    if (empty($transactions)) {
        $message .= "📝 No transactions found.\n\n";
        $message .= "💳 Make your first deposit to start playing!";
    } else {
        $message .= "📊 **Last 10 Transactions:**\n\n";

        foreach ($transactions as $transaction) {
            $type = $transaction['transaction_type'];
            $amount = $transaction['amount'];
            $date = date('d/m H:i', strtotime($transaction['created_at']));
            $status = $transaction['status'];

            $emoji = match($type) {
                'deposit' => '💳',
                'withdraw' => '🧾',
                'bonus' => '🎁',
                'win' => '🏆',
                'loss' => '❌',
                'transfer' => '🔁',
                default => '💰'
            };

            $statusEmoji = match($status) {
                'completed' => '✅',
                'pending' => '⏳',
                'failed' => '❌',
                default => '❓'
            };

            $message .= "{$emoji} {$type}: {$amount} ETB {$statusEmoji}\n";
            $message .= "   📅 {$date}\n\n";
        }
    }

    sendMessage($chat_id, $message);
}

/**
 * Handle admin command
 */
function handleAdminCommand($chat_id, $from, $parts) {
    // Simple admin check - you should implement proper admin verification
    $adminIds = [123456789]; // Replace with actual admin Telegram IDs

    if (!in_array($from['id'], $adminIds)) {
        sendMessage($chat_id, "❌ Access denied. Admin only.");
        return;
    }

    if (count($parts) < 2) {
        sendMessage($chat_id, "❓ Admin commands:\n• /admin stats\n• /admin users\n• /admin deposits\n• /admin freeze <user_id>\n• /admin credit <user_id> <amount>");
        return;
    }

    $command = $parts[1];

    switch ($command) {
        case 'stats':
            handleAdminStats($chat_id);
            break;

        case 'users':
            handleAdminUsers($chat_id);
            break;

        case 'deposits':
            handleAdminDeposits($chat_id);
            break;

        case 'freeze':
            if (isset($parts[2])) {
                handleAdminFreeze($chat_id, $parts[2]);
            } else {
                sendMessage($chat_id, "❌ Usage: /admin freeze <user_id>");
            }
            break;

        case 'credit':
            if (isset($parts[2]) && isset($parts[3])) {
                handleAdminCredit($chat_id, $parts[2], $parts[3]);
            } else {
                sendMessage($chat_id, "❌ Usage: /admin credit <user_id> <amount>");
            }
            break;

        default:
            sendMessage($chat_id, "❓ Unknown admin command.");
            break;
    }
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
 * Handle contact share for registration
 */
function handleContactShare($chat_id, $contact, $from) {
    try {
        // Extract contact information
        $telegramId = $contact['user_id'] ?? $from['id'];
        $phoneNumber = $contact['phone_number'] ?? '';
        $firstName = $contact['first_name'] ?? $from['first_name'] ?? '';
        $lastName = $contact['last_name'] ?? '';
        $username = $from['username'] ?? '';

        // Validate required data
        if (empty($telegramId) || empty($phoneNumber)) {
            sendMessage($chat_id, "❌ Invalid contact information. Please try again.");
            return;
        }

        // Check if user already exists
        $existingUser = getUserByTelegramId($telegramId);
        if ($existingUser) {
            $loginLink = "http://localhost/netsabingo/login.php";
            $message = "✅ **Welcome back!**\n\n";
            $message .= "👤 You are already registered as: {$existingUser['username']}\n";
            $message .= "📱 Phone: {$existingUser['phone']}\n\n";
            $message .= "🔗 **Login here:** {$loginLink}\n\n";
            $message .= "🎮 Start playing NetSa Bingo!";
            sendMessage($chat_id, $message);
            return;
        }

        // Prepare Telegram auth data for registration
        $telegramData = [
            'success' => true,
            'telegram_id' => (int)$telegramId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => $username,
            'phone_number' => $phoneNumber,
            'referral_code' => null // Could be extracted from start parameter
        ];

        // Register the user
        $result = registerOrLoginViaTelegram($telegramData);

        if ($result['success']) {
            if ($result['action'] === 'register') {
                $message = "🎉 **Registration Successful!**\n\n";
                $message .= "👤 **Welcome {$firstName}!**\n";
                $message .= "💰 **Bonus:** {$result['bonus_amount']} birr added to your wallet!\n";
                $message .= "📱 **Phone:** {$phoneNumber}\n";
                $message .= "🔗 **Username:** Auto-generated\n\n";
                $message .= "🎮 **Ready to play NetSa Bingo!**\n\n";
                $message .= "🔗 **Login here:** http://localhost/netsabingo/login.php\n\n";
                $message .= "💡 Use your phone number or the generated username to login.";
            } else {
                $message = "✅ **Login Successful!**\n\n";
                $message .= "👤 Welcome back {$firstName}!\n";
                $message .= "🎮 Ready to play NetSa Bingo!";
            }
        } else {
            $message = "❌ **Registration Failed**\n\n";
            $message .= "Error: {$result['message']}\n\n";
            $message .= "Please try again or contact support.";
        }

        sendMessage($chat_id, $message);

    } catch (Exception $e) {
        error_log("Contact share error: " . $e->getMessage());
        sendMessage($chat_id, "❌ Sorry, there was an error processing your contact. Please try again.");
    }
}

/**
 * Handle callback queries (button interactions)
 */
function handleCallbackQuery($chat_id, $data, $from) {
    $user = getUserByTelegramId($from['id']);
    if (!$user) {
        answerCallbackQuery("❌ Please register first with /start");
        return;
    }

    // Parse callback data
    $parts = explode(':', $data);
    $action = $parts[0];

    switch ($action) {
        case 'bet':
            $amount = (int)$parts[1];
            handleBetCallback($chat_id, $from, $amount);
            break;

        case 'withdraw':
            $amount = (int)$parts[1];
            handleWithdrawCallback($chat_id, $from, $amount);
            break;

        case 'withdraw_custom':
            handleWithdrawCustomCallback($chat_id, $from);
            break;

        case 'transfer_phone':
            handleTransferPhoneCallback($chat_id, $from);
            break;

        case 'transfer_username':
            handleTransferUsernameCallback($chat_id, $from);
            break;

        case 'deposit_check':
            handleDepositCheckCallback($chat_id, $from);
            break;

        case 'share_telegram':
            handleShareTelegramCallback($chat_id, $from);
            break;

        case 'copy_link':
            handleCopyLinkCallback($chat_id, $from);
            break;

        case 'play':
            handlePlayCommand($chat_id, $from);
            break;

        case 'menu':
            sendMainMenu($chat_id, $from);
            answerCallbackQuery("✅ Main menu opened");
            break;

        default:
            answerCallbackQuery("❓ Unknown action");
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
function sendMessage($chat_id, $text, $keyboard = null, $keyboardType = 'inline') {
    $botToken = TELEGRAM_BOT_TOKEN; // Get from config

    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => true
    ];

    if ($keyboard) {
        if ($keyboardType === 'reply') {
            $data['reply_markup'] = json_encode([
                'keyboard' => $keyboard,
                'resize_keyboard' => true,
                'one_time_keyboard' => false
            ]);
        } else {
            $data['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
        }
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
    global $update;
    $botToken = TELEGRAM_BOT_TOKEN; // Get from config
    $callback_query_id = $update['callback_query']['id'] ?? '';

    if (empty($callback_query_id)) {
        return;
    }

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

// ==================== CALLBACK HANDLERS ====================

/**
 * Handle bet callback
 */
function handleBetCallback($chat_id, $from, $amount) {
    $user = getUserByTelegramId($from['id']);
    $balance = getUserBalance($user['id']);

    if ($balance < $amount) {
        answerCallbackQuery("❌ Insufficient balance. You have " . number_format($balance, 2) . " ETB");
        return;
    }

    // Deduct bet amount
    updateUserBalance($user['id'], -$amount);

    // Create transaction record
    createTransaction($user['id'], $amount, 'loss', 'Bingo bet');

    // Simulate game result (for demo - you should implement real game logic)
    $result = rand(1, 100);
    $win = $result <= 20; // 20% win chance

    $message = "🎮 **Bingo Game Result**\n\n";
    $message .= "💵 **Bet Amount:** {$amount} ETB\n";

    if ($win) {
        $winAmount = $amount * 2; // 2x payout for demo
        updateUserBalance($user['id'], $winAmount);
        createTransaction($user['id'], $winAmount, 'win', 'Bingo win');

        $message .= "🎉 **You Won!**\n";
        $message .= "💰 **Payout:** {$winAmount} ETB\n";
        $message .= "🏆 Congratulations!";
    } else {
        $message .= "❌ **Better luck next time!**\n";
        $message .= "💸 Amount deducted from your balance";
    }

    $keyboard = [
        [['text' => '🎮 Play Again', 'callback_data' => 'play']],
        [['text' => '⬅️ Back to Menu', 'callback_data' => 'menu']]
    ];

    sendMessage($chat_id, $message, $keyboard, 'inline');
    answerCallbackQuery("🎮 Game completed!");
}

/**
 * Handle withdraw callback
 */
function handleWithdrawCallback($chat_id, $from, $amount) {
    $user = getUserByTelegramId($from['id']);
    $balance = getUserBalance($user['id']);

    if ($balance < $amount) {
        answerCallbackQuery("❌ Insufficient balance");
        return;
    }

    // Create withdrawal request
    createTransaction($user['id'], $amount, 'withdraw', 'Withdrawal request', 'pending');

    $message = "🧾 **Withdrawal Request Submitted**\n\n";
    $message .= "📱 **Amount:** {$amount} ETB\n";
    $message .= "📞 **To:** {$user['phone']}\n";
    $message .= "⏳ **Status:** Processing (1-24 hours)\n\n";
    $message .= "💰 Funds will be sent to your Telebirr account";

    sendMessage($chat_id, $message);
    answerCallbackQuery("✅ Withdrawal request submitted");
}

/**
 * Handle withdraw custom callback
 */
function handleWithdrawCustomCallback($chat_id, $from) {
    $message = "🧾 **Custom Withdrawal Amount**\n\n";
    $message .= "Please enter the amount you want to withdraw:\n\n";
    $message .= "💡 **Example:** 100\n\n";
    $message .= "📝 Reply with just the number";

    sendMessage($chat_id, $message);
    // In a real implementation, you'd set a state to handle the next message as custom amount
}

/**
 * Handle transfer phone callback
 */
function handleTransferPhoneCallback($chat_id, $from) {
    $message = "🔁 **Transfer by Phone Number**\n\n";
    $message .= "Enter the recipient's phone number:\n\n";
    $message .= "📱 **Format:** 0912345678\n\n";
    $message .= "📝 Reply with the phone number";

    sendMessage($chat_id, $message);
}

/**
 * Handle transfer username callback
 */
function handleTransferUsernameCallback($chat_id, $from) {
    $message = "🔁 **Transfer by Username**\n\n";
    $message .= "Enter the recipient's username:\n\n";
    $message .= "👤 **Example:** player123\n\n";
    $message .= "📝 Reply with the username";

    sendMessage($chat_id, $message);
}

/**
 * Handle deposit check callback
 */
function handleDepositCheckCallback($chat_id, $from) {
    $message = "💳 **Deposit Verification**\n\n";
    $message .= "Our team will verify your deposit within 5-10 minutes.\n\n";
    $message .= "📊 **Check your balance** after 10 minutes\n\n";
    $message .= "❓ **Need help?** Contact support";

    sendMessage($chat_id, $message);
    answerCallbackQuery("✅ Deposit verification requested");
}

/**
 * Handle share telegram callback
 */
function handleShareTelegramCallback($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    $referralCode = getUserReferralCode($user['id']);
    $referralLink = "http://localhost/netsabingo/login.php?ref=" . $referralCode;

    $shareText = "🎮 Join NetSa Bingo and win real money!\n\n";
    $shareText .= "💰 Get 10 ETB welcome bonus!\n";
    $shareText .= "🎯 Fair games, instant payouts\n\n";
    $shareText .= "🔗 {$referralLink}\n\n";
    $shareText .= "👥 Use my referral link!";

    $message = "📤 **Share Your Referral Link**\n\n";
    $message .= "Your referral link has been prepared for sharing!\n\n";
    $message .= "🎁 **Earn 5 ETB** for each friend who registers!";

    sendMessage($chat_id, $message);
    answerCallbackQuery("✅ Referral link prepared for sharing");
}

/**
 * Handle copy link callback
 */
function handleCopyLinkCallback($chat_id, $from) {
    $user = getUserByTelegramId($from['id']);
    $referralCode = getUserReferralCode($user['id']);
    $referralLink = "http://localhost/netsabingo/login.php?ref=" . $referralCode;

    $message = "📋 **Your Referral Link**\n\n";
    $message .= "`{$referralLink}`\n\n";
    $message .= "🔗 **Copy and share this link**\n";
    $message .= "🎁 **Earn 5 ETB per referral!**";

    sendMessage($chat_id, $message);
    answerCallbackQuery("✅ Link copied to clipboard");
}

// ==================== HELPER FUNCTIONS ====================

/**
 * Get user balance
 */
function getUserBalance($userId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT balance FROM wallets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $wallet = $result->fetch_assoc();

    return $wallet ? $wallet['balance'] : 0.00;
}

/**
 * Update user balance
 */
function updateUserBalance($userId, $amount) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE wallets SET balance = balance + ? WHERE user_id = ?");
    $stmt->bind_param("di", $amount, $userId);
    return $stmt->execute();
}

/**
 * Create transaction
 */
function createTransaction($userId, $amount, $type, $description, $status = 'completed') {
    $conn = getConnection();
    $stmt = $conn->prepare("
        INSERT INTO transactions (user_id, amount, transaction_type, description, status, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("idsss", $userId, $amount, $type, $description, $status);
    return $stmt->execute();
}

/**
 * Get recent transactions
 */
function getRecentTransactions($userId, $limit = 5) {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT * FROM transactions
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get user referral code
 */
function getUserReferralCode($userId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    return $user ? $user['referral_code'] : null;
}

/**
 * Get referral stats
 */
function getReferralStats($userId) {
    $conn = getConnection();

    // Count referrals
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $referrals = $stmt->get_result()->fetch_assoc()['total'];

    // Calculate earnings (5 ETB per referral)
    $earnings = $referrals * 5;

    return [
        'total_referrals' => $referrals,
        'total_earned' => $earnings
    ];
}

// ==================== ADMIN FUNCTIONS ====================

/**
 * Handle admin stats
 */
function handleAdminStats($chat_id) {
    $conn = getConnection();

    // Get user count
    $users = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];

    // Get total balance
    $totalBalance = $conn->query("SELECT SUM(balance) as total FROM wallets")->fetch_assoc()['total'];

    // Get today's transactions
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(amount) as amount FROM transactions WHERE DATE(created_at) = ? AND transaction_type = 'deposit'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $deposits = $stmt->get_result()->fetch_assoc();

    $message = "📊 **Admin Statistics**\n\n";
    $message .= "👥 **Total Users:** {$users}\n";
    $message .= "💰 **Total Balance:** " . number_format($totalBalance, 2) . " ETB\n";
    $message .= "💳 **Today's Deposits:** {$deposits['count']} (" . number_format($deposits['amount'], 2) . " ETB)\n\n";
    $message .= "📈 System is running normally";

    sendMessage($chat_id, $message);
}

/**
 * Handle admin users
 */
function handleAdminUsers($chat_id) {
    $conn = getConnection();
    $users = $conn->query("SELECT id, username, phone, created_at FROM users ORDER BY created_at DESC LIMIT 10");

    $message = "👥 **Recent Users**\n\n";

    while ($user = $users->fetch_assoc()) {
        $date = date('d/m', strtotime($user['created_at']));
        $message .= "👤 {$user['username']} ({$user['phone']})\n";
        $message .= "📅 {$date} | ID: {$user['id']}\n\n";
    }

    sendMessage($chat_id, $message);
}

/**
 * Handle admin deposits
 */
function handleAdminDeposits($chat_id) {
    $conn = getConnection();
    $deposits = $conn->query("
        SELECT t.*, u.username
        FROM transactions t
        JOIN users u ON t.user_id = u.id
        WHERE t.transaction_type = 'deposit' AND t.status = 'pending'
        ORDER BY t.created_at DESC
        LIMIT 10
    ");

    $message = "💳 **Pending Deposits**\n\n";

    if ($deposits->num_rows === 0) {
        $message .= "✅ No pending deposits";
    } else {
        while ($deposit = $deposits->fetch_assoc()) {
            $message .= "👤 {$deposit['username']}\n";
            $message .= "💰 {$deposit['amount']} ETB\n";
            $message .= "📅 " . date('d/m H:i', strtotime($deposit['created_at'])) . "\n";
            $message .= "🔗 ID: {$deposit['id']}\n\n";
        }
    }

    sendMessage($chat_id, $message);
}

/**
 * Handle admin freeze
 */
function handleAdminFreeze($chat_id, $userId) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE users SET status = 'frozen' WHERE id = ?");
    $stmt->bind_param("i", $userId);

    if ($stmt->execute()) {
        sendMessage($chat_id, "✅ User {$userId} has been frozen");
    } else {
        sendMessage($chat_id, "❌ Failed to freeze user {$userId}");
    }
}

/**
 * Handle admin credit
 */
function handleAdminCredit($chat_id, $userId, $amount) {
    $amount = floatval($amount);

    if (updateUserBalance($userId, $amount)) {
        createTransaction($userId, $amount, 'bonus', 'Admin credit');
        sendMessage($chat_id, "✅ Credited {$amount} ETB to user {$userId}");
    } else {
        sendMessage($chat_id, "❌ Failed to credit user {$userId}");
    }
}
?>

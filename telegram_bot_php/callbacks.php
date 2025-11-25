<?php
/**
 * Callback query handlers for inline keyboard buttons
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/notifications.php';

class Callbacks {
    
    /**
     * Escape HTML special characters
     */
    private static function escapeHtml($text) {
        if (empty($text)) {
            return "";
        }
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Main callback router
     */
    public static function handleCallback($telegram, $update) {
        $callback_query = $update->getCallbackQuery();
        $data = $callback_query->getData();
        $telegram_id = $callback_query->getFrom()->getId();
        
        // Log callback
        error_log("Callback received: {$data} from user: {$telegram_id}");
        
        // Answer callback query first
        try {
            $telegram->answerCallbackQuery([
                'callback_query_id' => $callback_query->getId()
            ]);
        } catch (Exception $e) {
            error_log("Error answering callback query: " . $e->getMessage());
        }
        
        // Handle dynamic callbacks (e.g., share_copy_CODE)
        if (strpos($data, 'share_copy_') === 0) {
            return self::shareCopyLink($telegram, $callback_query, substr($data, 11));
        }
        
        // Route to appropriate handler
        $handlers = [
            'play_game' => 'playGame',
            'winning_patterns' => 'winningPatterns',
            'game_instructions' => 'gameInstructions',
            'user_balance' => 'userBalance',
            'user_profile' => 'userProfile',
            'leaderboard' => 'leaderboard',
            'game_history' => 'gameHistory',
            'deposit' => 'deposit',
            'withdraw' => 'withdraw',
            'submit_withdrawal' => 'submitWithdrawal',
            'transfer' => 'transfer',
            'transactions' => 'transactions',
            'referrals' => 'referrals',
            'referral_voucher' => 'referralVoucher',
            'share_referral' => 'shareReferral',
            'share_facebook' => 'shareFacebook',
            'share_telegram' => 'shareTelegram',
            'share_whatsapp' => 'shareWhatsapp',
            'share_twitter' => 'shareTwitter',
            'share_web_page' => 'shareWebPage',
            'support' => 'support',
            'help_menu' => 'helpMenu',
            'start_playing' => 'startPlaying',
            'back_to_menu' => 'backToMenu',
            'call_support' => 'support',
            'edit_profile' => 'editProfile',
            'edit_name' => 'editName',
            'edit_email' => 'editEmail',
            'edit_phone' => 'editPhone',
        ];
        
        if (isset($handlers[$data])) {
            $method = $handlers[$data];
            error_log("Calling callback handler method: {$method} for data: {$data}");
            
            // Check if method exists
            if (!method_exists(self::class, $method)) {
                error_log("Method {$method} does not exist in Callbacks class!");
                return self::sendFallbackMessage($telegram, $callback_query, "❌ Handler method not found. Please contact support.");
            }
            
            try {
                $result = self::$method($telegram, $callback_query);
                error_log("Callback handler {$method} completed. Result: " . (isset($result['ok']) ? ($result['ok'] ? 'OK' : 'FAILED') : 'NO_OK_FIELD'));
                
                if (!$result) {
                    error_log("Callback handler {$method} returned null/empty");
                    // Fallback: send new message
                    self::sendFallbackMessage($telegram, $callback_query, "An error occurred. Please try again.");
                } elseif (isset($result['ok']) && !$result['ok']) {
                    $error_desc = isset($result['description']) ? $result['description'] : json_encode($result);
                    error_log("Callback handler {$method} returned error: " . $error_desc);
                    // Fallback: send new message
                    self::sendFallbackMessage($telegram, $callback_query, "An error occurred: " . $error_desc);
                }
                return $result;
            } catch (Exception $e) {
                error_log("Exception in callback handler {$method}: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                // Fallback: send new message
                self::sendFallbackMessage($telegram, $callback_query, "❌ An error occurred: " . $e->getMessage());
                return null;
            } catch (Error $e) {
                error_log("PHP Error in callback handler {$method}: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                // Fallback: send new message
                self::sendFallbackMessage($telegram, $callback_query, "❌ A PHP error occurred. Please contact support.");
                return null;
            }
        } else {
            error_log("Unknown callback data: {$data}");
            $edit_data = [
                'chat_id' => $callback_query->getMessage()->getChat()->getId(),
                'message_id' => $callback_query->getMessage()->getMessageId(),
                'text' => 'Sorry, this menu option is not implemented.'
            ];
            try {
                return $telegram->editMessageText($edit_data);
            } catch (Exception $e) {
                error_log("Error editing message: " . $e->getMessage());
                return self::sendFallbackMessage($telegram, $callback_query, 'Sorry, this menu option is not implemented.');
            }
        }
    }
    
    /**
     * Fallback method to send a new message if edit fails
     */
    private static function sendFallbackMessage($telegram, $callback_query, $text, $keyboard = null) {
        try {
            $message = $callback_query->getMessage();
            if (!$message) {
                error_log("Cannot send fallback message - no message in callback query");
                return null;
            }
            
            $chat_id = $message->getChat()->getId();
            if (!$chat_id) {
                error_log("Cannot send fallback message - no chat_id");
                return null;
            }
            
            $data = [
                'chat_id' => $chat_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ];
            
            if ($keyboard) {
                if (is_string($keyboard)) {
                    $data['reply_markup'] = $keyboard;
                } else {
                    $data['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
                }
            }
            
            error_log("Sending fallback message to chat_id: {$chat_id}");
            $result = $telegram->sendMessage($data);
            
            if ($result) {
                error_log("Fallback message sent successfully: " . json_encode($result));
            } else {
                error_log("Fallback message send returned null/empty");
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("Error sending fallback message: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return null;
        } catch (Error $e) {
            error_log("PHP Error sending fallback message: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return null;
        }
    }
    
    /**
     * Helper method to edit message or send new one if edit fails
     */
    private static function editOrSendMessage($telegram, $callback_query, $text, $keyboard = null) {
        try {
            $message = $callback_query->getMessage();
            if (!$message) {
                error_log("No message in callback query - sending as new message");
                return self::sendFallbackMessage($telegram, $callback_query, $text, $keyboard);
            }
            
            $chat_id = $message->getChat()->getId();
            $message_id = $message->getMessageId();
            
            if (!$chat_id || !$message_id) {
                error_log("Missing chat_id or message_id - sending as new message");
                return self::sendFallbackMessage($telegram, $callback_query, $text, $keyboard);
            }
            
            $data = [
                'chat_id' => $chat_id,
                'message_id' => $message_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ];
            
            if ($keyboard) {
                if (is_string($keyboard)) {
                    $data['reply_markup'] = $keyboard;
                } else {
                    $data['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
                }
            }
            
            error_log("Attempting to edit message: chat_id={$chat_id}, message_id={$message_id}");
            $result = $telegram->editMessageText($data);
            
            // Log result
            if ($result) {
                error_log("editMessageText result: " . json_encode($result));
            } else {
                error_log("editMessageText returned null/empty");
            }
            
            // If edit fails, send as new message
            if (!$result || (isset($result['ok']) && !$result['ok'])) {
                $error_msg = isset($result['description']) ? $result['description'] : json_encode($result);
                error_log("editMessageText failed: {$error_msg}. Sending as new message.");
                return self::sendFallbackMessage($telegram, $callback_query, $text, $keyboard);
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("Exception in editOrSendMessage: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return self::sendFallbackMessage($telegram, $callback_query, $text, $keyboard);
        } catch (Error $e) {
            error_log("PHP Error in editOrSendMessage: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return self::sendFallbackMessage($telegram, $callback_query, $text, $keyboard);
        }
    }
    
    /**
     * Play game callback
     */
    private static function playGame($telegram, $callback_query) {
        $message = "🎮 <b>NetSa Bingo Game</b>\n\n";
        $message .= "🎯 Get ready to play! We're preparing your bingo cards...\n\n";
        $message .= "💰 <b>Betting Options:</b>\n";
        $message .= "• Minimum bet: 10 ETB\n";
        $message .= "• Maximum bet: 100 ETB\n";
        $message .= "• Jackpot: 1000 ETB\n\n";
        $message .= "⚡ <b>Quick Access:</b>\n";
        $message .= "Click below to open the betting interface as a popup:";
        
        $keyboard = [
            [
                [
                    'text' => '🎯 Start Playing',
                    'web_app' => ['url' => WEBSITE_URL . '/betamount.php']
                ]
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * User balance callback
     */
    private static function userBalance($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $balance = $balance_result['balance'];
            $currency = $balance_result['currency'];
            $referral_code = self::escapeHtml($balance_result['referral_code']);
            
            $message = "💰 <b>Your Account Balance</b>\n\n";
            $message .= "👤 <b>Account Info:</b>\n";
            $message .= "• Balance: " . number_format($balance, 2) . " " . self::escapeHtml($currency) . "\n";
            $message .= "• Referral Code: <code>" . $referral_code . "</code>\n\n";
            $message .= "💳 <b>Quick Actions:</b>\n";
            $message .= "• Deposit money to play more\n";
            $message .= "• Withdraw winnings\n";
            $message .= "• View transaction history\n\n";
            $message .= "🎮 <b>Ready to Play?</b>\n";
            $message .= "Minimum bet: 5 ETB\n";
            $message .= "Your balance allows: " . intval($balance / 5) . " games";
            
            $keyboard = [
                [
                    ['text' => '💳 Deposit', 'callback_data' => 'deposit'],
                    ['text' => '🏧 Withdraw', 'callback_data' => 'withdraw']
                ],
                [
                    ['text' => '📜 Transactions', 'callback_data' => 'transactions']
                ],
                [
                    ['text' => '🎮 Play Now', 'url' => WEBSITE_URL . '/betamount.php']
                ],
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        } else {
            $message = "❌ Unable to retrieve your balance. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Deposit callback
     */
    private static function deposit($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $user = $callback_query->getFrom();
        $full_name = trim($user->getFirstName() . ' ' . $user->getLastName());
        $username = $user->getUsername();
        
        // Get balance for notification
        $balance_result = Database::getUserBalance($telegram_id);
        $balance = $balance_result['success'] ? $balance_result['balance'] : null;
        
        // Notify admin
        Notifications::notifyAdminDepositClicked($telegram_id, $full_name, $username, $balance);
        
        $message = "💳 <b>Deposit Money</b>\n\n";
        $message .= "💰 <b>Deposit Options:</b>\n\n";
        $message .= "1️⃣ <b>Bank Transfer</b>\n";
        $message .= "• CBE Bank: 1000123456789\n";
        $message .= "• Account Name: NetSa Bingo PLC\n";
        $message .= "• Reference: Your phone number\n\n";
        $message .= "2️⃣ <b>Mobile Money</b>\n";
        $message .= "• TeleBirr: +251911123456\n";
        $message .= "• HelloCash: +251922123456\n\n";
        $message .= "3️⃣ <b>Online Payment</b>\n";
        $message .= "• Coming soon via website\n\n";
        $message .= "📋 <b>Deposit Instructions:</b>\n";
        $message .= "1. Transfer money to any account above\n";
        $message .= "2. Use your phone number as reference\n";
        $message .= "3. Send screenshot to support\n";
        $message .= "4. Money credited within 5 minutes\n\n";
        $message .= "💬 <b>Need Help?</b>\n";
        $message .= "Contact support: @netsabingo_support\n\n";
        $message .= "⚠️ <b>Important:</b>\n";
        $message .= "• Minimum deposit: 10 ETB\n";
        $message .= "• Processing time: 1-5 minutes\n";
        $message .= "• All deposits are secure";
        
        $keyboard = [
            [
                ['text' => '📞 Contact Support', 'callback_data' => 'support']
            ],
            [
                ['text' => '💰 Check Balance', 'callback_data' => 'user_balance']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Withdraw callback
     */
    private static function withdraw($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if (!$balance_result['success']) {
            $message = "❌ Unable to check your balance. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        } else {
            $balance = $balance_result['balance'];
            
            if ($balance < 20) {
                $message = "🏧 <b>Withdrawal Request</b>\n\n";
                $message .= "❌ <b>Insufficient Balance</b>\n";
                $message .= "• Your balance: " . number_format($balance, 2) . " ETB\n";
                $message .= "• Minimum withdrawal: 20 ETB\n\n";
                $message .= "💡 <b>Need more funds?</b>\n";
                $message .= "Deposit money to increase your balance and withdraw winnings!\n\n";
                $message .= "🎮 <b>Start Playing:</b>\n";
                $message .= "Play games to win and build your balance.";
                
                $keyboard = [
                    [
                        ['text' => '💳 Deposit Money', 'callback_data' => 'deposit']
                    ],
                    [
                        ['text' => '🎮 Play Now', 'url' => WEBSITE_URL . '/betamount.php']
                    ],
                    [
                        ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                    ]
                ];
            } else {
                $message = "🏧 <b>Withdrawal Request</b>\n\n";
                $message .= "💰 <b>Your Balance:</b> " . number_format($balance, 2) . " ETB\n\n";
                $message .= "📋 <b>Choose Withdrawal Method:</b>\n\n";
                $message .= "1️⃣ <b>Bank Transfer</b> (Free)\n";
                $message .= "• Available for amounts >50 ETB\n";
                $message .= "• Processing: 1-2 business days\n\n";
                $message .= "2️⃣ <b>Mobile Money</b> (2 ETB fee)\n";
                $message .= "• TeleBirr & HelloCash\n";
                $message .= "• Instant processing\n";
                $message .= "• Available 24/7\n\n";
                $message .= "📝 <b>To submit withdrawal request:</b>\n";
                $message .= "Click the button below to contact support with your withdrawal details.";
                
                $keyboard = [
                    [
                        ['text' => '📝 Request Withdrawal', 'callback_data' => 'submit_withdrawal']
                    ],
                    [
                        ['text' => '💰 Check Balance', 'callback_data' => 'user_balance']
                    ],
                    [
                        ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                    ]
                ];
            }
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Submit withdrawal callback
     */
    private static function submitWithdrawal($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if (!$balance_result['success']) {
            $message = "❌ Unable to check your balance. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        } else {
            $balance = $balance_result['balance'];
            $user = $callback_query->getFrom();
            $full_name = $balance_result['full_name'] ?: trim($user->getFirstName() . ' ' . $user->getLastName());
            $username = $user->getUsername();
            
            // Create withdrawal request ticket
            $subject = "Withdrawal Request - " . number_format($balance, 2) . " ETB";
            $message_content = "Withdrawal Request Details:\n\n";
            $message_content .= "Amount: " . number_format($balance, 2) . " ETB\n";
            $message_content .= "Telegram ID: " . $telegram_id . "\n";
            $message_content .= "User: " . $full_name . "\n\n";
            $message_content .= "Please process this withdrawal request.\n";
            $message_content .= "The user will provide payment method details via chat.";
            
            $ticket_result = Database::createSupportTicket(
                $telegram_id,
                $subject,
                $message_content,
                'withdrawal',
                'normal'
            );
            
            if ($ticket_result['success']) {
                // Notify admin
                Notifications::notifyAdminWithdrawalRequest(
                    $telegram_id,
                    $full_name,
                    $username,
                    $balance,
                    $ticket_result['ticket_id']
                );
                
                $message = "✅ <b>Withdrawal Request Submitted Successfully!</b>\n\n";
                $message .= "🎫 <b>Ticket ID:</b> #" . $ticket_result['ticket_id'] . "\n\n";
                $message .= "💰 <b>Request Details:</b>\n";
                $message .= "• Amount: " . number_format($balance, 2) . " ETB\n";
                $message .= "• Status: Pending Review\n\n";
                $message .= "📞 <b>Next Steps:</b>\n";
                $message .= "1. Our support team will review your request\n";
                $message .= "2. You'll be contacted for payment method details\n";
                $message .= "3. Processing typically takes 1-2 business days\n\n";
                $message .= "💬 <b>Need to provide payment details?</b>\n";
                $message .= "Contact our support team now with your preferred payment method.\n\n";
                $message .= "⚠️ <b>Important:</b>\n";
                $message .= "• All withdrawals require manual verification\n";
                $message .= "• Large amounts may need additional documentation\n";
                $message .= "• Processing times may vary during peak hours";
                
                $keyboard = [
                    [
                        ['text' => '📞 Contact Support Now', 'url' => 'https://t.me/netsabingo_support']
                    ],
                    [
                        ['text' => '💰 Check Balance', 'callback_data' => 'user_balance']
                    ],
                    [
                        ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                    ]
                ];
            } else {
                $message = "❌ <b>Failed to Submit Withdrawal Request</b>\n\n";
                $message .= "There was an error processing your request. Please try again or contact support directly.\n\n";
                $message .= "💬 <b>Contact Support:</b>\n";
                $message .= "@netsabingo_support";
                
                $keyboard = [
                    [
                        ['text' => '📞 Contact Support Now', 'url' => 'https://t.me/netsabingo_support']
                    ],
                    [
                        ['text' => '💰 Check Balance', 'callback_data' => 'user_balance']
                    ],
                    [
                        ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                    ]
                ];
            }
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * User profile callback
     */
    private static function userProfile($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $telegram_user = $callback_query->getFrom();
        $telegram_first_name = $telegram_user->getFirstName() ?: '';
        $telegram_last_name = $telegram_user->getLastName() ?: '';
        $telegram_display_name = trim($telegram_first_name . ' ' . $telegram_last_name) ?: $telegram_first_name ?: 'User';
        
        $result = Database::getUserProfile($telegram_id);
        
        if (!$result['success']) {
            return self::editOrSendMessage($telegram, $callback_query, "❌ Error: " . ($result['error'] ?? 'Unknown error'));
        }
        
        $profile = $result['profile'];
        $stats = $result['stats'];
        
        // Format dates
        $created_at = $profile['created_at'] ? date("d/m/Y H:i", strtotime($profile['created_at'])) : "N/A";
        $last_login = $profile['last_login_at'] ? date("d/m/Y H:i", strtotime($profile['last_login_at'])) : "Never";
        
        $balance = floatval($profile['balance'] ?? 0);
        $currency = $profile['currency'] ?? 'ETB';
        $total_games = intval($stats['total_games'] ?? 0);
        $games_won = intval($stats['games_won'] ?? 0);
        $total_winnings = floatval($stats['total_winnings'] ?? 0);
        $total_staked = floatval($stats['total_staked'] ?? 0);
        
        $win_rate = $total_games > 0 ? ($games_won / $total_games * 100) : 0;
        $net_profit = $total_winnings - $total_staked;
        
        // Use Telegram first name for display
        $display_name = $telegram_display_name;
        $telegram_username = $profile['username'] ?: 'N/A';
        
        $message = "👤 <b>Your Profile</b>\n\n";
        $message .= "📋 <b>Personal Information:</b>\n";
        $message .= "• Name: " . self::escapeHtml($display_name) . "\n";
        if ($telegram_username !== 'N/A') {
            $message .= "• Username: @" . self::escapeHtml($telegram_username) . "\n";
        }
        $message .= "• Phone: " . self::escapeHtml($profile['phone'] ?: 'N/A') . "\n";
        $message .= "• Referral Code: <code>" . self::escapeHtml($profile['referral_code'] ?: 'N/A') . "</code>\n\n";
        
        $message .= "💰 <b>Wallet:</b>\n";
        $message .= "• Balance: " . number_format($balance, 2) . " " . self::escapeHtml($currency) . "\n";
        $message .= "• Status: " . ($profile['is_locked'] ? '🔒 Locked' : '✅ Active') . "\n\n";
        
        $message .= "🎮 <b>Game Statistics:</b>\n";
        $message .= "• Games Played: " . $total_games . "\n";
        $message .= "• Games Won: " . $games_won . "\n";
        $message .= "• Win Rate: " . number_format($win_rate, 1) . "%\n";
        $message .= "• Total Winnings: " . number_format($total_winnings, 2) . " ETB\n";
        $message .= "• Total Staked: " . number_format($total_staked, 2) . " ETB\n";
        $message .= "• Net Profit: " . number_format($net_profit, 2) . " ETB\n\n";
        
        $message .= "📅 <b>Account Info:</b>\n";
        $message .= "• Created: " . $created_at . "\n";
        $message .= "• Last Login: " . $last_login . "\n";
        $message .= "• Status: " . ($profile['status'] === 'active' ? '✅ Active' : '❌ Inactive') . "\n";
        $message .= "• Verified: " . ($profile['is_verified'] ? '✅ Yes' : '❌ No') . "\n";
        
        $keyboard = [
            [
                ['text' => '✏️ Edit Profile', 'callback_data' => 'edit_profile']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Transactions callback
     */
    private static function transactions($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $tx_result = Database::getUserTransactions($telegram_id, 15);
        
        if ($tx_result['success'] && !empty($tx_result['transactions'])) {
            $message = "📜 <b>Recent Transactions</b>\n\n";
            
            $total_deposits = 0.0;
            $total_withdrawals = 0.0;
            $total_winnings = 0.0;
            $total_bets = 0.0;
            
            foreach ($tx_result['transactions'] as $tx) {
                $tx_type = strtolower($tx['type']);
                $amount = floatval($tx['amount']);
                $currency = strtoupper($tx['currency'] ?? 'ETB');
                $status = strtolower($tx['status'] ?? 'completed');
                $date = $tx['created_at'] ? date("d/m/Y H:i", strtotime($tx['created_at'])) : "N/A";
                $reference = $tx['reference_code'] ? " (" . self::escapeHtml($tx['reference_code']) . ")" : "";
                
                // Calculate totals
                if ($tx_type === 'deposit') {
                    $total_deposits += $amount;
                } elseif ($tx_type === 'withdrawal') {
                    $total_withdrawals += $amount;
                } elseif ($tx_type === 'prize') {
                    $total_winnings += $amount;
                } elseif ($tx_type === 'purchase_card') {
                    $total_bets += $amount;
                }
                
                // Icons for transaction types
                $icon = '';
                if ($tx_type === 'deposit') {
                    $icon = '💳';
                } elseif ($tx_type === 'withdrawal') {
                    $icon = '🏧';
                } elseif ($tx_type === 'prize') {
                    $icon = '🏆';
                } elseif ($tx_type === 'purchase_card') {
                    $icon = '🎮';
                } else {
                    $icon = '💰';
                }
                
                // Status icons
                $status_icon = '';
                if ($status === 'completed') {
                    $status_icon = '✅';
                } elseif ($status === 'pending') {
                    $status_icon = '⏳';
                } elseif ($status === 'failed') {
                    $status_icon = '❌';
                } else {
                    $status_icon = '⏸️';
                }
                
                $message .= $icon . " <b>" . ucfirst($tx_type) . "</b>" . $reference . "\n";
                $message .= "   " . $status_icon . " " . number_format($amount, 2) . " " . $currency;
                if ($status !== 'completed') {
                    $message .= " (" . ucfirst($status) . ")";
                }
                $message .= "\n";
                $message .= "   📅 " . self::escapeHtml($date) . "\n\n";
            }
            
            $message .= "📊 <b>Summary:</b>\n";
            if ($total_deposits > 0) {
                $message .= "• Total Deposits: " . number_format($total_deposits, 2) . " ETB\n";
            }
            if ($total_withdrawals > 0) {
                $message .= "• Total Withdrawals: " . number_format($total_withdrawals, 2) . " ETB\n";
            }
            if ($total_winnings > 0) {
                $message .= "• Total Winnings: " . number_format($total_winnings, 2) . " ETB\n";
            }
            if ($total_bets > 0) {
                $message .= "• Total Bets: " . number_format($total_bets, 2) . " ETB\n";
            }
            
            $message .= "\n💡 <b>Transaction Types:</b>\n";
            $message .= "• 💳 Deposit: Money added to wallet\n";
            $message .= "• 🏧 Withdrawal: Money withdrawn\n";
            $message .= "• 🏆 Prize: Bingo winnings\n";
            $message .= "• 🎮 Purchase Card: Game participation";
        } else {
            $message = "📜 <b>Transaction History</b>\n\n";
            $message .= "No recent transactions found.\n\n";
            $message .= "Start playing to see your transaction history here!";
        }
        
        $keyboard = [
            [
                ['text' => '💰 Check Balance', 'callback_data' => 'user_balance']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Referrals callback
     */
    private static function referrals($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        $referral_stats = Database::getUserReferralStats($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $escaped_code = self::escapeHtml($referral_code);
            
            $website_base = WEBSITE_URL;
            $share_page_url = $website_base . "/share.php?code=" . urlencode($referral_code);
            $login_url = $website_base . "/login.php?ref=" . urlencode($referral_code);
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            
            $message = "👥 <b>Referral Program</b>\n\n";
            $message .= "🎁 <b>Earn Money by Referring Friends!</b>\n\n";
            $message .= "💰 <b>How it Works:</b>\n";
            $message .= "• Share your referral code: <code>" . $escaped_code . "</code>\n";
            $message .= "• Friends get 20 ETB welcome bonus\n";
            $message .= "• You earn 10 ETB for each referral\n";
            $message .= "• Unlimited referrals allowed\n";
            $message .= "• If you refer at least 5 players you will be a moderator\n\n";
            
            // Add referral statistics if available
            if ($referral_stats['success']) {
                $message .= "📊 <b>Your Referral Statistics:</b>\n";
                $message .= "• Total Referrals: " . $referral_stats['total_referrals'] . "\n";
                $message .= "• Confirmed: " . $referral_stats['confirmed_referrals'] . "\n";
                $message .= "• Total Earned: " . number_format($referral_stats['total_earned'], 2) . " ETB\n";
                if ($referral_stats['pending_earnings'] > 0) {
                    $message .= "• Pending: " . number_format($referral_stats['pending_earnings'], 2) . " ETB\n";
                }
                $message .= "\n";
            }
            
            $message .= "📊 <b>Your Referral Code:</b>\n";
            $message .= "<code>" . $escaped_code . "</code>\n\n";
            $message .= "🔗 <b>Your Referral Links:</b>\n";
            $message .= "• Telegram Bot: <code>" . $telegram_bot_url . "</code>\n";
            $message .= "• Website Login: <code>" . $login_url . "</code>\n";
            $message .= "• Share Page: <code>" . $share_page_url . "</code>\n\n";
            $message .= "📱 <b>Share Your Code:</b>\n";
            $message .= "Click the buttons below to share on different platforms!";
            
            $keyboard = [
                [
                    ['text' => '📱 Share My Referral Code', 'callback_data' => 'share_referral']
                ],
                [
                    ['text' => '🌐 Share on Facebook', 'callback_data' => 'share_facebook'],
                    ['text' => '💬 Share on Telegram', 'callback_data' => 'share_telegram']
                ],
                [
                    ['text' => '📱 Share on WhatsApp', 'callback_data' => 'share_whatsapp'],
                    ['text' => '🐦 Share on Twitter', 'callback_data' => 'share_twitter']
                ],
                [
                    ['text' => '🌐 Share Web Page', 'callback_data' => 'share_web_page']
                ],
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        } else {
            $message = "❌ Unable to retrieve your referral information. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share referral callback
     */
    private static function shareReferral($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            $share_page_url = WEBSITE_URL . "/share.php?code=" . urlencode($referral_code);
            
            $message = "📱 <b>Share Your Referral Code</b>\n\n";
            $message .= "🎁 <b>Your Referral Code:</b> <code>" . self::escapeHtml($referral_code) . "</code>\n\n";
            $message .= "🔗 <b>Your Referral Link:</b>\n";
            $message .= "<code>" . $telegram_bot_url . "</code>\n\n";
            $message .= "💬 <b>Share Message:</b>\n";
            $message .= "Join NetSa Bingo and get 20 ETB welcome bonus! Use my referral code: " . $referral_code . "\n\n";
            $message .= "🌐 <b>Share Page:</b> " . $share_page_url;
            
            $keyboard = [
                [
                    ['text' => '📋 Copy Referral Link', 'callback_data' => 'share_copy_' . $referral_code]
                ],
                [
                    ['text' => '🌐 Share on Facebook', 'callback_data' => 'share_facebook'],
                    ['text' => '💬 Share on Telegram', 'callback_data' => 'share_telegram']
                ],
                [
                    ['text' => '📱 Share on WhatsApp', 'callback_data' => 'share_whatsapp'],
                    ['text' => '🐦 Share on Twitter', 'callback_data' => 'share_twitter']
                ],
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        } else {
            $message = "❌ Unable to retrieve your referral code. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share copy link callback
     */
    private static function shareCopyLink($telegram, $callback_query, $referral_code) {
        $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
        
        return $telegram->answerCallbackQuery([
            'callback_query_id' => $callback_query->getId(),
            'text' => 'Referral link copied! Share: ' . $telegram_bot_url,
            'show_alert' => false
        ]);
    }
    
    /**
     * Share Facebook callback
     */
    private static function shareFacebook($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            $share_url = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($telegram_bot_url);
            
            $message = "🌐 <b>Share on Facebook</b>\n\n";
            $message .= "Click the button below to share on Facebook:";
            
            $keyboard = [
                [
                    ['text' => '📱 Share on Facebook', 'url' => $share_url]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'referrals']
                ]
            ];
        } else {
            $message = "❌ Unable to generate share link. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share Telegram callback
     */
    private static function shareTelegram($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            $share_text = urlencode("Join NetSa Bingo and get 20 ETB welcome bonus! Use my referral code: " . $referral_code . "\n\n" . $telegram_bot_url);
            $share_url = "https://t.me/share/url?url=" . urlencode($telegram_bot_url) . "&text=" . $share_text;
            
            $message = "💬 <b>Share on Telegram</b>\n\n";
            $message .= "Click the button below to share on Telegram:";
            
            $keyboard = [
                [
                    ['text' => '💬 Share on Telegram', 'url' => $share_url]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'referrals']
                ]
            ];
        } else {
            $message = "❌ Unable to generate share link. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share WhatsApp callback
     */
    private static function shareWhatsapp($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            $share_text = urlencode("Join NetSa Bingo and get 20 ETB welcome bonus! Use my referral code: " . $referral_code . "\n\n" . $telegram_bot_url);
            $share_url = "https://wa.me/?text=" . $share_text;
            
            $message = "📱 <b>Share on WhatsApp</b>\n\n";
            $message .= "Click the button below to share on WhatsApp:";
            
            $keyboard = [
                [
                    ['text' => '📱 Share on WhatsApp', 'url' => $share_url]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'referrals']
                ]
            ];
        } else {
            $message = "❌ Unable to generate share link. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share Twitter callback
     */
    private static function shareTwitter($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $telegram_bot_url = "https://t.me/" . BOT_USERNAME . "?start=ref_" . urlencode($referral_code);
            $share_text = urlencode("Join NetSa Bingo and get 20 ETB welcome bonus! Use my referral code: " . $referral_code);
            $share_url = "https://twitter.com/intent/tweet?text=" . $share_text . "&url=" . urlencode($telegram_bot_url);
            
            $message = "🐦 <b>Share on Twitter</b>\n\n";
            $message .= "Click the button below to share on Twitter:";
            
            $keyboard = [
                [
                    ['text' => '🐦 Share on Twitter', 'url' => $share_url]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'referrals']
                ]
            ];
        } else {
            $message = "❌ Unable to generate share link. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Share web page callback
     */
    private static function shareWebPage($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $balance_result = Database::getUserBalance($telegram_id);
        
        if ($balance_result['success']) {
            $referral_code = $balance_result['referral_code'];
            $share_page_url = WEBSITE_URL . "/share.php?code=" . urlencode($referral_code);
            
            $message = "🌐 <b>Share Web Page</b>\n\n";
            $message .= "Your referral share page:\n";
            $message .= "<code>" . $share_page_url . "</code>\n\n";
            $message .= "Click the button below to open the share page:";
            
            $keyboard = [
                [
                    ['text' => '🌐 Open Share Page', 'url' => $share_page_url]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'referrals']
                ]
            ];
        } else {
            $message = "❌ Unable to generate share link. Please try again.";
            $keyboard = [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ];
        }
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Support callback
     */
    private static function support($telegram, $callback_query) {
        $message = "📞 <b>Contact Support</b>\n\n";
        $message .= "💬 <b>Support Channels:</b>\n\n";
        $message .= "1️⃣ <b>Telegram:</b> @netsabingo_support\n";
        $message .= "2️⃣ <b>Email:</b> support@netsabingo.et\n";
        $message .= "3️⃣ <b>Website:</b> " . WEBSITE_URL . "/contact.php\n\n";
        $message .= "⏰ <b>Support Hours:</b>\n";
        $message .= "• Monday - Friday: 9:00 AM - 6:00 PM\n";
        $message .= "• Saturday: 10:00 AM - 4:00 PM\n";
        $message .= "• Sunday: Closed\n\n";
        $message .= "📋 <b>Common Issues:</b>\n";
        $message .= "• Account problems\n";
        $message .= "• Payment issues\n";
        $message .= "• Game questions\n";
        $message .= "• Technical support";
        
        $keyboard = [
            [
                ['text' => '💬 Contact on Telegram', 'url' => 'https://t.me/netsabingo_support']
            ],
            [
                ['text' => '🌐 Visit Website', 'url' => WEBSITE_URL . '/contact.php']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Help menu callback
     */
    private static function helpMenu($telegram, $callback_query) {
        $message = "❓ <b>Help & Support</b>\n\n";
        $message .= "📘 <b>Getting Started:</b>\n";
        $message .= "1. Share your phone number to register\n";
        $message .= "2. Get your login credentials\n";
        $message .= "3. Start playing bingo games\n";
        $message .= "4. Win prizes and withdraw winnings\n\n";
        $message .= "🎮 <b>How to Play:</b>\n";
        $message .= "• Choose your bet amount (10-100 ETB)\n";
        $message .= "• Get 3 unique bingo cards\n";
        $message .= "• Mark numbers as they're called\n";
        $message .= "• Complete patterns to win\n\n";
        $message .= "💰 <b>Deposits & Withdrawals:</b>\n";
        $message .= "• Minimum deposit: 10 ETB\n";
        $message .= "• Minimum withdrawal: 20 ETB\n";
        $message .= "• Processing time: 1-5 minutes\n\n";
        $message .= "👥 <b>Referral Program:</b>\n";
        $message .= "• Share your referral code\n";
        $message .= "• Earn 10 ETB per referral\n";
        $message .= "• Friends get 20 ETB bonus\n\n";
        $message .= "💬 <b>Need More Help?</b>\n";
        $message .= "Contact our support team for assistance.";
        
        $keyboard = [
            [
                ['text' => '📞 Contact Support', 'callback_data' => 'support']
            ],
            [
                ['text' => '📘 Game Instructions', 'callback_data' => 'game_instructions']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Back to menu callback
     */
    private static function backToMenu($telegram, $callback_query) {
        $menu_json = Menu::mainMenu();
        return self::editOrSendMessage($telegram, $callback_query, 'Choose an option below:', $menu_json);
    }
    
    /**
     * Winning patterns callback
     */
    private static function winningPatterns($telegram, $callback_query) {
        $message = "🏆 <b>NetSa Bingo Winning Patterns</b>\n\n";
        $message .= "🎯 <b>How to Win:</b>\n";
        $message .= "• <b>Full House (Bingo)</b>: Complete any line (horizontal, vertical, diagonal)\n";
        $message .= "• <b>Line Wins</b>: Complete horizontal, vertical, or diagonal lines\n";
        $message .= "• <b>Corners</b>: Mark all four corners\n";
        $message .= "• <b>X Pattern</b>: Complete both diagonals\n\n";
        $message .= "💎 <b>Prize Structure:</b>\n";
        $message .= "• Line: 2x bet amount\n";
        $message .= "• Two Lines: 5x bet amount\n";
        $message .= "• Full House: 10x bet amount\n";
        $message .= "• Early Bingo: 15x bet amount\n\n";
        $message .= "🎮 <b>Play Now</b>: " . WEBSITE_URL . "/betamount.php";
        
        $keyboard = [
            [
                ['text' => '🎮 Play Now', 'url' => WEBSITE_URL . '/betamount.php']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Game instructions callback
     */
    private static function gameInstructions($telegram, $callback_query) {
        $message = "📘 <b>NetSa Bingo Game Instructions</b>\n\n";
        $message .= "🎮 <b>How to Play:</b>\n\n";
        $message .= "1️⃣ <b>Registration</b>: Share your phone number to register\n";
        $message .= "2️⃣ <b>Choose Bet</b>: Select your bet amount (10-100 ETB)\n";
        $message .= "3️⃣ <b>Get Cards</b>: Receive 3 unique bingo cards\n";
        $message .= "4️⃣ <b>Numbers Called</b>: Watch for called numbers on your cards\n";
        $message .= "5️⃣ <b>Mark Numbers</b>: Mark matching numbers on your cards\n";
        $message .= "6️⃣ <b>Win Patterns</b>: Complete winning patterns to win prizes\n\n";
        $message .= "🎯 <b>Game Rules:</b>\n";
        $message .= "• Each game lasts 5-10 minutes\n";
        $message .= "• Numbers are called every 10 seconds\n";
        $message .= "• Mark numbers by clicking/tapping them\n";
        $message .= "• First to complete a pattern wins\n";
        $message .= "• Multiple winners possible per game\n\n";
        $message .= "💰 <b>Betting:</b>\n";
        $message .= "• Minimum: 10 ETB per card\n";
        $message .= "• Maximum: 100 ETB per card\n";
        $message .= "• Jackpot: 1000 ETB for full house\n";
        $message .= "• Auto-play available\n\n";
        $message .= "🏆 <b>Winning:</b>\n";
        $message .= "• Line: 2x your bet\n";
        $message .= "• Two Lines: 5x your bet\n";
        $message .= "• Full House: 10x your bet\n";
        $message .= "• Early Bingo: 15x your bet\n\n";
        $message .= "⚡ <b>Quick Start:</b>\n";
        $message .= "Click below to begin playing!";
        
        $keyboard = [
            [
                ['text' => '🎮 Start Playing', 'url' => WEBSITE_URL . '/betamount.php']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Leaderboard callback
     */
    private static function leaderboard($telegram, $callback_query) {
        $result = Database::getLeaderboard('all_time', 10);
        
        if ($result['success'] && !empty($result['leaderboard'])) {
            $message = "📊 <b>Top Players Leaderboard</b>\n\n";
            $rank = 1;
            
            foreach ($result['leaderboard'] as $player) {
                $name = self::escapeHtml($player['full_name'] ?: $player['username'] ?: 'Anonymous');
                $winnings = number_format(floatval($player['total_winnings'] ?? 0), 2);
                $games_won = intval($player['games_won'] ?? 0);
                
                $medal = '';
                if ($rank === 1) $medal = '🥇';
                elseif ($rank === 2) $medal = '🥈';
                elseif ($rank === 3) $medal = '🥉';
                else $medal = $rank . '.';
                
                $message .= $medal . " " . $name . "\n";
                $message .= "   💰 " . $winnings . " ETB | 🏆 " . $games_won . " wins\n\n";
                
                $rank++;
                if ($rank > 10) break;
            }
        } else {
            $message = "📊 <b>Leaderboard</b>\n\n";
            $message .= "No leaderboard data available yet.\n\n";
            $message .= "Start playing to appear on the leaderboard!";
        }
        
        $keyboard = [
            [
                ['text' => '🎮 Play Now', 'url' => WEBSITE_URL . '/betamount.php']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Game history callback
     */
    private static function gameHistory($telegram, $callback_query) {
        $telegram_id = $callback_query->getFrom()->getId();
        $result = Database::getUserGameHistory($telegram_id, 10);
        
        if ($result['success'] && !empty($result['history'])) {
            $message = "📜 <b>Your Game History</b>\n\n";
            $total_games = count($result['history']);
            $won_games = 0;
            $total_winnings = 0.0;
            $total_staked = 0.0;
            
            foreach ($result['history'] as $game) {
                $status = strtolower($game['game_status'] ?? 'unknown');
                $stake = floatval($game['stake_amount'] ?? 0);
                $prize = floatval($game['prize_amount'] ?? 0);
                $date = $game['completed_at'] ? date("d/m/Y H:i", strtotime($game['completed_at'])) : ($game['started_at'] ? date("d/m/Y H:i", strtotime($game['started_at'])) : "N/A");
                $game_name = self::escapeHtml($game['game_name'] ?: 'Bingo Game');
                $card_number = $game['card_number'] ? "#" . $game['card_number'] : "";
                
                $total_staked += $stake;
                if ($status === 'won' && $prize > 0) {
                    $won_games++;
                    $total_winnings += $prize;
                }
                
                $status_icon = '';
                if ($status === 'won') {
                    $status_icon = '✅';
                } elseif ($status === 'lost') {
                    $status_icon = '❌';
                } elseif ($status === 'playing') {
                    $status_icon = '⏳';
                } else {
                    $status_icon = '⏸️';
                }
                
                $message .= $status_icon . " <b>" . $game_name . "</b> " . $card_number . "\n";
                $message .= "   💰 Stake: " . number_format($stake, 2) . " ETB";
                if ($prize > 0) {
                    $message .= " | 🏆 Prize: " . number_format($prize, 2) . " ETB";
                }
                $message .= "\n";
                $message .= "   📅 " . self::escapeHtml($date) . "\n\n";
            }
            
            $message .= "📊 <b>Summary:</b>\n";
            $message .= "• Total Games: " . $total_games . "\n";
            $message .= "• Games Won: " . $won_games . "\n";
            $message .= "• Total Staked: " . number_format($total_staked, 2) . " ETB\n";
            $message .= "• Total Winnings: " . number_format($total_winnings, 2) . " ETB\n";
            if ($total_staked > 0) {
                $net_profit = $total_winnings - $total_staked;
                $message .= "• Net Profit: " . number_format($net_profit, 2) . " ETB\n";
            }
        } else {
            $message = "📜 <b>Game History</b>\n\n";
            $message .= "No game history found.\n\n";
            $message .= "Start playing to see your game history here!";
        }
        
        $keyboard = [
            [
                ['text' => '🎮 Play Now', 'url' => WEBSITE_URL . '/betamount.php']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Transfer callback
     */
    private static function transfer($telegram, $callback_query) {
        $message = "💸 <b>Transfer Money</b>\n\n";
        $message .= "🔄 <b>Transfer Features:</b>\n\n";
        $message .= "• Send money to other players\n";
        $message .= "• Use referral codes to find friends\n";
        $message .= "• Instant transfers\n";
        $message .= "• No fees for transfers\n\n";
        $message .= "📋 <b>How to Transfer:</b>\n";
        $message .= "1. Get recipient's referral code\n";
        $message .= "2. Enter amount to transfer\n";
        $message .= "3. Confirm transfer\n";
        $message .= "4. Recipient gets instant notification\n\n";
        $message .= "⚠️ <b>Important:</b>\n";
        $message .= "• Minimum transfer: 5 ETB\n";
        $message .= "• Transfers are irreversible\n";
        $message .= "• Only to verified users\n";
        $message .= "• Maximum 10 transfers per day\n\n";
        $message .= "💬 <b>Need help with transfers?</b>\n";
        $message .= "Contact support for assistance.";
        
        $keyboard = [
            [
                ['text' => '📞 Contact Support', 'callback_data' => 'support']
            ],
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Referral voucher callback
     */
    private static function referralVoucher($telegram, $callback_query) {
        $message = "🎟 <b>Referral Voucher</b>\n\n";
        $message .= "🎁 <b>How to Use:</b>\n";
        $message .= "1. Get a referral code from a friend\n";
        $message .= "2. Use it when registering\n";
        $message .= "3. Get 20 ETB welcome bonus\n";
        $message .= "4. Your friend earns 10 ETB\n\n";
        $message .= "💡 <b>Don't have a code?</b>\n";
        $message .= "Ask a friend who's already playing!";
        
        $keyboard = [
            [
                ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Start playing callback
     */
    private static function startPlaying($telegram, $callback_query) {
        $message = "🎮 <b>Opening Game Interface...</b>\n\n";
        $message .= "🔗 Click here to start playing: " . WEBSITE_URL . "/betamount.php";
        
        return self::editOrSendMessage($telegram, $callback_query, $message);
    }
    
    /**
     * Edit profile callback
     */
    private static function editProfile($telegram, $callback_query) {
        $message = "✏️ <b>Edit Profile</b>\n\n";
        $message .= "Choose what you want to edit:";
        
        $keyboard = [
            [
                ['text' => '✏️ Edit Name', 'callback_data' => 'edit_name'],
                ['text' => '📧 Edit Email', 'callback_data' => 'edit_email']
            ],
            [
                ['text' => '📱 Edit Phone', 'callback_data' => 'edit_phone']
            ],
            [
                ['text' => '⬅️ Back', 'callback_data' => 'user_profile']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, $keyboard);
    }
    
    /**
     * Edit name callback
     */
    private static function editName($telegram, $callback_query) {
        $message = "✏️ <b>Edit Name</b>\n\n";
        $message .= "Please send your new name:";
        
        // Store state for profile editing (would need session/database storage)
        
        return self::editOrSendMessage($telegram, $callback_query, $message);
    }
    
    /**
     * Edit email callback
     */
    private static function editEmail($telegram, $callback_query) {
        $message = "📧 <b>Edit Email</b>\n\n";
        $message .= "Please send your new email address:";
        
        return self::editOrSendMessage($telegram, $callback_query, $message);
    }
    
    /**
     * Edit phone callback
     */
    private static function editPhone($telegram, $callback_query) {
        $message = "📱 <b>Edit Phone</b>\n\n";
        $message .= "Please share your phone number using the button below:";
        
        $keyboard = [
            [
                [
                    'text' => '📱 Share My Phone',
                    'request_contact' => true
                ]
            ],
            [
                ['text' => '⬅️ Back', 'callback_data' => 'edit_profile']
            ]
        ];
        
        return self::editOrSendMessage($telegram, $callback_query, $message, ['keyboard' => $keyboard, 'resize_keyboard' => true, 'one_time_keyboard' => true]);
    }
}


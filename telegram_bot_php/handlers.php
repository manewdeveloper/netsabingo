<?php
/**
 * Command and message handlers
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/notifications.php';

class Handlers {
    
    /**
     * Handle /start command
     */
    public static function handleStart($telegram, $update) {
        try {
            $message = $update->getMessage();
            if (!$message) {
                error_log("handleStart: No message in update");
                return false;
            }
            
            $user = $message->getFrom();
            if (!$user) {
                error_log("handleStart: No user in message");
                return false;
            }
            
            $telegram_id = $user->getId();
            $full_name = trim($user->getFirstName() . ' ' . $user->getLastName());
            $username = $user->getUsername();
            $chat_id = $message->getChat()->getId();
            
            // Check for referral code in start parameter
            $text = $message->getText(true);
            $referral_code_used = null;
            
            if (!empty($text) && strpos($text, 'ref_') === 0) {
                $referral_code_used = substr($text, 4);
            }
            
        // Notify admin (don't fail if this fails)
        try {
            if (class_exists('Notifications')) {
                Notifications::notifyAdminNewUser($telegram_id, $full_name, "Not shared yet", $username);
            }
        } catch (Exception $e) {
            error_log("Notification error (non-fatal): " . $e->getMessage());
        } catch (Error $e) {
            error_log("Notification PHP error (non-fatal): " . $e->getMessage());
        }
            
            // Welcome message
            $welcome_text = "Welcome to NetSa Bingo!\n\n";
            if ($referral_code_used) {
                $welcome_text .= "🎁 You've been invited by a friend!\n";
                $welcome_text .= "Use referral code: <code>" . htmlspecialchars($referral_code_used) . "</code>\n\n";
                $welcome_text .= "When you register, you'll get a welcome bonus!\n\n";
            }
            
            $welcome_text .= "To continue, please share your phone number:";
            
            $data = [
                'chat_id' => $chat_id,
                'text' => $welcome_text,
                'reply_markup' => Menu::phoneRequestMarkup(),
                'parse_mode' => 'HTML'
            ];
            
            // Call sendMessage method
            $result = $telegram->sendMessage($data);
            
            // Log result
            if (!$result || !isset($result['ok']) || !$result['ok']) {
                error_log("Failed to send message: " . json_encode($result));
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("handleStart exception: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            throw $e;
        } catch (Error $e) {
            error_log("handleStart PHP error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }
    
    /**
     * Handle contact sharing
     */
    public static function handleContact($telegram, $update) {
        try {
            $message = $update->getMessage();
            if (!$message) {
                error_log("handleContact: No message");
                return false;
            }
            
            $contact = $message->getContact();
            $chat_id = $message->getChat()->getId();
            
            if (!$contact || !$contact->getPhoneNumber()) {
                $data = [
                    'chat_id' => $chat_id,
                    'text' => "You need to use the button to share your phone number. Please try /start again.",
                    'reply_markup' => Menu::phoneRequestMarkup()
                ];
                return $telegram->sendMessage($data);
            }
            
            $user = $message->getFrom();
            $phone = $contact->getPhoneNumber();
            $telegram_first_name = $user->getFirstName() ?: '';
            $telegram_username = $user->getUsername();
            $telegram_id = $user->getId();
            
            // Save user
            error_log("handleContact: Attempting to save user - telegram_id: {$telegram_id}, username: {$telegram_username}, first_name: {$telegram_first_name}, phone: {$phone}");
            $result = Database::saveUser($telegram_id, $telegram_username, $telegram_first_name, $phone);
            error_log("handleContact: saveUser result: " . json_encode($result));
            
            if ($result['success']) {
                error_log("handleContact: User saved successfully, is_new_user: " . ($result['is_new_user'] ? 'yes' : 'no'));
                $referral_code = htmlspecialchars($result['referral_code']);
                $generated_password = $result['password'];
                $normalized_phone = Database::normalizePhoneNumber($phone);
                
                if ($result['is_new_user']) {
                    // New user welcome message
                    $website_base = WEBSITE_URL;
                    $share_page_url = $website_base . "/share.php?code=" . urlencode($result['referral_code']);
                    
                    $welcome_msg = "🎉 Welcome to NetSa Bingo!\n\n";
                    $welcome_msg .= "✅ Phone number saved successfully!\n";
                    $welcome_msg .= "💰 Welcome bonus: " . $result['bonus_amount'] . " ETB added to your wallet!\n";
                    $welcome_msg .= "🔗 Your reference ID: <code>" . $referral_code . "</code>\n\n";
                    $welcome_msg .= "🔐 <b>Your Login Credentials:</b>\n";
                    $welcome_msg .= "📱 Username: <code>" . htmlspecialchars($normalized_phone) . "</code>\n";
                    $welcome_msg .= "🔑 Password: <code>" . htmlspecialchars($generated_password) . "</code>\n\n";
                    $welcome_msg .= "You can now use these credentials to login at:\n";
                    $welcome_msg .= "🌐 <b>" . WEBSITE_URL . "/login.php</b>\n\n";
                    $welcome_msg .= "⚠️ <i>Please change your password after first login for security.</i>\n\n";
                    $welcome_msg .= "📱 <b>Share Your Referral Code:</b>\n";
                    $welcome_msg .= "Earn 10 ETB for each friend you refer! Share your code on social media to get started.\n\n";
                    $welcome_msg .= "🌐 <b>Share Page:</b> " . $share_page_url . "\n\n";
                    $welcome_msg .= "You can now play both on our website and Telegram bot.";
                    
                    // Notify admin
                    try {
                        Notifications::notifyAdminContactShared($telegram_id, $full_name, $phone, $username, true);
                    } catch (Exception $e) {
                        error_log("Notification error (non-fatal): " . $e->getMessage());
                    }
                } else {
                    // Existing user
                    $welcome_msg = "✅ Welcome back to NetSa Bingo!\n\n";
                    $welcome_msg .= "Phone number updated successfully.\n";
                    $welcome_msg .= "🔗 Your reference ID: <code>" . $referral_code . "</code>\n\n";
                    $welcome_msg .= "🔐 <b>Your Updated Login Credentials:</b>\n";
                    $welcome_msg .= "📱 Username: <code>" . htmlspecialchars($phone) . "</code>\n";
                    $welcome_msg .= "🔑 Password: <code>" . htmlspecialchars($generated_password) . "</code>\n\n";
                    $welcome_msg .= "You can use these credentials to login at:\n";
                    $welcome_msg .= "🌐 <b>" . WEBSITE_URL . "/login.php</b>\n\n";
                    $welcome_msg .= "You can now continue playing!";
                    
                    // Notify admin
                    try {
                        Notifications::notifyAdminContactShared($telegram_id, $full_name, $phone, $username, false);
                    } catch (Exception $e) {
                        error_log("Notification error (non-fatal): " . $e->getMessage());
                    }
                }
                
                $data = [
                    'chat_id' => $chat_id,
                    'text' => $welcome_msg,
                    'reply_markup' => Menu::removeMarkup(),
                    'parse_mode' => 'HTML'
                ];
                error_log("handleContact: Sending welcome message to chat_id: {$chat_id}");
                $send_result = $telegram->sendMessage($data);
                error_log("handleContact: Welcome message send result: " . json_encode($send_result));
                
                // Show share referral button for new users
                if ($result['is_new_user']) {
                    $share_keyboard = [
                        [
                            ['text' => '📱 Share My Referral Code', 'callback_data' => 'share_referral'],
                            ['text' => '🎮 Start Playing', 'callback_data' => 'play_game']
                        ]
                    ];
                    
                    $data = [
                        'chat_id' => $chat_id,
                        'text' => "🎉 Great! Now you can share your referral code and earn rewards!\n\nChoose an option:",
                        'reply_markup' => json_encode(['inline_keyboard' => $share_keyboard]),
                        'parse_mode' => 'HTML'
                    ];
                    error_log("handleContact: Sending referral share message");
                    $telegram->sendMessage($data);
                }
                
                // Show main menu
                $data = [
                    'chat_id' => $chat_id,
                    'text' => "Choose an option below:",
                    'reply_markup' => Menu::mainMenu()
                ];
                error_log("handleContact: Sending main menu");
                $menu_result = $telegram->sendMessage($data);
                error_log("handleContact: Main menu send result: " . json_encode($menu_result));
                return $menu_result;
            } else {
                $error_msg = $result['error'] ?? 'Unknown error';
                error_log("handleContact: Save user FAILED - " . $error_msg);
                error_log("handleContact: Full result: " . json_encode($result));
                
                $data = [
                    'chat_id' => $chat_id,
                    'text' => "❌ Sorry, there was an error saving your information. Please try again.\n\nError: " . htmlspecialchars($error_msg),
                    'reply_markup' => Menu::phoneRequestMarkup()
                ];
                $error_send_result = $telegram->sendMessage($data);
                error_log("handleContact: Error message send result: " . json_encode($error_send_result));
                return $error_send_result;
            }
        } catch (Exception $e) {
            error_log("handleContact exception: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            
            // Try to send error message
            try {
                $message = $update->getMessage();
                $chat_id = $message ? $message->getChat()->getId() : 0;
                if ($chat_id) {
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "❌ An error occurred. Please try again later."
                    ]);
                }
            } catch (Exception $e2) {
                // Ignore
            }
            throw $e;
        } catch (Error $e) {
            error_log("handleContact PHP error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }
    
    /**
     * Handle text messages (for profile editing)
     */
    public static function handleText($telegram, $update) {
        // This will be handled by callbacks for profile editing
        // For now, just show main menu if user is registered
        $message = $update->getMessage();
        $text = $message->getText();
        
        // Check if it's a command
        if (strpos($text, '/') === 0) {
            return; // Let command handler deal with it
        }
        
        // Check if user is editing profile (stored in session/user_data)
        // For simplicity, just show menu
        $data = [
            'chat_id' => $message->getChat()->getId(),
            'text' => "Choose an option below:",
            'reply_markup' => Menu::mainMenu()
        ];
        if (is_callable($telegram->sendMessage)) {
            return call_user_func($telegram->sendMessage, $data);
        } else {
            return $telegram->sendMessage($data);
        }
    }
    
    /**
     * Handle /cancel command
     */
    public static function handleCancel($telegram, $update) {
        $message = $update->getMessage();
        
        $data = [
            'chat_id' => $message->getChat()->getId(),
            'text' => "✅ Operation cancelled. Choose an option below:",
            'reply_markup' => Menu::mainMenu()
        ];
        if (is_callable($telegram->sendMessage)) {
            return call_user_func($telegram->sendMessage, $data);
        } else {
            return $telegram->sendMessage($data);
        }
    }
}


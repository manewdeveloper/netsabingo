<?php
/**
 * AI Agent for NetSa Bingo - Integrates Telebirr, Gemini AI, and Telegram
 * Handles deposit notifications and automated payment processing
 */

class AIAgent {
    private $pdo;
    private $config;
    private $telegramBotToken;
    private $geminiApiKey;
    private $telebirrApiKey;
    private $telebirrApiUrl;
    private $telebirrMerchantId;
    
    public function __construct() {
        $this->pdo = getPDOConnection();
        $this->loadConfiguration();
    }
    
    /**
     * Load agent configuration from database
     */
    private function loadConfiguration() {
        try {
            $stmt = $this->pdo->query("SELECT config_key, config_value FROM agent_configs");
            $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $this->telegramBotToken = $configs['telegram_bot_token'] ?? '';
            $this->geminiApiKey = $configs['gemini_api_key'] ?? '';
            $this->telebirrApiKey = $configs['telebirr_api_key'] ?? '';
            $this->telebirrApiUrl = $configs['telebirr_api_url'] ?? '';
            $this->telebirrMerchantId = $configs['telebirr_merchant_id'] ?? '';
            $this->config = $configs;
            
        } catch (Exception $e) {
            $this->log('error', 'Failed to load configuration: ' . $e->getMessage());
        }
    }
    
    /**
     * Process deposit attempt and send notification
     */
    public function processDepositAttempt($userId, $amount, $phoneNumber, $transactionId) {
        try {
            // Check if agent is enabled
            if ($this->config['agent_enabled'] !== 'true') {
                return ['success' => false, 'message' => 'Agent is disabled'];
            }
            
            // Check minimum threshold
            $threshold = floatval($this->config['notification_threshold'] ?? 10.00);
            if ($amount < $threshold) {
                return ['success' => false, 'message' => 'Amount below notification threshold'];
            }
            
            // Create deposit notification record
            $notificationId = $this->createDepositNotification($userId, $amount, $phoneNumber, $transactionId);
            
            if (!$notificationId) {
                return ['success' => false, 'message' => 'Failed to create notification record'];
            }
            
            // Generate AI-powered message
            $message = $this->generateDepositMessage($userId, $amount, $phoneNumber, $transactionId);
            
            // Send Telegram notification
            $telegramResult = $this->sendTelegramNotification($message, $notificationId);
            
            if ($telegramResult['success']) {
                // Update notification record with Telegram message ID
                $this->updateNotificationTelegramId($notificationId, $telegramResult['message_id']);
                
                // Start verification process
                $this->startPaymentVerification($notificationId, $transactionId);
                
                $this->log('success', "Deposit notification sent for user {$userId}, amount {$amount}");
                return ['success' => true, 'notification_id' => $notificationId];
            } else {
                $this->log('error', 'Failed to send Telegram notification: ' . $telegramResult['message']);
                return ['success' => false, 'message' => 'Failed to send notification'];
            }
            
        } catch (Exception $e) {
            $this->log('error', 'Error processing deposit attempt: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Internal error occurred'];
        }
    }
    
    /**
     * Create deposit notification record
     */
    private function createDepositNotification($userId, $amount, $phoneNumber, $transactionId) {
        try {
            $sql = "INSERT INTO deposit_notifications 
                    (user_id, transaction_id, amount, phone_number) 
                    VALUES (?, ?, ?, ?)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId, $transactionId, $amount, $phoneNumber]);
            
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            $this->log('error', 'Failed to create deposit notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate AI-powered deposit message using Gemini
     */
    private function generateDepositMessage($userId, $amount, $phoneNumber, $transactionId) {
        try {
            // Get user details
            $user = $this->getUserDetails($userId);
            
            // Create prompt for Gemini AI
            $prompt = $this->createDepositPrompt($user, $amount, $phoneNumber, $transactionId);
            
            // Call Gemini API
            $aiResponse = $this->callGeminiAPI($prompt);
            
            if ($aiResponse['success']) {
                return $aiResponse['message'];
            } else {
                // Fallback to manual message generation
                return $this->generateFallbackMessage($user, $amount, $phoneNumber, $transactionId);
            }
            
        } catch (Exception $e) {
            $this->log('error', 'Error generating AI message: ' . $e->getMessage());
            return $this->generateFallbackMessage($user, $amount, $phoneNumber, $transactionId);
        }
    }
    
    /**
     * Create prompt for Gemini AI
     */
    private function createDepositPrompt($user, $amount, $phoneNumber, $transactionId) {
        $prompt = "You are a financial notification assistant for NetSa Bingo, an Ethiopian online gaming platform. 
        Generate a professional and friendly Telegram message for a deposit notification with the following details:
        
        User: {$user['username']}
        Amount: {$amount} ETB
        Phone: {$phoneNumber}
        Transaction ID: {$transactionId}
        User's Total Games: {$user['total_games']}
        User's Win Rate: {$user['win_rate']}%
        
        The message should:
        1. Be in English
        2. Include all relevant details
        3. Be professional but friendly
        4. Include verification instructions
        5. Be formatted for Telegram with appropriate emojis
        6. Be under 300 characters
        
        Format the message with proper Telegram markdown including emojis and bold text.";
        
        return $prompt;
    }
    
    /**
     * Call Gemini AI API
     */
    private function callGeminiAPI($prompt) {
        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$this->geminiApiKey}";
            
            $data = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ]
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                $message = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
                
                return ['success' => true, 'message' => trim($message)];
            } else {
                $this->log('error', "Gemini API error: HTTP {$httpCode}, Response: {$response}");
                return ['success' => false, 'message' => 'API call failed'];
            }
            
        } catch (Exception $e) {
            $this->log('error', 'Exception calling Gemini API: ' . $e->getMessage());
            return ['success' => false, 'message' => 'API exception occurred'];
        }
    }
    
    /**
     * Generate fallback message if AI fails
     */
    private function generateFallbackMessage($user, $amount, $phoneNumber, $transactionId) {
        $message = "💰 **New Deposit Alert!**\n\n";
        $message .= "👤 **Player:** {$user['username']}\n";
        $message .= "💵 **Amount:** {$amount} ETB\n";
        $message .= "📱 **Phone:** {$phoneNumber}\n";
        $message .= "🔗 **Transaction ID:** `{$transactionId}`\n\n";
        $message .= "📊 **Player Stats:**\n";
        $message .= "• Total Games: {$user['total_games']}\n";
        $message .= "• Win Rate: {$user['win_rate']}%\n\n";
        $message .= "⏳ **Status:** Awaiting verification...\n";
        $message .= "🔍 Please verify this transaction manually.";
        
        return $message;
    }
    
    /**
     * Send notification to Telegram
     */
    private function sendTelegramNotification($message, $notificationId) {
        try {
            $url = "https://api.telegram.org/bot{$this->telegramBotToken}/sendMessage";
            
            $data = [
                'chat_id' => $this->config['telegram_channel_id'],
                'text' => $message,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => true
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if ($result['ok']) {
                    return ['success' => true, 'message_id' => $result['result']['message_id']];
                }
            }
            
            $this->log('error', "Telegram API error: HTTP {$httpCode}, Response: {$response}");
            return ['success' => false, 'message' => 'Failed to send Telegram message'];
            
        } catch (Exception $e) {
            $this->log('error', 'Exception sending Telegram notification: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Telegram exception occurred'];
        }
    }
    
    /**
     * Start payment verification process
     */
    private function startPaymentVerification($notificationId, $transactionId) {
        try {
            // Initiate Telebirr payment verification
            $verificationResult = $this->verifyTelebirrPayment($transactionId);
            
            if ($verificationResult['success']) {
                $this->updateNotificationStatus($notificationId, 'verified');
                $this->processSuccessfulDeposit($notificationId, $verificationResult['amount']);
            } else {
                $this->updateNotificationStatus($notificationId, 'failed');
                $this->sendFailedNotification($notificationId);
            }
            
        } catch (Exception $e) {
            $this->log('error', 'Error in payment verification: ' . $e->getMessage());
            $this->updateNotificationStatus($notificationId, 'pending');
        }
    }
    
    /**
     * Verify payment with Telebirr API
     */
    private function verifyTelebirrPayment($transactionId) {
        try {
            $url = $this->telebirrApiUrl . '/verify';
            
            $data = [
                'merchant_id' => $this->telebirrMerchantId,
                'transaction_id' => $transactionId,
                'api_key' => $this->telebirrApiKey
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                
                if ($result['status'] === 'success' && $result['verified'] === true) {
                    return [
                        'success' => true,
                        'amount' => $result['amount'],
                        'reference' => $result['reference']
                    ];
                }
            }
            
            return ['success' => false, 'message' => 'Payment not verified'];
            
        } catch (Exception $e) {
            $this->log('error', 'Telebirr verification error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Verification exception'];
        }
    }
    
    /**
     * Process successful deposit
     */
    private function processSuccessfulDeposit($notificationId, $amount) {
        try {
            // Get notification details
            $notification = $this->getNotificationDetails($notificationId);
            
            if (!$notification) {
                return false;
            }
            
            // Update user wallet
            $this->updateUserWallet($notification['user_id'], $amount);
            
            // Send success notification
            $this->sendSuccessNotification($notificationId, $amount);
            
            // Update notification status
            $this->updateNotificationStatus($notificationId, 'completed');
            
            $this->log('success', "Successfully processed deposit for user {$notification['user_id']}");
            return true;
            
        } catch (Exception $e) {
            $this->log('error', 'Error processing successful deposit: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user wallet balance
     */
    private function updateUserWallet($userId, $amount) {
        try {
            $sql = "UPDATE wallets SET balance = balance + ? WHERE user_id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$amount, $userId]);
            
        } catch (Exception $e) {
            $this->log('error', 'Error updating user wallet: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user details
     */
    private function getUserDetails($userId) {
        try {
            $sql = "SELECT u.username, u.email, 
                           COUNT(g.id) as total_games,
                           ROUND(COUNT(CASE WHEN g.winner_id = u.id THEN 1 END) * 100.0 / COUNT(g.id), 1) as win_rate
                    FROM users u 
                    LEFT JOIN games g ON u.id = g.player_id 
                    WHERE u.id = ? 
                    GROUP BY u.id, u.username, u.email";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['username' => 'Unknown', 'total_games' => 0, 'win_rate' => 0];
            
        } catch (Exception $e) {
            $this->log('error', 'Error getting user details: ' . $e->getMessage());
            return ['username' => 'Unknown', 'total_games' => 0, 'win_rate' => 0];
        }
    }
    
    /**
     * Log agent activities
     */
    private function log($type, $message, $context = null) {
        try {
            $sql = "INSERT INTO agent_logs (log_type, message, context) VALUES (?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$type, $message, json_encode($context)]);
            
        } catch (Exception $e) {
            error_log("Agent logging failed: " . $e->getMessage());
        }
    }
    
    /**
     * Update notification status
     */
    private function updateNotificationStatus($notificationId, $status) {
        try {
            $sql = "UPDATE deposit_notifications SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$status, $notificationId]);
            
        } catch (Exception $e) {
            $this->log('error', 'Error updating notification status: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update notification Telegram message ID
     */
    private function updateNotificationTelegramId($notificationId, $messageId) {
        try {
            $sql = "UPDATE deposit_notifications SET telegram_message_id = ?, notification_sent = TRUE WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$messageId, $notificationId]);
            
        } catch (Exception $e) {
            $this->log('error', 'Error updating Telegram message ID: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notification details
     */
    private function getNotificationDetails($notificationId) {
        try {
            $sql = "SELECT * FROM deposit_notifications WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$notificationId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $this->log('error', 'Error getting notification details: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send success notification to Telegram
     */
    private function sendSuccessNotification($notificationId, $amount) {
        try {
            $notification = $this->getNotificationDetails($notificationId);
            $user = $this->getUserDetails($notification['user_id']);
            
            $message = "✅ **Deposit Verified Successfully!**\n\n";
            $message .= "👤 **Player:** {$user['username']}\n";
            $message .= "💵 **Amount:** {$amount} ETB\n";
            $message .= "🔗 **Transaction ID:** `{$notification['transaction_id']}`\n\n";
            $message .= "💰 **Wallet updated successfully!**\n";
            $message .= "🎮 Player can now enjoy NetSa Bingo!";
            
            return $this->sendTelegramNotification($message, $notificationId);
            
        } catch (Exception $e) {
            $this->log('error', 'Error sending success notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send failed notification to Telegram
     */
    private function sendFailedNotification($notificationId) {
        try {
            $notification = $this->getNotificationDetails($notificationId);
            $user = $this->getUserDetails($notification['user_id']);
            
            $message = "❌ **Deposit Verification Failed!**\n\n";
            $message .= "👤 **Player:** {$user['username']}\n";
            $message .= "💵 **Amount:** {$notification['amount']} ETB\n";
            $message .= "🔗 **Transaction ID:** `{$notification['transaction_id']}`\n\n";
            $message .= "⚠️ **Action Required:**\n";
            $message .= "Please verify this payment manually or contact the player.";
            
            return $this->sendTelegramNotification($message, $notificationId);
            
        } catch (Exception $e) {
            $this->log('error', 'Error sending failed notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Public method to trigger deposit processing
     */
    public function handleDepositRequest($userId, $amount, $phoneNumber) {
        // Generate unique transaction ID
        $transactionId = 'NSB_' . strtoupper(uniqid()) . '_' . time();
        
        return $this->processDepositAttempt($userId, $amount, $phoneNumber, $transactionId);
    }
    
    /**
     * Get agent statistics
     */
    public function getAgentStats() {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_notifications,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(amount) as total_amount
                    FROM deposit_notifications 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $this->log('error', 'Error getting agent stats: ' . $e->getMessage());
            return false;
        }
    }
}
?>

<?php
/**
 * Admin notification system
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

class Notifications {
    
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
     * Send notification to admin bot
     */
    private static function sendToAdmin($text) {
        try {
            $admin_ids = Database::getAdminTelegramIds();
            
            // Also include hardcoded admin IDs
            $all_admin_ids = array_merge($admin_ids, ADMIN_TELEGRAM_IDS);
            $all_admin_ids = array_unique($all_admin_ids);
            
            if (empty($all_admin_ids)) {
                error_log("No admin Telegram IDs found");
                return false;
            }
            
            $url = "https://api.telegram.org/bot" . ADMIN_BOT_TOKEN . "/sendMessage";
            
            foreach ($all_admin_ids as $admin_id) {
                $data = [
                    'chat_id' => $admin_id,
                    'text' => $text,
                    'parse_mode' => 'HTML'
                ];
                
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_exec($ch);
                curl_close($ch);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error sending admin notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Notify admin when new user starts bot
     */
    public static function notifyAdminNewUser($telegram_id, $full_name, $phone, $username = null) {
        $current_time = date("Y-m-d H:i:s");
        
        $text = "🆕 <b>New User Started Bot</b>\n\n";
        $text .= "👤 <b>User Details:</b>\n";
        $text .= "• Name: " . self::escapeHtml($full_name ?: 'N/A') . "\n";
        $text .= "• Username: @" . self::escapeHtml($username ?: 'N/A') . "\n";
        $text .= "• Telegram ID: <code>" . $telegram_id . "</code>\n";
        $text .= "• Phone: <code>" . self::escapeHtml($phone) . "</code>\n\n";
        $text .= "⏰ <b>Time:</b> " . $current_time . "\n\n";
        $text .= "<i>A new user has started the NetSa Bingo bot!</i>";
        
        return self::sendToAdmin($text);
    }
    
    /**
     * Notify admin when user shares contact
     */
    public static function notifyAdminContactShared($telegram_id, $full_name, $phone, $username = null, $is_new_user = false) {
        $current_time = date("Y-m-d H:i:s");
        $user_type = $is_new_user ? "🆕 New User" : "👤 Existing User";
        
        $text = "📱 <b>Contact Shared</b>\n\n";
        $text .= $user_type . "\n\n";
        $text .= "👤 <b>User Details:</b>\n";
        $text .= "• Name: " . self::escapeHtml($full_name ?: 'N/A') . "\n";
        $text .= "• Username: @" . self::escapeHtml($username ?: 'N/A') . "\n";
        $text .= "• Telegram ID: <code>" . $telegram_id . "</code>\n";
        $text .= "• Phone: <code>" . self::escapeHtml($phone) . "</code>\n\n";
        $text .= "⏰ <b>Time:</b> " . $current_time . "\n\n";
        $text .= "<i>User has shared their contact information.</i>";
        
        return self::sendToAdmin($text);
    }
    
    /**
     * Notify admin when user clicks deposit menu
     */
    public static function notifyAdminDepositClicked($telegram_id, $full_name, $username = null, $balance = null) {
        $current_time = date("Y-m-d H:i:s");
        
        $text = "💳 <b>Deposit Menu Accessed</b>\n\n";
        $text .= "👤 <b>User Details:</b>\n";
        $text .= "• Name: " . self::escapeHtml($full_name ?: 'N/A') . "\n";
        $text .= "• Username: @" . self::escapeHtml($username ?: 'N/A') . "\n";
        $text .= "• Telegram ID: <code>" . $telegram_id . "</code>\n";
        
        if ($balance !== null) {
            $text .= "• Current Balance: " . number_format($balance, 2) . " ETB\n";
        }
        
        $text .= "\n⏰ <b>Time:</b> " . $current_time . "\n\n";
        $text .= "<i>User has accessed the deposit menu and may be ready to make a deposit.</i>";
        
        return self::sendToAdmin($text);
    }
    
    /**
     * Notify admin when user submits withdrawal request
     */
    public static function notifyAdminWithdrawalRequest($telegram_id, $full_name, $username = null, $amount = null, $ticket_id = null) {
        $current_time = date("Y-m-d H:i:s");
        
        $text = "🏧 <b>New Withdrawal Request</b>\n\n";
        $text .= "👤 <b>User Details:</b>\n";
        $text .= "• Name: " . self::escapeHtml($full_name ?: 'N/A') . "\n";
        $text .= "• Username: @" . self::escapeHtml($username ?: 'N/A') . "\n";
        $text .= "• Telegram ID: <code>" . $telegram_id . "</code>\n";
        
        if ($amount !== null) {
            $text .= "• Amount: " . number_format($amount, 2) . " ETB\n";
        }
        
        if ($ticket_id) {
            $text .= "• Ticket ID: #" . $ticket_id . "\n";
        }
        
        $text .= "\n⏰ <b>Time:</b> " . $current_time . "\n\n";
        $text .= "⚠️ <b>Action Required:</b>\n";
        $text .= "Please review and process this withdrawal request.\n\n";
        $text .= "<i>User has submitted a withdrawal request and is waiting for processing.</i>";
        
        return self::sendToAdmin($text);
    }
    
    /**
     * Send OTP to user
     */
    public static function sendOtpToUser($telegram_id, $otp_code) {
        try {
            $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendMessage";
            
            $message = "🔐 <b>Password Reset OTP</b>\n\n";
            $message .= "Your one-time password (OTP) for password reset is:\n\n";
            $message .= "<b><code>" . htmlspecialchars($otp_code) . "</code></b>\n\n";
            $message .= "⏰ This OTP is valid for 5 minutes.\n\n";
            $message .= "⚠️ <i>Do not share this code with anyone.</i>\n\n";
            $message .= "If you didn't request this, please ignore this message.";
            
            $data = [
                'chat_id' => $telegram_id,
                'text' => $message,
                'parse_mode' => 'HTML'
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            curl_close($ch);
            
            return json_decode($result, true)['ok'] ?? false;
        } catch (Exception $e) {
            error_log("Error sending OTP to Telegram user {$telegram_id}: " . $e->getMessage());
            return false;
        }
    }
}


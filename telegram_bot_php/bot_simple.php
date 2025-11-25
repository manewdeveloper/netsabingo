<?php
/**
 * Simple Telegram Bot Handler (No Composer Required)
 * 
 * Direct API implementation without external libraries
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/handlers.php';
require_once __DIR__ . '/callbacks.php';
require_once __DIR__ . '/menu.php';

class TelegramBot {
    private $token;
    private $api_url;
    
    public function __construct($token) {
        $this->token = $token;
        $this->api_url = "https://api.telegram.org/bot{$token}/";
    }
    
    public function getUpdate() {
        $content = file_get_contents("php://input");
        return json_decode($content, true);
    }
    
    public function sendMessage($data) {
        return $this->apiRequest('sendMessage', $data);
    }
    
    public function editMessageText($data) {
        return $this->apiRequest('editMessageText', $data);
    }
    
    public function answerCallbackQuery($data) {
        return $this->apiRequest('answerCallbackQuery', $data);
    }
    
    private function apiRequest($method, $data) {
        $url = $this->api_url . $method;
        
        // Log API request
        $log_file = __DIR__ . '/bot.log';
        $log_entry = date('Y-m-d H:i:s') . " - API Request: {$method} to chat_id: " . ($data['chat_id'] ?? 'N/A') . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($curl_error) {
            $error_log_file = __DIR__ . '/bot_error.log';
            $error_msg = date('Y-m-d H:i:s') . " - cURL Error: " . $curl_error . "\n";
            file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            return ['ok' => false, 'error' => $curl_error];
        }
        
        $decoded = json_decode($result, true);
        
        // Log API response
        if (!$decoded || !isset($decoded['ok']) || !$decoded['ok']) {
            $error_log_file = __DIR__ . '/bot_error.log';
            $error_msg = date('Y-m-d H:i:s') . " - API Error ({$method}): " . json_encode($decoded) . "\n";
            $error_msg .= "HTTP Code: {$http_code}\n";
            $error_msg .= "Response: " . substr($result, 0, 500) . "\n";
            file_put_contents($error_log_file, $error_msg, FILE_APPEND);
        } else {
            $log_entry = date('Y-m-d H:i:s') . " - API Success: {$method}\n";
            file_put_contents($log_file, $log_entry, FILE_APPEND);
        }
        
        return $decoded;
    }
}

// Simple Update class
class Update {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getMessage() {
        if (isset($this->data['message'])) {
            return new Message($this->data['message']);
        }
        return null;
    }
    
    public function getCallbackQuery() {
        if (isset($this->data['callback_query'])) {
            return new CallbackQuery($this->data['callback_query']);
        }
        return null;
    }
}

class Message {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getText($command_only = false) {
        if ($command_only) {
            // Get text after command
            $text = $this->data['text'] ?? '';
            $parts = explode(' ', $text, 2);
            return isset($parts[1]) ? $parts[1] : '';
        }
        return $this->data['text'] ?? null;
    }
    
    public function getFrom() {
        return new User($this->data['from'] ?? []);
    }
    
    public function getChat() {
        return new Chat($this->data['chat'] ?? []);
    }
    
    public function getContact() {
        return isset($this->data['contact']) ? new Contact($this->data['contact']) : null;
    }
}

class User {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getId() {
        return $this->data['id'] ?? 0;
    }
    
    public function getFirstName() {
        return $this->data['first_name'] ?? '';
    }
    
    public function getLastName() {
        return $this->data['last_name'] ?? '';
    }
    
    public function getUsername() {
        return $this->data['username'] ?? null;
    }
}

class Chat {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getId() {
        return $this->data['id'] ?? 0;
    }
}

class Contact {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getPhoneNumber() {
        return $this->data['phone_number'] ?? null;
    }
}

class CallbackQuery {
    private $data;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function getId() {
        return $this->data['id'] ?? '';
    }
    
    public function getData() {
        return $this->data['data'] ?? '';
    }
    
    public function getFrom() {
        return new User($this->data['from'] ?? []);
    }
    
    public function getMessage() {
        return isset($this->data['message']) ? new Message($this->data['message']) : null;
    }
}

// Main handler
try {
    // Log incoming update (for debugging)
    $log_file = __DIR__ . '/bot.log';
    $error_log_file = __DIR__ . '/bot_error.log';
    
    $bot = new TelegramBot(BOT_TOKEN);
    $update_data = $bot->getUpdate();
    
    // Log update
    if (!empty($update_data)) {
        $log_entry = date('Y-m-d H:i:s') . " - Update received: " . json_encode($update_data) . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
    }
    
    if (empty($update_data)) {
        http_response_code(400);
        echo "No update data";
        exit;
    }
    
    $update = new Update($update_data);
    $message = $update->getMessage();
    $callback_query = $update->getCallbackQuery();
    
    // Handle callback queries
    if ($callback_query) {
        $log_entry = date('Y-m-d H:i:s') . " - Callback query received: " . json_encode($callback_query->getData()) . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
        
        try {
            $result = Callbacks::handleCallback($bot, $update);
            $log_entry = date('Y-m-d H:i:s') . " - Callback handler result: " . json_encode($result) . "\n";
            file_put_contents($log_file, $log_entry, FILE_APPEND);
            
            if (!$result) {
                error_log("Callback handler returned null/empty result");
            } elseif (isset($result['ok']) && !$result['ok']) {
                $error_msg = isset($result['description']) ? $result['description'] : json_encode($result);
                error_log("Callback handler returned error: " . $error_msg);
            }
        } catch (Exception $e) {
            $error_msg = date('Y-m-d H:i:s') . " - Callback Exception: " . $e->getMessage() . "\n";
            $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
            file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            error_log("Callback Error: " . $e->getMessage());
            
            // Try to send error message to user
            try {
                $chat_id = $callback_query->getMessage() ? $callback_query->getMessage()->getChat()->getId() : null;
                if ($chat_id) {
                    $bot->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "❌ An error occurred. Please try again."
                    ]);
                }
            } catch (Exception $e2) {
                // Ignore
            }
        } catch (Error $e) {
            $error_msg = date('Y-m-d H:i:s') . " - Callback PHP Error: " . $e->getMessage() . "\n";
            $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
            file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            error_log("Callback PHP Error: " . $e->getMessage());
        }
        http_response_code(200);
        echo "OK";
        exit;
    }
    
    // Handle messages
    if ($message) {
        $text = $message->getText();
        $chat_id = $message->getChat()->getId();
        
        // Log message processing
        $log_entry = date('Y-m-d H:i:s') . " - Processing message: " . ($text ?: 'no text') . " from chat_id: " . $chat_id . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
        
        // Handle commands
        if ($text && strpos($text, '/') === 0) {
            $command = strtok($text, ' ');
            $command = str_replace('/', '', $command);
            
            $log_entry = date('Y-m-d H:i:s') . " - Command detected: " . $command . "\n";
            file_put_contents($log_file, $log_entry, FILE_APPEND);
            
            try {
                switch ($command) {
                    case 'start':
                        $log_entry = date('Y-m-d H:i:s') . " - Calling handleStart\n";
                        file_put_contents($log_file, $log_entry, FILE_APPEND);
                        $result = Handlers::handleStart($bot, $update);
                        $log_entry = date('Y-m-d H:i:s') . " - handleStart result: " . json_encode($result) . "\n";
                        file_put_contents($log_file, $log_entry, FILE_APPEND);
                        break;
                        
                    case 'cancel':
                        Handlers::handleCancel($bot, $update);
                        break;
                        
                    case 'help':
                        $data = [
                            'chat_id' => $chat_id,
                            'text' => "❓ <b>NetSa Bingo Help</b>\n\nUse /start to register and get started!\n\nChoose an option below:",
                            'reply_markup' => Menu::mainMenu(),
                            'parse_mode' => 'HTML'
                        ];
                        $result = $bot->sendMessage($data);
                        $log_entry = date('Y-m-d H:i:s') . " - Help sent, result: " . json_encode($result) . "\n";
                        file_put_contents($log_file, $log_entry, FILE_APPEND);
                        break;
                        
                    default:
                        $data = [
                            'chat_id' => $chat_id,
                            'text' => "Unknown command. Use /start to begin or /help for help."
                        ];
                        $bot->sendMessage($data);
                        break;
                }
            } catch (Exception $e) {
                $error_msg = date('Y-m-d H:i:s') . " - Command Error: " . $e->getMessage() . "\n";
                $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
                error_log("Command Error: " . $e->getMessage());
                
                // Send error message to user
                try {
                    $bot->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "❌ An error occurred. Please try again later."
                    ]);
                } catch (Exception $e2) {
                    // Ignore
                }
            } catch (Error $e) {
                $error_msg = date('Y-m-d H:i:s') . " - PHP Error: " . $e->getMessage() . "\n";
                $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            }
        }
        // Handle contact
        elseif ($message->getContact()) {
            try {
                $contact = $message->getContact();
                $phone = $contact->getPhoneNumber();
                $log_entry = date('Y-m-d H:i:s') . " - Contact received: {$phone}\n";
                file_put_contents($log_file, $log_entry, FILE_APPEND);
                error_log("bot_simple: Processing contact - phone: {$phone}");
                
                $result = Handlers::handleContact($bot, $update);
                $log_entry = date('Y-m-d H:i:s') . " - Contact handler result: " . json_encode($result) . "\n";
                file_put_contents($log_file, $log_entry, FILE_APPEND);
            } catch (Exception $e) {
                $error_msg = date('Y-m-d H:i:s') . " - Contact Error: " . $e->getMessage() . "\n";
                $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
                error_log("bot_simple: Contact exception: " . $e->getMessage());
            } catch (Error $e) {
                $error_msg = date('Y-m-d H:i:s') . " - Contact PHP Error: " . $e->getMessage() . "\n";
                $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
                error_log("bot_simple: Contact PHP error: " . $e->getMessage());
            }
        }
        // Handle text
        elseif ($text) {
            try {
                Handlers::handleText($bot, $update);
            } catch (Exception $e) {
                $error_msg = date('Y-m-d H:i:s') . " - Text Error: " . $e->getMessage() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            } catch (Error $e) {
                $error_msg = date('Y-m-d H:i:s') . " - Text PHP Error: " . $e->getMessage() . "\n";
                file_put_contents($error_log_file, $error_msg, FILE_APPEND);
            }
        }
    }
    
    http_response_code(200);
    echo "OK";
    
} catch (Exception $e) {
    $error_log_file = __DIR__ . '/bot_error.log';
    $error_msg = date('Y-m-d H:i:s') . " - Bot Error: " . $e->getMessage() . "\n";
    $error_msg .= "Stack trace: " . $e->getTraceAsString() . "\n\n";
    file_put_contents($error_log_file, $error_msg, FILE_APPEND);
    error_log("Bot Error: " . $e->getMessage());
    http_response_code(500);
    echo "Error";
}


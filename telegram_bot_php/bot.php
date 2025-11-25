<?php
/**
 * Main Telegram Bot Entry Point
 * 
 * This file handles webhook updates from Telegram
 * For Plesk deployment, set this as webhook endpoint
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/handlers.php';
require_once __DIR__ . '/callbacks.php';
require_once __DIR__ . '/menu.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Exception\TelegramException;

try {
    // Create Telegram instance
    $telegram = new Telegram(BOT_TOKEN, BOT_USERNAME);
    
    // Get update
    $update = $telegram->handleGetUpdate();
    
    if (!$update->isValid()) {
        http_response_code(400);
        echo "Invalid update";
        exit;
    }
    
    $message = $update->getMessage();
    $callback_query = $update->getCallbackQuery();
    
    // Handle callback queries (inline keyboard buttons)
    if ($callback_query) {
        Callbacks::handleCallback($telegram, $update);
        http_response_code(200);
        echo "OK";
        exit;
    }
    
    // Handle messages
    if ($message) {
        $text = $message->getText();
        
        // Handle commands
        if ($text && strpos($text, '/') === 0) {
            $command = strtok($text, ' ');
            $command = str_replace('/', '', $command);
            
            switch ($command) {
                case 'start':
                    Handlers::handleStart($telegram, $update);
                    break;
                    
                case 'cancel':
                    Handlers::handleCancel($telegram, $update);
                    break;
                    
                case 'help':
                    // Show help menu
                    $data = [
                        'chat_id' => $message->getChat()->getId(),
                        'text' => "❓ <b>NetSa Bingo Help</b>\n\nUse /start to register and get started!\n\nChoose an option below:",
                        'reply_markup' => Menu::mainMenu(),
                        'parse_mode' => 'HTML'
                    ];
                    $telegram->sendMessage($data);
                    break;
                    
                default:
                    // Unknown command
                    $data = [
                        'chat_id' => $message->getChat()->getId(),
                        'text' => "Unknown command. Use /start to begin or /help for help."
                    ];
                    $telegram->sendMessage($data);
                    break;
            }
        }
        // Handle contact sharing
        elseif ($message->getContact()) {
            Handlers::handleContact($telegram, $update);
        }
        // Handle text messages
        elseif ($text) {
            Handlers::handleText($telegram, $update);
        }
    }
    
    http_response_code(200);
    echo "OK";
    
} catch (TelegramException $e) {
    error_log("Telegram Exception: " . $e->getMessage());
    http_response_code(500);
    echo "Error";
} catch (Exception $e) {
    error_log("General Exception: " . $e->getMessage());
    http_response_code(500);
    echo "Error";
}


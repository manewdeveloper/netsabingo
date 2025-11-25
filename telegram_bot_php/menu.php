<?php
/**
 * Menu and keyboard generation functions
 */

class Menu {
    
    /**
     * Phone request keyboard
     */
    public static function phoneRequestMarkup() {
        return json_encode([
            'keyboard' => [
                [
                    [
                        'text' => '📱 Share My Phone',
                        'request_contact' => true
                    ]
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true
        ]);
    }
    
    /**
     * Remove keyboard
     */
    public static function removeMarkup() {
        return json_encode([
            'remove_keyboard' => true
        ]);
    }
    
    /**
     * Main menu inline keyboard
     */
    public static function mainMenu() {
        return json_encode([
            'inline_keyboard' => [
                [
                    ['text' => '🎮 Play Game', 'callback_data' => 'play_game'],
                    ['text' => '🏆 Winning Patterns', 'callback_data' => 'winning_patterns']
                ],
                [
                    ['text' => '📘 Game Instructions', 'callback_data' => 'game_instructions'],
                    ['text' => '💰 My Balance', 'callback_data' => 'user_balance']
                ],
                [
                    ['text' => '👤 My Profile', 'callback_data' => 'user_profile'],
                    ['text' => '📊 Leaderboard', 'callback_data' => 'leaderboard']
                ],
                [
                    ['text' => '📜 Game History', 'callback_data' => 'game_history'],
                    ['text' => '💳 Deposit', 'callback_data' => 'deposit']
                ],
                [
                    ['text' => '🏧 Withdraw', 'callback_data' => 'withdraw'],
                    ['text' => '💸 Transfer', 'callback_data' => 'transfer']
                ],
                [
                    ['text' => '📜 My Transactions', 'callback_data' => 'transactions'],
                    ['text' => '👥 Referrals', 'callback_data' => 'referrals']
                ],
                [
                    ['text' => '🎟 Referral Voucher', 'callback_data' => 'referral_voucher'],
                    ['text' => '📞 Contact Support', 'callback_data' => 'support']
                ],
                [
                    ['text' => '❓ Help', 'callback_data' => 'help_menu']
                ]
            ]
        ]);
    }
    
    /**
     * Back to menu button
     */
    public static function backButton() {
        return json_encode([
            'inline_keyboard' => [
                [
                    ['text' => '⬅️ Back to Menu', 'callback_data' => 'back_to_menu']
                ]
            ]
        ]);
    }
}


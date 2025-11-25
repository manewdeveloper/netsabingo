# menu.py

from telegram import (
    KeyboardButton,
    ReplyKeyboardMarkup,
    ReplyKeyboardRemove,
    InlineKeyboardButton,
    InlineKeyboardMarkup,
)

def phone_request_markup():
    kb = [
        [KeyboardButton("📱 Share My Phone", request_contact=True)]
    ]
    return ReplyKeyboardMarkup(
        kb, resize_keyboard=True, one_time_keyboard=True
    )

def remove_markup():
    return ReplyKeyboardRemove()

def main_menu():
    rows = [
        [InlineKeyboardButton("🎮 Play Game", callback_data="play_game"),
         InlineKeyboardButton("🏆 Winning Patterns", callback_data="winning_patterns")],
        [InlineKeyboardButton("📘 Game Instructions", callback_data="game_instructions"),
         InlineKeyboardButton("💰 My Balance", callback_data="user_balance")],
        [InlineKeyboardButton("👤 My Profile", callback_data="user_profile"),
         InlineKeyboardButton("📊 Leaderboard", callback_data="leaderboard")],
        [InlineKeyboardButton("📜 Game History", callback_data="game_history"),
         InlineKeyboardButton("💳 Deposit", callback_data="deposit")],
        [InlineKeyboardButton("🏧 Withdraw", callback_data="withdraw"),
         InlineKeyboardButton("💸 Transfer", callback_data="transfer")],
        [InlineKeyboardButton("📜 My Transactions", callback_data="transactions"),
         InlineKeyboardButton("👥 Referrals", callback_data="referrals")],
        [InlineKeyboardButton("🎟 Referral Voucher", callback_data="referral_voucher"),
         InlineKeyboardButton("📞 Contact Support", callback_data="support")],
        [InlineKeyboardButton("❓ Help", callback_data="help_menu")]
    ]
    return InlineKeyboardMarkup(rows)

def play_game_menu():
    return InlineKeyboardMarkup([
        [InlineKeyboardButton("▶️ Start Playing", callback_data="start_playing")]
    ])
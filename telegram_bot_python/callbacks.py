# callbacks.py

from telegram import Update, InlineKeyboardButton, InlineKeyboardMarkup, WebAppInfo
from telegram.ext import ContextTypes
from menu import main_menu, play_game_menu
from database import (
    get_user_balance, get_user_transactions, create_support_ticket,
    get_user_profile, get_leaderboard, get_user_game_history, update_user_profile
)
from notifications import notify_admin_deposit_clicked, notify_admin_withdrawal_request
import re
import asyncio
from datetime import datetime

def escape_markdown(text):
    """Escape special characters for Markdown parsing (only user data, not formatting)"""
    if not text:
        return ""
    text = str(text)
    # Escape special markdown characters that break parsing
    # But preserve formatting characters that are part of our templates
    special_chars = ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '=', '|', '{', '}']
    for char in special_chars:
        text = text.replace(char, f'\\{char}')
    return text

def escape_html(text):
    """Escape special characters for HTML parsing"""
    if not text:
        return ""
    text = str(text)
    text = text.replace('&', '&amp;')
    text = text.replace('<', '&lt;')
    text = text.replace('>', '&gt;')
    return text

async def menu_callback(update: Update, context: ContextTypes.DEFAULT_TYPE):
    query = update.callback_query
    await query.answer()

    # Handle dynamic callback data (e.g., share_copy_CODE)
    callback_data = query.data
    if callback_data.startswith("share_copy_"):
        referral_code = callback_data.replace("share_copy_", "")
        await share_copy_link(update, context, referral_code)
        return

    menu_handlers = {
        "play_game": play_game,
        "winning_patterns": winning_patterns,
        "game_instructions": game_instructions,
        "user_balance": user_balance,
        "user_profile": user_profile,
        "leaderboard": leaderboard,
        "game_history": game_history,
        "deposit": deposit,
        "withdraw": withdraw,
        "submit_withdrawal": submit_withdrawal,
        "transfer": transfer,
        "transactions": transactions,
        "referrals": referrals,
        "referral_voucher": referral_voucher,
        "share_referral": share_referral,
        "share_facebook": share_facebook,
        "share_telegram": share_telegram,
        "share_whatsapp": share_whatsapp,
        "share_twitter": share_twitter,
        "share_web_page": share_web_page,
        "support": support,
        "help_menu": help_menu,
        "start_playing": start_playing,
        "back_to_menu": back_to_menu,
        "call_support": support,  # Alias for support
        "edit_profile": edit_profile,
        "edit_name": edit_name,
        "edit_email": edit_email,
        "edit_phone": edit_phone,
    }

    func = menu_handlers.get(query.data)
    if func:
        await func(update, context)
    else:
        await query.edit_message_text("Sorry, this menu option is not implemented.")

# Controller functions

async def play_game(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id

    # Show game preparation message
    message = """🎮 <b>NetSa Bingo Game</b>

🎯 Get ready to play! We're preparing your bingo cards...

💰 <b>Betting Options:</b>
• Minimum bet: 10 ETB
• Maximum bet: 100 ETB
• Jackpot: 1000 ETB

⚡ <b>Quick Access:</b>
Click below to open the betting interface as a popup:"""

    # Create inline keyboard with web app that opens as popup
    keyboard = [
        [InlineKeyboardButton("🎯 Start Playing", web_app=WebAppInfo(url="https://www.netsabingo.et/betamount.php"))],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def start_playing(update, context):
    query = update.callback_query
    await query.edit_message_text(
        "🎮 <b>Opening Game Interface...</b>\n\n"
        "🔗 Click here to start playing: https://www.netsabingo.et/betamount.php",
        parse_mode='HTML'
    )

async def winning_patterns(update, context):
    query = update.callback_query

    message = """🏆 <b>NetSa Bingo Winning Patterns</b>

🎯 <b>How to Win:</b>
• <b>Full House (Bingo)</b>: Complete any line (horizontal, vertical, diagonal)
• <b>Line Wins</b>: Complete horizontal, vertical, or diagonal lines
• <b>Corners</b>: Mark all four corners
• <b>X Pattern</b>: Complete both diagonals

💎 <b>Prize Structure:</b>
• Line: 2x bet amount
• Two Lines: 5x bet amount
• Full House: 10x bet amount
• Early Bingo: 15x bet amount

🖼️ <b>Pattern Examples:</b>
[Winning patterns image would be displayed here]

🎮 <b>Play Now</b>: https://www.netsabingo.et/betamount.php"""

    keyboard = [
        [InlineKeyboardButton("🎮 Play Now", url="https://www.netsabingo.et/betamount.php")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def game_instructions(update, context):
    query = update.callback_query

    message = """📘 <b>NetSa Bingo Game Instructions</b>

🎮 <b>How to Play:</b>

1️⃣ <b>Registration</b>: Share your phone number to register
2️⃣ <b>Choose Bet</b>: Select your bet amount (10-100 ETB)
3️⃣ <b>Get Cards</b>: Receive 3 unique bingo cards
4️⃣ <b>Numbers Called</b>: Watch for called numbers on your cards
5️⃣ <b>Mark Numbers</b>: Mark matching numbers on your cards
6️⃣ <b>Win Patterns</b>: Complete winning patterns to win prizes

🎯 <b>Game Rules:</b>
• Each game lasts 5-10 minutes
• Numbers are called every 10 seconds
• Mark numbers by clicking/tapping them
• First to complete a pattern wins
• Multiple winners possible per game

💰 <b>Betting:</b>
• Minimum: 10 ETB per card
• Maximum: 100 ETB per card
• Jackpot: 1000 ETB for full house
• Auto-play available

🏆 <b>Winning:</b>
• Line: 2x your bet
• Two Lines: 5x your bet
• Full House: 10x your bet
• Early Bingo: 15x your bet

⚡ <b>Quick Start:</b>
Click below to begin playing!"""

    keyboard = [
        [InlineKeyboardButton("🎮 Start Playing", url="https://www.netsabingo.et/betamount.php")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def user_balance(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get user balance
    balance_result = await get_user_balance(pool, telegram_id)

    if balance_result['success']:
        balance = balance_result['balance']
        currency = balance_result['currency']
        referral_code = escape_html(balance_result['referral_code'])

        message = f"""💰 <b>Your Account Balance</b>

👤 <b>Account Info:</b>
• Balance: {balance:.2f} {escape_html(currency)}
• Referral Code: <code>{referral_code}</code>

💳 <b>Quick Actions:</b>
• Deposit money to play more
• Withdraw winnings
• View transaction history

🎮 <b>Ready to Play?</b>
Minimum bet: 5 ETB
Your balance allows: {int(balance // 5)} games"""

        keyboard = [
            [InlineKeyboardButton("💳 Deposit", callback_data="deposit"), InlineKeyboardButton("🏧 Withdraw", callback_data="withdraw")],
            [InlineKeyboardButton("📜 Transactions", callback_data="transactions")],
            [InlineKeyboardButton("🎮 Play Now", url="https://www.netsabingo.et/betamount.php")],
            [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
        ]
        reply_markup = InlineKeyboardMarkup(keyboard)
    else:
        message = "❌ Unable to retrieve your balance. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]]
        reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def deposit(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data.get("db_pool")
    
    # Get user info for notification
    user = query.from_user
    full_name = (user.full_name or "").strip()
    username = user.username
    
    # Get user balance if available
    balance = None
    if pool:
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            balance = balance_result['balance']
    
    # Notify admin that user clicked deposit menu
    asyncio.create_task(notify_admin_deposit_clicked(
        telegram_id=telegram_id,
        full_name=full_name,
        username=username,
        balance=balance
    ))

    # Use HTML parse mode to avoid Markdown parsing issues with special characters
    message = """💳 <b>Deposit Money</b>

💰 <b>Deposit Options:</b>

1️⃣ <b>Bank Transfer</b>
• CBE Bank: 1000123456789
• Account Name: NetSa Bingo PLC
• Reference: Your phone number

2️⃣ <b>Mobile Money</b>
• TeleBirr: +251911123456
• HelloCash: +251922123456

3️⃣ <b>Online Payment</b>
• Coming soon via website

📋 <b>Deposit Instructions:</b>
1. Transfer money to any account above
2. Use your phone number as reference
3. Send screenshot to support
4. Money credited within 5 minutes

💬 <b>Need Help?</b>
Contact support: @netsabingo_support

⚠️ <b>Important:</b>
• Minimum deposit: 10 ETB
• Processing time: 1-5 minutes
• All deposits are secure"""

    keyboard = [
        [InlineKeyboardButton("📞 Contact Support", callback_data="support")],
        [InlineKeyboardButton("💰 Check Balance", callback_data="user_balance")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def withdraw(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get user balance first
    balance_result = await get_user_balance(pool, telegram_id)

    if not balance_result['success']:
        message = "❌ Unable to check your balance. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]]
        reply_markup = InlineKeyboardMarkup(keyboard)
    else:
        balance = balance_result['balance']

        if balance < 20:
            message = f"""🏧 <b>Withdrawal Request</b>

❌ <b>Insufficient Balance</b>
• Your balance: {balance:.2f} ETB
• Minimum withdrawal: 20 ETB

💡 <b>Need more funds?</b>
Deposit money to increase your balance and withdraw winnings!

🎮 <b>Start Playing:</b>
Play games to win and build your balance."""

            keyboard = [
                [InlineKeyboardButton("💳 Deposit Money", callback_data="deposit")],
                [InlineKeyboardButton("🎮 Play Now", url="https://www.netsabingo.et/betamount.php")],
                [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
            ]
            reply_markup = InlineKeyboardMarkup(keyboard)
        else:
            message = f"""🏧 <b>Withdrawal Request</b>

💰 <b>Your Balance:</b> {balance:.2f} ETB

📋 <b>Choose Withdrawal Method:</b>

1️⃣ <b>Bank Transfer</b> (Free)
• Available for amounts >50 ETB
• Processing: 1-2 business days

2️⃣ <b>Mobile Money</b> (2 ETB fee)
• TeleBirr & HelloCash
• Instant processing
• Available 24/7

📝 <b>To submit withdrawal request:</b>
Click the button below to contact support with your withdrawal details."""

            keyboard = [
                [InlineKeyboardButton("📝 Request Withdrawal", callback_data="submit_withdrawal")],
                [InlineKeyboardButton("💰 Check Balance", callback_data="user_balance")],
                [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
            ]
            reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def submit_withdrawal(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get user balance for context
    balance_result = await get_user_balance(pool, telegram_id)

    if not balance_result['success']:
        message = "❌ Unable to check your balance. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]]
        reply_markup = InlineKeyboardMarkup(keyboard)
    else:
        balance = balance_result['balance']

        # Create a withdrawal request ticket
        subject = f"Withdrawal Request - {balance:.2f} ETB"
        message_content = f"""Withdrawal Request Details:

Amount: {balance:.2f} ETB
Telegram ID: {telegram_id}
User: {balance_result['full_name']}

Please process this withdrawal request.
The user will provide payment method details via chat."""

        ticket_result = await create_support_ticket(
            pool, telegram_id, subject, message_content, "withdrawal", "normal"
        )

        if ticket_result['success']:
            # Get user info for notification
            user = query.from_user
            full_name = balance_result.get('full_name') or (user.full_name or "").strip()
            username = user.username
            
            # Notify admin about withdrawal request
            asyncio.create_task(notify_admin_withdrawal_request(
                telegram_id=telegram_id,
                full_name=full_name,
                username=username,
                amount=balance,
                ticket_id=ticket_result['ticket_id']
            ))
            
            message = f"""✅ <b>Withdrawal Request Submitted Successfully!</b>

🎫 <b>Ticket ID:</b> #{ticket_result['ticket_id']}

💰 <b>Request Details:</b>
• Amount: {balance:.2f} ETB
• Status: Pending Review

📞 <b>Next Steps:</b>
1. Our support team will review your request
2. You'll be contacted for payment method details
3. Processing typically takes 1-2 business days

💬 <b>Need to provide payment details?</b>
Contact our support team now with your preferred payment method.

⚠️ <b>Important:</b>
• All withdrawals require manual verification
• Large amounts may need additional documentation
• Processing times may vary during peak hours"""

            keyboard = [
                [InlineKeyboardButton("📞 Contact Support Now", url="https://t.me/netsabingo_support")],
                [InlineKeyboardButton("💰 Check Balance", callback_data="user_balance")],
                [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
            ]
            reply_markup = InlineKeyboardMarkup(keyboard)
        else:
            message = f"""❌ <b>Failed to Submit Withdrawal Request</b>

There was an error processing your request. Please try again or contact support directly.

💬 <b>Contact Support:</b>
@netsabingo_support"""

            keyboard = [
                [InlineKeyboardButton("📞 Contact Support Now", url="https://t.me/netsabingo_support")],
                [InlineKeyboardButton("💰 Check Balance", callback_data="user_balance")],
                [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
            ]
            reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def transfer(update, context):
    query = update.callback_query

    message = """💸 <b>Transfer Money</b>

🔄 <b>Transfer Features:</b>

• Send money to other players
• Use referral codes to find friends
• Instant transfers
• No fees for transfers

📋 <b>How to Transfer:</b>
1. Get recipient's referral code
2. Enter amount to transfer
3. Confirm transfer
4. Recipient gets instant notification

⚠️ <b>Important:</b>
• Minimum transfer: 5 ETB
• Transfers are irreversible
• Only to verified users
• Maximum 10 transfers per day

💬 <b>Need help with transfers?</b>
Contact support for assistance."""

    keyboard = [
        [InlineKeyboardButton("📞 Contact Support", callback_data="support")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def transactions(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get recent transactions
    tx_result = await get_user_transactions(pool, telegram_id, limit=5)

    if tx_result['success'] and tx_result['transactions']:
        transactions = tx_result['transactions']
        message = "📜 <b>Recent Transactions</b>\n\n"

        for tx in transactions:
            tx_type = escape_html(tx['type'].title())
            amount = f"{tx['amount']:.2f} {escape_html(tx['currency'])}"
            status = escape_html(tx['status'].title())
            date = tx['created_at'].strftime("%d/%m/%Y %H:%M") if tx['created_at'] else "N/A"

            message += f"• {tx_type}: {amount} ({status})\n  📅 {escape_html(date)}\n\n"

        message += "💡 <b>Transaction Types:</b>\n"
        message += "• Deposit: Money added to wallet\n"
        message += "• Withdrawal: Money withdrawn\n"
        message += "• Win: Bingo winnings\n"
        message += "• Bet: Game participation\n"
    else:
        message = "📜 <b>Transaction History</b>\n\n"
        message += "No recent transactions found.\n\n"
        message += "Start playing to see your transaction history here!"

    keyboard = [
        [InlineKeyboardButton("💰 Check Balance", callback_data="user_balance")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def referrals(update, context):
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get user referral info
    balance_result = await get_user_balance(pool, telegram_id)

    if balance_result['success']:
        referral_code = balance_result['referral_code']
        escaped_code = escape_html(referral_code)
        
        # Website URLs
        website_base = "https://www.netsabingo.et"
        share_page_url = f"{website_base}/share.php?code={referral_code}"
        login_url = f"{website_base}/login.php?ref={referral_code}"
        telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"

        message = f"""👥 <b>Referral Program</b>

🎁 <b>Earn Money by Referring Friends!</b>

💰 <b>How it Works:</b>
• Share your referral code: <code>{escaped_code}</code>
• Friends get 20 ETB welcome bonus
• You earn 10 ETB for each referral
• Unlimited referrals allowed
• If you refer at least 5 players you will be a moderator

📊 <b>Your Referral Code:</b>
<code>{escaped_code}</code>

🔗 <b>Your Referral Links:</b>
• Telegram Bot: <code>{telegram_bot_url}</code>
• Website Login: <code>{login_url}</code>
• Share Page: <code>{share_page_url}</code>

🎯 <b>Referral Benefits:</b>
• 10 ETB per successful referral
• Instant payout to your wallet
• Track referrals in real-time
• No limits on earnings

📢 <b>Share on Social Media:</b>
Use the buttons below to share your referral code on all popular platforms!"""

        keyboard = [
            [InlineKeyboardButton("📱 Share on Social Media", callback_data="share_referral")],
            [InlineKeyboardButton("🌐 Open Share Page", url=share_page_url)],
            [InlineKeyboardButton("🎟 Use Voucher", callback_data="referral_voucher")],
            [InlineKeyboardButton("📞 Contact Support", callback_data="support")],
            [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
        ]
        reply_markup = InlineKeyboardMarkup(keyboard)
    else:
        message = "❌ Unable to load referral information. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]]
        reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def referral_voucher(update, context):
    query = update.callback_query

    message = """🎟 <b>Enter Referral Voucher</b>

🔑 <b>How to Use a Referral Code:</b>

1️⃣ <b>Get Code</b>: Ask a friend for their referral code
2️⃣ <b>Enter Code</b>: Send the code to this bot
3️⃣ <b>Get Bonus</b>: Both you and your friend get 10 ETB bonus!

📝 <b>Example:</b>
If your friend's code is <code>A1B2C3D4</code>, just send it as a message.

💰 <b>Bonuses:</b>
• You: +10 ETB bonus
• Friend: +10 ETB bonus
• Instant credit to wallets

⚠️ <b>Important:</b>
• One code per user only
• Code must be valid and unused
• Bonuses credited immediately
• Codes are case-sensitive

💬 <b>Don't have a code?</b>
Ask friends who already play NetSa Bingo!"""

    keyboard = [
        [InlineKeyboardButton("👥 Referral Program", callback_data="referrals")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def support(update, context):
    query = update.callback_query

    # Use HTML parse mode to avoid Markdown parsing issues with @, +, and email addresses
    message = """📞 <b>Contact Support</b>

🆘 <b>Need Help? We're Here for You!</b>

📱 <b>Contact Methods:</b>

1️⃣ <b>Telegram Support</b>
• @netsabingo_support
• Response: &lt; 5 minutes
• Available: 24/7

2️⃣ <b>Phone Support</b>
• +251911123456
• Working hours: 8 AM - 10 PM EAT
• Emergency: 24/7

3️⃣ <b>Email Support</b>
• support@netsabingo.et
• Response: &lt; 2 hours
• Business inquiries

🔧 <b>Common Issues:</b>
• Deposit not credited
• Game not loading
• Withdrawal problems
• Account verification
• Technical problems

📋 <b>Before Contacting:</b>
• Check your balance
• Review transaction history
• Try restarting the app
• Clear browser cache

💡 <b>Quick Solutions:</b>
• Game loading issues: Refresh page
• Deposit delays: Wait 5-10 minutes
• Login problems: Check internet connection

⚡ <b>Emergency Support:</b>
For urgent issues, call our hotline immediately!"""

    keyboard = [
        [InlineKeyboardButton("💬 Telegram Support", url="https://t.me/netsabingo_support")],
        [InlineKeyboardButton("📱 Call Support", callback_data="call_support")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def help_menu(update, context):
    query = update.callback_query

    message = """❓ <b>NetSa Bingo Help & Commands</b>

🎮 <b>Available Commands:</b>

/start - Register and get started
/play - Quick access to games
/balance - Check your wallet balance
/deposit - Deposit money instructions
/withdraw - Withdraw winnings
/help - Show this help menu

💡 <b>Quick Actions:</b>
• 🎮 Play Game - Start playing bingo
• 🏆 Winning Patterns - Learn how to win
• 📘 Game Instructions - Complete game guide
• 💰 My Balance - Check wallet & transactions
• 💳 Deposit - Add money to play
• 🏧 Withdraw - Cash out winnings
• 💸 Transfer - Send money to friends
• 📜 Transactions - View payment history
• 👥 Referrals - Earn by referring friends
• 🎟 Voucher - Use referral codes
• 📞 Support - Get help & support

🎯 <b>Getting Started:</b>
1. Share your phone number to register
2. Deposit money (minimum 10 ETB)
3. Start playing bingo!
4. Win prizes and withdraw winnings

💰 <b>Betting Guide:</b>
• Min bet: 5 ETB per game
• Max bet: 100 ETB per game
• Jackpot: 1000 ETB
• Multiple cards per game

🏆 <b>Winning Patterns:</b>
• Line: 2x bet amount
• Two Lines: 5x bet amount
• Full House: 10x bet amount
• Early Bingo: 15x bet amount

📞 <b>Need More Help?</b>
Contact our support team anytime!"""

    keyboard = [
        [InlineKeyboardButton("🎮 Play Now", url="https://www.netsabingo.et/betamount.php")],
        [InlineKeyboardButton("📞 Contact Support", callback_data="support")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def user_profile(update, context):
    query = update.callback_query
    await query.answer()

    telegram_id = update.effective_user.id
    pool = context.bot_data.get('db_pool')

    if not pool:
        await query.edit_message_text("❌ Database connection error. Please try again later.")
        return

    result = await get_user_profile(pool, telegram_id)

    if not result['success']:
        await query.edit_message_text(f"❌ Error: {result.get('error', 'Unknown error')}")
        return

    profile = result['profile']
    stats = result['stats']

    # Format dates
    created_at = profile['created_at'].strftime("%d/%m/%Y %H:%M") if profile.get('created_at') else "N/A"
    last_login = profile['last_login_at'].strftime("%d/%m/%Y %H:%M") if profile.get('last_login_at') else "Never"

    # Safely handle None values for numeric fields
    def safe_float(value, default=0.0):
        """Convert value to float, handling None"""
        if value is None:
            return default
        try:
            return float(value)
        except (ValueError, TypeError):
            return default
    
    def safe_int(value, default=0):
        """Convert value to int, handling None"""
        if value is None:
            return default
        try:
            return int(value)
        except (ValueError, TypeError):
            return default

    balance = safe_float(profile.get('balance'), 0.0)
    currency = profile.get('currency') or 'ETB'
    
    # Get stats with safe defaults
    total_games = safe_int(stats.get('total_games'), 0)
    games_won = safe_int(stats.get('games_won'), 0)
    total_winnings = safe_float(stats.get('total_winnings'), 0.0)
    total_staked = safe_float(stats.get('total_staked'), 0.0)
    
    # Calculate win rate
    win_rate = (games_won / total_games * 100) if total_games > 0 else 0.0
    net_profit = total_winnings - total_staked
    
    # Get user display name
    display_name = profile.get('full_name') or profile.get('username') or 'N/A'
    username = profile.get('username') or 'N/A'
    email = profile.get('email') or 'N/A'
    phone = profile.get('phone') or 'N/A'
    referral_code = profile.get('referral_code') or 'N/A'
    role = profile.get('role', 'player').title()
    status = profile.get('status', 'active').title()
    is_verified = profile.get('is_verified', False)
    is_locked = profile.get('is_locked', False)
    
    message = f"""👤 <b>My Profile</b>

<b>📋 Account Information:</b>
• Name: {escape_html(display_name)}
• Username: {escape_html(username)}
• Email: {escape_html(email)}
• Phone: {escape_html(phone)}
• Referral Code: <code>{escape_html(referral_code)}</code>
• Role: {escape_html(role)}

<b>💰 Wallet Information:</b>
• Balance: {balance:.2f} {escape_html(currency)}
• Status: {'🔒 Locked' if is_locked else '✅ Active'}
• Currency: {escape_html(currency)}

<b>📊 Game Statistics:</b>
• Total Games Played: {total_games}
• Games Won: {games_won}
• Win Rate: {win_rate:.1f}%
• Total Winnings: {total_winnings:.2f} ETB
• Total Staked: {total_staked:.2f} ETB
• Net Profit: {net_profit:.2f} ETB

<b>📅 Account Details:</b>
• Account Status: {escape_html(status)}
• Verified: {'✅ Yes' if is_verified else '❌ No'}
• Wallet Status: {'🔒 Locked' if is_locked else '✅ Active'}
• Member Since: {created_at}
• Last Login: {last_login}

<b>🎯 Performance Summary:</b>
• Average Win: {f"{total_winnings / games_won:.2f} ETB per win" if games_won > 0 else "N/A (No wins yet)"}
• Average Stake: {f"{total_staked / total_games:.2f} ETB per game" if total_games > 0 else "N/A (No games yet)"}
• Best Performance: {'🏆 Excellent' if win_rate >= 50 else '👍 Good' if win_rate >= 30 else '📈 Improving' if win_rate > 0 else '🎮 Getting Started'}"""

    keyboard = [
        [InlineKeyboardButton("✏️ Edit Profile", callback_data="edit_profile")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        parse_mode='HTML',
        reply_markup=reply_markup
    )

async def edit_profile(update, context):
    """Show profile fields that can be edited"""
    query = update.callback_query
    await query.answer()
    
    message = """✏️ <b>Edit Profile</b>

Select the field you want to update:"""

    keyboard = [
        [InlineKeyboardButton("👤 Full Name", callback_data="edit_name")],
        [InlineKeyboardButton("📧 Email", callback_data="edit_email")],
        [InlineKeyboardButton("📱 Phone", callback_data="edit_phone")],
        [InlineKeyboardButton("⬅️ Back to Profile", callback_data="user_profile")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)
    
    await query.edit_message_text(
        message,
        parse_mode='HTML',
        reply_markup=reply_markup
    )

async def edit_name(update, context):
    """Start editing name"""
    query = update.callback_query
    await query.answer()
    
    context.user_data['editing_field'] = 'name'
    
    message = """👤 <b>Edit Full Name</b>

Please enter your new full name:

<i>Example: John Doe</i>

Send /cancel to cancel this operation."""

    await query.edit_message_text(message, parse_mode='HTML')
    return 'AWAITING_INPUT'

async def edit_email(update, context):
    """Start editing email"""
    query = update.callback_query
    await query.answer()
    
    context.user_data['editing_field'] = 'email'
    
    message = """📧 <b>Edit Email</b>

Please enter your new email address:

<i>Example: user@example.com</i>

Send /cancel to cancel this operation."""

    await query.edit_message_text(message, parse_mode='HTML')
    return 'AWAITING_INPUT'

async def edit_phone(update, context):
    """Start editing phone"""
    query = update.callback_query
    await query.answer()
    
    context.user_data['editing_field'] = 'phone'
    
    message = """📱 <b>Edit Phone Number</b>

Please enter your new phone number:

<i>Example: +251912345678</i>

Send /cancel to cancel this operation."""

    await query.edit_message_text(message, parse_mode='HTML')
    return 'AWAITING_INPUT'

async def handle_profile_input(update, context):
    """Handle text input for profile editing"""
    field = context.user_data.get('editing_field')
    
    if not field:
        return
    
    new_value = update.message.text.strip()
    telegram_id = update.effective_user.id
    pool = context.bot_data.get('db_pool')
    
    if not pool:
        await update.message.reply_text("❌ Database connection error. Please try again later.")
        return
    
    # Validate input based on field
    if field == 'email':
        import re
        email_pattern = r'^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$'
        if not re.match(email_pattern, new_value):
            await update.message.reply_text(
                "❌ Invalid email format. Please enter a valid email address.",
                parse_mode='HTML'
            )
            return
    
    elif field == 'phone':
        # Basic phone validation
        cleaned_phone = new_value.replace('+', '').replace(' ', '').replace('-', '')
        if not cleaned_phone.isdigit() or len(cleaned_phone) < 10:
            await update.message.reply_text(
                "❌ Invalid phone format. Please enter a valid phone number.",
                parse_mode='HTML'
            )
            return
    
    # Update database
    result = await update_user_profile(pool, telegram_id, field, new_value)
    
    if result['success']:
        field_names = {
            'name': 'Full Name',
            'email': 'Email',
            'phone': 'Phone Number'
        }
        
        await update.message.reply_text(
            f"✅ {field_names.get(field, 'Field')} updated successfully!",
            parse_mode='HTML'
        )
        
        # Clear editing state
        context.user_data.pop('editing_field', None)
    else:
        await update.message.reply_text(
            f"❌ Error updating profile: {result.get('error', 'Unknown error')}",
            parse_mode='HTML'
        )

async def cancel_edit(update, context):
    """Cancel profile editing"""
    context.user_data.pop('editing_field', None)
    await update.message.reply_text(
        "❌ Profile editing cancelled.",
        parse_mode='HTML'
    )

async def leaderboard(update, context):
    query = update.callback_query
    await query.answer()

    pool = context.bot_data.get('db_pool')

    if not pool:
        await query.edit_message_text("❌ Database connection error. Please try again later.")
        return

    # Get all-time leaderboard
    result = await get_leaderboard(pool, period_type='all_time', limit=10)

    if not result['success']:
        await query.edit_message_text(f"❌ Error: {result.get('error', 'Unknown error')}")
        return

    leaderboard_data = result['leaderboard']

    if not leaderboard_data:
        message = "📊 <b>Leaderboard</b>\n\nNo players found yet. Be the first to play!"
    else:
        message = "🏆 <b>Top Players Leaderboard</b>\n\n"
        
        for idx, player in enumerate(leaderboard_data, 1):
            name = escape_html(player.get('full_name') or player.get('username') or 'Anonymous')
            winnings = float(player.get('total_winnings', 0))
            games_won = int(player.get('games_won', 0))
            games_played = int(player.get('games_played', 0))
            
            medal = "🥇" if idx == 1 else "🥈" if idx == 2 else "🥉" if idx == 3 else f"{idx}."
            
            message += f"{medal} <b>{name}</b>\n"
            message += f"   💰 Winnings: {winnings:.2f} ETB\n"
            message += f"   🎮 Won: {games_won}/{games_played} games\n\n"

    keyboard = [
        [InlineKeyboardButton("🔄 Refresh", callback_data="leaderboard")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def game_history(update, context):
    query = update.callback_query
    await query.answer()

    telegram_id = update.effective_user.id
    pool = context.bot_data.get('db_pool')

    if not pool:
        await query.edit_message_text("❌ Database connection error. Please try again later.")
        return

    result = await get_user_game_history(pool, telegram_id, limit=10)

    if not result['success']:
        await query.edit_message_text(f"❌ Error: {result.get('error', 'Unknown error')}")
        return

    history = result['history']

    if not history:
        message = """📜 <b>Game History</b>

You haven't played any games yet.

🎮 Start playing now to see your game history here!"""
    else:
        message = "📜 <b>Your Game History</b>\n\n"
        
        for game in history:
            game_name = escape_html(game.get('game_name') or f"Game #{game.get('game_id', 'N/A')}")
            status = game.get('game_status', 'playing').title()
            stake = float(game.get('stake_amount', 0))
            prize = float(game.get('prize_amount', 0))
            pattern = escape_html(game.get('winning_pattern') or 'N/A')
            completed = game.get('completed_at')
            
            if completed:
                date_str = completed.strftime("%d/%m/%Y %H:%M") if hasattr(completed, 'strftime') else str(completed)
            else:
                date_str = "In Progress"
            
            status_icon = "✅" if status == "Won" else "❌" if status == "Lost" else "⏳"
            
            message += f"{status_icon} <b>{game_name}</b>\n"
            message += f"   💵 Stake: {stake:.2f} ETB\n"
            if prize > 0:
                message += f"   🎁 Prize: {prize:.2f} ETB\n"
            if pattern != 'N/A':
                message += f"   🏆 Pattern: {pattern}\n"
            message += f"   📅 {date_str}\n\n"

    keyboard = [
        [InlineKeyboardButton("🔄 Refresh", callback_data="game_history")],
        [InlineKeyboardButton("⬅️ Back to Menu", callback_data="back_to_menu")]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def share_referral(update, context):
    """Show share options for referral code"""
    query = update.callback_query
    telegram_id = query.from_user.id
    pool = context.bot_data["db_pool"]

    # Get user referral info
    balance_result = await get_user_balance(pool, telegram_id)

    if not balance_result['success']:
        await query.edit_message_text(
            "❌ Unable to load referral information. Please try again.",
            reply_markup=InlineKeyboardMarkup([
                [InlineKeyboardButton("⬅️ Back", callback_data="referrals")]
            ]),
            parse_mode='HTML'
        )
        return

    referral_code = balance_result['referral_code']
    escaped_code = escape_html(referral_code)
    
    # URLs for sharing
    website_base = "https://www.netsabingo.et"
    share_page_url = f"{website_base}/share.php?code={referral_code}"
    login_url = f"{website_base}/login.php?ref={referral_code}"
    telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"
    
    # Share text
    share_text = f"""🎮 Join NetSa Bingo - Win Big!

Join me on NetSa Bingo, the exciting online bingo game! 
Use my referral code {escaped_code} to get started and win amazing prizes! 🎯

🔗 Start here: {telegram_bot_url}

💎 Play bingo, win prizes, and have fun!"""

    message = f"""📱 <b>Share Your Referral Code</b>

🔗 <b>Your Referral Code:</b> <code>{escaped_code}</code>

🌐 <b>Share Page:</b>
Open our share page with all social media options:
<code>{share_page_url}</code>

📢 <b>Choose Platform to Share:</b>

Click any button below to share on that platform, or open the share page for all options!"""

    keyboard = [
        [
            InlineKeyboardButton("🌐 Open Share Page", url=share_page_url),
            InlineKeyboardButton("📋 Copy Link", callback_data=f"share_copy_{referral_code}")
        ],
        [
            InlineKeyboardButton("📘 Facebook", callback_data="share_facebook"),
            InlineKeyboardButton("✈️ Telegram", callback_data="share_telegram")
        ],
        [
            InlineKeyboardButton("💬 WhatsApp", callback_data="share_whatsapp"),
            InlineKeyboardButton("🐦 Twitter/X", callback_data="share_twitter")
        ],
        [
            InlineKeyboardButton("⬅️ Back to Referrals", callback_data="referrals")
        ]
    ]
    reply_markup = InlineKeyboardMarkup(keyboard)
    
    # Store referral code in context for share handlers
    context.user_data['referral_code'] = referral_code

    await query.edit_message_text(
        message,
        reply_markup=reply_markup,
        parse_mode='HTML'
    )

async def share_facebook(update, context):
    """Share referral code on Facebook"""
    query = update.callback_query
    referral_code = context.user_data.get('referral_code')
    
    if not referral_code:
        # Try to get from database
        telegram_id = query.from_user.id
        pool = context.bot_data["db_pool"]
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        facebook_url = f"https://www.facebook.com/sharer/sharer.php?u={share_url}"
        
        message = f"""📘 <b>Share on Facebook</b>

✅ Click the button below to share your referral code on Facebook!

Your referral code: <code>{escape_html(referral_code)}</code>

🌐 <b>Share URL:</b>
<code>{share_url}</code>

💡 <b>Tip:</b> The share page includes your logo and formatted message automatically!"""
        
        keyboard = [
            [InlineKeyboardButton("📘 Open Facebook Share", url=facebook_url)],
            [InlineKeyboardButton("🌐 Open Full Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def share_telegram(update, context):
    """Share referral code on Telegram"""
    query = update.callback_query
    referral_code = context.user_data.get('referral_code')
    
    if not referral_code:
        telegram_id = query.from_user.id
        pool = context.bot_data["db_pool"]
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"
        
        share_text = f"""🎮 Join NetSa Bingo - Win Big!

Join me on NetSa Bingo, the exciting online bingo game! 
Use my referral code {escape_html(referral_code)} to get started and win amazing prizes! 🎯

🔗 Start here: {telegram_bot_url}

💎 Play bingo, win prizes, and have fun!"""
        
        telegram_share_url = f"https://t.me/share/url?url={share_url}&text={share_text.replace(chr(10), '%0A').replace(' ', '%20')}"
        
        message = f"""✈️ <b>Share on Telegram</b>

✅ Click the button below to share your referral code on Telegram!

Your referral code: <code>{escape_html(referral_code)}</code>

🔗 <b>Quick Options:</b>
• Share via Telegram Web Share
• Forward the bot link to friends
• Send to Telegram groups/channels"""
        
        keyboard = [
            [InlineKeyboardButton("✈️ Share via Telegram", url=telegram_share_url)],
            [InlineKeyboardButton("🤖 Copy Bot Link", url=f"https://t.me/netsabingobot?start=ref_{referral_code}")],
            [InlineKeyboardButton("🌐 Open Full Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def share_whatsapp(update, context):
    """Share referral code on WhatsApp"""
    query = update.callback_query
    referral_code = context.user_data.get('referral_code')
    
    if not referral_code:
        telegram_id = query.from_user.id
        pool = context.bot_data["db_pool"]
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"
        
        share_text = f"""🎮 Join NetSa Bingo - Win Big!

Join me on NetSa Bingo, the exciting online bingo game! 
Use my referral code {referral_code} to get started and win amazing prizes! 🎯

🔗 Start here: {telegram_bot_url}

💎 Play bingo, win prizes, and have fun!"""
        
        whatsapp_url = f"https://wa.me/?text={share_text.replace(chr(10), '%0A').replace(' ', '%20').replace('🔗', '%F0%9F%94%97').replace('💎', '%F0%9F%92%8E').replace('🎯', '%F0%9F%8E%AF').replace('🎮', '%F0%9F%8E%AE')}"
        
        message = f"""💬 <b>Share on WhatsApp</b>

✅ Click the button below to share your referral code on WhatsApp!

Your referral code: <code>{escape_html(referral_code)}</code>

📱 <b>What happens:</b>
• Opens WhatsApp with pre-filled message
• Share with contacts, groups, or status
• Message includes your referral code and link"""
        
        keyboard = [
            [InlineKeyboardButton("💬 Share on WhatsApp", url=whatsapp_url)],
            [InlineKeyboardButton("🌐 Open Full Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def share_twitter(update, context):
    """Share referral code on Twitter/X"""
    query = update.callback_query
    referral_code = context.user_data.get('referral_code')
    
    if not referral_code:
        telegram_id = query.from_user.id
        pool = context.bot_data["db_pool"]
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"
        
        share_text = f"🎮 Join NetSa Bingo - Win Big! Use my referral code {referral_code} to get started! 🔗 {telegram_bot_url}"
        
        twitter_url = f"https://twitter.com/intent/tweet?text={share_text.replace(' ', '%20').replace('🔗', '%F0%9F%94%97').replace('🎮', '%F0%9F%8E%AE')}&url={share_url}"
        
        message = f"""🐦 <b>Share on Twitter/X</b>

✅ Click the button below to share your referral code on Twitter/X!

Your referral code: <code>{escape_html(referral_code)}</code>

🐦 <b>What happens:</b>
• Opens Twitter/X compose tweet
• Pre-filled with your referral message
• Includes link to start the bot"""
        
        keyboard = [
            [InlineKeyboardButton("🐦 Share on Twitter/X", url=twitter_url)],
            [InlineKeyboardButton("🌐 Open Full Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def share_copy_link(update, context, referral_code=None):
    """Copy referral link to clipboard (shows link for user to copy)"""
    query = update.callback_query
    
    if not referral_code:
        referral_code = context.user_data.get('referral_code')
        if not referral_code:
            telegram_id = query.from_user.id
            pool = context.bot_data["db_pool"]
            balance_result = await get_user_balance(pool, telegram_id)
            if balance_result['success']:
                referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        login_url = f"{website_base}/login.php?ref={referral_code}"
        telegram_bot_url = f"https://t.me/netsabingobot?start=ref_{referral_code}"
        
        message = f"""📋 <b>Copy Your Referral Link</b>

✅ <b>Your Referral Code:</b> <code>{escape_html(referral_code)}</code>

🔗 <b>Available Links to Copy:</b>

1️⃣ <b>Share Page (Recommended):</b>
<code>{share_url}</code>

2️⃣ <b>Website Login Link:</b>
<code>{login_url}</code>

3️⃣ <b>Telegram Bot Link:</b>
<code>{telegram_bot_url}</code>

📝 <b>How to Copy:</b>
• Long press on any link above
• Select "Copy" from the menu
• Share with your friends!

💡 <b>Tip:</b> The share page link is the best option - it includes all social media share buttons and your logo!"""
        
        keyboard = [
            [InlineKeyboardButton("🌐 Open Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def share_web_page(update, context):
    """Open the share page in web browser"""
    query = update.callback_query
    referral_code = context.user_data.get('referral_code')
    
    if not referral_code:
        telegram_id = query.from_user.id
        pool = context.bot_data["db_pool"]
        balance_result = await get_user_balance(pool, telegram_id)
        if balance_result['success']:
            referral_code = balance_result['referral_code']
    
    if referral_code:
        website_base = "https://www.netsabingo.et"
        share_url = f"{website_base}/share.php?code={referral_code}"
        
        message = f"""🌐 <b>Open Share Page</b>

✅ Click the button below to open the full share page!

🔗 <b>What's on the share page:</b>
• All social media share buttons (Facebook, Telegram, WhatsApp, Twitter, LinkedIn, Reddit, Pinterest)
• Your logo and formatted message
• Copy link functionality
• Share preview
• Direct Telegram bot link

Your referral code: <code>{escape_html(referral_code)}</code>

💡 <b>Best Option:</b>
The share page gives you the most sharing options with your logo included!"""
        
        keyboard = [
            [InlineKeyboardButton("🌐 Open Share Page", url=share_url)],
            [InlineKeyboardButton("⬅️ Back", callback_data="share_referral")]
        ]
    else:
        message = "❌ Unable to get referral code. Please try again."
        keyboard = [[InlineKeyboardButton("⬅️ Back", callback_data="referrals")]]
    
    await query.edit_message_text(
        message,
        reply_markup=InlineKeyboardMarkup(keyboard),
        parse_mode='HTML'
    )

async def back_to_menu(update, context):
    query = update.callback_query
    await query.edit_message_text(
        "Choose an option below:",
        reply_markup=main_menu()
    )
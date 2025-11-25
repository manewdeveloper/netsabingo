# notifications.py - Admin notification system

from telegram import Bot
from config.settings import ADMIN_BOT_TOKEN
from datetime import datetime
import asyncio
import mysql.connector
from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT

async def get_admin_telegram_ids():
    """Get admin Telegram IDs from database based on role"""
    try:
        conn = mysql.connector.connect(
            host=DB_HOST,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME,
            port=DB_PORT
        )
        cursor = conn.cursor()
        
        # Get users with admin, superadmin, or moderator role who have telegram_id
        cursor.execute("""
            SELECT DISTINCT telegram_id 
            FROM users 
            WHERE role IN ('admin', 'superadmin', 'moderator') 
            AND telegram_id IS NOT NULL 
            AND telegram_id != 0
        """)
        
        admin_ids = [row[0] for row in cursor.fetchall()]
        cursor.close()
        conn.close()
        
        return admin_ids if admin_ids else []
    except Exception as e:
        print(f"Error getting admin Telegram IDs: {e}")
        return []

def escape_html(text):
    """Escape special characters for HTML parsing"""
    if not text:
        return ""
    text = str(text)
    text = text.replace('&', '&amp;')
    text = text.replace('<', '&lt;')
    text = text.replace('>', '&gt;')
    return text

async def notify_admin_new_user(telegram_id, full_name, phone, username=None):
    """Send notification to admin bot when new user starts the bot"""
    try:
        admin_bot = Bot(token=ADMIN_BOT_TOKEN)
        admin_ids = await get_admin_telegram_ids()
        
        if not admin_ids:
            print("No admin Telegram IDs found in database")
            return
        
        current_time = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        notification_text = f"""🆕 <b>New User Started Bot</b>

👤 <b>User Details:</b>
• Name: {escape_html(full_name or 'N/A')}
• Username: @{escape_html(username or 'N/A')}
• Telegram ID: <code>{telegram_id}</code>
• Phone: <code>{escape_html(phone)}</code>

⏰ <b>Time:</b> {current_time}

<i>A new user has started the NetSa Bingo bot!</i>"""

        # Send notification to all admin users
        for admin_id in admin_ids:
            try:
                await admin_bot.send_message(
                    chat_id=admin_id,
                    text=notification_text,
                    parse_mode='HTML'
                )
            except Exception as e:
                print(f"Failed to notify admin {admin_id}: {e}")

    except Exception as e:
        print(f"Error sending new user notification: {e}")

async def notify_admin_contact_shared(telegram_id, full_name, phone, username=None, is_new_user=False):
    """Send notification to admin bot when user shares contact"""
    try:
        admin_bot = Bot(token=ADMIN_BOT_TOKEN)
        current_time = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
        user_type = "🆕 New User" if is_new_user else "👤 Existing User"

        notification_text = f"""📱 <b>Contact Shared</b>

{user_type}

👤 <b>User Details:</b>
• Name: {escape_html(full_name or 'N/A')}
• Username: @{escape_html(username or 'N/A')}
• Telegram ID: <code>{telegram_id}</code>
• Phone: <code>{escape_html(phone)}</code>

⏰ <b>Time:</b> {current_time}

<i>User has shared their contact information.</i>"""

        # Get admin IDs from database
        admin_ids = await get_admin_telegram_ids()
        if not admin_ids:
            return
        
        # Send notification to all admin users
        for admin_id in admin_ids:
            try:
                await admin_bot.send_message(
                    chat_id=admin_id,
                    text=notification_text,
                    parse_mode='HTML'
                )
            except Exception as e:
                print(f"Failed to notify admin {admin_id}: {e}")

    except Exception as e:
        print(f"Error sending contact shared notification: {e}")

async def notify_admin_deposit_clicked(telegram_id, full_name, username=None, balance=None):
    """Send notification to admin bot when user clicks deposit menu"""
    try:
        admin_bot = Bot(token=ADMIN_BOT_TOKEN)
        current_time = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        balance_text = f"• Current Balance: {balance:.2f} ETB\n" if balance is not None else ""

        notification_text = f"""💳 <b>Deposit Menu Accessed</b>

👤 <b>User Details:</b>
• Name: {escape_html(full_name or 'N/A')}
• Username: @{escape_html(username or 'N/A')}
• Telegram ID: <code>{telegram_id}</code>
{balance_text}
⏰ <b>Time:</b> {current_time}

<i>User has accessed the deposit menu and may be ready to make a deposit.</i>"""

        # Get admin IDs from database
        admin_ids = await get_admin_telegram_ids()
        if not admin_ids:
            return
        
        # Send notification to all admin users
        for admin_id in admin_ids:
            try:
                await admin_bot.send_message(
                    chat_id=admin_id,
                    text=notification_text,
                    parse_mode='HTML'
                )
            except Exception as e:
                print(f"Failed to notify admin {admin_id}: {e}")

    except Exception as e:
        print(f"Error sending deposit clicked notification: {e}")

async def notify_admin_withdrawal_request(telegram_id, full_name, username=None, amount=None, ticket_id=None):
    """Send notification to admin bot when user submits withdrawal request"""
    try:
        admin_bot = Bot(token=ADMIN_BOT_TOKEN)
        current_time = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        amount_text = f"• Amount: {amount:.2f} ETB\n" if amount is not None else ""
        ticket_text = f"• Ticket ID: #{ticket_id}\n" if ticket_id else ""

        notification_text = f"""🏧 <b>New Withdrawal Request</b>

👤 <b>User Details:</b>
• Name: {escape_html(full_name or 'N/A')}
• Username: @{escape_html(username or 'N/A')}
• Telegram ID: <code>{telegram_id}</code>
{amount_text}{ticket_text}
⏰ <b>Time:</b> {current_time}

⚠️ <b>Action Required:</b>
Please review and process this withdrawal request.

<i>User has submitted a withdrawal request and is waiting for processing.</i>"""

        # Get admin IDs from database
        admin_ids = await get_admin_telegram_ids()
        if not admin_ids:
            return
        
        # Send notification to all admin users
        for admin_id in admin_ids:
            try:
                await admin_bot.send_message(
                    chat_id=admin_id,
                    text=notification_text,
                    parse_mode='HTML'
                )
            except Exception as e:
                print(f"Failed to notify admin {admin_id}: {e}")

    except Exception as e:
        print(f"Error sending withdrawal request notification: {e}")

async def send_otp_to_user(telegram_id: int, otp_code: str):
    """Sends OTP code to user's Telegram inbox for password reset."""
    try:
        from config.settings import BOT_TOKEN
        from telegram import Bot
        
        bot = Bot(token=BOT_TOKEN)
        message = f"""🔐 <b>Password Reset OTP</b>

Your one-time password (OTP) for password reset is:

<b><code>{otp_code}</code></b>

⏰ This OTP is valid for 5 minutes.

⚠️ <i>Do not share this code with anyone.</i>

If you didn't request this, please ignore this message."""
        await bot.send_message(chat_id=telegram_id, text=message, parse_mode='HTML')
        return True
    except Exception as e:
        print(f"Error sending OTP to Telegram user {telegram_id}: {e}")
        return False


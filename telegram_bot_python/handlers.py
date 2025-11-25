# handlers.py

from telegram import Update
from telegram.ext import ContextTypes
from menu import phone_request_markup, remove_markup, main_menu
from database import save_user
from notifications import (
    notify_admin_new_user, notify_admin_contact_shared
)
import asyncio

async def start(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle /start command - notify admin when user starts bot"""
    tg_user = update.effective_user
    telegram_id = tg_user.id
    full_name = (tg_user.full_name or "").strip()
    username = tg_user.username
    
    # Check if there's a referral code in the start parameter
    referral_code_used = None
    if context.args and len(context.args) > 0:
        start_param = context.args[0]
        if start_param.startswith('ref_'):
            referral_code_used = start_param.replace('ref_', '')
            # Store referral code in user_data for later use when user registers
            context.user_data['referral_code_to_use'] = referral_code_used
    
    # Notify admin that user started the bot
    asyncio.create_task(notify_admin_new_user(
        telegram_id=telegram_id,
        full_name=full_name,
        phone="Not shared yet",
        username=username
    ))
    
    # Welcome message with referral code info if provided
    welcome_text = "Welcome to NetSa Bingo!\n\n"
    if referral_code_used:
        welcome_text += f"🎁 You've been invited by a friend!\n"
        welcome_text += f"Use referral code: <code>{referral_code_used}</code>\n\n"
        welcome_text += "When you register, you'll get a welcome bonus!\n\n"
    
    welcome_text += "To continue, please share your phone number:"
    
    # Only show phone sharing on /start
    await update.message.reply_text(
        welcome_text,
        reply_markup=phone_request_markup(),
        parse_mode='HTML'
    )

async def contact(update: Update, context: ContextTypes.DEFAULT_TYPE):
    if update.message and update.message.contact and update.message.contact.phone_number:
        tg_user = update.message.from_user
        phone = update.message.contact.phone_number
        full_name = (tg_user.full_name or "").strip()
        telegram_id = tg_user.id
        username = tg_user.username
        pool = context.bot_data["db_pool"]

        # Normalize phone number before saving
        from database import normalize_phone_number
        normalized_phone = normalize_phone_number(phone)
        result = await save_user(pool, telegram_id, full_name, phone)

        if result['success']:
            from callbacks import escape_html
            referral_code = escape_html(result['referral_code'])
            generated_password = result.get('password', 'N/A')
            
            if result['is_new_user']:
                # New user - show welcome message with bonus, referral code, and password
                website_base = "https://www.netsabingo.et"
                share_page_url = f"{website_base}/share.php?code={referral_code}"
                
                welcome_msg = f"""🎉 Welcome to NetSa Bingo!

✅ Phone number saved successfully!
💰 Welcome bonus: {result['bonus_amount']} ETB added to your wallet!
🔗 Your reference ID: <code>{referral_code}</code>

🔐 <b>Your Login Credentials:</b>
📱 Username: <code>{escape_html(normalized_phone)}</code>
🔑 Password: <code>{generated_password}</code>

You can now use these credentials to login at:
🌐 <b>https://www.netsabingo.et/login.php</b>

⚠️ <i>Please change your password after first login for security.</i>

📱 <b>Share Your Referral Code:</b>
Earn 10 ETB for each friend you refer! Share your code on social media to get started.

🌐 <b>Share Page:</b> {share_page_url}

You can now play both on our website and Telegram bot."""

                # Send notification to admin about new user contact shared
                asyncio.create_task(notify_admin_contact_shared(
                    telegram_id=telegram_id,
                    full_name=full_name,
                    phone=phone,
                    username=username,
                    is_new_user=True
                ))
            else:
                # Existing user - show confirmation with updated password
                welcome_msg = f"""✅ Welcome back to NetSa Bingo!

Phone number updated successfully.
🔗 Your reference ID: <code>{referral_code}</code>

🔐 <b>Your Updated Login Credentials:</b>
📱 Username: <code>{escape_html(phone)}</code>
🔑 Password: <code>{generated_password}</code>

You can use these credentials to login at:
🌐 <b>https://www.netsabingo.et/login.php</b>

You can now continue playing!"""

                # Send notification to admin about existing user contact shared
                asyncio.create_task(notify_admin_contact_shared(
                    telegram_id=telegram_id,
                    full_name=full_name,
                    phone=phone,
                    username=username,
                    is_new_user=False
                ))

            await update.message.reply_text(
                welcome_msg,
                reply_markup=remove_markup(),
                parse_mode='HTML'
            )

            # Show main menu with share option if new user
            if result['is_new_user']:
                # Add share referral button for new users
                from telegram import InlineKeyboardButton, InlineKeyboardMarkup
                share_keyboard = [
                    [InlineKeyboardButton("📱 Share My Referral Code", callback_data="share_referral")],
                    [InlineKeyboardButton("🎮 Start Playing", callback_data="play_game")]
                ]
                await update.message.reply_text(
                    "🎉 Great! Now you can share your referral code and earn rewards!\n\nChoose an option:",
                    reply_markup=InlineKeyboardMarkup(share_keyboard),
                    parse_mode='HTML'
                )
            
            # Show main menu
            await update.message.reply_text(
                "Choose an option below:",
                reply_markup=main_menu()
            )
        else:
            await update.message.reply_text(
                "❌ Sorry, there was an error saving your information. Please try again.",
                reply_markup=phone_request_markup()
            )
    else:
        await update.message.reply_text(
            "You need to use the button to share your phone number. Please try /start again.",
            reply_markup=phone_request_markup()
        )
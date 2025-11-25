# Admin Bot - Minimal Version (uses exec to bypass typing)

import sys
import os

python_version = "%s.%s" % (sys.version_info.major, sys.version_info.minor)
user_site = os.path.expanduser("~/.local/lib/python%s/site-packages" % python_version)
if os.path.exists(user_site) and user_site not in sys.path:
    sys.path.insert(0, user_site)

from config.settings import ADMIN_BOT_TOKEN, DB_HOST, DB_PORT, DB_USER, DB_PASSWORD, DB_NAME
import mysql.connector

# Import telegram using exec to avoid type evaluation
telegram_code = """
import warnings
warnings.filterwarnings('ignore')
try:
    telegram = __import__('telegram', fromlist=[])
    telegram_ext = __import__('telegram.ext', fromlist=[])
    Update = telegram.Update
    InlineKeyboardMarkup = telegram.InlineKeyboardMarkup
    InlineKeyboardButton = telegram.InlineKeyboardButton
    ReplyKeyboardMarkup = telegram.ReplyKeyboardMarkup
    Updater = telegram_ext.Updater
    CommandHandler = telegram_ext.CommandHandler
    CallbackQueryHandler = telegram_ext.CallbackQueryHandler
    MessageHandler = telegram_ext.MessageHandler
    Filters = telegram_ext.Filters
    CallbackContext = telegram_ext.CallbackContext
    SUCCESS = True
except Exception as e:
    SUCCESS = False
    ERROR = str(e)
"""

# Try to execute the import code
try:
    exec(telegram_code)
    if not SUCCESS:
        print("Failed to import telegram: %s" % ERROR)
        # Try alternative import method
        print("Trying alternative import method...")
        import importlib.util
        spec = importlib.util.find_spec('telegram')
        if spec:
            telegram = importlib.util.module_from_spec(spec)
            spec.loader.exec_module(telegram)
            telegram_ext = importlib.util.module_from_spec(importlib.util.find_spec('telegram.ext'))
            importlib.util.find_spec('telegram.ext').loader.exec_module(telegram_ext)
            
            Update = telegram.Update
            InlineKeyboardMarkup = telegram.InlineKeyboardMarkup
            InlineKeyboardButton = telegram.InlineKeyboardButton
            ReplyKeyboardMarkup = telegram.ReplyKeyboardMarkup
            Updater = telegram_ext.Updater
            CommandHandler = telegram_ext.CommandHandler
            CallbackQueryHandler = telegram_ext.CallbackQueryHandler
            MessageHandler = telegram_ext.MessageHandler
            Filters = telegram_ext.Filters
            CallbackContext = telegram_ext.CallbackContext
            SUCCESS = True
        else:
            sys.exit(1)
except Exception as e:
    print("Error during telegram import: %s" % str(e))
    import traceback
    traceback.print_exc()
    sys.exit(1)

if not SUCCESS:
    print("Failed to import telegram after all attempts")
    sys.exit(1)

ADMIN_IDS = [1234567890]
SECURITY = 1
USERNAME = 2
PASSWORD = 3

def get_db_connection():
    try:
        return mysql.connector.connect(host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASSWORD, database=DB_NAME)
    except Exception as e:
        print("DB Error: %s" % str(e))
        return None

def start_handler(update, context):
    telegram_id = update.effective_user.id
    if telegram_id in ADMIN_IDS:
        keyboard = [[InlineKeyboardButton("📊 Dashboard", callback_data="dashboard")],
                   [InlineKeyboardButton("👥 Users", callback_data="users")],
                   [InlineKeyboardButton("🎮 Games", callback_data="games")]]
        reply_markup = InlineKeyboardMarkup(keyboard)
        update.message.reply_text("🔐 Admin Panel", reply_markup=reply_markup)
    else:
        context.user_data['state'] = SECURITY
        keyboard = [['cherean']]
        reply_markup = ReplyKeyboardMarkup(keyboard, one_time_keyboard=True, resize_keyboard=True)
        update.message.reply_text("🔒 Security Check\n\nWho developed this bot?", reply_markup=reply_markup)

def text_handler(update, context):
    state = context.user_data.get('state')
    text = update.message.text
    if state == SECURITY:
        if text.lower() == 'cherean':
            context.user_data['state'] = USERNAME
            update.message.reply_text("✅ Correct!\n\nEnter admin username:", reply_markup={"remove_keyboard": True})
        else:
            update.message.reply_text("❌ Wrong answer.")
            context.user_data.clear()
    elif state == USERNAME:
        context.user_data['username'] = text
        context.user_data['state'] = PASSWORD
        update.message.reply_text("Enter admin password:")
    elif state == PASSWORD:
        username = context.user_data.get('username')
        password = text
        conn = get_db_connection()
        if conn:
            cursor = conn.cursor(dictionary=True)
            cursor.execute("SELECT * FROM admin WHERE username = %s AND password = %s", (username, password))
            admin = cursor.fetchone()
            cursor.close()
            conn.close()
            if admin:
                telegram_id = update.effective_user.id
                if telegram_id not in ADMIN_IDS:
                    ADMIN_IDS.append(telegram_id)
                keyboard = [[InlineKeyboardButton("📊 Dashboard", callback_data="dashboard")],
                           [InlineKeyboardButton("👥 Users", callback_data="users")],
                           [InlineKeyboardButton("🎮 Games", callback_data="games")]]
                reply_markup = InlineKeyboardMarkup(keyboard)
                update.message.reply_text("✅ Authenticated!\n\n🔐 Admin Panel", reply_markup=reply_markup)
                context.user_data.clear()
            else:
                update.message.reply_text("❌ Invalid credentials.")
                context.user_data.clear()

def callback_handler(update, context):
    query = update.callback_query
    query.answer()
    telegram_id = update.effective_user.id
    if telegram_id not in ADMIN_IDS:
        query.edit_message_text("❌ Access denied.")
        return
    data = query.data
    if data == "dashboard":
        conn = get_db_connection()
        if conn:
            cursor = conn.cursor()
            cursor.execute("SELECT COUNT(*) FROM telegram_users")
            user_count = cursor.fetchone()[0]
            cursor.close()
            conn.close()
            query.edit_message_text("📊 Dashboard\n\nTotal Users: %d" % user_count)
    elif data == "users":
        query.edit_message_text("👥 User management coming soon!")
    elif data == "games":
        query.edit_message_text("🎮 Game management coming soon!")

def main():
    print("🚀 Starting Admin Bot (Minimal - Python 3.6)...")
    try:
        updater = Updater(token=ADMIN_BOT_TOKEN, use_context=True)
        dispatcher = updater.dispatcher
        dispatcher.add_handler(CommandHandler("start", start_handler))
        dispatcher.add_handler(MessageHandler(Filters.text & ~Filters.command, text_handler))
        dispatcher.add_handler(CallbackQueryHandler(callback_handler))
        print("✅ Admin bot initialized\n")
        updater.start_polling(drop_pending_updates=True)
        updater.idle()
    except Exception as e:
        print("❌ Error: %s" % str(e))
        import traceback
        traceback.print_exc()

if __name__ == "__main__":
    main()


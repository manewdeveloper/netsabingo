# Admin Bot - Simple Python 3.6 Compatible Version

import sys
import os

# Add user site-packages to path FIRST
python_version = f"{sys.version_info.major}.{sys.version_info.minor}"
user_site = os.path.expanduser(f"~/.local/lib/python{python_version}/site-packages")
if os.path.exists(user_site) and user_site not in sys.path:
    sys.path.insert(0, user_site)

import asyncio
import logging
from telegram import Update
from telegram.ext import (
    Updater,
    CommandHandler,
    CallbackQueryHandler,
    CallbackContext,
    ConversationHandler,
    MessageHandler,
    Filters
)

from config.settings import ADMIN_BOT_TOKEN
from admin_database import create_admin_pool

# Enable logging
logging.basicConfig(
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    level=logging.INFO
)
logger = logging.getLogger(__name__)

# Import handlers dynamically to avoid typing issues
def run_async(coro):
    """Run async function in sync context"""
    loop = asyncio.new_event_loop()
    asyncio.set_event_loop(loop)
    try:
        return loop.run_until_complete(coro)
    finally:
        loop.close()

def admin_start_sync(update: Update, context: CallbackContext):
    """Sync wrapper"""
    try:
        from admin_handlers import admin_start
        run_async(admin_start(update, context))
    except Exception as e:
        logger.error(f"Error in admin_start: {e}")
        import traceback
        traceback.print_exc()

def security_question_handler_sync(update: Update, context: CallbackContext):
    """Sync wrapper"""
    try:
        from admin_handlers import security_question_handler
        run_async(security_question_handler(update, context))
    except Exception as e:
        logger.error(f"Error in security_question_handler: {e}")

def username_handler_sync(update: Update, context: CallbackContext):
    """Sync wrapper"""
    try:
        from admin_handlers import username_handler
        run_async(username_handler(update, context))
    except Exception as e:
        logger.error(f"Error in username_handler: {e}")

def password_handler_sync(update: Update, context: CallbackContext):
    """Sync wrapper"""
    try:
        from admin_handlers import password_handler
        run_async(password_handler(update, context))
    except Exception as e:
        logger.error(f"Error in password_handler: {e}")

def admin_callback_sync(update: Update, context: CallbackContext):
    """Sync wrapper"""
    try:
        from admin_handlers import admin_callback
        run_async(admin_callback(update, context))
    except Exception as e:
        logger.error(f"Error in admin_callback: {e}")

def setup_db_pool(updater):
    """Initialize database connection pool"""
    try:
        db_pool = create_admin_pool()
        if db_pool:
            updater.dispatcher.bot_data['db_pool'] = db_pool
            logger.info("Admin database connection pool initialized")
        else:
            logger.error("Failed to initialize admin database connection pool")
    except Exception as e:
        logger.error(f"Error initializing admin database: {e}")

def error_handler(update: object, context: CallbackContext):
    """Handle errors"""
    logger.error(f"Admin bot error: {context.error}")
    if update:
        logger.error(f"Update: {update}")

def main():
    """Start the admin bot"""
    try:
        # Import conversation states
        from admin_handlers import SECURITY_QUESTION, USERNAME, PASSWORD, ADMIN_PANEL
        
        # Create Updater (v13 API)
        updater = Updater(token=ADMIN_BOT_TOKEN, use_context=True)
        dispatcher = updater.dispatcher

        # Setup database
        setup_db_pool(updater)

        # Create conversation handler
        auth_conversation = ConversationHandler(
            entry_points=[CommandHandler('start', admin_start_sync)],
            states={
                SECURITY_QUESTION: [
                    MessageHandler(Filters.text & ~Filters.command, security_question_handler_sync)
                ],
                USERNAME: [
                    MessageHandler(Filters.text & ~Filters.command, username_handler_sync)
                ],
                PASSWORD: [
                    MessageHandler(Filters.text & ~Filters.command, password_handler_sync)
                ],
                ADMIN_PANEL: [
                    CallbackQueryHandler(admin_callback_sync)
                ]
            },
            fallbacks=[CommandHandler('start', admin_start_sync)],
            allow_reentry=True
        )

        # Add handlers
        dispatcher.add_handler(auth_conversation)
        dispatcher.add_handler(CallbackQueryHandler(admin_callback_sync))
        dispatcher.add_error_handler(error_handler)

        logger.info("Starting NetSa Bingo Admin Bot (v13 simple)...")

        # Run the bot
        updater.start_polling(drop_pending_updates=True)
        updater.idle()

    except KeyboardInterrupt:
        logger.info("Admin bot stopped by user")
    except Exception as e:
        logger.error(f"Fatal error in admin bot: {e}")
        import traceback
        traceback.print_exc()
        raise

if __name__ == '__main__':
    main()




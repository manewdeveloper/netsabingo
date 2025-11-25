# Admi  n Bot Main Application
import logging
from telegram import Bot, Update
from telegram import Bot
from telegram.ext import (
    Updater, CommandHandler, CallbackQueryHandler, CallbackContext,
    ConversationHandler, MessageHandler
)
from telegram.ext.filters import TEXT

from config.settings import ADMIN_BOT_TOKEN
from admin_database import create_admin_pool
from admin_handlers import admin_start, admin_callback

# Enable logging
logging.basicConfig(
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    level=logging.INFO
)
logger = logging.getLogger(__name__)

def error_handler(update: object, context: CallbackContext) -> None:
    """Handle errors in the admin bot"""
    logger.error(f"Admin bot error: {context.error}")
    logger.error(f"Update: {update}")

    # Send error notification to admin
    try:
        if update and hasattr(update, 'effective_chat'):
            context.bot.send_message(
                chat_id=update.effective_chat.id,
                text="An error occurred while processing your request. Please try again."
            )
    except Exception as e:
        logger.error(f"Error sending error message: {e}")

def main():
    """Start the admin bot"""
    try:
        # Create the Bot and Updater
        bot = Bot(token=ADMIN_BOT_TOKEN)
        updater = Updater(bot=bot, use_context=True)

        # Get the dispatcher
        dp = updater.dispatcher

        # Initialize database connection pool
        db_pool = create_admin_pool()
        if db_pool:
            dp.bot_data['db_pool'] = db_pool
            logger.info("Admin database connection pool initialized")
        else:
            logger.error("Failed to initialize admin database connection pool")
            return

        # Import handlers
        from admin_handlers import (
            admin_start, security_question_handler, username_handler,
            password_handler, show_admin_panel, admin_callback,
            SECURITY_QUESTION, USERNAME, PASSWORD, ADMIN_PANEL
        )

        # Create conversation handler for authentication
        auth_conversation = ConversationHandler(
            entry_points=[CommandHandler('start', admin_start)],
            states={
                SECURITY_QUESTION: [
                    MessageHandler(TEXT, security_question_handler)
                ],
                USERNAME: [
                    MessageHandler(TEXT, username_handler)
                ],
                PASSWORD: [
                    MessageHandler(TEXT, password_handler)
                ],
                ADMIN_PANEL: [
                    CallbackQueryHandler(admin_callback)
                ]
            },
            fallbacks=[CommandHandler('start', admin_start)],
            allow_reentry=True
        )

        # Add conversation handler
        dp.add_handler(auth_conversation)

        # Add standalone callback query handler for authenticated users
        dp.add_handler(CallbackQueryHandler(admin_callback))

        # Add error handler
        dp.add_error_handler(error_handler)

        # Start the Bot
        logger.info("Starting NetSa Bingo Admin Bot...")
        logger.info("Admin panel available at: https://t.me/" + ADMIN_BOT_TOKEN.split(':')[0] + "_bot")

        # Start polling
        updater.start_polling()
        updater.idle()

    except KeyboardInterrupt:
        logger.info("Admin bot stopped by user")
    except Exception as e:
        logger.error(f"Fatal error in admin bot: {e}")
        raise

if __name__ == '__main__':
    main()
# Admin Bot Main Application
import asyncio
import logging
from telegram import Update, ReplyKeyboardMarkup, ReplyKeyboardRemove
from telegram.ext import (
    Application,
    CommandHandler,
    CallbackQueryHandler,
    ContextTypes,
    ConversationHandler,
    MessageHandler,
    filters
)

from config.settings import ADMIN_BOT_TOKEN
from admin_database import create_admin_pool
from admin_handlers import (
    admin_start, security_question_handler, username_handler,
    password_handler, show_admin_panel, admin_callback,
    SECURITY_QUESTION, USERNAME, PASSWORD, ADMIN_PANEL
)

# Enable logging
logging.basicConfig(
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    level=logging.INFO
)
logger = logging.getLogger(__name__)

async def post_init(application: Application) -> None:
    """Initialize database connection pool after bot startup"""
    try:
        db_pool = create_admin_pool()
        if db_pool:
            application.bot_data['db_pool'] = db_pool
            logger.info("Admin database connection pool initialized")
        else:
            logger.error("Failed to initialize admin database connection pool")
    except Exception as e:
        logger.error(f"Error initializing admin database: {e}")

async def error_handler(update: object, context: ContextTypes.DEFAULT_TYPE) -> None:
    """Handle errors in the admin bot"""
    logger.error(f"Admin bot error: {context.error}")
    logger.error(f"Update: {update}")

    # Send error notification to admin
    try:
        if update and hasattr(update, 'effective_chat'):
            await context.bot.send_message(
                chat_id=update.effective_chat.id,
                text="An error occurred while processing your request. Please try again."
            )
    except Exception as e:
        logger.error(f"Error sending error message: {e}")

def main():
    """Start the admin bot"""
    try:
        # Create the Application with updated API
        application = (
            Application.builder()
            .token(ADMIN_BOT_TOKEN)
            .post_init(post_init)
            .build()
        )

        # Create conversation handler for authentication
        auth_conversation = ConversationHandler(
            entry_points=[CommandHandler('start', admin_start)],
            states={
                SECURITY_QUESTION: [
                    MessageHandler(filters.TEXT & ~filters.COMMAND, security_question_handler)
                ],
                USERNAME: [
                    MessageHandler(filters.TEXT & ~filters.COMMAND, username_handler)
                ],
                PASSWORD: [
                    MessageHandler(filters.TEXT & ~filters.COMMAND, password_handler)
                ],
                ADMIN_PANEL: [
                    CallbackQueryHandler(admin_callback)
                ]
            },
            fallbacks=[CommandHandler('start', admin_start)],
            allow_reentry=True
        )

        # Add conversation handler
        application.add_handler(auth_conversation)

        # Add standalone callback query handler for authenticated users
        application.add_handler(CallbackQueryHandler(admin_callback))

        # Add error handler
        application.add_error_handler(error_handler)

        # Start the Bot
        logger.info("Starting NetSa Bingo Admin Bot...")
        logger.info("Admin panel available at: https://t.me/" + ADMIN_BOT_TOKEN.split(':')[0] + "_bot")

        # Run the bot until the user presses Ctrl-C
        application.run_polling(
            allowed_updates=Update.ALL_TYPES,
            drop_pending_updates=True
        )

    except KeyboardInterrupt:
        logger.info("Admin bot stopped by user")
    except Exception as e:
        logger.error(f"Fatal error in admin bot: {e}")
        raise

if __name__ == '__main__':
    main()
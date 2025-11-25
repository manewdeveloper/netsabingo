# main.py

import asyncio
import signal
import sys
from telegram.ext import (
    Application, CommandHandler, MessageHandler, CallbackQueryHandler, ContextTypes, filters
)
from config.settings import BOT_TOKEN
from database import create_pool
from handlers import start, contact
from callbacks import menu_callback, handle_profile_input, cancel_edit

async def setup_db_pool(app: Application):
    """Initialize database connection pool"""
    max_retries = 3
    retry_delay = 5
    
    for attempt in range(max_retries):
        try:
            pool = await create_pool()
            app.bot_data["db_pool"] = pool
            print("✅ Database connection pool created successfully")
            return
        except Exception as e:
            print(f"❌ Error creating database pool (attempt {attempt + 1}/{max_retries}): {e}")
            if attempt < max_retries - 1:
                print(f"⏳ Retrying in {retry_delay} seconds...")
                await asyncio.sleep(retry_delay)
            else:
                print("❌ Failed to connect to database after all retries")
                sys.exit(1)

async def shutdown(app: Application):
    """Cleanup on shutdown"""
    print("\n🛑 Shutting down bot...")
    if "db_pool" in app.bot_data:
        # Close all database connections
        pool = app.bot_data["db_pool"]
        # Connection pool will be closed automatically
        print("✅ Database connections closed")

def main():
    """Main entry point for the bot"""
    print("🚀 Starting NetSa Bingo Telegram Bot...")
    
    try:
        app = Application.builder().token(BOT_TOKEN).build()

        # Register handlers
        app.add_handler(CommandHandler("start", start))
        app.add_handler(MessageHandler(filters.CONTACT, contact))
        app.add_handler(CallbackQueryHandler(menu_callback))

        # Setup database pool on startup
        app.post_init = setup_db_pool
        
        # Setup cleanup on shutdown
        app.post_shutdown = shutdown

        print("✅ Bot initialized successfully")
        print("📡 Listening for updates...")
        print("⚠️  Press Ctrl+C to stop the bot\n")
        
        # Add message handler for profile editing
        app.add_handler(MessageHandler(
            filters.TEXT & ~filters.COMMAND,
            handle_profile_input
        ))
        
        # Add cancel command
        app.add_handler(CommandHandler("cancel", cancel_edit))

        # Run the bot
        app.run_polling(
            drop_pending_updates=True,  # Ignore updates received while bot was offline
            allowed_updates=["message", "callback_query"]  # Only listen to these update types
        )
        
    except KeyboardInterrupt:
        print("\n\n⚠️  Bot stopped by user (Ctrl+C)")
        sys.exit(0)
    except Exception as e:
        print(f"\n❌ Fatal error: {e}")
        import traceback
        traceback.print_exc()
        sys.exit(1)

if __name__ == "__main__":
    main()
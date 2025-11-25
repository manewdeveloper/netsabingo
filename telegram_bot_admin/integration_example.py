#!/usr/bin/env python3
"""
Integration Example - Complete Admin Bot Menu Handlers
Shows how to integrate the real-time data handlers into the main admin bot
"""

import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from admin_handlers_new import (
    get_dashboard_overview,
    get_active_games_list,
    get_live_draws_info,
    get_user_statistics_report,
    get_transaction_report,
    get_game_performance_report,
    get_recent_winners_list,
    get_system_health_status
)

class AdminBotMenuIntegration:
    """Example integration of admin handlers into bot menu system"""

    def __init__(self):
        self.menu_handlers = {
            'dashboard': self.handle_dashboard,
            'active_games': self.handle_active_games,
            'live_draws': self.handle_live_draws,
            'user_stats': self.handle_user_stats,
            'transactions': self.handle_transactions,
            'game_performance': self.handle_game_performance,
            'recent_winners': self.handle_recent_winners,
            'system_health': self.handle_system_health
        }

    def handle_dashboard(self, update, context):
        """Handle dashboard overview request"""
        try:
            message = get_dashboard_overview()
            # In real bot: await update.message.reply_text(message, parse_mode='Markdown')
            print("DASHBOARD RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving dashboard: {e}"
            print(error_msg)
            return error_msg

    def handle_active_games(self, update, context):
        """Handle active games request"""
        try:
            message = get_active_games_list()
            print("ACTIVE GAMES RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving active games: {e}"
            print(error_msg)
            return error_msg

    def handle_live_draws(self, update, context):
        """Handle live draws request"""
        try:
            message = get_live_draws_info()
            print("LIVE DRAWS RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving live draws: {e}"
            print(error_msg)
            return error_msg

    def handle_user_stats(self, update, context):
        """Handle user statistics request"""
        try:
            message = get_user_statistics_report()
            print("USER STATISTICS RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving user statistics: {e}"
            print(error_msg)
            return error_msg

    def handle_transactions(self, update, context):
        """Handle transaction history request"""
        try:
            message = get_transaction_report()
            print("TRANSACTION REPORT RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving transactions: {e}"
            print(error_msg)
            return error_msg

    def handle_game_performance(self, update, context):
        """Handle game performance request"""
        try:
            message = get_game_performance_report()
            print("GAME PERFORMANCE RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving game performance: {e}"
            print(error_msg)
            return error_msg

    def handle_recent_winners(self, update, context):
        """Handle recent winners request"""
        try:
            message = get_recent_winners_list()
            print("RECENT WINNERS RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving recent winners: {e}"
            print(error_msg)
            return error_msg

    def handle_system_health(self, update, context):
        """Handle system health request"""
        try:
            message = get_system_health_status()
            print("SYSTEM HEALTH RESPONSE:")
            print(message)
            return message
        except Exception as e:
            error_msg = f"Error retrieving system health: {e}"
            print(error_msg)
            return error_msg

    def get_main_menu_keyboard(self):
        """Get the main admin menu keyboard layout"""
        keyboard = [
            [
                {"text": "Dashboard", "callback_data": "menu_dashboard"},
                {"text": "Active Games", "callback_data": "menu_active_games"}
            ],
            [
                {"text": "Live Draws", "callback_data": "menu_live_draws"},
                {"text": "User Stats", "callback_data": "menu_user_stats"}
            ],
            [
                {"text": "Transactions", "callback_data": "menu_transactions"},
                {"text": "Performance", "callback_data": "menu_performance"}
            ],
            [
                {"text": "Recent Winners", "callback_data": "menu_winners"},
                {"text": "System Health", "callback_data": "menu_health"}
            ]
        ]
        return keyboard

    def handle_menu_callback(self, callback_data, update, context):
        """Handle menu callback queries"""
        menu_actions = {
            'menu_dashboard': 'dashboard',
            'menu_active_games': 'active_games',
            'menu_live_draws': 'live_draws',
            'menu_user_stats': 'user_stats',
            'menu_transactions': 'transactions',
            'menu_performance': 'game_performance',
            'menu_winners': 'recent_winners',
            'menu_health': 'system_health'
        }

        action = menu_actions.get(callback_data)
        if action and action in self.menu_handlers:
            return self.menu_handlers[action](update, context)

        return "Unknown menu option"

def demonstrate_integration():
    """Demonstrate the complete integration"""
    print("="*60)
    print("ADMIN BOT MENU HANDLERS - INTEGRATION DEMONSTRATION")
    print("="*60)

    # Initialize the integration handler
    admin_bot = AdminBotMenuIntegration()

    # Show menu structure
    print("\nADMIN MENU STRUCTURE:")
    print("-" * 30)
    menu = admin_bot.get_main_menu_keyboard()
    for row in menu:
        print(" | ".join([item['text'] for item in row]))

    print("\n" + "="*60)
    print("DEMONSTRATING ALL MENU HANDLERS:")
    print("="*60)

    # Mock update and context objects for demonstration
    class MockUpdate:
        pass

    class MockContext:
        pass

    mock_update = MockUpdate()
    mock_context = MockContext()

    # Test all handlers
    handlers_to_test = [
        ('Dashboard Overview', 'dashboard'),
        ('Active Games', 'active_games'),
        ('Live Draws', 'live_draws'),
        ('User Statistics', 'user_stats'),
        ('Transaction Report', 'transactions'),
        ('Game Performance', 'game_performance'),
        ('Recent Winners', 'recent_winners'),
        ('System Health', 'system_health')
    ]

    for display_name, handler_name in handlers_to_test:
        print(f"\n- Testing {display_name}:")
        print("-" * 40)
        try:
            result = admin_bot.menu_handlers[handler_name](mock_update, mock_context)
            print(f"[SUCCESS] {display_name}: OK")
        except Exception as e:
            print(f"[FAILED] {display_name}: ERROR - {e}")

    print("\n" + "="*60)
    print("INTEGRATION COMPLETE")
    print("="*60)

    print("\nUSAGE IN MAIN BOT:")
    print("""
# In your main admin bot file (admin_main.py):

from admin_handlers_new import *
from integration_example import AdminBotMenuIntegration

# Initialize handlers
admin_integration = AdminBotMenuIntegration()

# In your callback query handler:
async def handle_callback_query(update: Update, context: ContextTypes.DEFAULT_TYPE):
    query = update.callback_query
    await query.answer()

    if query.data.startswith('menu_'):
        response = admin_integration.handle_menu_callback(query.data, update, context)
        await query.edit_message_text(
            text=response,
            parse_mode='Markdown',
            reply_markup=get_back_to_menu_keyboard()
        )

# Menu callback data mapping:
# - menu_dashboard -> Dashboard overview
# - menu_active_games -> Active games list
# - menu_live_draws -> Live bingo draws
# - menu_user_stats -> User statistics
# - menu_transactions -> Transaction history
# - menu_performance -> Game performance
# - menu_winners -> Recent winners
# - menu_health -> System health status
""")

if __name__ == "__main__":
    demonstrate_integration()
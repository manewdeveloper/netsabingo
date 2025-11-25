#!/usr/bin/env python3
"""
Complete Admin Bot Handlers - Real-time Data Retrieval
Provides comprehensive menu handlers for NetSa Bingo admin system
"""

import mysql.connector
from mysql.connector import Error
from datetime import datetime, timedelta
import json
from typing import Dict, List, Optional, Tuple, Any
from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME

class AdminDatabaseManager:
    """Database manager for admin operations with connection management"""

    def __init__(self):
        self.connection_config = {
            'host': DB_HOST,
            'user': DB_USER,
            'password': DB_PASSWORD,
            'database': DB_NAME,
            'autocommit': False
        }

    def get_connection(self):
        """Get a database connection"""
        try:
            return mysql.connector.connect(**self.connection_config)
        except Error as e:
            print(f"Error getting connection: {e}")
            raise

    def execute_query(self, query: str, params: tuple = None, fetch: bool = True) -> List[Dict]:
        """Execute a query with proper error handling"""
        connection = None
        cursor = None
        try:
            connection = self.get_connection()
            cursor = connection.cursor(dictionary=True)

            cursor.execute(query, params or ())

            if fetch:
                results = cursor.fetchall()
                return results
            else:
                connection.commit()
                return []

        except Error as e:
            if connection:
                connection.rollback()
            print(f"Database error: {e}")
            raise
        finally:
            if cursor:
                cursor.close()
            if connection:
                connection.close()

class AdminDashboardHandlers:
    """Complete admin dashboard handlers with real-time data"""

    def __init__(self):
        self.db = AdminDatabaseManager()

    def get_system_overview(self) -> Dict[str, Any]:
        """Get comprehensive system overview statistics"""
        try:
            # Get user statistics
            user_stats = self.db.execute_query("""
                SELECT
                    COUNT(*) as total_users,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_today,
                    SUM(CASE WHEN DATE(last_login_at) = CURDATE() THEN 1 ELSE 0 END) as active_today
                FROM users
            """)[0]

            # Get game statistics
            game_stats = self.db.execute_query("""
                SELECT
                    COUNT(*) as total_games,
                    SUM(CASE WHEN status = 'playing' THEN 1 ELSE 0 END) as active_games,
                    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting_games,
                    COUNT(DISTINCT winner_id) as total_winners
                FROM games
            """)[0]

            # Get financial statistics
            financial_stats = self.db.execute_query("""
                SELECT
                    COALESCE(SUM(CASE WHEN type = 'deposit' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_deposits,
                    COALESCE(SUM(CASE WHEN type = 'withdrawal' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_withdrawals,
                    COALESCE(SUM(CASE WHEN type = 'prize' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_prizes,
                    COALESCE(SUM(balance), 0) as total_wallet_balance
                FROM transactions t
                RIGHT JOIN wallets w ON 1=1
                WHERE t.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            """)[0]

            # Get recent activity
            recent_activity = self.db.execute_query("""
                SELECT message, created_at, level
                FROM activity_log
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY created_at DESC
                LIMIT 5
            """)

            return {
                'user_stats': user_stats,
                'game_stats': game_stats,
                'financial_stats': financial_stats,
                'recent_activity': recent_activity,
                'timestamp': datetime.now()
            }

        except Exception as e:
            print(f"Error getting system overview: {e}")
            return None

    def get_active_games(self) -> List[Dict[str, Any]]:
        """Get all active games with real-time data"""
        try:
            games = self.db.execute_query("""
                SELECT
                    g.id, g.name, g.status, g.ticket_price, g.jackpot_amount,
                    g.players_count, g.max_players, g.timer_seconds,
                    COUNT(DISTINCT gp.id) as current_players,
                    COUNT(DISTINCT c.id) as cards_sold,
                    MAX(gr.started_at) as last_round_start,
                    TIMESTAMPDIFF(SECOND, MAX(gr.started_at), NOW()) as seconds_elapsed
                FROM games g
                LEFT JOIN game_rounds gr ON g.id = gr.game_id
                LEFT JOIN game_players gp ON gr.id = gp.round_id
                LEFT JOIN cards c ON gr.id = c.round_id
                WHERE g.status IN ('playing', 'waiting')
                GROUP BY g.id, g.name, g.status, g.ticket_price, g.jackpot_amount,
                         g.players_count, g.max_players, g.timer_seconds
                ORDER BY g.created_at DESC
            """)

            return games

        except Exception as e:
            print(f"Error getting active games: {e}")
            return []

    def get_live_bingo_draws(self) -> List[Dict[str, Any]]:
        """Get live bingo draws with real-time status"""
        try:
            draws = self.db.execute_query("""
                SELECT
                    gr.id as round_id, gr.game_id, gr.called_number,
                    gr.column_letter, gr.round_number, gr.status,
                    gr.scheduled_start_at, gr.started_at, gr.ended_at,
                    gr.winning_pattern,
                    g.name as game_name, g.ticket_price, g.jackpot_amount,
                    COUNT(DISTINCT gp.id) as player_count,
                    COUNT(DISTINCT c.id) as card_count,
                    COUNT(DISTINCT CASE WHEN c.is_winner = 1 THEN c.id END) as winner_count,
                    TIMESTAMPDIFF(SECOND, gr.started_at, NOW()) as elapsed_seconds
                FROM game_rounds gr
                JOIN games g ON gr.game_id = g.id
                LEFT JOIN game_players gp ON gr.id = gp.round_id
                LEFT JOIN cards c ON gr.id = c.round_id
                WHERE gr.status IN ('in_progress', 'scheduled')
                AND gr.scheduled_start_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                GROUP BY gr.id, gr.game_id, gr.called_number, gr.column_letter,
                         gr.round_number, gr.status, gr.scheduled_start_at,
                         gr.started_at, gr.ended_at, gr.winning_pattern,
                         g.name, g.ticket_price, g.jackpot_amount
                ORDER BY gr.scheduled_start_at ASC
            """)

            return draws

        except Exception as e:
            print(f"Error getting live bingo draws: {e}")
            return []

    def get_user_statistics(self, limit: int = 50) -> List[Dict[str, Any]]:
        """Get comprehensive user statistics"""
        try:
            users = self.db.execute_query("""
                SELECT
                    u.id, u.username, u.email, u.role, u.status,
                    u.created_at, u.last_login_at, u.is_verified,
                    w.balance, w.currency,
                    COUNT(DISTINCT gp.round_id) as games_played,
                    COUNT(DISTINCT CASE WHEN c.is_winner = 1 THEN c.id END) as games_won,
                    COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as total_winnings,
                    COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as total_spent,
                    COALESCE(SUM(CASE WHEN t.type = 'deposit' THEN t.amount ELSE 0 END), 0) as total_deposits,
                    MAX(c.won_at) as last_win_date
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
                LEFT JOIN game_players gp ON u.id = gp.user_id
                LEFT JOIN cards c ON u.id = c.user_id
                LEFT JOIN transactions t ON u.id = t.user_id
                WHERE u.status = 'active'
                GROUP BY u.id, u.username, u.email, u.role, u.status,
                         u.created_at, u.last_login_at, u.is_verified,
                         w.balance, w.currency
                ORDER BY u.created_at DESC
                LIMIT %s
            """, (limit,))

            return users

        except Exception as e:
            print(f"Error getting user statistics: {e}")
            return []

    def get_transaction_history(self, limit: int = 100) -> List[Dict[str, Any]]:
        """Get recent transaction history"""
        try:
            transactions = self.db.execute_query("""
                SELECT
                    t.id, t.user_id, t.type, t.status, t.amount, t.currency,
                    t.created_at, t.reference_code,
                    u.username, u.email,
                    g.name as game_name,
                    gr.round_number
                FROM transactions t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN game_rounds gr ON t.round_id = gr.id
                LEFT JOIN games g ON gr.game_id = g.id
                ORDER BY t.created_at DESC
                LIMIT %s
            """, (limit,))

            return transactions

        except Exception as e:
            print(f"Error getting transaction history: {e}")
            return []

    def get_game_performance(self) -> List[Dict[str, Any]]:
        """Get game performance statistics"""
        try:
            performance = self.db.execute_query("""
                SELECT
                    g.id, g.name as game_name, g.status, g.ticket_price, g.jackpot_amount,
                    COUNT(DISTINCT gr.id) as total_rounds,
                    COUNT(DISTINCT gp.id) as total_players,
                    COUNT(DISTINCT c.id) as total_cards,
                    COUNT(DISTINCT CASE WHEN c.is_winner = 1 THEN c.id END) as total_winners,
                    COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as total_revenue,
                    COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as total_prizes_paid,
                    MAX(gr.ended_at) as last_round_end,
                    AVG(TIMESTAMPDIFF(MINUTE, gr.started_at, gr.ended_at)) as avg_round_duration
                FROM games g
                LEFT JOIN game_rounds gr ON g.id = gr.game_id
                LEFT JOIN game_players gp ON gr.id = gp.round_id
                LEFT JOIN cards c ON gr.id = c.round_id
                LEFT JOIN transactions t ON gr.id = t.round_id
                GROUP BY g.id, g.name, g.status, g.ticket_price, g.jackpot_amount
                ORDER BY total_revenue DESC
            """)

            return performance

        except Exception as e:
            print(f"Error getting game performance: {e}")
            return []

    def get_recent_winners(self, limit: int = 20) -> List[Dict[str, Any]]:
        """Get recent winners"""
        try:
            winners = self.db.execute_query("""
                SELECT
                    c.id as card_id, c.won_number, c.won_at,
                    u.username, u.email,
                    g.name as game_name, gr.round_number,
                    g.possible_win as prize_amount, gr.winning_pattern
                FROM cards c
                JOIN users u ON c.user_id = u.id
                JOIN game_rounds gr ON c.round_id = gr.id
                JOIN games g ON gr.game_id = g.id
                WHERE c.is_winner = 1
                ORDER BY c.won_at DESC
                LIMIT %s
            """, (limit,))

            return winners

        except Exception as e:
            print(f"Error getting recent winners: {e}")
            return []

    def get_system_health(self) -> Dict[str, Any]:
        """Get system health metrics"""
        try:
            # Database connection health
            db_health = self.db.execute_query("SELECT 1 as health_check")[0]

            # Get various system metrics
            metrics = self.db.execute_query("""
                SELECT
                    (SELECT COUNT(*) FROM users WHERE status = 'active') as active_users,
                    (SELECT COUNT(*) FROM games WHERE status IN ('playing', 'waiting')) as active_games,
                    (SELECT COUNT(*) FROM game_rounds WHERE status = 'in_progress') as active_rounds,
                    (SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()) as today_transactions,
                    (SELECT SUM(amount) FROM transactions WHERE type = 'deposit' AND status = 'completed' AND DATE(created_at) = CURDATE()) as today_deposits,
                    (SELECT AVG(amount) FROM transactions WHERE type = 'purchase_card' AND status = 'completed' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as avg_bet_amount
            """)[0]

            # Get error logs from last hour
            error_logs = self.db.execute_query("""
                SELECT COUNT(*) as error_count
                FROM activity_log
                WHERE level = 'error'
                AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            """)[0]

            return {
                'database_health': db_health['health_check'] == 1,
                'metrics': metrics,
                'error_count': error_logs['error_count'],
                'timestamp': datetime.now()
            }

        except Exception as e:
            print(f"Error getting system health: {e}")
            return {'database_health': False, 'error': str(e)}

class AdminMessageFormatter:
    """Format data for Telegram messages"""

    @staticmethod
    def format_system_overview(data: Dict) -> str:
        """Format system overview for Telegram"""
        if not data:
            return "Unable to retrieve system overview"

        user_stats = data['user_stats']
        game_stats = data['game_stats']
        financial_stats = data['financial_stats']

        message = "*SYSTEM OVERVIEW*\n\n"

        message += "*Users:*\n"
        message += f"• Total: {user_stats['total_users']}\n"
        message += f"• Active: {user_stats['active_users']}\n"
        message += f"• New Today: {user_stats['new_today']}\n"
        message += f"• Active Today: {user_stats['active_today']}\n\n"

        message += "*Games:*\n"
        message += f"• Total Games: {game_stats['total_games']}\n"
        message += f"• Active: {game_stats['active_games']}\n"
        message += f"• Waiting: {game_stats['waiting_games']}\n"
        message += f"• Total Winners: {game_stats['total_winners']}\n\n"

        message += "*Financial (30 days):*\n"
        message += f"• Deposits: {financial_stats['total_deposits']:.2f} ETB\n"
        message += f"• Withdrawals: {financial_stats['total_withdrawals']:.2f} ETB\n"
        message += f"• Prizes Paid: {financial_stats['total_prizes']:.2f} ETB\n"
        message += f"• Wallet Balance: {financial_stats['total_wallet_balance']:.2f} ETB\n\n"

        message += "*Recent Activity:*\n"
        for activity in data['recent_activity'][:3]:
            level_indicator = "[WARN]" if activity['level'] == 'warning' else "[INFO]"
            message += f"{level_indicator} {activity['message'][:50]}...\n"

        message += f"\nUpdated: {data['timestamp'].strftime('%H:%M:%S')}"

        return message

    @staticmethod
    def format_active_games(games: List[Dict]) -> str:
        """Format active games list"""
        if not games:
            return "No active games currently"

        message = "*ACTIVE GAMES*\n\n"

        for game in games[:10]:  # Limit to 10 games
            status_indicator = "[PLAYING]" if game['status'] == 'playing' else "[WAITING]"
            message += f"{status_indicator} *{game['name']}*\n"
            message += f"• Price: {game['ticket_price']:.2f} ETB\n"
            message += f"• Jackpot: {game['jackpot_amount']:.2f} ETB\n"
            message += f"• Players: {game['current_players']}/{game['max_players']}\n"
            message += f"• Cards Sold: {game['cards_sold']}\n\n"

        return message

    @staticmethod
    def format_live_draws(draws: List[Dict]) -> str:
        """Format live bingo draws"""
        if not draws:
            return "🎯 No live draws currently"

        message = "🎯 *LIVE BINGO DRAWS*\n\n"

        for draw in draws[:5]:  # Limit to 5 draws
            status_emoji = "🔴" if draw['status'] == 'in_progress' else "⏰"
            message += f"{status_emoji} *{draw['game_name']} - Round {draw['round_number']}*\n"

            if draw['status'] == 'in_progress':
                message += f"• Current Number: {draw['called_number'] or 'N/A'}\n"
                message += f"• Elapsed: {draw['elapsed_seconds'] or 0}s\n"

            message += f"• Players: {draw['player_count']}\n"
            message += f"• Cards: {draw['card_count']}\n"
            message += f"• Winners: {draw['winner_count']}\n\n"

        return message

    @staticmethod
    def format_user_stats(users: List[Dict]) -> str:
        """Format user statistics"""
        if not users:
            return "👥 No users found"

        message = "👥 *USER STATISTICS*\n\n"

        for user in users[:10]:  # Limit to 10 users
            status_emoji = "🟢" if user['status'] == 'active' else "🔴"
            message += f"{status_emoji} *{user['username']}*\n"
            message += f"• Balance: {user['balance'] or 0:.2f} ETB\n"
            message += f"• Games Played: {user['games_played']}\n"
            message += f"• Games Won: {user['games_won']}\n"
            message += f"• Total Winnings: {user['total_winnings']:.2f} ETB\n"
            message += f"• Joined: {user['created_at'].strftime('%Y-%m-%d') if user['created_at'] else 'N/A'}\n\n"

        return message

    @staticmethod
    def format_transactions(transactions: List[Dict]) -> str:
        """Format transaction history"""
        if not transactions:
            return "💳 No recent transactions"

        message = "💳 *RECENT TRANSACTIONS*\n\n"

        for tx in transactions[:10]:  # Limit to 10 transactions
            type_emoji = {
                'deposit': '💰',
                'withdrawal': '💸',
                'purchase_card': '🎫',
                'prize': '🏆'
            }.get(tx['type'], '💳')

            status_emoji = "✅" if tx['status'] == 'completed' else "⏳"
            message += f"{type_emoji}{status_emoji} {tx['type'].title()}\n"
            message += f"• User: {tx['username']}\n"
            message += f"• Amount: {tx['amount']:.2f} {tx['currency']}\n"
            message += f"• Time: {tx['created_at'].strftime('%H:%M')}\n\n"

        return message

# Global instances
dashboard_handlers = AdminDashboardHandlers()
message_formatter = AdminMessageFormatter()

# Menu handler functions for Telegram bot
def get_dashboard_overview():
    """Get formatted dashboard overview"""
    data = dashboard_handlers.get_system_overview()
    return message_formatter.format_system_overview(data)

def get_active_games_list():
    """Get formatted active games list"""
    games = dashboard_handlers.get_active_games()
    return message_formatter.format_active_games(games)

def get_live_draws_info():
    """Get formatted live draws information"""
    draws = dashboard_handlers.get_live_bingo_draws()
    return message_formatter.format_live_draws(draws)

def get_user_statistics_report():
    """Get formatted user statistics"""
    users = dashboard_handlers.get_user_statistics(20)
    return message_formatter.format_user_stats(users)

def get_transaction_report():
    """Get formatted transaction history"""
    transactions = dashboard_handlers.get_transaction_history(20)
    return message_formatter.format_transactions(transactions)

def get_game_performance_report():
    """Get game performance statistics"""
    performance = dashboard_handlers.get_game_performance()
    return format_game_performance(performance)

def get_recent_winners_list():
    """Get recent winners"""
    winners = dashboard_handlers.get_recent_winners(10)
    return format_recent_winners(winners)

def get_system_health_status():
    """Get system health status"""
    health = dashboard_handlers.get_system_health()
    return format_system_health(health)

# Additional formatting functions
def format_game_performance(performance: List[Dict]) -> str:
    """Format game performance data"""
    if not performance:
        return "📈 No game performance data available"

    message = "📈 *GAME PERFORMANCE*\n\n"

    for game in performance[:5]:
        message += f"🎮 *{game['game_name']}*\n"
        message += f"• Revenue: {game['total_revenue']:.2f} ETB\n"
        message += f"• Prizes Paid: {game['total_prizes_paid']:.2f} ETB\n"
        message += f"• Players: {game['total_players']}\n"
        message += f"• Winners: {game['total_winners']}\n"
        message += f"• Win Rate: {(game['total_winners']/max(game['total_players'],1)*100):.1f}%\n\n"

    return message

def format_recent_winners(winners: List[Dict]) -> str:
    """Format recent winners data"""
    if not winners:
        return "🏆 No recent winners"

    message = "🏆 *RECENT WINNERS*\n\n"

    for winner in winners[:10]:
        message += f"🎉 *{winner['username']}*\n"
        message += f"• Game: {winner['game_name']}\n"
        message += f"• Round: {winner['round_number']}\n"
        message += f"• Winning Number: {winner['won_number']}\n"
        message += f"• Prize: {winner['prize_amount']:.2f} ETB\n"
        message += f"• Won At: {winner['won_at'].strftime('%H:%M') if winner['won_at'] else 'N/A'}\n\n"

    return message

def format_system_health(health: Dict) -> str:
    """Format system health data"""
    if not health.get('database_health', False):
        return "*SYSTEM HEALTH: CRITICAL*\n\nDatabase connection failed!"

    message = "*SYSTEM HEALTH*\n\n"

    metrics = health.get('metrics', {})

    message += "*Database:* Connected\n"
    message += f"*Active Users:* {metrics.get('active_users', 0)}\n"
    message += f"*Active Games:* {metrics.get('active_games', 0)}\n"
    message += f"*Active Rounds:* {metrics.get('active_rounds', 0)}\n"
    message += f"*Today's Transactions:* {metrics.get('today_transactions', 0)}\n"

    today_deposits = metrics.get('today_deposits', 0)
    avg_bet = metrics.get('avg_bet_amount', 0)

    message += f"*Today's Deposits:* {today_deposits:.2f} ETB\n" if today_deposits else "*Today's Deposits:* 0.00 ETB\n"
    message += f"*Avg Bet:* {avg_bet:.2f} ETB\n" if avg_bet else "*Avg Bet:* 0.00 ETB\n"
    message += f"*Recent Errors:* {health.get('error_count', 0)}\n\n"

    timestamp = health.get('timestamp', datetime.now())
    message += f"Last Check: {timestamp.strftime('%H:%M:%S')}"

    return message

# Export functions for use in main bot
__all__ = [
    'get_dashboard_overview',
    'get_active_games_list',
    'get_live_draws_info',
    'get_user_statistics_report',
    'get_transaction_report',
    'get_game_performance_report',
    'get_recent_winners_list',
    'get_system_health_status',
    'AdminDashboardHandlers',
    'AdminMessageFormatter'
]
# Admin Database Functions
import mysql.connector
from mysql.connector import pooling
import asyncio
from datetime import datetime
from config.settings import DB_HOST, DB_PORT, DB_USER, DB_PASSWORD, DB_NAME

def create_admin_pool():
    """Create database connection pool for admin operations"""
    try:
        pool = pooling.MySQLConnectionPool(
            pool_name="admin_pool",
            pool_size=5,
            host=DB_HOST,
            port=DB_PORT,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME,
            autocommit=False
        )
        print("✅ Admin database connection pool created successfully")
        return pool
    except mysql.connector.Error as err:
        print(f"❌ Admin database connection failed: {err}")
        return None

async def get_total_users(pool):
    """Get total number of registered users"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        cursor.execute("""
            SELECT COUNT(*) as total_users,
                   COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) END) as new_today,
                   COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) END) as new_week
            FROM users
        """)

        result = cursor.fetchone()
        conn.commit()
        cursor.close()
        conn.close()

        return result
    except Exception as e:
        print(f"❌ Error getting total users: {e}")
        return None

async def get_recent_users(pool, limit=10):
    """Get recently registered users"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        cursor.execute("""
            SELECT u.id, u.username, u.email, u.phone, u.referral_code,
                   u.created_at, u.last_login_at as last_active,
                   COALESCE(w.balance, 0) as balance
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            ORDER BY u.created_at DESC
            LIMIT %s
        """, (limit,))

        users = cursor.fetchall()
        conn.commit()
        cursor.close()
        conn.close()

        return users
    except Exception as e:
        print(f"❌ Error getting recent users: {e}")
        return []

async def get_user_details(pool, telegram_id):
    """Get detailed user information"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        # Get user info
        cursor.execute("""
            SELECT u.*, 
                   COALESCE(w.balance, 0) as balance,
                   COUNT(t.id) as total_transactions,
                   SUM(CASE WHEN t.type = 'deposit' THEN t.amount ELSE 0 END) as total_deposits,
                   SUM(CASE WHEN t.type = 'withdrawal' THEN t.amount ELSE 0 END) as total_withdrawals
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            LEFT JOIN transactions t ON u.id = t.user_id
            WHERE u.id = %s
            GROUP BY u.id
        """, (telegram_id,))

        user = cursor.fetchone()

        if user:
            # Get recent transactions
            cursor.execute("""
                SELECT * FROM transactions
                WHERE user_id = %s
                ORDER BY created_at DESC
                LIMIT 5
            """, (telegram_id,))

            user['recent_transactions'] = cursor.fetchall()

        conn.commit()
        cursor.close()
        conn.close()

        return user
    except Exception as e:
        print(f"❌ Error getting user details: {e}")
        return None

async def get_all_users_paginated(pool, page=1, per_page=20):
    """Get all users with pagination"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        offset = (page - 1) * per_page

        # Get total count
        cursor.execute("SELECT COUNT(*) as total FROM users")
        total = cursor.fetchone()['total']

        # Get users for this page
        cursor.execute("""
            SELECT u.id as telegram_id, u.username as full_name, u.email, u.phone, 
                   COALESCE(w.balance, 0) as balance, u.referral_code,
                   u.created_at, u.last_login_at as last_active
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            ORDER BY u.created_at DESC
            LIMIT %s OFFSET %s
        """, (per_page, offset))

        users = cursor.fetchall()

        conn.commit()
        cursor.close()
        conn.close()

        return {
            'users': users,
            'total': total,
            'page': page,
            'per_page': per_page,
            'total_pages': (total + per_page - 1) // per_page
        }
    except Exception as e:
        print(f"❌ Error getting paginated users: {e}")
        return {'users': [], 'total': 0, 'page': page, 'per_page': per_page, 'total_pages': 0}

async def ban_user(pool, telegram_id, reason="Admin action"):
    """Ban a user"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor()

        cursor.execute("""
            UPDATE users
            SET status = 'suspended', is_banned = 1
            WHERE id = %s
        """, (telegram_id,))

        success = cursor.rowcount > 0
        conn.commit()
        cursor.close()
        conn.close()

        return success
    except Exception as e:
        print(f"❌ Error banning user: {e}")
        return False

async def unban_user(pool, telegram_id):
    """Unban a user"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor()

        cursor.execute("""
            UPDATE users
            SET status = 'active', is_banned = 0
            WHERE id = %s
        """, (telegram_id,))

        success = cursor.rowcount > 0
        conn.commit()
        cursor.close()
        conn.close()

        return success
    except Exception as e:
        print(f"❌ Error unbanning user: {e}")
        return False

async def get_system_stats(pool):
    """Get system statistics"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        # Get various stats
        stats = {}

        # User stats
        cursor.execute("""
            SELECT
                COUNT(*) as total_users,
                COUNT(CASE WHEN u.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) END) as new_users_24h,
                COUNT(CASE WHEN u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) END) as new_users_7d,
                COUNT(CASE WHEN u.is_banned = 1 THEN 1 END) as banned_users,
                AVG(w.balance) as avg_balance,
                SUM(w.balance) as total_balance
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
        """)
        user_stats = cursor.fetchone()
        stats.update(user_stats)

        # Transaction stats
        cursor.execute("""
            SELECT
                COUNT(*) as total_transactions,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) END) as transactions_24h,
                SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
                SUM(CASE WHEN type = 'withdraw' THEN amount ELSE 0 END) as total_withdrawals,
                COUNT(CASE WHEN type = 'referral_bonus') END) as referral_bonuses
            FROM transactions
        """)
        transaction_stats = cursor.fetchone()
        stats.update(transaction_stats)

        # Support tickets
        cursor.execute("""
            SELECT COUNT(*) as open_tickets
            FROM support_tickets
            WHERE status = 'open'
        """)
        ticket_stats = cursor.fetchone()
        stats.update(ticket_stats)

        conn.commit()
        cursor.close()
        conn.close()

        return stats
    except Exception as e:
        print(f"❌ Error getting system stats: {e}")
        return {}

async def get_recent_transactions(pool, limit=20):
    """Get recent transactions for admin monitoring"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        cursor.execute("""
            SELECT t.*, u.username as full_name, u.phone
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            ORDER BY t.created_at DESC
            LIMIT %s
        """, (limit,))

        transactions = cursor.fetchall()
        conn.commit()
        cursor.close()
        conn.close()

        return transactions
    except Exception as e:
        print(f"❌ Error getting recent transactions: {e}")
        return []

async def get_support_tickets(pool, status_filter=None, limit=20):
    """Get support tickets"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)

        if status_filter:
            cursor.execute("""
                SELECT st.*, u.username as full_name, u.phone
                FROM support_tickets st
                JOIN users u ON st.user_id = u.id
                WHERE st.status = %s
                ORDER BY st.created_at DESC
                LIMIT %s
            """, (status_filter, limit))
        else:
            cursor.execute("""
                SELECT st.*, u.username as full_name, u.phone
                FROM support_tickets st
                JOIN users u ON st.user_id = u.id
                ORDER BY st.created_at DESC
                LIMIT %s
            """, (limit,))

        tickets = cursor.fetchall()
        conn.commit()
        cursor.close()
        conn.close()

        return tickets
    except Exception as e:
        print(f"❌ Error getting support tickets: {e}")
        return []

async def update_support_ticket_status(pool, ticket_id, status, admin_response=None):
    """Update support ticket status"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor()

        if admin_response:
            cursor.execute("""
                UPDATE support_tickets
                SET status = %s, admin_response = %s, updated_at = NOW()
                WHERE id = %s
            """, (status, admin_response, ticket_id))
        else:
            cursor.execute("""
                UPDATE support_tickets
                SET status = %s, updated_at = NOW()
                WHERE id = %s
            """, (status, ticket_id))

        success = cursor.rowcount > 0
        conn.commit()
        cursor.close()
        conn.close()

        return success
    except Exception as e:
        print(f"❌ Error updating support ticket: {e}")
        return False

def authenticate_admin_user(username, password):
    """Authenticate admin user against database"""
    try:
        import bcrypt

        conn = mysql.connector.connect(
            host=DB_HOST,
            port=DB_PORT,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME
        )

        cursor = conn.cursor(dictionary=True)

        # Check if user exists and has admin role
        cursor.execute("""
            SELECT id, username, password_hash, role, status, is_banned, is_active
            FROM users
            WHERE username = %s AND role IN ('admin', 'superadmin') AND status = 'active' AND is_banned = 0 AND is_active = 1
        """, (username,))

        user = cursor.fetchone()
        conn.close()

        if not user:
            print(f"User '{username}' not found or not admin")
            return False

        # Try bcrypt verification first (for Python-created hashes)
        try:
            if bcrypt.checkpw(password.encode('utf-8'), user['password_hash'].encode('utf-8')):
                print(f"Admin authentication successful for user: {username}")
                return True
        except:
            pass

        # Fallback: Try PHP password_verify for PHP-created hashes
        try:
            import subprocess
            php_code = f"""<?php if (password_verify('{password}', '{user['password_hash']}')) {{ echo 'true'; }} else {{ echo 'false'; }} ?>"""
            result = subprocess.run(['php', '-r', php_code], capture_output=True, text=True, cwd='.')
            if result.stdout.strip() == 'true':
                print(f"Admin authentication successful for user: {username} (PHP verify)")
                return True
        except:
            pass

        print(f"Password verification failed for user: {username}")
        return False

    except Exception as e:
        print(f"Error authenticating admin user: {e}")
        return False
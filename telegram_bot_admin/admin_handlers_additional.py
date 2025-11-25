# Additional handler functions for remaining menu items
from admin_menu import (
    user_management_menu, ban_menu, broadcast_menu, system_menu, activity_menu
)

async def handle_user_search(query, pool):
    """Handle user search functionality"""
    text = """🔍 **Search User**

To search for a user, please enter:
• Telegram ID
• Phone number
• Username

Feature coming soon - for now use the user list to find users."""
    
    await query.edit_message_text(
        text,
        reply_markup=user_management_menu(),
        parse_mode='Markdown'
    )

async def handle_rich_users(query, pool):
    """Show users with high balances"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        cursor.execute("""
            SELECT u.id as telegram_id, u.username as full_name, u.phone, 
                   COALESCE(w.balance, 0) as balance, u.created_at
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            WHERE w.balance > 100
            ORDER BY w.balance DESC
            LIMIT 20
        """)
        
        users = cursor.fetchall()
        cursor.close()
        conn.close()
        
        if not users:
            text = "💰 **High Balance Users**\n\nNo users with balance > 100 ETB found."
        else:
            text = "💰 **High Balance Users** (Balance > 100 ETB)\n\n"
            for user in users:
                username = user.get('full_name') or user.get('username') or 'N/A'
                user_id = user.get('telegram_id') or user.get('id') or 'N/A'
                balance = user.get('balance', 0) or 0
                phone = user.get('phone') or 'N/A'
                text += f"💎 **{username}**\n"
                text += f"   ID: `{user_id}`\n"
                text += f"   Balance: `{balance:.2f} ETB`\n"
                text += f"   Phone: `{phone}`\n\n"
        
        await query.edit_message_text(
            text,
            reply_markup=user_management_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_ban_by_id(query, pool, data):
    """Handle ban/unban by ID input"""
    action = "ban" if data == "ban_by_id" else "unban"
    text = f"""🚫 **{action.title()} User by ID**

Please enter the Telegram ID of the user you want to {action}.

Example: 123456789

⚠️ This action will {action} the user immediately."""
    
    await query.edit_message_text(
        text,
        reply_markup=ban_menu(),
        parse_mode='Markdown'
    )

async def handle_banned_users_list(query, pool):
    """Show list of banned users"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        cursor.execute("""
            SELECT u.id as telegram_id, u.username as full_name, u.phone, 
                   u.status, u.is_banned, u.updated_at as banned_at
            FROM users u
            WHERE u.status = 'suspended' OR u.is_banned = 1
            ORDER BY u.updated_at DESC
            LIMIT 20
        """)
        
        users = cursor.fetchall()
        cursor.close()
        conn.close()
        
        if not users:
            text = "🚫 **Banned Users**\n\nNo banned users found."
        else:
            text = "🚫 **Banned Users List**\n\n"
            for user in users:
                username = user.get('full_name') or user.get('username') or 'N/A'
                text += f"❌ **{username}**\n"
                text += f"   ID: `{user['telegram_id']}`\n"
                text += f"   Phone: `{user.get('phone', 'N/A')}`\n"
                text += f"   Status: {user.get('status', 'N/A')}\n"
                banned_at = user.get('banned_at')
                text += f"   Banned: {banned_at.strftime('%Y-%m-%d %H:%M') if banned_at and hasattr(banned_at, 'strftime') else str(banned_at) if banned_at else 'N/A'}\n\n"
        
        await query.edit_message_text(
            text,
            reply_markup=ban_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_ban_statistics(query, pool):
    """Show ban statistics"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        cursor.execute("""
            SELECT 
                COUNT(*) as total_banned,
                COUNT(CASE WHEN updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as banned_7d,
                COUNT(CASE WHEN updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as banned_30d
            FROM users
            WHERE status = 'suspended' OR is_banned = 1
        """)
        
        stats = cursor.fetchone()
        cursor.close()
        conn.close()
        
        text = f"""📊 **Ban Statistics**

🚫 **Total Banned:** `{stats['total_banned']}`
📅 **Banned Last 7 Days:** `{stats['banned_7d']}`
📅 **Banned Last 30 Days:** `{stats['banned_30d']}`"""
        
        await query.edit_message_text(
            text,
            reply_markup=ban_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_broadcast_actions(query, pool, data):
    """Handle broadcast message actions"""
    if data == "broadcast_all":
        text = """📢 **Broadcast to All Users**

This will send a message to all registered users.

⚠️ Feature coming soon - use support tickets for now."""
    elif data == "broadcast_active":
        text = """🎯 **Broadcast to Active Users**

This will send a message to users active in the last 7 days.

⚠️ Feature coming soon."""
    elif data == "broadcast_custom":
        text = """📝 **Custom Broadcast**

Create a custom broadcast message.

⚠️ Feature coming soon."""
    else:  # broadcast_notification
        text = """🔔 **Send Notification**

Send a system notification to users.

⚠️ Feature coming soon."""
    
    await query.edit_message_text(
        text,
        reply_markup=broadcast_menu(),
        parse_mode='Markdown'
    )

async def handle_system_actions(query, pool, data):
    """Handle system management actions"""
    if data == "system_restart":
        text = """🔄 **Restart Bot**

This will restart the main Telegram bot.

⚠️ Feature coming soon - manual restart required."""
    elif data == "system_db_status":
        try:
            conn = pool.get_connection()
            cursor = conn.cursor()
            cursor.execute("SELECT 1")
            cursor.close()
            conn.close()
            text = """📊 **Database Status**

✅ **Status:** Connected
✅ **Connection Pool:** Active
✅ **Health:** Good"""
        except Exception as e:
            text = f"""📊 **Database Status**

❌ **Status:** Error
❌ **Error:** {str(e)}"""
    elif data == "system_clear_cache":
        text = """🧹 **Clear Cache**

System cache cleared.

⚠️ Feature coming soon."""
    else:  # system_metrics
        try:
            conn = pool.get_connection()
            cursor = conn.cursor(dictionary=True)
            
            cursor.execute("""
                SELECT 
                    (SELECT COUNT(*) FROM users) as total_users,
                    (SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()) as today_transactions,
                    (SELECT SUM(balance) FROM wallets) as total_balance
            """)
            
            metrics = cursor.fetchone()
            cursor.close()
            conn.close()
            
            text = f"""📈 **Performance Metrics**

👥 **Total Users:** `{metrics['total_users']}`
💸 **Today's Transactions:** `{metrics['today_transactions']}`
💰 **Total Wallet Balance:** `{metrics['total_balance']:.2f} ETB`"""
        except Exception as e:
            text = f"❌ Error: {str(e)}"
    
    await query.edit_message_text(
        text,
        reply_markup=system_menu(),
        parse_mode='Markdown'
    )

async def handle_activity_actions(query, pool, data):
    """Handle activity monitoring actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "activity_registrations":
            cursor.execute("""
                SELECT u.id as telegram_id, u.username as full_name, u.phone, u.created_at
                FROM users u
                ORDER BY u.created_at DESC
                LIMIT 10
            """)
            items = cursor.fetchall()
            text = "👥 **New Registrations**\n\n"
            for item in items:
                username = item.get('full_name') or item.get('username') or 'N/A'
                created_at = item.get('created_at')
                created_str = created_at.strftime('%Y-%m-%d %H:%M') if created_at and hasattr(created_at, 'strftime') else str(created_at) if created_at else 'N/A'
                text += f"🆕 **{username}**\n"
                text += f"   ID: `{item['telegram_id']}`\n"
                text += f"   Registered: {created_str}\n\n"
        
        elif data == "activity_transactions":
            cursor.execute("""
                SELECT t.*, u.full_name
                FROM transactions t
                JOIN users u ON t.user_id = u.id
                ORDER BY t.created_at DESC
                LIMIT 10
            """)
            items = cursor.fetchall()
            text = "💸 **Recent Transactions**\n\n"
            for item in items:
                text += f"💳 **{item['type'].title()}**\n"
                text += f"   User: {item['full_name']}\n"
                text += f"   Amount: {item['amount']:.2f} ETB\n"
                text += f"   Time: {item['created_at'].strftime('%Y-%m-%d %H:%M')}\n\n"
        
        elif data == "activity_tickets":
            cursor.execute("""
                SELECT st.*, u.full_name
                FROM support_tickets st
                JOIN users u ON st.user_id = u.id
                ORDER BY st.created_at DESC
                LIMIT 10
            """)
            items = cursor.fetchall()
            text = "🎫 **New Support Tickets**\n\n"
            for item in items:
                status_emoji = "🟢" if item['status'] == 'open' else "🔴"
                text += f"{status_emoji} **{item['subject']}**\n"
                text += f"   From: {item['full_name']}\n"
                text += f"   Status: {item['status']}\n"
                text += f"   Time: {item['created_at'].strftime('%Y-%m-%d %H:%M')}\n\n"
        
        else:  # activity_bans
            cursor.execute("""
                SELECT u.id as telegram_id, u.username as full_name, u.status, u.is_banned, u.updated_at as banned_at
                FROM users u
                WHERE u.status = 'suspended' OR u.is_banned = 1
                ORDER BY u.updated_at DESC
                LIMIT 10
            """)
            items = cursor.fetchall()
            text = "🚫 **Ban Actions**\n\n"
            for item in items:
                username = item.get('full_name') or item.get('username') or 'N/A'
                banned_at = item.get('banned_at')
                banned_str = banned_at.strftime('%Y-%m-%d %H:%M') if banned_at and hasattr(banned_at, 'strftime') else str(banned_at) if banned_at else 'N/A'
                text += f"❌ **{username}**\n"
                text += f"   ID: `{item['telegram_id']}`\n"
                text += f"   Status: {item.get('status', 'N/A')}\n"
                text += f"   Banned: {banned_str}\n\n"
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=activity_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')


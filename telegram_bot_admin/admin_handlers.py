# Admin Bot Handlers - Updated for python-telegram-bot v20.7
from telegram import Update, ReplyKeyboardMarkup, ReplyKeyboardRemove
from telegram.ext import ContextTypes, ConversationHandler, MessageHandler
from telegram.ext.filters import TEXT

from admin_database import (
    get_total_users, get_recent_users, get_user_details,
    get_all_users_paginated, ban_user, unban_user,
    get_system_stats, get_recent_transactions, get_support_tickets,
    update_support_ticket_status, authenticate_admin_user
)
from admin_handlers_additional import (
    handle_user_search, handle_rich_users, handle_ban_by_id,
    handle_banned_users_list, handle_ban_statistics,
    handle_broadcast_actions, handle_system_actions, handle_activity_actions
)
from admin_handlers_new_menus import (
    handle_games_menu, handle_games_actions,
    handle_wallets_menu, handle_wallets_actions,
    handle_leaderboard_menu, handle_leaderboard_actions,
    handle_referrals_menu, handle_referrals_actions,
    handle_backup_menu, handle_backup_actions,
    handle_maintenance_menu, handle_maintenance_actions,
    handle_fees_menu, handle_fees_actions
)
from admin_menu import (
    admin_main_menu, user_management_menu, user_details_menu,
    pagination_menu, ticket_management_menu, ticket_action_menu,
    ban_menu, broadcast_menu, system_menu, activity_menu, confirm_action_menu,
    games_menu, wallets_menu, leaderboard_menu, referrals_menu,
    backup_menu, maintenance_menu, fees_menu
)
from config.settings import ADMIN_TELEGRAM_IDS

# Conversation states
SECURITY_QUESTION, USERNAME, PASSWORD, ADMIN_PANEL = range(4)

def is_admin(telegram_id):
    """Check if user is admin"""
    return telegram_id in ADMIN_TELEGRAM_IDS

def is_authenticated(telegram_id):
    """Check if user is authenticated for admin access"""
    return telegram_id in ADMIN_TELEGRAM_IDS  # For now, use same check

async def admin_start(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle /start command for admin bot"""
    telegram_id = update.effective_user.id
    user = update.effective_user

    # Check if user is already authenticated
    if is_authenticated(telegram_id):
        return await show_admin_panel(update, context)

    # Start authentication process
    context.user_data['telegram_id'] = telegram_id
    context.user_data['username'] = user.username
    context.user_data['first_name'] = user.first_name

    # Ask security question
    security_keyboard = [['cherean']]
    reply_markup = ReplyKeyboardMarkup(security_keyboard, one_time_keyboard=True, resize_keyboard=True)

    await update.message.reply_text(
        "🔒 **Security Verification Required**\n\n"
        "Who developed this bot?\n\n"
        "Please select the correct answer below:",
        reply_markup=reply_markup,
        parse_mode='Markdown'
    )

    return SECURITY_QUESTION

async def security_question_handler(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle security question response"""
    answer = update.message.text.lower().strip()

    if answer == 'cherean':
        # Security question passed, ask for username
        await update.message.reply_text(
            "✅ Security verification passed!\n\n"
            "Please enter your admin username:",
            reply_markup=ReplyKeyboardRemove()
        )
        return USERNAME
    else:
        # Wrong answer, restart
        await update.message.reply_text(
            "❌ Incorrect answer. Access denied.\n\n"
            "Please try again by typing /start"
        )
        return ConversationHandler.END

async def username_handler(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle username input"""
    username = update.message.text.strip()
    context.user_data['admin_username'] = username

    await update.message.reply_text(
        f"Username: `{username}`\n\n"
        "Now please enter your admin password:",
        parse_mode='Markdown'
    )

    return PASSWORD

async def password_handler(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle password input and authenticate"""
    password = update.message.text.strip()
    username = context.user_data.get('admin_username')
    telegram_id = context.user_data.get('telegram_id')

    # Authenticate against database
    if authenticate_admin_user(username, password):
        # Add to authenticated users list (temporary for session)
        if 'authenticated_admins' not in context.bot_data:
            context.bot_data['authenticated_admins'] = []
        if telegram_id not in context.bot_data['authenticated_admins']:
            context.bot_data['authenticated_admins'].append(telegram_id)

        await update.message.reply_text(
            "✅ Authentication successful!\n\n"
            "Welcome to NetSa Bingo Admin Panel.",
            reply_markup=ReplyKeyboardRemove()
        )

        return await show_admin_panel(update, context)
    else:
        await update.message.reply_text(
            "❌ Invalid username or password.\n\n"
            "Please try again by typing /start"
        )
        return ConversationHandler.END

async def show_admin_panel(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Show the main admin panel"""
    welcome_text = """
🛡️ **NetSa Bingo Admin Panel**

Welcome to the administration dashboard for NetSa Bingo Telegram Bot.

**Available Functions:**
• 👥 User Management - View and manage all users
• 📊 Statistics - System and user statistics
• 🎫 Support Tickets - Handle user support requests
• 💸 Transaction Monitoring - Track all transactions
• 🚫 User Bans - Ban/unban problematic users
• 📢 Broadcasting - Send messages to users
• 🔄 System Status - Monitor bot health
• 📋 Activity Logs - Recent user activities

Select an option below to get started.
"""

    await update.message.reply_text(
        welcome_text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )

    return ADMIN_PANEL

async def admin_callback(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Handle admin callback queries"""
    query = update.callback_query
    await query.answer()

    telegram_id = query.from_user.id

    # Check if user is authenticated for admin access
    authenticated_admins = context.bot_data.get('authenticated_admins', [])
    if telegram_id not in authenticated_admins and not is_admin(telegram_id):
        await query.edit_message_text(
            "❌ Access Denied\n\n"
            "You are not authenticated. Please use /start to login."
        )
        return

    data = query.data
    pool = context.bot_data.get('db_pool')

    if data == "admin_users":
        await handle_user_management(query, pool)
    elif data == "admin_stats":
        await handle_statistics(query, pool)
    elif data == "admin_tickets":
        await handle_ticket_management(query, pool)
    elif data == "admin_transactions":
        await handle_transaction_monitoring(query, pool)
    elif data == "admin_ban_menu":
        await handle_ban_menu(query)
    elif data == "admin_broadcast":
        await handle_broadcast_menu(query)
    elif data == "admin_system":
        await handle_system_menu(query)
    elif data == "admin_activity":
        await handle_activity_menu(query)
    elif data == "admin_games":
        await handle_games_menu(query, pool)
    elif data == "admin_wallets":
        await handle_wallets_menu(query, pool)
    elif data == "admin_leaderboard":
        await handle_leaderboard_menu(query, pool)
    elif data == "admin_referrals":
        await handle_referrals_menu(query, pool)
    elif data == "admin_backup":
        await handle_backup_menu(query, pool)
    elif data == "admin_maintenance":
        await handle_maintenance_menu(query, pool)
    elif data == "admin_fees":
        await handle_fees_menu(query, pool)
    elif data == "admin_back":
        await handle_back_to_main(query)
    elif data.startswith("users_"):
        await handle_user_actions(query, pool, data)
    elif data.startswith("ban_user_") or data.startswith("unban_user_"):
        await handle_user_ban_actions(query, pool, data)
    elif data.startswith("user_transactions_"):
        await handle_user_transaction_details(query, pool, data)
    elif data.startswith("tickets_"):
        await handle_ticket_actions(query, pool, data)
    elif data.startswith("resolve_ticket_") or data.startswith("pending_ticket_"):
        await handle_ticket_status_update(query, pool, data)
    elif data.startswith("confirm_") or data.startswith("force_"):
        await handle_confirmation_actions(query, pool, data)
    elif data == "users_search":
        await handle_user_search(query, pool)
    elif data == "users_rich":
        await handle_rich_users(query, pool)
    elif data == "ban_by_id" or data == "unban_by_id":
        await handle_ban_by_id(query, pool, data)
    elif data == "banned_users":
        await handle_banned_users_list(query, pool)
    elif data == "ban_stats":
        await handle_ban_statistics(query, pool)
    elif data.startswith("broadcast_"):
        await handle_broadcast_actions(query, pool, data)
    elif data.startswith("system_"):
        await handle_system_actions(query, pool, data)
    elif data.startswith("activity_"):
        await handle_activity_actions(query, pool, data)
    elif data.startswith("games_"):
        await handle_games_actions(query, pool, data)
    elif data.startswith("wallets_"):
        await handle_wallets_actions(query, pool, data)
    elif data.startswith("leaderboard_"):
        await handle_leaderboard_actions(query, pool, data)
    elif data.startswith("referrals_"):
        await handle_referrals_actions(query, pool, data)
    elif data.startswith("backup_"):
        await handle_backup_actions(query, pool, data)
    elif data.startswith("maintenance_"):
        await handle_maintenance_actions(query, pool, data)
    elif data.startswith("fees_"):
        await handle_fees_actions(query, pool, data)
    else:
        await query.edit_message_text("❌ Unknown action")

async def handle_user_management(query, pool):
    """Handle user management menu"""
    text = """
👥 **User Management**

Choose how you want to manage users:
• 📋 All Users - View paginated list of all users
• 🔍 Search User - Find specific user by ID or name
• 📈 Recent Registrations - See newest users
• 💰 High Balance Users - Users with high balances
"""

    await query.edit_message_text(
        text,
        reply_markup=user_management_menu(),
        parse_mode='Markdown'
    )

async def handle_statistics(query, pool):
    """Handle statistics display"""
    stats = await get_system_stats(pool)

    if not stats:
        await query.edit_message_text("❌ Failed to load statistics")
        return

    text = f"""
📊 **System Statistics**

👥 **Users:**
• Total Users: `{stats.get('total_users', 0)}`
• New Today: `{stats.get('new_users_24h', 0)}`
• New This Week: `{stats.get('new_users_7d', 0)}`
• Banned Users: `{stats.get('banned_users', 0)}`

💰 **Financial:**
• Average Balance: `{stats.get('avg_balance', 0):.2f} ETB`
• Total Balance: `{stats.get('total_balance', 0):.2f} ETB`

💸 **Transactions:**
• Total Transactions: `{stats.get('total_transactions', 0)}`
• Transactions Today: `{stats.get('transactions_24h', 0)}`
• Total Deposits: `{stats.get('total_deposits', 0):.2f} ETB`
• Total Withdrawals: `{stats.get('total_withdrawals', 0):.2f} ETB`
• Referral Bonuses: `{stats.get('referral_bonuses', 0)}`

🎫 **Support:**
• Open Tickets: `{stats.get('open_tickets', 0)}`
"""

    await query.edit_message_text(
        text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )

async def handle_ticket_management(query, pool):
    """Handle support ticket management"""
    text = """
🎫 **Support Ticket Management**

Manage user support requests:
• 🎫 Open Tickets - Currently active tickets
• ✅ Closed Tickets - Resolved tickets
• 📝 All Tickets - Complete ticket history
• 🔄 Pending Response - Tickets awaiting admin response
"""

    await query.edit_message_text(
        text,
        reply_markup=ticket_management_menu(),
        parse_mode='Markdown'
    )

async def handle_transaction_monitoring(query, pool):
    """Handle transaction monitoring"""
    transactions = await get_recent_transactions(pool, limit=10)

    if not transactions:
        text = "❌ No recent transactions found"
    else:
        text = "💸 **Recent Transactions**\n\n"
        for i, tx in enumerate(transactions[:10], 1):
            username = tx.get('full_name') or tx.get('username') or 'N/A'
            tx_date = tx['created_at'].strftime('%Y-%m-%d %H:%M') if tx.get('created_at') and hasattr(tx['created_at'], 'strftime') else str(tx.get('created_at', 'N/A'))
            text += f"{i}. **{username}**\n"
            text += f"   {tx['type'].title()}: `{tx['amount']:.2f} ETB`\n"
            text += f"   {tx_date}\n\n"

    await query.edit_message_text(
        text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )

async def handle_ban_menu(query):
    """Handle ban/unban menu"""
    text = """
🚫 **User Ban Management**

Manage user access:
• 🚫 Ban User by ID - Ban specific user
• ✅ Unban User by ID - Restore user access
• 📋 Banned Users List - View all banned users
• 📊 Ban Statistics - Ban/unban statistics
"""

    await query.edit_message_text(
        text,
        reply_markup=ban_menu(),
        parse_mode='Markdown'
    )

async def handle_broadcast_menu(query):
    """Handle broadcast message menu"""
    text = """
📢 **Broadcast Messages**

Send messages to users:
• 📢 Send to All Users - Message all registered users
• 🎯 Send to Active Users - Message recently active users
• 📝 Send Custom Message - Targeted messaging
• 🔔 Send Notification - System notifications
"""

    await query.edit_message_text(
        text,
        reply_markup=broadcast_menu(),
        parse_mode='Markdown'
    )

async def handle_system_menu(query):
    """Handle system status menu"""
    text = """
🔄 **System Management**

Monitor and manage system:
• 🔄 Restart Bot - Restart the main bot
• 📊 Database Status - Check database health
• 🧹 Clear Cache - Clear system cache
• 📈 Performance Metrics - System performance
"""

    await query.edit_message_text(
        text,
        reply_markup=system_menu(),
        parse_mode='Markdown'
    )

async def handle_activity_menu(query):
    """Handle recent activity menu"""
    text = """
📋 **Recent Activity**

Monitor recent system activity:
• 👥 New Registrations - Latest user signups
• 💸 Recent Transactions - Latest financial activity
• 🎫 New Support Tickets - New user requests
• 🚫 Ban Actions - Recent ban/unban actions
"""

    await query.edit_message_text(
        text,
        reply_markup=activity_menu(),
        parse_mode='Markdown'
    )

async def handle_back_to_main(query):
    """Handle back to main menu"""
    text = """
🛡️ **NetSa Bingo Admin Panel**

Select an option to manage your bot:
"""

    await query.edit_message_text(
        text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )

async def handle_user_actions(query, pool, data):
    """Handle user-related actions"""
    if data == "users_list":
        await show_users_list(query, pool, page=1)
    elif data == "users_recent":
        await show_recent_users(query, pool)
    elif data.startswith("users_list_page_"):
        page = int(data.split("_")[-1])
        await show_users_list(query, pool, page)
    elif data.startswith("view_user_"):
        user_id = data.split("_")[-1]
        await show_user_details(query, pool, user_id)

async def show_users_list(query, pool, page=1):
    """Show paginated users list"""
    result = await get_all_users_paginated(pool, page=page, per_page=10)

    if not result['users']:
        text = "❌ No users found"
    else:
        text = f"👥 **Users List** (Page {page}/{result['total_pages']})\n\n"
        for user in result['users']:
            status = "🚫" if user.get('status') == 'suspended' or user.get('is_banned') else "✅"
            username = user.get('full_name') or user.get('username') or 'N/A'
            user_id = user.get('telegram_id') or user.get('id') or 'N/A'
            balance = user.get('balance', 0) or 0
            created_at = user.get('created_at')
            text += f"{status} **{username}**\n"
            text += f"   ID: `{user_id}`\n"
            text += f"   Balance: `{balance:.2f} ETB`\n"
            if created_at:
                text += f"   Joined: {created_at.strftime('%Y-%m-%d') if hasattr(created_at, 'strftime') else created_at}\n"
            text += "\n"

    await query.edit_message_text(
        text,
        reply_markup=pagination_menu(page, result['total_pages'], "users_list"),
        parse_mode='Markdown'
    )

async def show_recent_users(query, pool):
    """Show recently registered users"""
    users = await get_recent_users(pool, limit=20)

    if not users:
        text = "❌ No recent users found"
    else:
        text = "📈 **Recent Registrations**\n\n"
        for user in users:
            username = user.get('full_name') or user.get('username') or 'N/A'
            user_id = user.get('telegram_id') or user.get('id') or 'N/A'
            balance = user.get('balance', 0) or 0
            phone = user.get('phone') or 'N/A'
            created_at = user.get('created_at')
            text += f"👤 **{username}**\n"
            text += f"   ID: `{user_id}`\n"
            text += f"   Phone: `{phone}`\n"
            text += f"   Balance: `{balance:.2f} ETB`\n"
            if created_at:
                text += f"   Joined: {created_at.strftime('%Y-%m-%d %H:%M') if hasattr(created_at, 'strftime') else created_at}\n"
            text += "\n"

    await query.edit_message_text(
        text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )

async def show_user_details(query, pool, telegram_id):
    """Show detailed user information"""
    user = await get_user_details(pool, telegram_id)

    if not user:
        await query.edit_message_text("❌ User not found")
        return

    status = "🚫 BANNED" if user.get('status') == 'suspended' or user.get('is_banned') else "✅ ACTIVE"
    username = user.get('full_name') or user.get('username') or 'N/A'
    user_id = user.get('telegram_id') or user.get('id') or 'N/A'
    balance = user.get('balance', 0) or 0
    phone = user.get('phone') or 'N/A'
    referral_code = user.get('referral_code') or 'N/A'
    created_at = user.get('created_at')
    last_active = user.get('last_active') or user.get('last_login_at')
    
    created_str = created_at.strftime('%Y-%m-%d %H:%M:%S') if created_at and hasattr(created_at, 'strftime') else str(created_at) if created_at else 'N/A'
    last_active_str = last_active.strftime('%Y-%m-%d %H:%M:%S') if last_active and hasattr(last_active, 'strftime') else str(last_active) if last_active else 'Never'

    text = f"""
👤 **User Details**

**Name:** {username}
**User ID:** `{user_id}`
**Phone:** `{phone}`
**Status:** {status}
**Balance:** `{balance:.2f} ETB`
**Referral Code:** `{referral_code}`

**Registration:** {created_str}
**Last Active:** {last_active_str}

**Statistics:**
• Total Transactions: `{user.get('total_transactions', 0)}`
• Total Deposits: `{user.get('total_deposits', 0):.2f} ETB`
• Total Withdrawals: `{user.get('total_withdrawals', 0):.2f} ETB`
"""

    if user.get('recent_transactions'):
        text += "\n**Recent Transactions:**\n"
        for tx in user['recent_transactions'][:3]:
            tx_date = tx['created_at'].strftime('%m-%d %H:%M') if tx.get('created_at') and hasattr(tx['created_at'], 'strftime') else str(tx.get('created_at', 'N/A'))
            text += f"• {tx['type'].title()}: `{tx['amount']:.2f} ETB` ({tx_date})\n"

    user_id = user.get('id') or user.get('telegram_id') or telegram_id
    
    await query.edit_message_text(
        text,
        reply_markup=user_details_menu(user_id),
        parse_mode='Markdown'
    )

async def handle_user_ban_actions(query, pool, data):
    """Handle user ban/unban actions"""
    action, _, telegram_id = data.split("_", 2)
    telegram_id = int(telegram_id)

    if action == "ban":
        # Show confirmation for ban
        text = f"🚫 **Confirm User Ban**\n\nAre you sure you want to ban user `{telegram_id}`?\n\nThis action cannot be easily undone."
        await query.edit_message_text(
            text,
            reply_markup=confirm_action_menu("ban", telegram_id),
            parse_mode='Markdown'
        )
    elif action == "unban":
        # Show confirmation for unban
        text = f"✅ **Confirm User Unban**\n\nAre you sure you want to unban user `{telegram_id}`?"
        await query.edit_message_text(
            text,
            reply_markup=confirm_action_menu("unban", telegram_id),
            parse_mode='Markdown'
        )

async def handle_user_transaction_details(query, pool, data):
    """Handle user transaction details"""
    telegram_id = data.split("_")[-1]

    # This would show detailed transaction history for the user
    text = f"💰 **Transaction History for User `{telegram_id}`**\n\nFeature coming soon..."
    await query.edit_message_text(text, parse_mode='Markdown')

async def handle_ticket_actions(query, pool, data):
    """Handle support ticket actions"""
    ticket_type = data.split("_")[1]

    if ticket_type == "open":
        status_filter = "open"
    elif ticket_type == "closed":
        status_filter = "closed"
    elif ticket_type == "pending":
        status_filter = "pending"
    else:
        status_filter = None

    tickets = await get_support_tickets(pool, status_filter, limit=10)

    if not tickets:
        text = f"❌ No {ticket_type} tickets found"
    else:
        text = f"🎫 **{ticket_type.title()} Support Tickets**\n\n"
        for ticket in tickets:
            status_emoji = "🟢" if ticket['status'] == 'open' else "🔴" if ticket['status'] == 'closed' else "🟡"
            text += f"{status_emoji} **{ticket['subject']}**\n"
            text += f"   From: {ticket['full_name']}\n"
            text += f"   {ticket['created_at'].strftime('%Y-%m-%d %H:%M')}\n\n"

    await query.edit_message_text(
        text,
        reply_markup=ticket_management_menu(),
        parse_mode='Markdown'
    )

async def handle_ticket_status_update(query, pool, data):
    """Handle ticket status updates"""
    action, _, ticket_id = data.split("_", 2)
    ticket_id = int(ticket_id)

    if action == "resolve":
        new_status = "closed"
        message = "marked as resolved"
    elif action == "pending":
        new_status = "pending"
        message = "marked as pending"

    success = await update_support_ticket_status(pool, ticket_id, new_status)

    if success:
        text = f"✅ Ticket #{ticket_id} has been {message}"
    else:
        text = f"❌ Failed to update ticket #{ticket_id}"

    await query.edit_message_text(
        text,
        reply_markup=ticket_management_menu(),
        parse_mode='Markdown'
    )

async def handle_confirmation_actions(query, pool, data):
    """Handle confirmation actions like ban/unban"""
    parts = data.split("_", 2)
    action_type = parts[0]  # confirm or force
    action = parts[1]  # ban or unban
    target = parts[2]  # telegram_id

    if action == "ban":
        success = await ban_user(pool, target, "Admin ban")
        if success:
            text = f"🚫 User `{target}` has been banned successfully"
        else:
            text = f"❌ Failed to ban user `{target}`"
    elif action == "unban":
        success = await unban_user(pool, target)
        if success:
            text = f"✅ User `{target}` has been unbanned successfully"
        else:
            text = f"❌ Failed to unban user `{target}`"

    await query.edit_message_text(
        text,
        reply_markup=admin_main_menu(),
        parse_mode='Markdown'
    )
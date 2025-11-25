# Admin Menu System
from telegram import (
    KeyboardButton,
    ReplyKeyboardMarkup,
    ReplyKeyboardRemove,
    InlineKeyboardButton,
    InlineKeyboardMarkup,
)

def admin_main_menu():
    """Main admin menu with all management options"""
    rows = [
        [InlineKeyboardButton("👥 User Management", callback_data="admin_users"),
         InlineKeyboardButton("📊 Statistics", callback_data="admin_stats")],
        [InlineKeyboardButton("🎫 Support Tickets", callback_data="admin_tickets"),
         InlineKeyboardButton("💸 Transactions", callback_data="admin_transactions")],
        [InlineKeyboardButton("🎮 Games", callback_data="admin_games"),
         InlineKeyboardButton("💰 Wallets", callback_data="admin_wallets")],
        [InlineKeyboardButton("🏆 Leaderboard", callback_data="admin_leaderboard"),
         InlineKeyboardButton("👥 Referrals", callback_data="admin_referrals")],
        [InlineKeyboardButton("💳 Fees", callback_data="admin_fees"),
         InlineKeyboardButton("💾 Backup", callback_data="admin_backup")],
        [InlineKeyboardButton("🔧 Maintenance", callback_data="admin_maintenance"),
         InlineKeyboardButton("🚫 Ban/Unban", callback_data="admin_ban_menu")],
        [InlineKeyboardButton("📢 Broadcast", callback_data="admin_broadcast"),
         InlineKeyboardButton("🔄 System", callback_data="admin_system")],
        [InlineKeyboardButton("📋 Activity", callback_data="admin_activity")]
    ]
    return InlineKeyboardMarkup(rows)

def user_management_menu():
    """User management submenu"""
    rows = [
        [InlineKeyboardButton("📋 All Users", callback_data="users_list"),
         InlineKeyboardButton("🔍 Search User", callback_data="users_search")],
        [InlineKeyboardButton("📈 Recent Registrations", callback_data="users_recent"),
         InlineKeyboardButton("💰 High Balance Users", callback_data="users_rich")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def user_details_menu(telegram_id):
    """User details action menu"""
    rows = [
        [InlineKeyboardButton("🚫 Ban User", callback_data=f"ban_user_{telegram_id}"),
         InlineKeyboardButton("✅ Unban User", callback_data=f"unban_user_{telegram_id}")],
        [InlineKeyboardButton("💰 View Transactions", callback_data=f"user_transactions_{telegram_id}"),
         InlineKeyboardButton("📞 Contact User", callback_data=f"contact_user_{telegram_id}")],
        [InlineKeyboardButton("⬅️ Back to Users", callback_data="users_list")]
    ]
    return InlineKeyboardMarkup(rows)

def pagination_menu(current_page, total_pages, action_prefix):
    """Pagination controls for lists"""
    rows = []

    # Navigation buttons
    nav_buttons = []
    if current_page > 1:
        nav_buttons.append(InlineKeyboardButton("⬅️ Previous", callback_data=f"{action_prefix}_page_{current_page-1}"))

    nav_buttons.append(InlineKeyboardButton(f"📄 {current_page}/{total_pages}", callback_data="pagination_info"))

    if current_page < total_pages:
        nav_buttons.append(InlineKeyboardButton("➡️ Next", callback_data=f"{action_prefix}_page_{current_page+1}"))

    if nav_buttons:
        rows.append(nav_buttons)

    # Back button
    rows.append([InlineKeyboardButton("⬅️ Back", callback_data="admin_back")])

    return InlineKeyboardMarkup(rows)

def ticket_management_menu():
    """Support ticket management menu"""
    rows = [
        [InlineKeyboardButton("🎫 Open Tickets", callback_data="tickets_open"),
         InlineKeyboardButton("✅ Closed Tickets", callback_data="tickets_closed")],
        [InlineKeyboardButton("📝 All Tickets", callback_data="tickets_all"),
         InlineKeyboardButton("🔄 Pending Response", callback_data="tickets_pending")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def ticket_action_menu(ticket_id):
    """Actions for a specific support ticket"""
    rows = [
        [InlineKeyboardButton("✅ Mark Resolved", callback_data=f"resolve_ticket_{ticket_id}"),
         InlineKeyboardButton("⏳ Mark Pending", callback_data=f"pending_ticket_{ticket_id}")],
        [InlineKeyboardButton("📝 Add Response", callback_data=f"respond_ticket_{ticket_id}"),
         InlineKeyboardButton("👤 View User", callback_data=f"view_ticket_user_{ticket_id}")],
        [InlineKeyboardButton("⬅️ Back to Tickets", callback_data="admin_tickets")]
    ]
    return InlineKeyboardMarkup(rows)

def ban_menu():
    """Ban/unban user menu"""
    rows = [
        [InlineKeyboardButton("🚫 Ban User by ID", callback_data="ban_by_id"),
         InlineKeyboardButton("✅ Unban User by ID", callback_data="unban_by_id")],
        [InlineKeyboardButton("📋 Banned Users List", callback_data="banned_users"),
         InlineKeyboardButton("📊 Ban Statistics", callback_data="ban_stats")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def broadcast_menu():
    """Broadcast message menu"""
    rows = [
        [InlineKeyboardButton("📢 Send to All Users", callback_data="broadcast_all"),
         InlineKeyboardButton("🎯 Send to Active Users", callback_data="broadcast_active")],
        [InlineKeyboardButton("📝 Send Custom Message", callback_data="broadcast_custom"),
         InlineKeyboardButton("🔔 Send Notification", callback_data="broadcast_notification")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def system_menu():
    """System status and management menu"""
    rows = [
        [InlineKeyboardButton("🔄 Restart Bot", callback_data="system_restart"),
         InlineKeyboardButton("📊 Database Status", callback_data="system_db_status")],
        [InlineKeyboardButton("🧹 Clear Cache", callback_data="system_clear_cache"),
         InlineKeyboardButton("📈 Performance Metrics", callback_data="system_metrics")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def activity_menu():
    """Recent activity monitoring menu"""
    rows = [
        [InlineKeyboardButton("👥 New Registrations", callback_data="activity_registrations"),
         InlineKeyboardButton("💸 Recent Transactions", callback_data="activity_transactions")],
        [InlineKeyboardButton("🎫 New Support Tickets", callback_data="activity_tickets"),
         InlineKeyboardButton("🚫 Ban Actions", callback_data="activity_bans")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def confirm_action_menu(action, target, action_type="confirm"):
    """Confirmation menu for dangerous actions"""
    if action_type == "confirm":
        rows = [
            [InlineKeyboardButton("✅ Confirm", callback_data=f"confirm_{action}_{target}"),
             InlineKeyboardButton("❌ Cancel", callback_data="cancel_action")]
        ]
    else:
        rows = [
            [InlineKeyboardButton("⚠️ Force Action", callback_data=f"force_{action}_{target}"),
             InlineKeyboardButton("❌ Cancel", callback_data="cancel_action")]
        ]
    return InlineKeyboardMarkup(rows)

def games_menu():
    """Game management menu"""
    rows = [
        [InlineKeyboardButton("🎮 Active Games", callback_data="games_active"),
         InlineKeyboardButton("📊 Game Statistics", callback_data="games_stats")],
        [InlineKeyboardButton("🎯 Game Rounds", callback_data="games_rounds"),
         InlineKeyboardButton("🏆 Winners", callback_data="games_winners")],
        [InlineKeyboardButton("📈 Game Performance", callback_data="games_performance"),
         InlineKeyboardButton("⚙️ Game Settings", callback_data="games_settings")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def wallets_menu():
    """Wallet management menu"""
    rows = [
        [InlineKeyboardButton("💰 All Wallets", callback_data="wallets_all"),
         InlineKeyboardButton("🔒 Locked Wallets", callback_data="wallets_locked")],
        [InlineKeyboardButton("📊 Wallet Statistics", callback_data="wallets_stats"),
         InlineKeyboardButton("💸 High Balance", callback_data="wallets_high")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def leaderboard_menu():
    """Leaderboard management menu"""
    rows = [
        [InlineKeyboardButton("🏆 All Time", callback_data="leaderboard_all_time"),
         InlineKeyboardButton("📅 Daily", callback_data="leaderboard_daily")],
        [InlineKeyboardButton("📆 Weekly", callback_data="leaderboard_weekly"),
         InlineKeyboardButton("📊 Monthly", callback_data="leaderboard_monthly")],
        [InlineKeyboardButton("🔄 Refresh Leaderboard", callback_data="leaderboard_refresh"),
         InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def referrals_menu():
    """Referral management menu"""
    rows = [
        [InlineKeyboardButton("👥 All Referrals", callback_data="referrals_all"),
         InlineKeyboardButton("✅ Confirmed", callback_data="referrals_confirmed")],
        [InlineKeyboardButton("⏳ Pending", callback_data="referrals_pending"),
         InlineKeyboardButton("💰 Rewarded", callback_data="referrals_rewarded")],
        [InlineKeyboardButton("📊 Referral Stats", callback_data="referrals_stats"),
         InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def backup_menu():
    """Backup management menu"""
    rows = [
        [InlineKeyboardButton("💾 Create Backup", callback_data="backup_create"),
         InlineKeyboardButton("📋 Backup History", callback_data="backup_history")],
        [InlineKeyboardButton("📦 Full Backup", callback_data="backup_full"),
         InlineKeyboardButton("👥 Users Backup", callback_data="backup_users")],
        [InlineKeyboardButton("🎮 Games Backup", callback_data="backup_games"),
         InlineKeyboardButton("💸 Transactions Backup", callback_data="backup_transactions")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def maintenance_menu():
    """Maintenance management menu"""
    rows = [
        [InlineKeyboardButton("🔧 Maintenance Mode", callback_data="maintenance_toggle"),
         InlineKeyboardButton("📊 System Settings", callback_data="maintenance_settings")],
        [InlineKeyboardButton("🧹 Clear Cache", callback_data="maintenance_cache"),
         InlineKeyboardButton("🗑️ Clean Logs", callback_data="maintenance_logs")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)

def fees_menu():
    """Fee management menu"""
    rows = [
        [InlineKeyboardButton("💳 All Fees", callback_data="fees_all"),
         InlineKeyboardButton("⚙️ Fee Definitions", callback_data="fees_definitions")],
        [InlineKeyboardButton("📊 Fee Ledger", callback_data="fees_ledger"),
         InlineKeyboardButton("➕ Add Fee", callback_data="fees_add")],
        [InlineKeyboardButton("⬅️ Back to Main", callback_data="admin_back")]
    ]
    return InlineKeyboardMarkup(rows)
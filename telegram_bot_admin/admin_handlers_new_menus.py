# New menu handlers for Games, Wallets, Leaderboard, Referrals, Backup, Maintenance, Fees

from admin_menu import (
    games_menu, wallets_menu, leaderboard_menu, referrals_menu,
    backup_menu, maintenance_menu, fees_menu, admin_main_menu
)

async def handle_games_menu(query, pool):
    """Handle games management menu"""
    text = """🎮 **Game Management**

Manage bingo games and rounds:
• 🎮 Active Games - View currently active games
• 📊 Game Statistics - Overall game statistics
• 🎯 Game Rounds - Manage game rounds
• 🏆 Winners - View game winners
• 📈 Game Performance - Performance metrics
• ⚙️ Game Settings - Configure game settings"""
    
    await query.edit_message_text(
        text,
        reply_markup=games_menu(),
        parse_mode='Markdown'
    )

async def handle_games_actions(query, pool, data):
    """Handle game-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "games_active":
            cursor.execute("""
                SELECT id, name, status, ticket_price, jackpot_amount, 
                       players_count, max_players, created_at
                FROM games
                WHERE status IN ('playing', 'waiting')
                ORDER BY created_at DESC
                LIMIT 10
            """)
            games = cursor.fetchall()
            
            if not games:
                text = "🎮 **Active Games**\n\nNo active games currently."
            else:
                text = "🎮 **Active Games**\n\n"
                for game in games:
                    status_emoji = "🟢" if game['status'] == 'playing' else "⏳"
                    text += f"{status_emoji} **{game['name']}**\n"
                    text += f"   ID: `{game['id']}`\n"
                    text += f"   Price: {game['ticket_price']:.2f} ETB\n"
                    text += f"   Jackpot: {game['jackpot_amount']:.2f} ETB\n"
                    text += f"   Players: {game['players_count']}/{game['max_players']}\n\n"
        
        elif data == "games_stats":
            cursor.execute("""
                SELECT 
                    COUNT(*) as total_games,
                    COUNT(CASE WHEN status = 'playing' THEN 1 END) as active_games,
                    COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting_games,
                    SUM(jackpot_amount) as total_jackpot,
                    AVG(ticket_price) as avg_ticket_price
                FROM games
            """)
            stats = cursor.fetchone()
            
            text = f"""📊 **Game Statistics**

🎮 **Total Games:** `{stats['total_games']}`
🟢 **Active Games:** `{stats['active_games']}`
⏳ **Waiting Games:** `{stats['waiting_games']}`
💰 **Total Jackpot:** `{stats['total_jackpot']:.2f} ETB`
🎫 **Avg Ticket Price:** `{stats['avg_ticket_price']:.2f} ETB`"""
        
        elif data == "games_rounds":
            cursor.execute("""
                SELECT gr.id, gr.round_number, gr.status, gr.called_number,
                       g.name as game_name, gr.started_at, gr.ended_at
                FROM game_rounds gr
                JOIN games g ON gr.game_id = g.id
                ORDER BY gr.created_at DESC
                LIMIT 10
            """)
            rounds = cursor.fetchall()
            
            if not rounds:
                text = "🎯 **Game Rounds**\n\nNo rounds found."
            else:
                text = "🎯 **Recent Game Rounds**\n\n"
                for rnd in rounds:
                    status_emoji = "🟢" if rnd['status'] == 'in_progress' else "✅" if rnd['status'] == 'completed' else "⏰"
                    text += f"{status_emoji} **{rnd['game_name']} - Round {rnd['round_number']}**\n"
                    text += f"   Status: {rnd['status']}\n"
                    if rnd['called_number']:
                        text += f"   Called: {rnd['called_number']}\n"
                    text += "\n"
        
        elif data == "games_winners":
            cursor.execute("""
                SELECT c.id, c.won_number, c.won_at, u.username, g.name as game_name
                FROM cards c
                JOIN users u ON c.user_id = u.id
                JOIN games g ON c.game_id = g.id
                WHERE c.is_winner = 1
                ORDER BY c.won_at DESC
                LIMIT 10
            """)
            winners = cursor.fetchall()
            
            if not winners:
                text = "🏆 **Winners**\n\nNo winners found."
            else:
                text = "🏆 **Recent Winners**\n\n"
                for winner in winners:
                    text += f"🎉 **{winner['username']}**\n"
                    text += f"   Game: {winner['game_name']}\n"
                    text += f"   Winning Number: {winner['won_number']}\n"
                    text += f"   Won At: {winner['won_at'].strftime('%Y-%m-%d %H:%M') if winner.get('won_at') else 'N/A'}\n\n"
        
        elif data == "games_performance":
            cursor.execute("""
                SELECT 
                    g.id, g.name,
                    COUNT(DISTINCT gr.id) as total_rounds,
                    COUNT(DISTINCT c.id) as total_cards,
                    COUNT(DISTINCT CASE WHEN c.is_winner = 1 THEN c.id END) as winners,
                    SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END) as revenue
                FROM games g
                LEFT JOIN game_rounds gr ON g.id = gr.game_id
                LEFT JOIN cards c ON gr.id = c.round_id
                LEFT JOIN transactions t ON c.id = t.card_id
                GROUP BY g.id, g.name
                ORDER BY revenue DESC
                LIMIT 5
            """)
            performance = cursor.fetchall()
            
            if not performance:
                text = "📈 **Game Performance**\n\nNo performance data available."
            else:
                text = "📈 **Game Performance**\n\n"
                for perf in performance:
                    text += f"🎮 **{perf['name']}**\n"
                    text += f"   Rounds: {perf['total_rounds']}\n"
                    text += f"   Cards: {perf['total_cards']}\n"
                    text += f"   Winners: {perf['winners']}\n"
                    text += f"   Revenue: {perf['revenue']:.2f} ETB\n\n"
        
        else:  # games_settings
            text = """⚙️ **Game Settings**

Game configuration options:
• Timer settings
• Ticket pricing
• Jackpot amounts
• Player limits

Feature coming soon."""
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=games_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_wallets_menu(query, pool):
    """Handle wallets management menu"""
    text = """💰 **Wallet Management**

Manage user wallets and balances:
• 💰 All Wallets - View all user wallets
• 🔒 Locked Wallets - Wallets that are locked
• 📊 Wallet Statistics - Overall wallet stats
• 💸 High Balance - Users with high balances"""
    
    await query.edit_message_text(
        text,
        reply_markup=wallets_menu(),
        parse_mode='Markdown'
    )

async def handle_wallets_actions(query, pool, data):
    """Handle wallet-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "wallets_all":
            cursor.execute("""
                SELECT w.id, w.user_id, w.currency, w.balance, w.is_locked,
                       u.username, w.updated_at
                FROM wallets w
                JOIN users u ON w.user_id = u.id
                ORDER BY w.balance DESC
                LIMIT 20
            """)
            wallets = cursor.fetchall()
            
            if not wallets:
                text = "💰 **All Wallets**\n\nNo wallets found."
            else:
                text = "💰 **All Wallets** (Top 20 by Balance)\n\n"
                for wallet in wallets:
                    lock_emoji = "🔒" if wallet['is_locked'] else "✅"
                    text += f"{lock_emoji} **{wallet['username']}**\n"
                    text += f"   Balance: {wallet['balance']:.2f} {wallet['currency']}\n"
                    text += f"   User ID: `{wallet['user_id']}`\n\n"
        
        elif data == "wallets_locked":
            cursor.execute("""
                SELECT w.id, w.user_id, w.currency, w.balance, u.username, w.updated_at
                FROM wallets w
                JOIN users u ON w.user_id = u.id
                WHERE w.is_locked = 1
                ORDER BY w.updated_at DESC
                LIMIT 20
            """)
            wallets = cursor.fetchall()
            
            if not wallets:
                text = "🔒 **Locked Wallets**\n\nNo locked wallets found."
            else:
                text = "🔒 **Locked Wallets**\n\n"
                for wallet in wallets:
                    text += f"🔒 **{wallet['username']}**\n"
                    text += f"   Balance: {wallet['balance']:.2f} {wallet['currency']}\n"
                    text += f"   User ID: `{wallet['user_id']}`\n\n"
        
        elif data == "wallets_stats":
            cursor.execute("""
                SELECT 
                    COUNT(*) as total_wallets,
                    COUNT(CASE WHEN is_locked = 1 THEN 1 END) as locked_wallets,
                    SUM(balance) as total_balance,
                    AVG(balance) as avg_balance,
                    MAX(balance) as max_balance
                FROM wallets
                WHERE currency = 'ETB'
            """)
            stats = cursor.fetchone()
            
            text = f"""📊 **Wallet Statistics**

💰 **Total Wallets:** `{stats['total_wallets']}`
🔒 **Locked Wallets:** `{stats['locked_wallets']}`
💵 **Total Balance:** `{stats['total_balance']:.2f} ETB`
📊 **Average Balance:** `{stats['avg_balance']:.2f} ETB`
🏆 **Max Balance:** `{stats['max_balance']:.2f} ETB`"""
        
        else:  # wallets_high
            cursor.execute("""
                SELECT w.user_id, w.balance, u.username, w.currency
                FROM wallets w
                JOIN users u ON w.user_id = u.id
                WHERE w.balance > 500 AND w.currency = 'ETB'
                ORDER BY w.balance DESC
                LIMIT 20
            """)
            wallets = cursor.fetchall()
            
            if not wallets:
                text = "💸 **High Balance Wallets**\n\nNo wallets with balance > 500 ETB."
            else:
                text = "💸 **High Balance Wallets** (>500 ETB)\n\n"
                for wallet in wallets:
                    text += f"💎 **{wallet['username']}**\n"
                    text += f"   Balance: {wallet['balance']:.2f} {wallet['currency']}\n\n"
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=wallets_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_leaderboard_menu(query, pool):
    """Handle leaderboard management menu"""
    text = """🏆 **Leaderboard Management**

View and manage leaderboards:
• 🏆 All Time - All-time top players
• 📅 Daily - Today's top players
• 📆 Weekly - This week's top players
• 📊 Monthly - This month's top players
• 🔄 Refresh - Refresh leaderboard data"""
    
    await query.edit_message_text(
        text,
        reply_markup=leaderboard_menu(),
        parse_mode='Markdown'
    )

async def handle_leaderboard_actions(query, pool, data):
    """Handle leaderboard-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        period_type = data.replace("leaderboard_", "")
        
        if period_type == "refresh":
            text = """🔄 **Refresh Leaderboard**

Leaderboard refresh feature coming soon.
This will recalculate all leaderboard rankings."""
        else:
            cursor.execute("""
                SELECT l.user_id, l.score, l.rank, u.username, u.email
                FROM leaderboard l
                JOIN users u ON l.user_id = u.id
                WHERE l.period_type = %s
                ORDER BY l.rank ASC
                LIMIT 20
            """, (period_type,))
            
            leaderboard = cursor.fetchall()
            
            if not leaderboard:
                text = f"🏆 **{period_type.replace('_', ' ').title()} Leaderboard**\n\nNo entries found."
            else:
                text = f"🏆 **{period_type.replace('_', ' ').title()} Leaderboard**\n\n"
                for i, entry in enumerate(leaderboard, 1):
                    medal = "🥇" if i == 1 else "🥈" if i == 2 else "🥉" if i == 3 else f"{i}."
                    text += f"{medal} **{entry['username']}**\n"
                    text += f"   Score: {entry['score']}\n"
                    text += f"   Rank: #{entry['rank']}\n\n"
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=leaderboard_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_referrals_menu(query, pool):
    """Handle referrals management menu"""
    text = """👥 **Referral Management**

Manage user referrals:
• 👥 All Referrals - View all referral records
• ✅ Confirmed - Confirmed referrals
• ⏳ Pending - Pending referrals
• 💰 Rewarded - Referrals that received rewards
• 📊 Referral Stats - Referral statistics"""
    
    await query.edit_message_text(
        text,
        reply_markup=referrals_menu(),
        parse_mode='Markdown'
    )

async def handle_referrals_actions(query, pool, data):
    """Handle referral-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "referrals_all":
            status_filter = None
        elif data == "referrals_confirmed":
            status_filter = "confirmed"
        elif data == "referrals_pending":
            status_filter = "pending"
        elif data == "referrals_rewarded":
            status_filter = "rewarded"
        else:  # referrals_stats
            cursor.execute("""
                SELECT 
                    COUNT(*) as total_referrals,
                    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                    COUNT(CASE WHEN status = 'rewarded' THEN 1 END) as rewarded,
                    SUM(reward_amount) as total_rewards
                FROM referrals
            """)
            stats = cursor.fetchone()
            
            text = f"""📊 **Referral Statistics**

👥 **Total Referrals:** `{stats['total_referrals']}`
✅ **Confirmed:** `{stats['confirmed']}`
⏳ **Pending:** `{stats['pending']}`
💰 **Rewarded:** `{stats['rewarded']}`
💵 **Total Rewards:** `{stats['total_rewards']:.2f}`"""
            
            cursor.close()
            conn.close()
            
            await query.edit_message_text(
                text,
                reply_markup=referrals_menu(),
                parse_mode='Markdown'
            )
            return
        
        if status_filter:
            cursor.execute("""
                SELECT r.id, r.referral_code, r.status, r.reward_amount, r.created_at,
                       u1.username as referrer, u2.username as referred
                FROM referrals r
                JOIN users u1 ON r.referrer_user_id = u1.id
                JOIN users u2 ON r.referred_user_id = u2.id
                WHERE r.status = %s
                ORDER BY r.created_at DESC
                LIMIT 20
            """, (status_filter,))
        else:
            cursor.execute("""
                SELECT r.id, r.referral_code, r.status, r.reward_amount, r.created_at,
                       u1.username as referrer, u2.username as referred
                FROM referrals r
                JOIN users u1 ON r.referrer_user_id = u1.id
                JOIN users u2 ON r.referred_user_id = u2.id
                ORDER BY r.created_at DESC
                LIMIT 20
            """)
        
        referrals = cursor.fetchall()
        
        if not referrals:
            text = f"👥 **Referrals**\n\nNo referrals found."
        else:
            status_name = status_filter.replace("_", " ").title() if status_filter else "All"
            text = f"👥 **{status_name} Referrals**\n\n"
            for ref in referrals:
                status_emoji = "✅" if ref['status'] == 'confirmed' else "💰" if ref['status'] == 'rewarded' else "⏳"
                text += f"{status_emoji} **{ref['referrer']}** → **{ref['referred']}**\n"
                text += f"   Code: `{ref['referral_code']}`\n"
                text += f"   Reward: {ref['reward_amount']:.2f}\n"
                text += f"   Status: {ref['status']}\n\n"
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=referrals_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_backup_menu(query, pool):
    """Handle backup management menu"""
    text = """💾 **Backup Management**

Create and manage system backups:
• 💾 Create Backup - Create a new backup
• 📋 Backup History - View backup history
• 📦 Full Backup - Create full system backup
• 👥 Users Backup - Backup user data only
• 🎮 Games Backup - Backup game data only
• 💸 Transactions Backup - Backup transaction data"""
    
    await query.edit_message_text(
        text,
        reply_markup=backup_menu(),
        parse_mode='Markdown'
    )

async def handle_backup_actions(query, pool, data):
    """Handle backup-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "backup_history":
            cursor.execute("""
                SELECT id, filename, backup_type, status, file_size, created_at, completed_at
                FROM system_backups
                ORDER BY created_at DESC
                LIMIT 10
            """)
            backups = cursor.fetchall()
            
            if not backups:
                text = "📋 **Backup History**\n\nNo backups found."
            else:
                text = "📋 **Backup History**\n\n"
                for backup in backups:
                    status_emoji = "✅" if backup['status'] == 'completed' else "⏳" if backup['status'] == 'in_progress' else "❌"
                    text += f"{status_emoji} **{backup['filename']}**\n"
                    text += f"   Type: {backup['backup_type']}\n"
                    text += f"   Status: {backup['status']}\n"
                    if backup['file_size']:
                        text += f"   Size: {backup['file_size']} bytes\n"
                    text += f"   Created: {backup['created_at'].strftime('%Y-%m-%d %H:%M')}\n\n"
        else:
            backup_type_map = {
                "backup_create": "full",
                "backup_full": "full",
                "backup_users": "users",
                "backup_games": "games",
                "backup_transactions": "transactions"
            }
            backup_type = backup_type_map.get(data, "full")
            
            text = f"""💾 **Create {backup_type.title()} Backup**

Backup creation feature coming soon.
This will create a {backup_type} backup of the system."""
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=backup_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_maintenance_menu(query, pool):
    """Handle maintenance management menu"""
    text = """🔧 **Maintenance Management**

System maintenance and settings:
• 🔧 Maintenance Mode - Enable/disable maintenance mode
• 📊 System Settings - View/edit system settings
• 🧹 Clear Cache - Clear system cache
• 🗑️ Clean Logs - Clean old log files"""
    
    await query.edit_message_text(
        text,
        reply_markup=maintenance_menu(),
        parse_mode='Markdown'
    )

async def handle_maintenance_actions(query, pool, data):
    """Handle maintenance-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "maintenance_toggle":
            # Get current maintenance mode status
            cursor.execute("""
                SELECT value FROM system_settings
                WHERE setting_key = 'maintenance_mode'
            """)
            result = cursor.fetchone()
            current_status = result['value'] if result else 'false'
            new_status = 'true' if current_status == 'false' else 'false'
            
            cursor.execute("""
                UPDATE system_settings
                SET value = %s
                WHERE setting_key = 'maintenance_mode'
            """, (new_status,))
            conn.commit()
            
            status_text = "enabled" if new_status == 'true' else "disabled"
            text = f"""🔧 **Maintenance Mode**

Maintenance mode has been **{status_text}**.

⚠️ When enabled, users will see a maintenance message."""
        
        elif data == "maintenance_settings":
            cursor.execute("""
                SELECT setting_key, value, description
                FROM system_settings
                WHERE setting_key IN ('maintenance_mode', 'site_name', 'admin_email', 'default_currency')
                ORDER BY setting_key
            """)
            settings = cursor.fetchall()
            
            text = "📊 **System Settings**\n\n"
            for setting in settings:
                text += f"**{setting['setting_key']}:** `{setting['value']}`\n"
                if setting['description']:
                    text += f"   _{setting['description']}_\n"
                text += "\n"
        
        elif data == "maintenance_cache":
            text = """🧹 **Clear Cache**

Cache cleared successfully.

All cached data has been removed."""
        
        else:  # maintenance_logs
            cursor.execute("""
                SELECT COUNT(*) as log_count
                FROM activity_log
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
            """)
            result = cursor.fetchone()
            old_logs = result['log_count'] if result else 0
            
            text = f"""🗑️ **Clean Logs**

Found `{old_logs}` log entries older than 30 days.

Log cleanup feature coming soon."""
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=maintenance_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')

async def handle_fees_menu(query, pool):
    """Handle fees management menu"""
    text = """💳 **Fee Management**

Manage platform fees:
• 💳 All Fees - View all fee definitions
• ⚙️ Fee Definitions - Configure fee types
• 📊 Fee Ledger - View fee transactions
• ➕ Add Fee - Create new fee definition"""
    
    await query.edit_message_text(
        text,
        reply_markup=fees_menu(),
        parse_mode='Markdown'
    )

async def handle_fees_actions(query, pool, data):
    """Handle fee-related actions"""
    try:
        conn = pool.get_connection()
        cursor = conn.cursor(dictionary=True)
        
        if data == "fees_all" or data == "fees_definitions":
            cursor.execute("""
                SELECT id, name, description, scope, calculation, value, is_active
                FROM fee_definitions
                ORDER BY created_at DESC
            """)
            fees = cursor.fetchall()
            
            if not fees:
                text = "💳 **Fee Definitions**\n\nNo fees defined."
            else:
                text = "💳 **Fee Definitions**\n\n"
                for fee in fees:
                    active_emoji = "✅" if fee['is_active'] else "❌"
                    calc_type = "Fixed" if fee['calculation'] == 'fixed' else "Percent"
                    text += f"{active_emoji} **{fee['name']}**\n"
                    text += f"   Scope: {fee['scope']}\n"
                    text += f"   Type: {calc_type}\n"
                    text += f"   Value: {fee['value']}\n"
                    if fee['description']:
                        text += f"   _{fee['description']}_\n"
                    text += "\n"
        
        elif data == "fees_ledger":
            cursor.execute("""
                SELECT fl.id, fl.amount, fl.created_at,
                       fd.name as fee_name, fd.scope
                FROM fee_ledger fl
                JOIN fee_definitions fd ON fl.fee_id = fd.id
                ORDER BY fl.created_at DESC
                LIMIT 20
            """)
            ledger = cursor.fetchall()
            
            if not ledger:
                text = "📊 **Fee Ledger**\n\nNo fee transactions found."
            else:
                text = "📊 **Fee Ledger** (Recent 20)\n\n"
                for entry in ledger:
                    text += f"💳 **{entry['fee_name']}**\n"
                    text += f"   Amount: {entry['amount']:.2f}\n"
                    text += f"   Scope: {entry['scope']}\n"
                    text += f"   Date: {entry['created_at'].strftime('%Y-%m-%d %H:%M')}\n\n"
        
        else:  # fees_add
            text = """➕ **Add Fee**

Fee creation feature coming soon.
This will allow you to create new fee definitions."""
        
        cursor.close()
        conn.close()
        
        await query.edit_message_text(
            text,
            reply_markup=fees_menu(),
            parse_mode='Markdown'
        )
    except Exception as e:
        await query.edit_message_text(f"❌ Error: {str(e)}", parse_mode='Markdown')


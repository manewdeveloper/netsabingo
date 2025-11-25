# NetSa Bingo Admin Bot

A comprehensive admin management bot for NetSa Bingo Telegram Bot.

## Features

### 👥 User Management
- View all registered users with pagination
- Search users by ID or name
- View detailed user information
- Ban/unban users with confirmation
- Monitor user activity and statistics

### 📊 System Statistics
- Total users, new registrations
- Financial statistics (balances, transactions)
- Support ticket overview
- Real-time system metrics

### 🎫 Support Ticket Management
- View open, closed, and pending tickets
- Respond to user support requests
- Update ticket status
- Track ticket resolution

### 💸 Transaction Monitoring
- View recent transactions
- Monitor financial activity
- Track deposits and withdrawals
- Referral bonus tracking

### 📢 Broadcasting
- Send messages to all users
- Target specific user groups
- Send system notifications
- Custom messaging campaigns

### 🔄 System Management
- Monitor bot health
- Database status checks
- Cache management
- Performance metrics

## Setup

1. **Install Dependencies:**
   ```bash
   pip install -r requirements.txt
   ```

2. **Configure Settings:**
   Edit `config/settings.py`:
   - Set your admin Telegram ID in `ADMIN_TELEGRAM_IDS`
   - Verify database connection settings

3. **Database Setup:**
   Ensure the MySQL database is properly configured with all required tables.

4. **Start the Admin Bot:**
   ```bash
   python admin_main.py
   ```

## Usage

1. **Start the bot** with `/start` command
2. **Access admin panel** with full management features
3. **Receive notifications** when users join the main bot
4. **Manage users, tickets, and system** through intuitive menus

## Security

- **Admin-only access** - Only authorized Telegram IDs can use the bot
- **Confirmation dialogs** for destructive actions
- **Audit logging** for all admin actions
- **Secure database connections** with connection pooling

## Notifications

The admin bot automatically receives notifications when:
- New users register on the main bot
- Support tickets are created
- Significant system events occur

## Database Tables Required

- `users` - User information and balances
- `transactions` - Financial transaction history
- `support_tickets` - User support requests

## API Integration

- **Main Bot Token:** Used for sending notifications
- **Admin Bot Token:** `8454230826:AAEtSAB4YhgeS6XAlWzW-ATiwvOCnTKzbwM`
- **Database:** Shared MySQL database with main bot

## Commands

- `/start` - Initialize admin panel
- Inline keyboard navigation for all features

## Monitoring

- Real-time user registration notifications
- System health monitoring
- Transaction activity tracking
- Support ticket management workflow
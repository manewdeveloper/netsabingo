# NetSa Bingo Database Schema Documentation

## Overview
This document describes the complete database schema for the NetSa Bingo platform, including all tables, their purposes, relationships, and key constraints.

## Database Configuration
- **Database Name**: `bingowebsite`
- **Charset**: `utf8mb4`
- **Collation**: `utf8mb4_unicode_ci`
- **Engine**: InnoDB (for all tables)

## Core Tables

### 1. users
**Purpose**: User account information and authentication data.
**Key Fields**: id, uuid, username, email, password_hash, role, status, referral_code, referred_by_user_id

### 2. wallets
**Purpose**: User financial balances and transactions.
**Key Fields**: id, user_id, currency, balance, is_locked

### 3. games
**Purpose**: Bingo game configurations and metadata.
**Key Fields**: id, name, game_type, status, ticket_price, jackpot_amount, timer_seconds, max_players, winner_id

### 4. game_rounds
**Purpose**: Individual rounds within games.
**Key Fields**: id, game_id, round_number, called_number, column_letter, status, winning_pattern

### 5. game_players
**Purpose**: Links users to game rounds.
**Key Fields**: id, round_id, user_id, joined_at

### 6. cards
**Purpose**: Bingo card data and metadata.
**Key Fields**: id, game_id, round_id, user_id, serial, selected_number, card_hash, grid_json, is_winner

### 7. confirmed_cards
**Purpose**: Confirmed bingo cards with pricing.
**Key Fields**: id, game_id, user_id, selected_number, card_data, card_price, possible_win, status

### 8. select_cards
**Purpose**: User's card selection process.
**Key Fields**: id, game_id, user_id, selected_number, is_confirmed, status

### 9. transactions
**Purpose**: All financial transactions.
**Key Fields**: id, user_id, wallet_id, type, status, amount, currency, reference_code

## Game History and Statistics Tables

### 10. game_history
**Purpose**: Detailed completed game history.
**Key Fields**: id, game_id, user_id, stake_amount, prize_amount, bingo_achieved, winning_pattern

### 11. card_history
**Purpose**: Card selection and confirmation history.
**Key Fields**: id, game_id, user_id, card_number, status, selection_time

### 12. game_states
**Purpose**: Current game state for active games.
**Key Fields**: id, game_id, user_id, card_data, called_numbers, marked_numbers, status

### 13. game_performance
**Purpose**: User performance tracking.
**Key Fields**: id, user_id, game_id, score, position, prize_won

## Administrative and System Tables

### 14. sessions
**Purpose**: User authentication sessions.
**Key Fields**: id, user_id, session_token, ip_address, user_agent, expires_at

### 15. user_sessions
**Purpose**: Extended session tracking.
**Key Fields**: id, user_id, session_id, login_time, last_activity, duration_seconds

### 16. user_activities
**Purpose**: Comprehensive user activity logging.
**Key Fields**: id, user_id, activity_type, scope, ip_address, risk_score

## Financial and Fee Management

### 17. fee_definitions
**Purpose**: Fee structure definitions.
**Key Fields**: id, name, scope, calculation, value, is_active

### 18. fee_ledger
**Purpose**: Fee collection records.
**Key Fields**: id, fee_id, round_id, amount

## Referral System Tables

### 19. referrals
**Purpose**: User referral relationships.
**Key Fields**: id, referrer_user_id, referred_user_id, referral_code, status, reward_amount

### 20. referral_bonus_transactions
**Purpose**: Referral bonus payments.
**Key Fields**: id, referral_id, user_id, transaction_type, amount, status

### 21. referral_statistics
**Purpose**: Aggregated referral statistics.
**Key Fields**: id, user_id, total_referrals, successful_referrals, total_bonus_earned

### 22. role_upgrade_history
**Purpose**: User role upgrade tracking.
**Key Fields**: id, user_id, previous_role, new_role, upgrade_reason

## Leaderboard and Achievement System

### 23. leaderboard
**Purpose**: Leaderboard rankings.
**Key Fields**: id, period_type, user_id, score, rank, games_won, total_winnings

### 24. leaderboard_snapshots
**Purpose**: Historical leaderboard snapshots.
**Key Fields**: id, period_type, snapshot_data, total_players

### 25. achievements
**Purpose**: Achievement definitions.
**Key Fields**: id, title, achievement_type, target_value, reward_type, reward_value

### 26. user_achievements
**Purpose**: User achievement progress.
**Key Fields**: id, user_id, achievement_id, progress, is_completed, reward_claimed

## Content Management Tables

### 27. faqs
**Purpose**: Frequently Asked Questions.
**Key Fields**: id, question, answer, category, is_featured

### 28. admin_documents
**Purpose**: Administrative documentation.
**Key Fields**: id, title, content, category, tags

### 29. home_page
**Purpose**: Homepage configuration.
**Key Fields**: id, title, featured_game_id, show_leaderboard, is_active

## System Configuration and Logging

### 30. system_settings
**Purpose**: Global system settings.
**Key Fields**: id, setting_key, value, description

### 31. website_settings
**Purpose**: Website-specific settings.
**Key Fields**: id, setting_key, setting_value, setting_type, setting_category

### 32. game_settings
**Purpose**: Game-specific settings.
**Key Fields**: id, setting_key, setting_value, game_type, is_active

### 33. leaderboard_settings
**Purpose**: Leaderboard configuration.
**Key Fields**: id, setting_key, setting_value, is_active

### 34. referral_settings
**Purpose**: Referral system settings.
**Key Fields**: id, setting_key, setting_value, setting_type, category

## Security and Monitoring Tables

### 35. activity_log
**Purpose**: General system activity logging.
**Key Fields**: id, actor_user_id, scope, level, message, meta_json

### 36. admin_activity_log
**Purpose**: Administrative action logging.
**Key Fields**: id, admin_id, action, description, ip_address, created_at

### 37. security_logs
**Purpose**: Security event logging.
**Key Fields**: id, user_id, event_type, severity, ip_address, is_resolved

### 38. activity_alerts
**Purpose**: Automated activity alerts.
**Key Fields**: id, activity_id, user_id, alert_type, severity, title, message

### 39. activity_patterns
**Purpose**: Detected activity patterns.
**Key Fields**: id, user_id, pattern_type, risk_level, occurrence_count

## Communication and Notifications

### 40. notifications
**Purpose**: User notification system.
**Key Fields**: id, user_id, channel, subject, body, status, sent_at

### 41. notification_templates
**Purpose**: Notification templates.
**Key Fields**: id, template_key, channel, subject, body, is_active

## Support System Tables

### 42. support_tickets
**Purpose**: Customer support tickets.
**Key Fields**: id, subject, priority, category, status, created_by, assigned_to

### 43. support_ticket_replies
**Purpose**: Support ticket replies.
**Key Fields**: id, ticket_id, message, is_internal, created_by

## Game Statistics and Analytics

### 44. game_statistics
**Purpose**: Game statistics.
**Key Fields**: id, game_id, total_cards_sold, total_players, total_winners, total_prize_amount

### 45. top_players
**Purpose**: Top player statistics.
**Key Fields**: id, user_id, metric, value, calculated_at

### 46. winner_announcements
**Purpose**: Winner announcements.
**Key Fields**: id, game_id, user_id, prize_amount, winning_pattern, is_displayed

## Pre-generated Content Tables

### 47. pregenerated_cards
**Purpose**: Pre-generated bingo cards.
**Key Fields**: id, card_number, card_data

## Payment Processing Tables

### 48. pending_deposits
**Purpose**: Pending deposit transactions.
**Key Fields**: id, transaction_id, amount, sender_phone, status, user_id

### 49. otp_codes
**Purpose**: OTP verification codes.
**Key Fields**: id, phone_number, otp_code, user_id, expires_at, used

## Game Timer and State Management

### 50. game_timers
**Purpose**: Game timer management.
**Key Fields**: id, game_id, initial_time, time_remaining, status

### 51. user_timer_sessions
**Purpose**: User timer sessions.
**Key Fields**: id, game_id, user_id, time_remaining, status

## System Backup and Maintenance

### 52. system_backups
**Purpose**: System backup tracking.
**Key Fields**: id, filename, filepath, backup_type, status, created_by

## Database Views

### 53. v_active_rounds
**Purpose**: Active game rounds with statistics.

### 54. v_game_stats
**Purpose**: Aggregated game statistics.

### 55. v_player_performance
**Purpose**: Player performance metrics.

### 56. v_user_transactions
**Purpose**: User transaction summaries.

### 57. v_user_wallets
**Purpose**: User wallet summaries.

## Key Relationships Summary

### Core Relationships:
- **Users** → **Wallets** (1:1)
- **Users** → **Games** (creator relationship)
- **Games** → **Game Rounds** (1:many)
- **Game Rounds** → **Game Players** (1:many)
- **Game Rounds** → **Cards** (1:many)
- **Users** → **Cards** (1:many)
- **Cards** → **Confirmed Cards** (many:1)
- **Users** → **Transactions** (1:many)

### Financial Flow:
- **Wallets** ↔ **Transactions** ↔ **Games**
- **Fee Definitions** → **Fee Ledger** → **Transactions**

### Security & Monitoring:
- **Users** → **Activity Log** → **Activity Alerts**
- **Users** → **Security Logs**
- **Users** → **Sessions** → **User Sessions**

## Indexes and Performance Considerations

### Primary Keys:
All tables have appropriate primary keys.

### Foreign Key Indexes:
Most foreign key relationships have corresponding indexes.

### Unique Constraints:
- `users.uuid`, `users.username`, `users.email`, `users.referral_code`
- `wallets.user_id + currency`
- `games.game_id + round_number`
- `confirmed_cards.game_id + user_id`
- `transactions.reference_code`

### Composite Indexes:
- `leaderboard.period_type + period_start + rank`
- `activity_log.scope + level + created_at`
- `transactions.user_id + created_at`

## Security Considerations

### Data Protection:
- Passwords hashed with Argon2ID
- IP addresses stored as VARBINARY(16)
- Sensitive data encrypted where necessary

### Access Control:
- Role-based permissions (player, moderator, admin, superadmin)
- Session management with secure tokens
- Activity logging for audit trails

### Financial Security:
- Transaction reference codes for tracking
- Wallet balance validation
- Fee calculation verification

This schema supports a comprehensive bingo gaming platform with user management, financial transactions, game mechanics, security monitoring, and administrative features.
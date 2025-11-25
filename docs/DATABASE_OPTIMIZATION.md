# Database Optimization Opportunities

## Overview
This document identifies opportunities to optimize the NetSa Bingo database for better performance, scalability, and maintainability.

## 1. Index Optimization

### Missing Indexes
Based on query patterns in `database.php`, the following indexes should be added:

#### User Table Indexes
```sql
-- For user authentication and lookups
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_referred_by ON users(referred_by_user_id);

-- Composite indexes for complex queries
CREATE INDEX idx_users_status_role ON users(status, role);
CREATE INDEX idx_users_created_at ON users(created_at);
```

#### Wallet Table Indexes
```sql
-- For wallet balance queries
CREATE INDEX idx_wallets_user_id ON wallets(user_id);
CREATE INDEX idx_wallets_balance ON wallets(balance);
CREATE INDEX idx_wallets_updated_at ON wallets(updated_at);
```

#### Game Tables Indexes
```sql
-- Games table
CREATE INDEX idx_games_status ON games(status);
CREATE INDEX idx_games_created_by ON games(created_by_user_id);
CREATE INDEX idx_games_created_at ON games(created_at);

-- Game rounds table
CREATE INDEX idx_game_rounds_game_id ON game_rounds(game_id);
CREATE INDEX idx_game_rounds_status ON game_rounds(status);
CREATE INDEX idx_game_rounds_started_at ON game_rounds(started_at);

-- Game players table
CREATE INDEX idx_game_players_round_id ON game_players(round_id);
CREATE INDEX idx_game_players_user_id ON game_players(user_id);
CREATE INDEX idx_game_players_joined_at ON game_players(joined_at);
```

#### Card Tables Indexes
```sql
-- Cards table
CREATE INDEX idx_cards_game_id ON cards(game_id);
CREATE INDEX idx_cards_user_id ON cards(user_id);
CREATE INDEX idx_cards_round_id ON cards(round_id);
CREATE INDEX idx_cards_is_winner ON cards(is_winner);
CREATE INDEX idx_cards_created_at ON cards(created_at);

-- Confirmed cards table
CREATE INDEX idx_confirmed_cards_game_id ON confirmed_cards(game_id);
CREATE INDEX idx_confirmed_cards_user_id ON confirmed_cards(user_id);
CREATE INDEX idx_confirmed_cards_status ON confirmed_cards(status);
CREATE INDEX idx_confirmed_cards_selected_number ON confirmed_cards(selected_number);
CREATE INDEX idx_confirmed_cards_created_at ON confirmed_cards(created_at);

-- Select cards table
CREATE INDEX idx_select_cards_game_id ON select_cards(game_id);
CREATE INDEX idx_select_cards_user_id ON select_cards(user_id);
CREATE INDEX idx_select_cards_status ON select_cards(status);
```

#### Transaction Table Indexes
```sql
-- Transactions table (critical for performance)
CREATE INDEX idx_transactions_user_id ON transactions(user_id);
CREATE INDEX idx_transactions_wallet_id ON transactions(wallet_id);
CREATE INDEX idx_transactions_type ON transactions(type);
CREATE INDEX idx_transactions_status ON transactions(status);
CREATE INDEX idx_transactions_created_at ON transactions(created_at);
CREATE INDEX idx_transactions_round_id ON transactions(round_id);
CREATE INDEX idx_transactions_card_id ON transactions(card_id);

-- Composite indexes for complex queries
CREATE INDEX idx_transactions_user_type_status ON transactions(user_id, type, status);
CREATE INDEX idx_transactions_user_created ON transactions(user_id, created_at);
```

#### Activity and Logging Tables
```sql
-- Activity log table
CREATE INDEX idx_activity_log_actor_user_id ON activity_log(actor_user_id);
CREATE INDEX idx_activity_log_scope ON activity_log(scope);
CREATE INDEX idx_activity_log_level ON activity_log(level);
CREATE INDEX idx_activity_log_created_at ON activity_log(created_at);

-- User activities table
CREATE INDEX idx_user_activities_user_id ON user_activities(user_id);
CREATE INDEX idx_user_activities_activity_type ON user_activities(activity_type);
CREATE INDEX idx_user_activities_created_at ON user_activities(created_at);

-- Sessions table
CREATE INDEX idx_sessions_user_id ON sessions(user_id);
CREATE INDEX idx_sessions_session_token ON sessions(session_token);
CREATE INDEX idx_sessions_expires_at ON sessions(expires_at);
```

#### Referral System Indexes
```sql
-- Referrals table
CREATE INDEX idx_referrals_referrer_user_id ON referrals(referrer_user_id);
CREATE INDEX idx_referrals_referred_user_id ON referrals(referred_user_id);
CREATE INDEX idx_referrals_referral_code ON referrals(referral_code);
CREATE INDEX idx_referrals_status ON referrals(status);

-- Referral bonus transactions
CREATE INDEX idx_referral_bonus_transactions_referral_id ON referral_bonus_transactions(referral_id);
CREATE INDEX idx_referral_bonus_transactions_user_id ON referral_bonus_transactions(user_id);
CREATE INDEX idx_referral_bonus_transactions_status ON referral_bonus_transactions(status);
```

#### Leaderboard and Achievement Indexes
```sql
-- Leaderboard table
CREATE INDEX idx_leaderboard_period_type ON leaderboard(period_type);
CREATE INDEX idx_leaderboard_period_start ON leaderboard(period_start);
CREATE INDEX idx_leaderboard_user_id ON leaderboard(user_id);
CREATE INDEX idx_leaderboard_score ON leaderboard(score);
CREATE INDEX idx_leaderboard_rank ON leaderboard(rank);

-- Composite for leaderboard queries
CREATE INDEX idx_leaderboard_period_user ON leaderboard(period_type, period_start, user_id);

-- User achievements
CREATE INDEX idx_user_achievements_user_id ON user_achievements(user_id);
CREATE INDEX idx_user_achievements_achievement_id ON user_achievements(achievement_id);
CREATE INDEX idx_user_achievements_is_completed ON user_achievements(is_completed);
```

## 2. Query Optimization

### Problematic Queries in Current Code

#### getAllUsersAdvanced Function
**Current Issue:** Complex query with multiple conditions
**Optimization:**
```php
// Add EXPLAIN analysis and consider query restructuring
// Current query has potential for optimization with proper indexing
```

#### getAllGames Function
**Current Issue:** Simple query but called frequently
**Optimization:**
```php
// Consider adding result caching for frequently accessed data
// Add database-level pagination if not already present
```

#### Complex JOIN Queries
**Issue:** Some queries join multiple tables without proper optimization
**Solution:** Ensure all JOIN conditions use indexed columns

### Prepared Statement Reuse
**Opportunity:** Many functions create new prepared statements repeatedly
**Solution:** Implement prepared statement caching or use stored procedures for complex operations

## 3. Connection Optimization

### Connection Pooling
**Current Issue:** Each request creates new database connections
**Solution:** Implement connection pooling or persistent connections

### Connection Configuration
**Current Settings:**
```php
// Current timeout settings may be too low for high-traffic scenarios
MYSQLI_OPT_CONNECT_TIMEOUT = 10
```

**Optimization:**
```php
// Increase timeouts and add retry logic
// Implement connection health checks
```

## 4. Caching Strategies

### Query Result Caching
**Opportunities:**
- User wallet balances (cache for short periods)
- Game statistics (cache for 5-10 minutes)
- Leaderboard data (cache for 1 hour)
- System settings (cache until changed)

### Implementation Options:
- Redis for distributed caching
- APCu for opcode caching
- Database query result caching
- Application-level caching in PHP

### Cache Invalidation Strategy:
- Time-based expiration
- Event-based invalidation (when data changes)
- Manual cache clearing for critical updates

## 5. Database Design Improvements

### Table Partitioning
**Candidates for Partitioning:**
- `transactions` table (partition by month/year)
- `activity_log` table (partition by date)
- `game_history` table (partition by game_id or date)

### Archival Strategy
**Tables needing archival:**
- Old game data (move to archive tables after 1 year)
- Old transaction data (regulatory requirements)
- Old activity logs (after 6 months)

### Data Type Optimization
**Potential Improvements:**
- Use `TINYINT` instead of `INT` for boolean flags
- Use `VARCHAR` with appropriate lengths instead of `TEXT` where possible
- Consider `ENUM` types for status fields (already implemented well)
- Use appropriate numeric types (`DECIMAL` vs `FLOAT`)

## 6. Performance Monitoring

### Query Performance Monitoring
**Implementation:**
```sql
-- Enable slow query log
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 1; -- Log queries taking > 1 second

-- Enable performance schema
UPDATE performance_schema.setup_instruments
SET ENABLED = 'YES', TIMED = 'YES'
WHERE NAME LIKE 'statement/%';
```

### Key Metrics to Monitor:
- Query execution time
- Connection pool utilization
- Index usage statistics
- Table lock contention
- Memory usage

## 7. Database Maintenance

### Regular Maintenance Tasks:
```sql
-- Analyze table statistics
ANALYZE TABLE users, games, transactions, confirmed_cards;

-- Optimize tables
OPTIMIZE TABLE activity_log, game_history, transactions;

-- Check for orphaned records
-- Implement cleanup scripts for old data
```

### Automated Cleanup:
- Remove expired sessions
- Archive old logs
- Clean up temporary data
- Remove unused indexes

## 8. Backup and Recovery Optimization

### Backup Strategy:
- Incremental backups for large tables
- Point-in-time recovery capability
- Compressed backups
- Off-site backup storage

### Recovery Time Optimization:
- Test recovery procedures regularly
- Implement backup validation
- Document recovery processes

## 9. Security Optimizations

### Query Security:
- Implement query rate limiting
- Add database-level constraints
- Use read-only replicas for reporting queries

### Data Protection:
- Encrypt sensitive data at rest
- Implement proper access controls
- Regular security audits

## 10. Scalability Considerations

### Read/Write Splitting:
- Use read replicas for SELECT queries
- Direct writes to master database
- Implement connection routing logic

### Sharding Strategy:
- Consider sharding by game_id for large installations
- User-based sharding for multi-tenant setups
- Geographic sharding for global deployments

### Database Migration Strategy:
- Implement zero-downtime migrations
- Use migration tools (Phinx, Doctrine Migrations)
- Test migrations thoroughly before production

## Implementation Priority

### High Priority (Immediate Impact):
1. Add missing indexes (especially on transactions, users, games)

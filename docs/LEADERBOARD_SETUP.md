# NetSA Bingo - Comprehensive Leaderboard System

This document provides complete setup instructions for the enhanced leaderboard system with achievements, real-time scoring, and admin management features.

## 📋 Overview

The leaderboard system includes:
- **Real-time scoring** based on game performance, wins, and earnings
- **Multiple time periods**: Daily, Weekly, Monthly, and All-Time rankings
- **Achievement system** with customizable rewards
- **Admin management interface** for settings and achievements
- **Public leaderboard display** for players
- **Automated calculations** via cron jobs
- **Performance tracking** and statistics

## 🗄️ Database Setup

### 1. Run the SQL Setup Script

Execute the SQL commands in `config/leaderboard_tables.sql` to add the necessary tables:

```bash
# Using MySQL command line
mysql -u username -p database_name < config/leaderboard_tables.sql

# Or import via phpMyAdmin
# 1. Open phpMyAdmin
# 2. Select your database
# 3. Click "Import"
# 4. Choose config/leaderboard_tables.sql
# 5. Click "Go"
```

### 2. New Tables Created

The script will create/modify these tables:

- **`leaderboard`** (enhanced) - Main rankings data
- **`achievements`** - Achievement definitions
- **`user_achievements`** - User achievement progress
- **`leaderboard_settings`** - System configuration
- **`leaderboard_snapshots`** - Historical data
- **`game_performance`** - Detailed performance tracking

## 📁 File Structure

```
netsabingo/
├── admin/
│   └── leaderboard.php              # Admin management interface
├── api/
│   └── leaderboard_data.php         # AJAX data endpoint
├── includes/
│   └── leaderboard_functions.php    # Core functionality
├── cron/
│   └── leaderboard_cron.php         # Automated calculations
├── config/
│   └── leaderboard_tables.sql       # Database setup
├── docs/
│   └── LEADERBOARD_SETUP.md         # This documentation
└── leaderboard_new.php              # Public leaderboard page
```

## ⚙️ Configuration

### 1. Basic Settings

Access the admin leaderboard at: `http://localhost/website/netsabingo/admin/leaderboard.php`

Default settings include:
- Auto-refresh interval: 60 seconds
- Max display players: 100
- Points per win: 100
- Points per game: 10
- Streak multiplier: 1.5x

### 2. Customize Points System

In the admin panel under "Settings", you can adjust:
- Points awarded for wins
- Points for playing games
- Bonus points for top 10 positions
- Streak multipliers for consecutive wins
- Reset schedules for different periods

## 🏆 Achievement System

### 1. Default Achievements

The system includes these pre-configured achievements:
- **First Victory** - Win your first game
- **Rising Star** - Win 10 games
- **Bingo Champion** - Win 50 games
- **Speed Demon** - Win in under 30 seconds
- **Dedicated Player** - Play 100 games
- **High Roller** - Earn 10,000 ETB
- **Week Warrior** - Most wins in a week
- **Consistency King** - 7-day playing streak

### 2. Create Custom Achievements

In the admin panel:
1. Go to "Achievements" tab
2. Click "Add New Achievement"
3. Configure:
   - Title and description
   - Achievement type (Score, Wins, Games, Streak, Special)
   - Target value
   - Time limit (optional)
   - Reward type and value
   - Badge color and icon

### 3. Achievement Types

- **Score** - Based on total earnings/score
- **Wins** - Number of games won
- **Games Played** - Total games participated
- **Streak** - Consecutive wins/days
- **Special** - Custom conditions

## 🔄 Automated Updates

### 1. Cron Job Setup

Set up automated leaderboard updates using cron:

```bash
# Edit crontab
crontab -e

# Add one of these lines based on your needs:

# Update every minute (real-time)
* * * * * /usr/bin/php /path/to/netsabingo/cron/leaderboard_cron.php

# Update every 5 minutes (recommended)
*/5 * * * * /usr/bin/php /path/to/netsabingo/cron/leaderboard_cron.php

# Update every hour
0 * * * * /usr/bin/php /path/to/netsabingo/cron/leaderboard_cron.php

# Daily at midnight
0 0 * * * /usr/bin/php /path/to/netsabingo/cron/leaderboard_cron.php
```

### 2. Manual Updates

You can also trigger updates manually:
- **Admin Panel**: Click "Recalculate Leaderboard"
- **Direct URL**: `GET /cron/leaderboard_cron.php`
- **Command Line**: `php cron/leaderboard_cron.php`

## 🎮 Integration with Game System

### 1. Update Player Scores

When a game completes, call the score update function:

```php
// Include the leaderboard functions
require_once 'includes/leaderboard_functions.php';

// Update player score after game completion
$result = updatePlayerScore(
    $userId,           // User ID
    $gameId,           // Game ID
    $score,            // Score earned
    $gameStatus,       // 'won', 'lost', 'completed'
    $prizeAmount,      // Prize won (ETB)
    $stakeAmount       // Amount staked (ETB)
);

if ($result['success']) {
    echo "Points earned: " . $result['points_earned'];
    echo "New rank: #" . $result['new_rank'];
    
    // Check for new achievements
    foreach ($result['achievements_unlocked'] as $achievement) {
        echo "Achievement unlocked: " . $achievement['title'];
    }
}
```

### 2. Real-time Updates

For real-time leaderboard updates:
1. Call `updatePlayerScore()` immediately after game completion
2. Use AJAX to refresh the leaderboard display
3. Show achievement notifications to players

### 3. Score Calculation Formula

The system calculates scores using:
```
Base Score = (Points per Game) + (Points per Win if won) + (Prize Amount × 0.1)
Final Score = Base Score × Streak Multiplier
```

## 📊 Public Leaderboard

### 1. Access the Public Leaderboard

URL: `http://localhost/website/netsabingo/leaderboard_new.php`

Features:
- View rankings by period (Daily, Weekly, Monthly, All-Time)
- See position around current user (when logged in)
- Display earned achievements
- Real-time statistics
- Responsive design for mobile

### 2. Embed in Other Pages

You can embed leaderboard sections in other pages:

```php
// Get top 10 players
$leaderboardManager = new LeaderboardManager();
$topPlayers = $leaderboardManager->getTopPlayers('all_time', 10);

// Display in your template
foreach ($topPlayers as $player) {
    echo "<div class='player-row'>";
    echo "<span class='rank'>#{$player['rank']}</span>";
    echo "<span class='name'>{$player['username']}</span>";
    echo "<span class='score'>" . number_format($player['score']) . "</span>";
    echo "</div>";
}
```

## 🛠️ Admin Features

### 1. Leaderboard Management

Access: `/admin/leaderboard.php`

**Overview Tab:**
- View top players and statistics
- Quick actions for recalculating rankings
- Period statistics (Daily, Weekly, Monthly)

**Leaderboard Tab:**
- Filter by time period
- View detailed player information
- Export data functionality
- Reset specific period leaderboards

**Achievements Tab:**
- Manage all achievements
- View completion statistics
- Add/edit/delete achievements
- Track reward distribution

**Settings Tab:**
- Configure points system
- Set reset schedules
- Enable/disable notifications
- Adjust display limits

### 2. User Management

- View individual player performance
- Track achievement progress
- Monitor ranking changes
- Export player data

## 🔧 API Endpoints

### 1. Get Leaderboard Data

```http
GET /api/leaderboard_data.php?period=all_time&limit=50
```

Parameters:
- `period`: daily, weekly, monthly, all_time
- `limit`: Number of players to return (max 100)
- `user_id`: Get specific user's data

Response:
```json
{
    "success": true,
    "data": [
        {
            "user_id": 123,
            "username": "player1",
            "score": 1500,
            "rank": 1,
            "games_played": 50,
            "games_won": 25,
            "win_percentage": 50.0,
            "total_winnings": "500.00"
        }
    ],
    "stats": {
        "total_players": 1000,
        "average_score": 750,
        "total_games": 10000
    }
}
```

### 2. Get User Position

```http
GET /api/leaderboard_data.php?user_id=123&period=weekly
```

## 📈 Performance Optimization

### 1. Database Indexes

The system uses these indexes for optimal performance:
- `leaderboard.user_id` + `period_type`
- `user_achievements.user_id` + `achievement_id`
- `game_performance.user_id` + `created_at`
- `game_history.user_id` + `created_at`

### 2. Caching

- Top players cached in `top_players` table
- Leaderboard snapshots for historical data
- Settings cached in memory

### 3. Recommendations

- Run cron jobs every 5 minutes for balance
- Use Redis for real-time updates (if available)
- Monitor database performance with large user bases
- Archive old data regularly

## 🔍 Monitoring and Logs

### 1. Log Files

- `/logs/leaderboard_cron.log` - Cron job execution logs
- `/logs/last_reset_*.txt` - Reset time tracking

### 2. Monitoring Metrics

Track these metrics:
- Cron job execution success rate
- Database query performance
- Leaderboard update frequency
- Achievement completion rates

## 🚨 Troubleshooting

### 1. Common Issues

**Leaderboard not updating:**
- Check cron job configuration
- Verify database permissions
- Review error logs

**Missing achievements:**
- Ensure achievement table is populated
- Check user achievement progress
- Verify time limits are correct

**Performance issues:**
- Add database indexes
- Optimize cron job frequency
- Consider caching solutions

### 2. Debug Mode

Enable debug logging by adding to `leaderboard_cron.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📝 Customization

### 1. Custom Score Formulas

Modify the `calculatePoints()` method in `includes/leaderboard_functions.php`:
```php
private function calculatePoints($score, $gameStatus, $prizeAmount) {
    // Your custom calculation logic
    $points = $score * 2; // Double score weight
    if ($gameStatus === 'won') {
        $points += 200; // Custom win bonus
    }
    return $points;
}
```

### 2. Custom Achievement Logic

Add new achievement types in the `calculateAchievementProgress()` method:
```php
case 'custom_type':
    // Your custom logic
    return $customValue;
```

### 3. Theme Customization

Modify CSS variables in the public leaderboard:
```css
:root {
    --primary-color: #your-color;
    --secondary-color: #your-secondary;
    /* Add more custom colors */
}
```

## 🔄 Migration from Old System

### 1. Data Migration

If upgrading from an existing leaderboard:
1. Backup current data
2. Run the new SQL setup
3. Migrate existing scores
4. Update game completion code
5. Test thoroughly

### 2. Backward Compatibility

The system maintains backward compatibility with:
- Existing user data
- Game history records
- Current scoring systems

## 📞 Support

For technical support:
1. Check the error logs first
2. Review this documentation
3. Test with a small user group
4. Monitor system performance

---

## 🎯 Quick Start Checklist

- [ ] Run `config/leaderboard_tables.sql`
- [ ] Set up cron job for `cron/leaderboard_cron.php`
- [ ] Access admin panel at `/admin/leaderboard.php`
- [ ] Configure basic settings
- [ ] Test with sample game data
- [ ] Verify public leaderboard at `/leaderboard_new.php`
- [ ] Monitor first cron job execution
- [ ] Customize achievements as needed

Your enhanced leaderboard system is now ready! 🎉

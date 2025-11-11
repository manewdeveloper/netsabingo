# NetSa Bingo - Confirm Card System

## Overview
The confirm card system integrates with the existing bingo game to store and manage user card selections from the select-card page, making them available for the game.php bingo card sections.

## Database Tables Created

### 1. `confirmed_cards`
Main table for storing confirmed card data:
- `id` - Primary key
- `game_id` - Game reference
- `user_id` - User reference  
- `selected_number` - The number the user selected
- `card_data` - JSON representation of the bingo card
- `grid_json` - Grid data (duplicate for compatibility)
- `card_price` - Stake amount
- `possible_win` - Potential winning amount
- `status` - Card status (pending, confirmed, active, completed, cancelled)
- `confirmed_at` - Confirmation timestamp
- `created_at`, `updated_at` - Timestamps

### 2. `card_confirmations`
Tracking table for confirmation history:
- `id` - Primary key
- `confirmed_card_id` - Reference to confirmed card
- `game_id`, `user_id` - References
- `confirmation_type` - Type of confirmation (initial, update, cancellation)
- `old_status`, `new_status` - Status changes
- `card_data_before`, `card_data_after` - Data changes
- `ip_address`, `user_agent` - Request tracking
- `created_at` - Timestamp

## Integration Points

### Existing Tables Modified:
- `cards` - Added `confirmed_card_id` column
- `game_history` - Added `confirmed_card_id` column  
- `card_history` - Added `confirmed_card_id` column
- `select_cards` - Added `is_confirmed` and `confirmed_at` columns
- `cards` - Added `game_id` column

## PHP Functions

### Core Functions (in `confirm_card_functions.php`):

1. **`confirmUserCard()`** - Confirms a card for a user in a game
2. **`getConfirmedCard()`** - Retrieves confirmed card data
3. **`getConfirmedCardsForGame()`** - Gets all confirmed cards for a game
4. **`updateConfirmedCardStatus()`** - Updates card status
5. **`cancelConfirmedCard()`** - Cancels a confirmed card
6. **`getConfirmedCardStats()`** - Gets statistics for a game
7. **`hasUserConfirmedCard()`** - Checks if user has confirmed card
8. **`getUserConfirmedCardHistory()`** - Gets user's confirmation history

## Integration Flow

### 1. Select Card Page (`select-card.php`)
- User selects a number
- AJAX call to `confirm_selection` action
- System generates card data using `generateBingoCard()`
- Calls `confirmUserCard()` to store in database
- Returns success with redirect URL to game page
- JavaScript redirects to `game.php` with parameters

### 2. Game Page (`game.php`)
- Loads `confirm_card_functions.php`
- Calls `getConfirmedCard()` to get stored card data
- Uses confirmed card data instead of generating on-the-fly
- Displays the confirmed bingo card
- Integrates with existing game functionality

## Setup Instructions

### 1. Run Setup Script
```bash
php config/setup_confirm_card_simple.php
```

### 2. Test Integration
```bash
php config/test_integration.php
```

### 3. Test Functions
```bash
php config/test_confirm_card.php
```

## Usage Examples

### Confirming a Card:
```php
$result = confirmUserCard($gameId, $userId, $selectedNumber, $cardData, $cardPrice, $possibleWin);
if ($result['success']) {
    // Card confirmed, redirect to game
    $redirectUrl = "game.php?game=$gameId&stake=$cardPrice&possiblewin=$possibleWin&selected=$selectedNumber";
}
```

### Getting Confirmed Card:
```php
$confirmedCard = getConfirmedCard($gameId, $userId);
if ($confirmedCard) {
    $cardData = $confirmedCard['card_data'];
    $selectedNumber = $confirmedCard['selected_number'];
}
```

## Features

### ✅ Database Integration
- Full integration with existing tables
- Foreign key constraints for data integrity
- Indexes for performance optimization

### ✅ Card Management
- Store complete card data in JSON format
- Track confirmation history
- Support for card updates and cancellations
- Duplicate prevention

### ✅ User Experience
- Seamless integration with select-card page
- Automatic redirect to game page
- Preserves card data across page loads
- Error handling and validation

### ✅ Game Integration
- Game page uses confirmed card data
- Maintains existing game functionality
- Fallback to regular card generation
- Debug information included

## Testing

The system includes comprehensive test scripts:
- `setup_confirm_card_simple.php` - Database setup
- `test_confirm_card.php` - Function testing
- `test_integration.php` - End-to-end integration testing

## Security

- Input validation and sanitization
- SQL injection prevention with prepared statements
- User authentication checks
- Transaction rollback on errors

## Performance

- Optimized database queries with indexes
- Efficient JSON storage and retrieval
- Minimal database calls
- Caching of confirmed card data

## Future Enhancements

- Add real-time card status updates
- Implement card sharing features
- Add card analytics and reporting
- Support for multiple game types
- Card template system

## Support

For issues or questions:
1. Check the test scripts for debugging
2. Review database table structures
3. Verify function parameters and return values
4. Check error logs for detailed information

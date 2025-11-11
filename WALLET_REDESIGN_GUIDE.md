# Wallet.php Redesign Guide

## Overview
This guide shows how to redesign wallet.php to match the betamount.php design with responsive mobile and desktop views.

## Key Design Elements from betamount.php

### 1. **CSS Variables** (Lines 126-145)
```css
:root {
    --bg-primary: #0a192f;
    --bg-secondary: #172a45;
    --bg-tertiary: #1e3a5f;
    --text-primary: #ffffff;
    --text-secondary: #8892b0;
    --accent-green: #22c55e;
    --accent-gold: #fbbf24;
    --border-color: rgba(255, 255, 255, 0.1);
}
```

### 2. **Desktop Header** (Lines 164-361)
- Fixed position header with gradient background
- Logo with green circle
- Navigation links with hover effects
- Language selector button
- Profile dropdown with avatar
- Balance button with gold gradient

### 3. **Mobile Header** (Lines 635-716)
- Fixed position at top
- Hamburger menu button
- Balance display in header
- Language and profile buttons
- Compact design for mobile

### 4. **Side Drawer Menu** (Lines 722-808)
- Slides in from left
- Menu items with icons
- Active state indicator (blue bar on left)
- Overlay backdrop

### 5. **Mobile Bottom Navigation** (Lines 811-860)
- Fixed at bottom with rounded corners
- 5 icon buttons (Home, Trophy, Chart, Gift, Phone)
- Active state with green color
- Centered icons

### 6. **Content Area Styling**
- Dark blue background (#0a192f)
- Card-based layout with backdrop blur
- Rounded corners (16px)
- Subtle shadows and borders

## Wallet-Specific Content to Add

### 1. **Balance Cards Section**
```html
<div class="balance-cards">
    <div class="balance-card main-balance">
        <div class="balance-label">Total Balance</div>
        <div class="balance-amount">ETB <?php echo number_format($total_balance, 2); ?></div>
    </div>
    <div class="balance-card">
        <div class="balance-label">Available</div>
        <div class="balance-amount">ETB <?php echo number_format($available, 2); ?></div>
    </div>
    <div class="balance-card">
        <div class="balance-label">Pending</div>
        <div class="balance-amount">ETB <?php echo number_format($pending, 2); ?></div>
    </div>
</div>
```

### 2. **Action Buttons**
```html
<div class="wallet-actions">
    <button class="action-btn deposit-btn" onclick="showDepositModal()">
        <i class="fas fa-plus-circle"></i>
        <span>Deposit</span>
    </button>
    <button class="action-btn withdraw-btn" onclick="showWithdrawModal()">
        <i class="fas fa-minus-circle"></i>
        <span>Withdraw</span>
    </button>
    <button class="action-btn transfer-btn" onclick="showTransferModal()">
        <i class="fas fa-exchange-alt"></i>
        <span>Transfer</span>
    </button>
</div>
```

### 3. **Transaction History Table**
```html
<div class="transactions-section">
    <h2 class="section-title">Recent Transactions</h2>
    <div class="transactions-table">
        <div class="table-header">
            <div class="header-cell">Date</div>
            <div class="header-cell">Type</div>
            <div class="header-cell">Amount</div>
            <div class="header-cell">Status</div>
        </div>
        <?php foreach ($transactions as $tx): ?>
        <div class="table-row">
            <div class="table-cell"><?php echo date('M j, Y', strtotime($tx['created_at'])); ?></div>
            <div class="table-cell"><?php echo ucfirst($tx['type']); ?></div>
            <div class="table-cell amount-<?php echo $tx['type']; ?>">
                <?php echo $tx['type'] === 'deposit' || $tx['type'] === 'win' ? '+' : '-'; ?>
                ETB <?php echo number_format($tx['amount'], 2); ?>
            </div>
            <div class="table-cell">
                <span class="status-badge status-<?php echo $tx['status']; ?>">
                    <?php echo ucfirst($tx['status']); ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
```

## Responsive Breakpoints

### Desktop (> 768px)
- Show full header with navigation
- Hide mobile header and bottom nav
- Multi-column layout for balance cards
- Full-width transaction table

### Mobile (≤ 768px)
- Hide desktop header
- Show mobile header with hamburger menu
- Show mobile bottom navigation
- Single-column layout
- Compact transaction cards instead of table

## CSS Classes to Add

```css
/* Balance Cards */
.balance-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.balance-card {
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 24px;
    text-align: center;
}

.balance-card.main-balance {
    background: linear-gradient(135deg, var(--accent-green), #16a34a);
    border: none;
}

.balance-label {
    font-size: 14px;
    color: var(--text-secondary);
    margin-bottom: 8px;
}

.balance-amount {
    font-size: 32px;
    font-weight: 700;
    color: var(--text-primary);
}

/* Action Buttons */
.wallet-actions {
    display: flex;
    gap: 16px;
    margin-bottom: 40px;
    justify-content: center;
}

.action-btn {
    flex: 1;
    max-width: 200px;
    padding: 16px 24px;
    border-radius: 12px;
    border: none;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.deposit-btn {
    background: linear-gradient(135deg, var(--accent-green), #16a34a);
    color: white;
}

.withdraw-btn {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.transfer-btn {
    background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
    color: var(--bg-primary);
}

/* Transaction Amount Colors */
.amount-deposit,
.amount-win {
    color: var(--accent-green);
    font-weight: 600;
}

.amount-withdraw,
.amount-bet,
.amount-fee {
    color: var(--accent-red);
    font-weight: 600;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .balance-cards {
        grid-template-columns: 1fr;
        gap: 12px;
        margin: 0 17px 20px 17px;
    }
    
    .balance-card {
        padding: 20px;
    }
    
    .balance-amount {
        font-size: 24px;
    }
    
    .wallet-actions {
        flex-direction: column;
        margin: 0 17px 20px 17px;
    }
    
    .action-btn {
        max-width: 100%;
    }
    
    /* Convert table to cards on mobile */
    .transactions-table .table-header {
        display: none;
    }
    
    .transactions-table .table-row {
        display: block;
        background: var(--bg-secondary);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
    }
    
    .transactions-table .table-cell {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .transactions-table .table-cell:last-child {
        border-bottom: none;
    }
    
    .transactions-table .table-cell::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--text-secondary);
    }
}
```

## Implementation Steps

1. **Backup current wallet.php** ✅ Done
2. **Copy header structure** from betamount.php (lines 1050-1100)
3. **Copy mobile header** from betamount.php (lines 1102-1123)
4. **Copy side drawer** from betamount.php (lines 1125-1157)
5. **Copy mobile bottom nav** from betamount.php (lines 1232-1257)
6. **Add wallet-specific content** (balance cards, actions, transactions)
7. **Copy JavaScript functions** (toggleDrawer, toggleProfile, etc.)
8. **Test responsive design** on mobile and desktop

## Files to Reference

- **betamount.php** - Complete design template
- **wallet_backup.php** - Original wallet functionality
- **home.php** - Additional mobile design patterns

## Next Steps

Would you like me to:
1. Create the complete wallet.php file with this design?
2. Create it in sections to avoid token limits?
3. Provide specific code snippets for each section?

Let me know and I'll proceed with the implementation!

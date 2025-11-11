<?php
$data = $currentReport;
?>

<div class="report-content">
    <!-- Financial Overview -->
    <div class="report-section">
        <h3>Financial Overview</h3>
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Total Stakes</h4>
                <p class="summary-value">ETB <?php echo number_format($data['overall_summary']['total_stakes'], 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Platform Fees</h4>
                <p class="summary-value">ETB <?php echo number_format($data['overall_summary']['total_fees'], 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Total Prizes</h4>
                <p class="summary-value">ETB <?php echo number_format($data['overall_summary']['total_prizes'], 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Net Revenue</h4>
                <p class="summary-value">ETB <?php 
                    $netRevenue = ($data['overall_summary']['total_fees'] ?? 0);
                    echo number_format($netRevenue, 2); 
                ?></p>
            </div>
        </div>
    </div>

    <!-- Wallet Summary -->
    <div class="report-section">
        <h3>Wallet Summary</h3>
        <div class="wallet-stats">
            <div class="wallet-card">
                <div class="wallet-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="wallet-details">
                    <h4>Total Wallets</h4>
                    <p><?php echo number_format($data['wallet_summary']['total_wallets']); ?></p>
                </div>
            </div>

            <div class="wallet-card">
                <div class="wallet-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="wallet-details">
                    <h4>Total Balance</h4>
                    <p>ETB <?php echo number_format($data['wallet_summary']['total_balance'], 2); ?></p>
                </div>
            </div>

            <div class="wallet-card">
                <div class="wallet-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="wallet-details">
                    <h4>Average Balance</h4>
                    <p>ETB <?php echo number_format($data['wallet_summary']['avg_balance'], 2); ?></p>
                </div>
            </div>

            <div class="wallet-card">
                <div class="wallet-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="wallet-details">
                    <h4>Highest Balance</h4>
                    <p>ETB <?php echo number_format($data['wallet_summary']['highest_balance'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Summary -->
    <div class="report-section">
        <h3>Transaction Summary</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Transaction Type</th>
                        <th>Count</th>
                        <th>Total Amount</th>
                        <th>Percentage</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalAmount = array_sum(array_column($data['transaction_summary'] ?? [], 'total_amount'));
                    foreach ($data['transaction_summary'] ?? [] as $row): 
                        $percentage = $totalAmount > 0 ? ($row['total_amount'] / $totalAmount) * 100 : 0;
                    ?>
                        <tr>
                            <td>
                                <span class="transaction-badge type-<?php echo $row['type']; ?>">
                                    <?php echo ucfirst($row['type']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($row['count']); ?></td>
                            <td>ETB <?php echo number_format($row['total_amount'], 2); ?></td>
                            <td><?php echo number_format($percentage, 1); ?>%</td>
                            <td>
                                <span class="trend-indicator positive">
                                    <i class="fas fa-arrow-up"></i> Active
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Financial Metrics -->
    <div class="report-section">
        <h3>Key Financial Metrics</h3>
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="metric-content">
                    <h4>Fee Rate</h4>
                    <p class="metric-value"><?php 
                        $totalStakes = $data['overall_summary']['total_stakes'] ?? 1;
                        $totalFees = $data['overall_summary']['total_fees'] ?? 0;
                        $feeRate = ($totalFees / $totalStakes) * 100;
                        echo number_format($feeRate, 1);
                    ?>%</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-calculator"></i>
                </div>
                <div class="metric-content">
                    <h4>Average Stake</h4>
                    <p class="metric-value">ETB <?php echo number_format($data['overall_summary']['avg_stake'], 2); ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="metric-content">
                    <h4>Games per Wallet</h4>
                    <p class="metric-value"><?php 
                        $totalGames = $data['overall_summary']['total_games'] ?? 1;
                        $totalWallets = $data['wallet_summary']['total_wallets'] ?? 1;
                        $gamesPerWallet = $totalGames / $totalWallets;
                        echo number_format($gamesPerWallet, 1);
                    ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-piggy-bank"></i>
                </div>
                <div class="metric-content">
                    <h4>Prize Pool Ratio</h4>
                    <p class="metric-value"><?php 
                        $totalStakes = $data['overall_summary']['total_stakes'] ?? 1;
                        $totalPrizes = $data['overall_summary']['total_prizes'] ?? 0;
                        $prizeRatio = ($totalPrizes / $totalStakes) * 100;
                        echo number_format($prizeRatio, 1);
                    ?>%</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Distribution -->
    <div class="report-section">
        <h3>Revenue Distribution</h3>
        <div class="revenue-chart">
            <div class="revenue-item">
                <div class="revenue-bar" style="width: 20%; background: var(--accent-purple);">
                    <span>Platform Fees (20%)</span>
                </div>
                <div class="revenue-amount">
                    ETB <?php echo number_format($data['overall_summary']['total_fees'], 2); ?>
                </div>
            </div>
            
            <div class="revenue-item">
                <div class="revenue-bar" style="width: 80%; background: var(--accent-green);">
                    <span>Player Prizes (80%)</span>
                </div>
                <div class="revenue-amount">
                    ETB <?php echo number_format($data['overall_summary']['total_prizes'], 2); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.report-content {
    padding: 1rem 0;
}

.report-section {
    margin-bottom: 2rem;
}

.report-section h3 {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--text-primary);
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--accent-red);
}

.summary-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.summary-card {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
}

.summary-card h4 {
    font-size: 0.9rem;
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.summary-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--accent-red);
}

.wallet-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.wallet-card {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.wallet-icon {
    width: 50px;
    height: 50px;
    background: var(--accent-red);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.wallet-details h4 {
    font-size: 1rem;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.wallet-details p {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--accent-red);
}

.table-container {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1rem;
    overflow-x: auto;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
}

.report-table th,
.report-table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}

.report-table th {
    background: var(--bg-primary);
    font-weight: 600;
    color: var(--text-primary);
}

.report-table tbody tr:hover {
    background: var(--bg-primary);
}

.transaction-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    width: fit-content;
}

.type-deposit {
    background: var(--accent-green);
    color: white;
}

.type-withdrawal {
    background: var(--accent-red);
    color: white;
}

.type-stake {
    background: var(--accent-purple);
    color: white;
}

.type-prize {
    background: var(--accent-gold);
    color: var(--bg-primary);
}

.type-credit {
    background: var(--accent-blue);
    color: white;
}

.type-debit {
    background: var(--accent-orange);
    color: white;
}

.trend-indicator {
    font-size: 0.8rem;
    font-weight: 600;
}

.trend-indicator.positive {
    color: var(--accent-green);
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.metric-card {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.metric-icon {
    width: 50px;
    height: 50px;
    background: var(--accent-red);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.metric-content h4 {
    font-size: 1rem;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.metric-value {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--accent-red);
}

.revenue-chart {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
}

.revenue-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.revenue-bar {
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    padding: 0 1rem;
    color: white;
    font-weight: 600;
    min-width: 200px;
}

.revenue-amount {
    font-weight: bold;
    color: var(--text-primary);
    min-width: 150px;
}
</style>

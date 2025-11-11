<?php
$data = $currentReport;
?>

<div class="report-content">
    <!-- Game Analytics Summary -->
    <div class="report-section">
        <h3>Game Analytics Summary</h3>
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Total Games</h4>
                <p class="summary-value"><?php echo array_sum(array_column($data['game_types'] ?? [], 'games_count')); ?></p>
            </div>
            <div class="summary-card">
                <h4>Completed Games</h4>
                <p class="summary-value"><?php echo array_sum(array_column($data['game_types'] ?? [], 'completed_games')); ?></p>
            </div>
            <div class="summary-card">
                <h4>Cancelled Games</h4>
                <p class="summary-value"><?php echo array_sum(array_column($data['game_types'] ?? [], 'cancelled_games')); ?></p>
            </div>
        </div>
    </div>

    <!-- Game Types Performance -->
    <div class="report-section">
        <h3>Game Types Performance</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Game Type</th>
                        <th>Games Count</th>
                        <th>Total Stakes</th>
                        <th>Average Stake</th>
                        <th>Completed</th>
                        <th>Cancelled</th>
                        <th>Completion Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['game_types'] ?? [] as $row): 
                        $completionRate = $row['games_count'] > 0 ? ($row['completed_games'] / $row['games_count']) * 100 : 0;
                    ?>
                        <tr>
                            <td>
                                <span class="game-type-badge type-<?php echo $row['game_type']; ?>">
                                    <?php echo ucfirst($row['game_type']); ?>
                                </span>
                            </td>
                            <td><?php echo $row['games_count']; ?></td>
                            <td>ETB <?php echo number_format($row['total_stakes'], 2); ?></td>
                            <td>ETB <?php echo number_format($row['avg_stake'], 2); ?></td>
                            <td><?php echo $row['completed_games']; ?></td>
                            <td><?php echo $row['cancelled_games']; ?></td>
                            <td>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $completionRate; ?>%;"></div>
                                    <span class="progress-text"><?php echo number_format($completionRate, 1); ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Hourly Activity Patterns -->
    <div class="report-section">
        <h3>Hourly Activity Patterns (Last 7 Days)</h3>
        <div class="chart-container">
            <div class="hourly-chart">
                <?php 
                $maxStakes = max(array_column($data['hourly_patterns'] ?? [], 'total_stakes'));
                foreach ($data['hourly_patterns'] ?? [] as $row): 
                    $height = $maxStakes > 0 ? ($row['total_stakes'] / $maxStakes) * 100 : 0;
                ?>
                    <div class="hour-bar" style="height: <?php echo $height; ?>%;">
                        <div class="bar-label"><?php echo $row['hour']; ?>:00</div>
                        <div class="bar-value">ETB <?php echo number_format($row['total_stakes'], 0); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Top Players -->
    <div class="report-section">
        <h3>Top Players by Activity</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Games Count</th>
                        <th>Total Staked</th>
                        <th>Total Won</th>
                        <th>Net Profit/Loss</th>
                        <th>Fees Paid</th>
                        <th>Win Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['top_players'] ?? [] as $row): 
                        $netProfit = $row['total_won'] - $row['total_staked'];
                        $winRate = $row['games_count'] > 0 ? ($row['total_won'] / $row['total_staked']) * 100 : 0;
                    ?>
                        <tr>
                            <td>
                                <div class="player-info">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($row['username']); ?>
                                </div>
                            </td>
                            <td><?php echo $row['games_count']; ?></td>
                            <td>ETB <?php echo number_format($row['total_staked'], 2); ?></td>
                            <td>ETB <?php echo number_format($row['total_won'], 2); ?></td>
                            <td>
                                <span class="profit-loss <?php echo $netProfit >= 0 ? 'profit' : 'loss'; ?>">
                                    ETB <?php echo number_format($netProfit, 2); ?>
                                </span>
                            </td>
                            <td>ETB <?php echo number_format($row['fees_paid'], 2); ?></td>
                            <td>
                                <span class="win-rate <?php echo $winRate >= 80 ? 'high' : ($winRate >= 50 ? 'medium' : 'low'); ?>">
                                    <?php echo number_format($winRate, 1); ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Game Performance Metrics -->
    <div class="report-section">
        <h3>Performance Metrics</h3>
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="metric-content">
                    <h4>Average Game Value</h4>
                    <p class="metric-value">ETB <?php 
                        $totalGames = array_sum(array_column($data['game_types'] ?? [], 'games_count'));
                        $totalStakes = array_sum(array_column($data['game_types'] ?? [], 'total_stakes'));
                        $avgValue = $totalGames > 0 ? $totalStakes / $totalGames : 0;
                        echo number_format($avgValue, 2);
                    ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="metric-content">
                    <h4>Overall Completion Rate</h4>
                    <p class="metric-value"><?php 
                        $totalGames = array_sum(array_column($data['game_types'] ?? [], 'games_count'));
                        $completedGames = array_sum(array_column($data['game_types'] ?? [], 'completed_games'));
                        $overallRate = $totalGames > 0 ? ($completedGames / $totalGames) * 100 : 0;
                        echo number_format($overallRate, 1);
                    ?>%</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="metric-content">
                    <h4>Peak Activity Hour</h4>
                    <p class="metric-value"><?php 
                        $peakHour = array_reduce($data['hourly_patterns'] ?? [], function($carry, $item) {
                            return ($carry['total_stakes'] ?? 0) > $item['total_stakes'] ? $carry : $item;
                        }, ['hour' => 'N/A', 'total_stakes' => 0]);
                        echo $peakHour['hour'] . ':00';
                    ?></p>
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
    border-bottom: 2px solid var(--accent-gold);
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
    color: var(--accent-gold);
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

.game-type-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    width: fit-content;
}

.type-standard {
    background: var(--accent-purple);
    color: white;
}

.type-speed {
    background: var(--accent-red);
    color: white;
}

.type-pattern {
    background: var(--accent-green);
    color: white;
}

.type-jackpot {
    background: var(--accent-gold);
    color: var(--bg-primary);
}

.progress-bar {
    position: relative;
    width: 100px;
    height: 20px;
    background: var(--bg-primary);
    border-radius: 10px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: var(--accent-green);
    transition: width 0.3s ease;
}

.progress-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--text-primary);
}

.chart-container {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
}

.hourly-chart {
    display: flex;
    align-items: end;
    height: 200px;
    gap: 0.5rem;
}

.hour-bar {
    flex: 1;
    background: var(--accent-gold);
    border-radius: 4px 4px 0 0;
    position: relative;
    min-height: 10px;
    transition: all 0.3s ease;
}

.hour-bar:hover {
    background: var(--accent-orange);
}

.bar-label {
    position: absolute;
    bottom: -25px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.7rem;
    color: var(--text-secondary);
}

.bar-value {
    position: absolute;
    top: -25px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--text-primary);
    white-space: nowrap;
}

.player-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.profit-loss {
    font-weight: 600;
}

.profit-loss.profit {
    color: var(--accent-green);
}

.profit-loss.loss {
    color: var(--accent-red);
}

.win-rate {
    font-weight: 600;
}

.win-rate.high {
    color: var(--accent-green);
}

.win-rate.medium {
    color: var(--accent-gold);
}

.win-rate.low {
    color: var(--accent-red);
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
    background: var(--accent-gold);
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
    color: var(--accent-gold);
}
</style>

<?php
$data = $currentReport;
?>

<div class="report-content">
    <!-- Daily Summary -->
    <div class="report-section">
        <h3>Daily Summary</h3>
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Total Games</h4>
                <p class="summary-value"><?php echo number_format($data['daily_summary']['total_games']); ?></p>
            </div>
            <div class="summary-card">
                <h4>Total Stakes</h4>
                <p class="summary-value">ETB <?php echo number_format($data['daily_summary']['total_stakes'], 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Daily Revenue</h4>
                <p class="summary-value">ETB <?php echo number_format($data['daily_summary']['daily_fees'], 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Unique Players</h4>
                <p class="summary-value"><?php echo number_format($data['daily_summary']['unique_players']); ?></p>
            </div>
        </div>
    </div>

    <!-- Hourly Breakdown -->
    <div class="report-section">
        <h3>Hourly Activity Breakdown</h3>
        <div class="chart-container">
            <div class="hourly-chart">
                <?php 
                $maxStakes = max(array_column($data['hourly_breakdown'] ?? [], 'hourly_stakes'));
                foreach ($data['hourly_breakdown'] ?? [] as $row): 
                    $height = $maxStakes > 0 ? ($row['hourly_stakes'] / $maxStakes) * 100 : 0;
                ?>
                    <div class="hour-bar" style="height: <?php echo $height; ?>%;">
                        <div class="bar-label"><?php echo $row['hour']; ?>:00</div>
                        <div class="bar-games"><?php echo $row['games_count']; ?> games</div>
                        <div class="bar-value">ETB <?php echo number_format($row['hourly_stakes'], 0); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Performance Metrics -->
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
                        $avgValue = $data['daily_summary']['total_games'] > 0 ? 
                            $data['daily_summary']['total_stakes'] / $data['daily_summary']['total_games'] : 0;
                        echo number_format($avgValue, 2);
                    ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-content">
                    <h4>Games per Player</h4>
                    <p class="metric-value"><?php 
                        $gamesPerPlayer = $data['daily_summary']['unique_players'] > 0 ? 
                            $data['daily_summary']['total_games'] / $data['daily_summary']['unique_players'] : 0;
                        echo number_format($gamesPerPlayer, 1);
                    ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="metric-content">
                    <h4>Peak Hour</h4>
                    <p class="metric-value"><?php 
                        $peakHour = array_reduce($data['hourly_breakdown'] ?? [], function($carry, $item) {
                            return ($carry['hourly_stakes'] ?? 0) > $item['hourly_stakes'] ? $carry : $item;
                        }, ['hour' => 'N/A', 'hourly_stakes' => 0]);
                        echo $peakHour['hour'] . ':00';
                    ?></p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="metric-content">
                    <h4>New Users Today</h4>
                    <p class="metric-value"><?php echo number_format($data['new_users']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Hourly Details Table -->
    <div class="report-section">
        <h3>Hourly Details</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Hour</th>
                        <th>Games Count</th>
                        <th>Total Stakes</th>
                        <th>Average Stake</th>
                        <th>Activity Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $maxGames = max(array_column($data['hourly_breakdown'] ?? [], 'games_count'));
                    foreach ($data['hourly_breakdown'] ?? [] as $row): 
                        $avgStake = $row['games_count'] > 0 ? $row['hourly_stakes'] / $row['games_count'] : 0;
                        $activityLevel = $maxGames > 0 ? ($row['games_count'] / $maxGames) * 100 : 0;
                    ?>
                        <tr>
                            <td>
                                <span class="hour-badge"><?php echo $row['hour']; ?>:00</span>
                            </td>
                            <td><?php echo $row['games_count']; ?></td>
                            <td>ETB <?php echo number_format($row['hourly_stakes'], 2); ?></td>
                            <td>ETB <?php echo number_format($avgStake, 2); ?></td>
                            <td>
                                <div class="activity-indicator">
                                    <div class="activity-fill" style="width: <?php echo $activityLevel; ?>%;"></div>
                                    <span class="activity-text"><?php echo number_format($activityLevel, 0); ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daily Insights -->
    <div class="report-section">
        <h3>Today's Insights</h3>
        <div class="insights-grid">
            <div class="insight-card">
                <div class="insight-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="insight-content">
                    <h4>Best Performance Hour</h4>
                    <p><?php 
                        $bestHour = array_reduce($data['hourly_breakdown'] ?? [], function($carry, $item) {
                            return ($carry['hourly_stakes'] ?? 0) > $item['hourly_stakes'] ? $carry : $item;
                        }, ['hour' => 'N/A', 'hourly_stakes' => 0]);
                        echo $bestHour['hour'] . ':00 with ETB ' . number_format($bestHour['hourly_stakes'], 2) . ' in stakes';
                    ?></p>
                </div>
            </div>

            <div class="insight-card">
                <div class="insight-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="insight-content">
                    <h4>Revenue Distribution</h4>
                    <p>Platform earned ETB <?php echo number_format($data['daily_summary']['daily_fees'], 2); ?> from <?php echo number_format($data['daily_summary']['total_games']); ?> games</p>
                </div>
            </div>

            <div class="insight-card">
                <div class="insight-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="insight-content">
                    <h4>Player Engagement</h4>
                    <p><?php 
                        $engagement = $data['daily_summary']['unique_players'] > 0 ? 
                            ($data['daily_summary']['total_games'] / $data['daily_summary']['unique_players']) : 0;
                        echo number_format($engagement, 1); 
                    ?> average games per active player</p>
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
    border-bottom: 2px solid var(--accent-blue);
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
    color: var(--accent-blue);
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
    background: var(--accent-blue);
    border-radius: 4px 4px 0 0;
    position: relative;
    min-height: 10px;
    transition: all 0.3s ease;
}

.hour-bar:hover {
    background: var(--accent-cyan);
}

.bar-label {
    position: absolute;
    bottom: -40px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.7rem;
    color: var(--text-secondary);
}

.bar-games {
    position: absolute;
    top: -40px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.6rem;
    color: var(--text-secondary);
    white-space: nowrap;
}

.bar-value {
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--text-primary);
    white-space: nowrap;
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
    background: var(--accent-blue);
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
    color: var(--accent-blue);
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

.hour-badge {
    background: var(--accent-blue);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
}

.activity-indicator {
    position: relative;
    width: 80px;
    height: 16px;
    background: var(--bg-primary);
    border-radius: 8px;
    overflow: hidden;
}

.activity-fill {
    height: 100%;
    background: var(--accent-blue);
    transition: width 0.3s ease;
}

.activity-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 0.6rem;
    font-weight: 600;
    color: var(--text-primary);
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1rem;
}

.insight-card {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.insight-icon {
    width: 40px;
    height: 40px;
    background: var(--accent-blue);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}

.insight-content h4 {
    font-size: 1rem;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.insight-content p {
    font-size: 0.9rem;
    color: var(--text-secondary);
    line-height: 1.4;
}
</style>

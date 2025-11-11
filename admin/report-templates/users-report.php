<?php
$data = $currentReport;
?>

<div class="report-content">
    <!-- User Activity Summary -->
    <div class="report-section">
        <h3>User Activity Summary</h3>
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Active Users</h4>
                <p class="summary-value"><?php echo number_format($data['activity_summary']['active_users'] ?? 0); ?></p>
            </div>
            <div class="summary-card">
                <h4>Total Sessions</h4>
                <p class="summary-value"><?php echo number_format($data['activity_summary']['total_sessions'] ?? 0); ?></p>
            </div>
            <div class="summary-card">
                <h4>Average Stake</h4>
                <p class="summary-value">ETB <?php echo number_format($data['activity_summary']['avg_stake'] ?? 0, 2); ?></p>
            </div>
        </div>
    </div>

    <!-- Registration Trends -->
    <div class="report-section">
        <h3>User Registration Trends</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>New Users</th>
                        <th>Growth</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $prevCount = 0;
                    foreach ($data['registration_trends'] ?? [] as $row): 
                        $growth = $prevCount > 0 ? (($row['new_users'] - $prevCount) / $prevCount) * 100 : 0;
                        $prevCount = $row['new_users'];
                    ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                            <td><?php echo $row['new_users']; ?></td>
                            <td>
                                <span class="trend <?php echo $growth >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo $growth >= 0 ? '+' : ''; ?><?php echo number_format($growth, 1); ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- User Demographics -->
    <div class="report-section">
        <h3>User Demographics</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>User Role</th>
                        <th>Count</th>
                        <th>Percentage</th>
                        <th>Average Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalUsers = array_sum(array_column($data['demographics'] ?? [], 'count'));
                    foreach ($data['demographics'] ?? [] as $row): 
                        $percentage = $totalUsers > 0 ? ($row['count'] / $totalUsers) * 100 : 0;
                    ?>
                        <tr>
                            <td>
                                <span class="role-badge role-<?php echo $row['role']; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $row['count']; ?></td>
                            <td><?php echo number_format($percentage, 1); ?>%</td>
                            <td>ETB <?php echo number_format($row['avg_balance'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- User Engagement Chart -->
    <div class="report-section">
        <h3>User Engagement Overview</h3>
        <div class="engagement-stats">
            <div class="engagement-item">
                <div class="engagement-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="engagement-details">
                    <h4>New Registrations</h4>
                    <p><?php echo array_sum(array_column($data['registration_trends'] ?? [], 'new_users')); ?> users</p>
                </div>
            </div>
            
            <div class="engagement-item">
                <div class="engagement-icon">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="engagement-details">
                    <h4>Game Participation</h4>
                    <p><?php echo $data['activity_summary']['total_sessions'] ?? 0; ?> sessions</p>
                </div>
            </div>
            
            <div class="engagement-item">
                <div class="engagement-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="engagement-details">
                    <h4>Average Activity</h4>
                    <p><?php 
                        $activeUsers = $data['activity_summary']['active_users'] ?? 1;
                        $totalSessions = $data['activity_summary']['total_sessions'] ?? 0;
                        $avgSessions = $activeUsers > 0 ? $totalSessions / $activeUsers : 0;
                        echo number_format($avgSessions, 1); 
                    ?> games per user</p>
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
    border-bottom: 2px solid var(--accent-green);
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
    color: var(--accent-green);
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

.trend {
    font-weight: 600;
}

.trend.positive {
    color: var(--accent-green);
}

.trend.negative {
    color: var(--accent-red);
}

.role-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    width: fit-content;
}

.role-player {
    background: var(--accent-green);
    color: white;
}

.role-moderator {
    background: var(--accent-gold);
    color: var(--bg-primary);
}

.role-admin {
    background: var(--accent-purple);
    color: white;
}

.engagement-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.engagement-item {
    background: var(--bg-secondary);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.engagement-icon {
    width: 50px;
    height: 50px;
    background: var(--accent-green);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.engagement-details h4 {
    font-size: 1rem;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.engagement-details p {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--accent-green);
}
</style>

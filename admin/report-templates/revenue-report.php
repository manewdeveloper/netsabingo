<?php
$data = $currentReport;
?>

<div class="report-content">
    <!-- Revenue Summary -->
    <div class="report-section">
        <h3>Revenue Summary</h3>
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Total Platform Revenue</h4>
                <p class="summary-value">ETB <?php echo number_format(array_sum(array_column($data['daily_revenue'] ?? [], 'platform_revenue')), 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Total Stakes</h4>
                <p class="summary-value">ETB <?php echo number_format(array_sum(array_column($data['daily_revenue'] ?? [], 'total_stakes')), 2); ?></p>
            </div>
            <div class="summary-card">
                <h4>Total Prizes</h4>
                <p class="summary-value">ETB <?php echo number_format(array_sum(array_column($data['daily_revenue'] ?? [], 'total_prizes')), 2); ?></p>
            </div>
        </div>
    </div>

    <!-- Daily Revenue Breakdown -->
    <div class="report-section">
        <h3>Daily Revenue Breakdown</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Games Count</th>
                        <th>Total Stakes</th>
                        <th>Platform Revenue</th>
                        <th>Total Prizes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['daily_revenue'] ?? [] as $row): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                            <td><?php echo $row['games_count']; ?></td>
                            <td>ETB <?php echo number_format($row['total_stakes'], 2); ?></td>
                            <td>ETB <?php echo number_format($row['platform_revenue'], 2); ?></td>
                            <td>ETB <?php echo number_format($row['total_prizes'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Monthly Trends -->
    <div class="report-section">
        <h3>Monthly Trends</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Games Count</th>
                        <th>Total Stakes</th>
                        <th>Platform Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['monthly_trends'] ?? [] as $row): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($row['month'] . '-01')); ?></td>
                            <td><?php echo $row['games_count']; ?></td>
                            <td>ETB <?php echo number_format($row['total_stakes'], 2); ?></td>
                            <td>ETB <?php echo number_format($row['platform_revenue'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Revenue Days -->
    <div class="report-section">
        <h3>Top Revenue Days (Last 30 Days)</h3>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Daily Revenue</th>
                        <th>Games Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['top_days'] ?? [] as $row): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                            <td>ETB <?php echo number_format($row['daily_revenue'], 2); ?></td>
                            <td><?php echo $row['games_count']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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
    border-bottom: 2px solid var(--accent-purple);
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
    color: var(--accent-purple);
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
</style>

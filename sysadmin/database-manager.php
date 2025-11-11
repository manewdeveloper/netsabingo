<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Get database tables information
function getDatabaseTables() {
    $conn = getConnection();
    $tables = [];
    
    try {
        $stmt = $conn->prepare("SHOW TABLES");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_row()) {
            $tableName = $row[0];
            
            // Get table structure
            $stmt = $conn->prepare("DESCRIBE `$tableName`");
            $stmt->execute();
            $structure = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Get table row count
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM `$tableName`");
            $stmt->execute();
            $countResult = $stmt->get_result();
            $rowCount = $countResult->fetch_assoc()['count'];
            
            // Get table size
            $stmt = $conn->prepare("
                SELECT ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size 
                FROM information_schema.TABLES 
                WHERE table_schema = DATABASE() AND table_name = ?
            ");
            $stmt->bind_param("s", $tableName);
            $stmt->execute();
            $sizeResult = $stmt->get_result();
            $size = $sizeResult->fetch_assoc()['size'] ?? 0;
            
            $tables[] = [
                'name' => $tableName,
                'rows' => $rowCount,
                'size' => $size,
                'columns' => count($structure),
                'structure' => $structure
            ];
        }
    } catch (Exception $e) {
        error_log("Get database tables error: " . $e->getMessage());
    }
    
    return $tables;
}

// Get database statistics
function getDatabaseStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total tables
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM information_schema.TABLES WHERE table_schema = DATABASE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_tables'] = $result->fetch_assoc()['count'];
        
        // Total database size
        $stmt = $conn->prepare("
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size 
            FROM information_schema.TABLES 
            WHERE table_schema = DATABASE()
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_size'] = $result->fetch_assoc()['size'] ?? 0;
        
        // Total rows
        $tables = getDatabaseTables();
        $stats['total_rows'] = array_sum(array_column($tables, 'rows'));
        
        // MySQL version
        $stmt = $conn->prepare("SELECT VERSION() as version");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['mysql_version'] = $result->fetch_assoc()['version'];
        
    } catch (Exception $e) {
        error_log("Get database stats error: " . $e->getMessage());
    }
    
    return $stats;
}

// Handle database operations
if ($_POST && isset($_POST['db_action'])) {
    $action = sanitizeInput($_POST['action']);
    
    try {
        switch ($action) {
            case 'optimize_tables':
                $conn = getConnection();
                $tables = $_POST['tables'] ?? [];
                foreach ($tables as $table) {
                    $stmt = $conn->prepare("OPTIMIZE TABLE `$table`");
                    $stmt->execute();
                }
                $success = "Selected tables optimized successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', 'Database tables optimized');
                break;
                
            case 'repair_tables':
                $conn = getConnection();
                $tables = $_POST['tables'] ?? [];
                foreach ($tables as $table) {
                    $stmt = $conn->prepare("REPAIR TABLE `$table`");
                    $stmt->execute();
                }
                $success = "Selected tables repaired successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', 'Database tables repaired');
                break;
                
            case 'truncate_table':
                $conn = getConnection();
                $table = sanitizeInput($_POST['table_name']);
                $stmt = $conn->prepare("TRUNCATE TABLE `$table`");
                $stmt->execute();
                $success = "Table `$table` truncated successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'warning', "Table truncated: $table");
                break;
        }
    } catch (Exception $e) {
        $error = "Database operation failed: " . $e->getMessage();
    }
}

$databaseTables = getDatabaseTables();
$databaseStats = getDatabaseStats();
?>

<style>
/* Database Manager Styles */
.db-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.db-stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    text-align: center;
}

.db-stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.db-stat-label {
    color: #6b7280;
    font-size: 0.9rem;
}

.db-actions {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 2rem;
}

.tables-container {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.tables-header {
    padding: 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.tables-table {
    width: 100%;
    border-collapse: collapse;
}

.tables-table th {
    background: #f9fafb;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.tables-table td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.tables-table tr:hover {
    background: #f9fafb;
}

.table-name {
    font-family: monospace;
    background: #f3f4f6;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
}

.table-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.85rem;
}

.structure-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1050;
}

.structure-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    border-radius: 12px;
    max-width: 800px;
    max-height: 80vh;
    overflow-y: auto;
    width: 90%;
}

.structure-header {
    padding: 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.structure-body {
    padding: 1.5rem;
}

.structure-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.structure-table th {
    background: #f3f4f6;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
}

.structure-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #e5e7eb;
}

@media (max-width: 768px) {
    .db-stats {
        grid-template-columns: 1fr;
    }
    
    .db-actions {
        padding: 1rem;
    }
    
    .tables-table {
        font-size: 0.85rem;
    }
    
    .tables-table th,
    .tables-table td {
        padding: 0.5rem;
    }
    
    .structure-content {
        width: 95%;
        max-height: 90vh;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Database Manager</h1>
            <p class="text-muted mb-0">Manage and monitor database tables and performance</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshTables()">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <button class="btn btn-outline-info" onclick="runQuery()">
                <i class="fas fa-terminal me-1"></i>Run Query
            </button>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Database Statistics -->
    <div class="db-stats">
        <div class="db-stat-card">
            <div class="db-stat-value"><?php echo number_format($databaseStats['total_tables']); ?></div>
            <div class="db-stat-label">Total Tables</div>
        </div>
        <div class="db-stat-card">
            <div class="db-stat-value"><?php echo number_format($databaseStats['total_rows']); ?></div>
            <div class="db-stat-label">Total Rows</div>
        </div>
        <div class="db-stat-card">
            <div class="db-stat-value"><?php echo number_format($databaseStats['total_size'], 2); ?></div>
            <div class="db-stat-label">Size (MB)</div>
        </div>
        <div class="db-stat-card">
            <div class="db-stat-value"><?php echo sanitizeInput($databaseStats['mysql_version']); ?></div>
            <div class="db-stat-label">MySQL Version</div>
        </div>
    </div>

    <!-- Database Actions -->
    <div class="db-actions">
        <h5 class="mb-3">
            <i class="fas fa-tools me-2"></i>Database Operations
        </h5>
        
        <form method="POST" action="" id="dbOperationsForm">
            <input type="hidden" name="db_action" value="1">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAllTables">
                        <label class="form-check-label" for="selectAllTables">
                            Select All Tables
                        </label>
                    </div>
                    <div class="row mt-3" id="tableCheckboxes">
                        <?php foreach ($databaseTables as $table): ?>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input table-checkbox" type="checkbox" 
                                           name="tables[]" value="<?php echo $table['name']; ?>" id="table_<?php echo $table['name']; ?>">
                                    <label class="form-check-label" for="table_<?php echo $table['name']; ?>">
                                        <?php echo $table['name']; ?> (<?php echo number_format($table['rows']); ?> rows)
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="submit" name="action" value="optimize_tables" class="btn btn-primary">
                            <i class="fas fa-magic me-1"></i>Optimize Selected
                        </button>
                        <button type="submit" name="action" value="repair_tables" class="btn btn-warning">
                            <i class="fas fa-wrench me-1"></i>Repair Selected
                        </button>
                        <button type="button" class="btn btn-outline-info" onclick="exportTableStructure()">
                            <i class="fas fa-download me-1"></i>Export Structure
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Tables List -->
    <div class="tables-container">
        <div class="tables-header">
            <h5 class="mb-0">
                <i class="fas fa-table me-2"></i>Database Tables
            </h5>
            <span class="badge bg-info"><?php echo count($databaseTables); ?> tables</span>
        </div>
        
        <div class="table-responsive">
            <table class="tables-table">
                <thead>
                    <tr>
                        <th>Table Name</th>
                        <th>Rows</th>
                        <th>Size (MB)</th>
                        <th>Columns</th>
                        <th>Engine</th>
                        <th>Collation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($databaseTables as $table): ?>
                        <tr>
                            <td>
                                <span class="table-name"><?php echo $table['name']; ?></span>
                            </td>
                            <td><?php echo number_format($table['rows']); ?></td>
                            <td><?php echo number_format($table['size'], 2); ?></td>
                            <td><?php echo $table['columns']; ?></td>
                            <td>InnoDB</td>
                            <td>utf8mb4_unicode_ci</td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewTableStructure('<?php echo $table['name']; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" onclick="browseTable('<?php echo $table['name']; ?>')">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning" onclick="truncateTable('<?php echo $table['name']; ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Table Structure Modal -->
<div class="structure-modal" id="structureModal">
    <div class="structure-content">
        <div class="structure-header">
            <h5 class="mb-0">
                <i class="fas fa-table me-2"></i>Table Structure: <span id="modalTableName"></span>
            </h5>
            <button class="btn btn-sm btn-outline-secondary" onclick="closeStructureModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="structure-body" id="structureContent">
            <!-- Structure content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Table data
const tablesData = <?php echo json_encode($databaseTables); ?>;

function refreshTables() {
    location.reload();
}

function runQuery() {
    alert('SQL query interface will be implemented in the next version.');
}

function exportTableStructure() {
    const selectedTables = Array.from(document.querySelectorAll('.table-checkbox:checked')).map(cb => cb.value);
    if (selectedTables.length === 0) {
        alert('Please select at least one table to export.');
        return;
    }
    alert('Export functionality will be implemented in the next version.');
}

function viewTableStructure(tableName) {
    const table = tablesData.find(t => t.name === tableName);
    if (!table) return;
    
    document.getElementById('modalTableName').textContent = tableName;
    
    let structureHtml = `
        <table class="structure-table">
            <thead>
                <tr>
                    <th>Column</th>
                    <th>Type</th>
                    <th>Null</th>
                    <th>Key</th>
                    <th>Default</th>
                    <th>Extra</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    table.structure.forEach(column => {
        structureHtml += `
            <tr>
                <td><strong>${column.Field}</strong></td>
                <td>${column.Type}</td>
                <td>${column.Null}</td>
                <td>${column.Key}</td>
                <td>${column.Default || '-'}</td>
                <td>${column.Extra}</td>
            </tr>
        `;
    });
    
    structureHtml += '</tbody></table>';
    document.getElementById('structureContent').innerHTML = structureHtml;
    document.getElementById('structureModal').style.display = 'block';
}

function closeStructureModal() {
    document.getElementById('structureModal').style.display = 'none';
}

function browseTable(tableName) {
    alert('Table browser will be implemented in the next version.');
}

function truncateTable(tableName) {
    if (confirm(`Are you sure you want to truncate table "${tableName}"? This will delete ALL data in this table and cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="db_action" value="1">
            <input type="hidden" name="action" value="truncate_table">
            <input type="hidden" name="table_name" value="${tableName}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Select all functionality
document.getElementById('selectAllTables').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.table-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});

// Close modal when clicking outside
document.getElementById('structureModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStructureModal();
    }
});

// Auto-refresh statistics every 30 seconds
setTimeout(() => {
    location.reload();
}, 30000);
</script>

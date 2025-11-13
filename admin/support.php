<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Initialize variables
$message = '';
$message_type = '';
$active_tab = 'tickets';

// Handle support actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_ticket':
            try {
                $subject = sanitizeInput($_POST['subject'] ?? '');
                $description = $_POST['description'] ?? '';
                $priority = sanitizeInput($_POST['priority'] ?? 'medium');
                $category = sanitizeInput($_POST['category'] ?? 'general');
                $assigned_to = intval($_POST['assigned_to'] ?? 0);
                
                if (empty($subject) || empty($description)) {
                    throw new Exception('Subject and description are required');
                }
                
                // Create ticket
                $conn = getConnection();
                $stmt = $conn->prepare("INSERT INTO support_tickets (subject, description, priority, category, status, created_by, assigned_to, created_at, updated_at) VALUES (?, ?, ?, ?, 'open', ?, ?, NOW(), NOW())");
                $stmt->bind_param("sssiii", $subject, $description, $priority, $category, $currentUser['id'], $assigned_to);
                $stmt->execute();
                
                $ticket_id = $conn->insert_id;
                
                $message = "Support ticket #$ticket_id created successfully!";
                $message_type = 'success';
                
                // Log ticket creation
                logAdminActivity($currentUser['id'], 'ticket_created', "Created support ticket: $subject");
                
            } catch (Exception $e) {
                $message = "Error creating ticket: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'update_ticket':
            try {
                $ticket_id = intval($_POST['ticket_id'] ?? 0);
                $status = sanitizeInput($_POST['status'] ?? '');
                $priority = sanitizeInput($_POST['priority'] ?? '');
                $assigned_to = intval($_POST['assigned_to'] ?? 0);
                
                if ($ticket_id <= 0) {
                    throw new Exception('Invalid ticket ID');
                }
                
                // Update ticket
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE support_tickets SET status = ?, priority = ?, assigned_to = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ssiii", $status, $priority, $assigned_to, $currentUser['id'], $ticket_id);
                $stmt->execute();
                
                $message = "Ticket #$ticket_id updated successfully!";
                $message_type = 'success';
                
                // Log ticket update
                logAdminActivity($currentUser['id'], 'ticket_updated', "Updated ticket #$ticket_id");
                
            } catch (Exception $e) {
                $message = "Error updating ticket: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'add_reply':
            try {
                $ticket_id = intval($_POST['ticket_id'] ?? 0);
                $message_text = $_POST['message'] ?? '';
                $is_internal = isset($_POST['is_internal']) ? 1 : 0;
                
                if ($ticket_id <= 0 || empty($message_text)) {
                    throw new Exception('Invalid ticket data');
                }
                
                // Add reply
                $conn = getConnection();
                $stmt = $conn->prepare("INSERT INTO support_ticket_replies (ticket_id, message, is_internal, created_by, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("isii", $ticket_id, $message_text, $is_internal, $currentUser['id']);
                $stmt->execute();
                
                // Update ticket status if not internal note
                if (!$is_internal) {
                    $stmt = $conn->prepare("UPDATE support_tickets SET status = 'answered', updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("i", $ticket_id);
                    $stmt->execute();
                }
                
                $message = "Reply added successfully!";
                $message_type = 'success';
                
                // Log reply addition
                logAdminActivity($currentUser['id'], 'ticket_reply_added', "Added reply to ticket #$ticket_id");
                
            } catch (Exception $e) {
                $message = "Error adding reply: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'close_ticket':
            try {
                $ticket_id = intval($_POST['ticket_id'] ?? 0);
                
                if ($ticket_id <= 0) {
                    throw new Exception('Invalid ticket ID');
                }
                
                // Close ticket
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE support_tickets SET status = 'closed', closed_by = ?, closed_at = NOW(), updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ii", $currentUser['id'], $ticket_id);
                $stmt->execute();
                
                $message = "Ticket #$ticket_id closed successfully!";
                $message_type = 'success';
                
                // Log ticket closure
                logAdminActivity($currentUser['id'], 'ticket_closed', "Closed ticket #$ticket_id");
                
            } catch (Exception $e) {
                $message = "Error closing ticket: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
    }
}

// Functions for ticket management
function getTickets($status = null, $priority = null, $assigned_to = null) {
    $conn = getConnection();
    $sql = "SELECT t.*, u1.username as created_by_name, u2.username as assigned_to_name, u3.username as closed_by_name FROM support_tickets t LEFT JOIN users u1 ON t.created_by = u1.id LEFT JOIN users u2 ON t.assigned_to = u2.id LEFT JOIN users u3 ON t.closed_by = u3.id WHERE 1=1";
    $params = [];
    $types = "";
    
    if ($status) {
        $sql .= " AND t.status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    if ($priority) {
        $sql .= " AND t.priority = ?";
        $params[] = $priority;
        $types .= "s";
    }
    
    if ($assigned_to) {
        $sql .= " AND t.assigned_to = ?";
        $params[] = $assigned_to;
        $types .= "i";
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tickets = [];
    while ($row = $result->fetch_assoc()) {
        $tickets[] = $row;
    }
    return $tickets;
}

function getTicketById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT t.*, u1.username as created_by_name, u2.username as assigned_to_name, u3.username as closed_by_name FROM support_tickets t LEFT JOIN users u1 ON t.created_by = u1.id LEFT JOIN users u2 ON t.assigned_to = u2.id LEFT JOIN users u3 ON t.closed_by = u3.id WHERE t.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getTicketReplies($ticket_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT r.*, u.username as created_by_name FROM support_ticket_replies r LEFT JOIN users u ON r.created_by = u.id WHERE r.ticket_id = ? ORDER BY r.created_at ASC");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $replies = [];
    while ($row = $result->fetch_assoc()) {
        $replies[] = $row;
    }
    return $replies;
}

function getAdminUsers() {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE role IN ('admin', 'superadmin') ORDER BY username");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    return $users;
}

// Get tickets for display
$status_filter = $_GET['status'] ?? null;
$priority_filter = $_GET['priority'] ?? null;
$assigned_filter = $_GET['assigned_to'] ?? null;
$tickets = getTickets($status_filter, $priority_filter, $assigned_filter);
$admin_users = getAdminUsers();

// Get ticket details if viewing specific ticket
$ticket_id = $_GET['ticket_id'] ?? null;
$ticket = null;
$replies = [];
if ($ticket_id) {
    $ticket = getTicketById($ticket_id);
    $replies = getTicketReplies($ticket_id);
}

// Statistics
$ticket_stats = [
    'total' => count(getTickets()),
    'open' => count(getTickets('open')),
    'in_progress' => count(getTickets('in_progress')),
    'answered' => count(getTickets('answered')),
    'closed' => count(getTickets('closed')),
    'high_priority' => count(getTickets(null, 'high'))
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - NetSa Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
            --sidebar-width: 280px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: var(--header-height);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: calc(100vh - var(--header-height));
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        /* Dashboard Header */
        .dashboard-header {
            margin-bottom: 2rem;
        }

        .dashboard-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Cards */
        .content-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-title i {
            color: var(--primary-color);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .stat-card.danger {
            border-left-color: var(--danger-color);
        }

        .stat-card.warning {
            border-left-color: var(--warning-color);
        }

        .stat-card.success {
            border-left-color: var(--success-color);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Ticket List */
        .ticket-list {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .ticket-item {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .ticket-item:hover {
            background: #f8fafc;
        }

        .ticket-item:last-child {
            border-bottom: none;
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.75rem;
        }

        .ticket-subject {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .ticket-meta {
            display: flex;
            gap: 1rem;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .ticket-description {
            color: #4b5563;
            line-height: 1.5;
            margin-bottom: 1rem;
        }

        .ticket-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Status and Priority Badges */
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-open {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info-color);
        }

        .badge-in-progress {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .badge-answered {
            background: rgba(139, 92, 246, 0.1);
            color: var(--secondary-color);
        }

        .badge-closed {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .badge-high {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .badge-medium {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .badge-low {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        /* Filters */
        .filter-bar {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .filter-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: end;
        }

        /* Buttons */
        .btn-primary {
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: #5558e3;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-success {
            background: var(--success-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--warning-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-outline-primary:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-1px);
        }

        /* Forms */
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        /* Modal */
        .modal-content {
            border-radius: 16px;
            border: none;
        }

        .modal-header {
            border-bottom: 1px solid #e5e7eb;
            padding: 1.5rem;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            border-top: 1px solid #e5e7eb;
            padding: 1.5rem;
        }

        /* Alerts */
        .alert {
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: none;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        /* Replies */
        .reply-item {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-color);
        }

        .reply-item.internal {
            border-left-color: var(--warning-color);
            background: rgba(245, 158, 11, 0.05);
        }

        .reply-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .reply-author {
            font-weight: 600;
            color: var(--dark-color);
        }

        .reply-time {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .reply-content {
            color: #4b5563;
            line-height: 1.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .content-card {
                padding: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-group {
                flex-direction: column;
            }
            
            .ticket-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .ticket-footer {
                flex-direction: column;
                gap: 1rem;
                align-items: start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">
                <i class="fas fa-headset" style="color: var(--primary-color);"></i>
                Support Center
            </h1>
            <p class="dashboard-subtitle">Manage support tickets and customer assistance</p>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $ticket_stats['total']; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?php echo $ticket_stats['open']; ?></div>
                <div class="stat-label">Open Tickets</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?php echo $ticket_stats['in_progress']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?php echo $ticket_stats['closed']; ?></div>
                <div class="stat-label">Closed Tickets</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="row">
                <div class="col-md-12">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">
                            <i class="fas fa-filter me-2"></i>
                            Filter Tickets
                        </h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTicketModal">
                            <i class="fas fa-plus me-2"></i>
                            Create Ticket
                        </button>
                    </div>
                    <form method="GET" action="">
                        <div class="filter-group">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="answered" <?php echo $status_filter === 'answered' ? 'selected' : ''; ?>>Answered</option>
                                    <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select">
                                    <option value="">All Priority</option>
                                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Assigned To</label>
                                <select name="assigned_to" class="form-select">
                                    <option value="">Anyone</option>
                                    <?php foreach ($admin_users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo $assigned_filter == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search me-2"></i>
                                    Apply Filters
                                </button>
                            </div>
                            <div class="form-group">
                                <a href="support.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>
                                    Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Ticket List -->
        <div class="ticket-list">
            <?php if (!empty($tickets)): ?>
                <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-item" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                        <div class="ticket-header">
                            <div>
                                <div class="ticket-subject">
                                    #<?php echo $ticket['id']; ?> - <?php echo htmlspecialchars($ticket['subject']); ?>
                                </div>
                                <div class="ticket-meta">
                                    <span><i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($ticket['created_by_name']); ?></span>
                                    <span><i class="fas fa-calendar me-1"></i> <?php echo date('M j, Y H:i', strtotime($ticket['created_at'])); ?></span>
                                    <?php if ($ticket['assigned_to_name']): ?>
                                        <span><i class="fas fa-user-check me-1"></i> <?php echo htmlspecialchars($ticket['assigned_to_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <span class="badge badge-<?php echo $ticket['priority']; ?> me-2"><?php echo $ticket['priority']; ?></span>
                                <span class="badge badge-<?php echo str_replace('_', '-', $ticket['status']); ?>"><?php echo str_replace('_', ' ', $ticket['status']); ?></span>
                            </div>
                        </div>
                        <div class="ticket-description">
                            <?php echo substr(strip_tags($ticket['description']), 0, 150) . '...'; ?>
                        </div>
                        <div class="ticket-footer">
                            <div class="ticket-meta">
                                <span><i class="fas fa-folder me-1"></i> <?php echo ucfirst($ticket['category']); ?></span>
                                <?php if ($ticket['updated_at'] !== $ticket['created_at']): ?>
                                    <span><i class="fas fa-clock me-1"></i> Updated <?php echo timeAgo($ticket['updated_at']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); viewTicket(<?php echo $ticket['id']; ?>)">
                                    <i class="fas fa-eye me-1"></i>
                                    View
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No tickets found</h5>
                    <p class="text-muted">Create your first support ticket to get started</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTicketModal">
                        <i class="fas fa-plus me-2"></i>
                        Create Ticket
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create Ticket Modal -->
    <div class="modal fade" id="createTicketModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>
                        Create Support Ticket
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_ticket">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="subject" class="form-label">Subject *</label>
                                    <input type="text" class="form-control" id="subject" name="subject" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select name="priority" class="form-select" id="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category</label>
                                    <select name="category" class="form-select" id="category">
                                        <option value="general">General</option>
                                        <option value="technical">Technical</option>
                                        <option value="billing">Billing</option>
                                        <option value="account">Account</option>
                                        <option value="feature">Feature Request</option>
                                        <option value="bug">Bug Report</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="assigned_to" class="form-label">Assign To</label>
                                    <select name="assigned_to" class="form-select" id="assigned_to">
                                        <option value="0">Unassigned</option>
                                        <?php foreach ($admin_users as $user): ?>
                                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            Create Ticket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Ticket Modal -->
    <div class="modal fade" id="viewTicketModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-ticket-alt me-2"></i>
                        <span id="viewTicketTitle">Ticket Details</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="viewTicketContent">
                        <!-- Ticket content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // View ticket function
        function viewTicket(ticketId) {
            fetch('support.php?action=view_ticket&ticket_id=' + ticketId)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('viewTicketContent').innerHTML = html;
                    const modal = new bootstrap.Modal(document.getElementById('viewTicketModal'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Error loading ticket:', error);
                    alert('Error loading ticket details');
                });
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Real-time updates (polling for new tickets)
        setInterval(function() {
            // This would typically check for new tickets via AJAX
            console.log('Checking for new tickets...');
        }, 30000); // Check every 30 seconds

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + N for new ticket
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                const modal = new bootstrap.Modal(document.getElementById('createTicketModal'));
                modal.show();
            }
        });

        // Form validation
        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(function(field) {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields');
                }
            });
        });
    </script>
</body>
</html>

<?php
// Helper function to calculate time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } else {
        return floor($diff / 86400) . ' days ago';
    }
}
?>

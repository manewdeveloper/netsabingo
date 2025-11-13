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
$active_section = 'getting-started';

// Handle documentation actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_document':
            try {
                $title = sanitizeInput($_POST['title'] ?? '');
                $content = $_POST['content'] ?? '';
                $category = sanitizeInput($_POST['category'] ?? '');
                $tags = sanitizeInput($_POST['tags'] ?? '');
                
                if (empty($title) || empty($content)) {
                    throw new Exception('Title and content are required');
                }
                
                // Add document to database
                $conn = getConnection();
                $stmt = $conn->prepare("INSERT INTO admin_documents (title, content, category, tags, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->bind_param("ssssi", $title, $content, $category, $tags, $currentUser['id']);
                $stmt->execute();
                
                $message = "Document added successfully!";
                $message_type = 'success';
                
                // Log document addition
                logAdminActivity($currentUser['id'], 'document_added', "Added document: $title");
                
            } catch (Exception $e) {
                $message = "Error adding document: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'update_document':
            try {
                $id = intval($_POST['id'] ?? 0);
                $title = sanitizeInput($_POST['title'] ?? '');
                $content = $_POST['content'] ?? '';
                $category = sanitizeInput($_POST['category'] ?? '');
                $tags = sanitizeInput($_POST['tags'] ?? '');
                
                if ($id <= 0 || empty($title) || empty($content)) {
                    throw new Exception('Invalid document data');
                }
                
                // Update document in database
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE admin_documents SET title = ?, content = ?, category = ?, tags = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ssssii", $title, $content, $category, $tags, $currentUser['id'], $id);
                $stmt->execute();
                
                $message = "Document updated successfully!";
                $message_type = 'success';
                
                // Log document update
                logAdminActivity($currentUser['id'], 'document_updated', "Updated document: $title");
                
            } catch (Exception $e) {
                $message = "Error updating document: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'delete_document':
            try {
                $id = intval($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('Invalid document ID');
                }
                
                // Get document title for logging
                $conn = getConnection();
                $stmt = $conn->prepare("SELECT title FROM admin_documents WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $document = $result->fetch_assoc();
                
                // Delete document
                $stmt = $conn->prepare("DELETE FROM admin_documents WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                $message = "Document deleted successfully!";
                $message_type = 'success';
                
                // Log document deletion
                logAdminActivity($currentUser['id'], 'document_deleted', "Deleted document: " . ($document['title'] ?? 'Unknown'));
                
            } catch (Exception $e) {
                $message = "Error deleting document: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
    }
}

// Get documents from database
function getDocuments($category = null, $search = null) {
    $conn = getConnection();
    $sql = "SELECT d.*, u.username as created_by_name FROM admin_documents d LEFT JOIN users u ON d.created_by = u.id WHERE 1=1";
    $params = [];
    $types = "";
    
    if ($category) {
        $sql .= " AND d.category = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if ($search) {
        $sql .= " AND (d.title LIKE ? OR d.content LIKE ? OR d.tags LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "sss";
    }
    
    $sql .= " ORDER BY d.updated_at DESC";
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $documents = [];
    while ($row = $result->fetch_assoc()) {
        $documents[] = $row;
    }
    return $documents;
}

// Get document categories
function getDocumentCategories() {
    return [
        'getting-started' => 'Getting Started',
        'user-management' => 'User Management',
        'games' => 'Games & Cards',
        'payments' => 'Payments & Wallets',
        'security' => 'Security',
        'maintenance' => 'Maintenance',
        'api' => 'API Documentation',
        'troubleshooting' => 'Troubleshooting'
    ];
}

// Get documents for display
$category = $_GET['category'] ?? null;
$search = $_GET['search'] ?? null;
$documents = getDocuments($category, $search);
$categories = getDocumentCategories();

// Static documentation content
$static_docs = [
    'getting-started' => [
        [
            'title' => 'Welcome to NetSa Bingo Admin',
            'content' => 'This comprehensive guide will help you navigate and manage the NetSa Bingo platform effectively.',
            'icon' => 'fas fa-home'
        ],
        [
            'title' => 'Dashboard Overview',
            'content' => 'The dashboard provides a complete overview of your platform including user statistics, revenue metrics, and system health.',
            'icon' => 'fas fa-tachometer-alt'
        ],
        [
            'title' => 'Navigation Guide',
            'content' => 'Learn how to navigate through different sections of the admin panel efficiently.',
            'icon' => 'fas fa-compass'
        ]
    ],
    'user-management' => [
        [
            'title' => 'User Registration',
            'content' => 'Complete guide on how users register and get verified on the platform.',
            'icon' => 'fas fa-user-plus'
        ],
        [
            'title' => 'Managing User Accounts',
            'content' => 'Learn how to view, edit, and manage user accounts including status changes and role assignments.',
            'icon' => 'fas fa-users-cog'
        ],
        [
            'title' => 'Wallet Management',
            'content' => 'Understanding how user wallets work and how to manage balances and transactions.',
            'icon' => 'fas fa-wallet'
        ]
    ],
    'games' => [
        [
            'title' => 'Game Creation',
            'content' => 'Step-by-step guide on creating and configuring new bingo games.',
            'icon' => 'fas fa-gamepad'
        ],
        [
            'title' => 'Card Management',
            'content' => 'Learn how to generate, distribute, and manage bingo cards.',
            'icon' => 'fas fa-id-card'
        ],
        [
            'title' => 'Game Monitoring',
            'content' => 'Monitor active games, track player participation, and manage game sessions.',
            'icon' => 'fas fa-chart-line'
        ]
    ],
    'payments' => [
        [
            'title' => 'Deposit Processing',
            'content' => 'Complete guide on processing user deposits and managing payment methods.',
            'icon' => 'fas fa-plus-circle'
        ],
        [
            'title' => 'Withdrawal Management',
            'content' => 'Learn how to process withdrawal requests and manage payment approvals.',
            'icon' => 'fas fa-minus-circle'
        ],
        [
            'title' => 'Transaction History',
            'content' => 'Understanding and managing the complete transaction history of all users.',
            'icon' => 'fas fa-history'
        ]
    ],
    'security' => [
        [
            'title' => 'Security Best Practices',
            'content' => 'Essential security practices to keep your platform and users safe.',
            'icon' => 'fas fa-shield-alt'
        ],
        [
            'title' => 'Access Control',
            'content' => 'Managing admin access, roles, and permissions effectively.',
            'icon' => 'fas fa-key'
        ],
        [
            'title' => 'Audit Logs',
            'content' => 'Understanding and monitoring admin activity logs for security purposes.',
            'icon' => 'fas fa-clipboard-list'
        ]
    ],
    'maintenance' => [
        [
            'title' => 'Maintenance Mode',
            'content' => 'How to properly use maintenance mode for updates and repairs.',
            'icon' => 'fas fa-tools'
        ],
        [
            'title' => 'Backup Procedures',
            'content' => 'Complete guide on creating and managing system backups.',
            'icon' => 'fas fa-database'
        ],
        [
            'title' => 'System Updates',
            'content' => 'Best practices for updating system components and maintaining stability.',
            'icon' => 'fas fa-sync-alt'
        ]
    ],
    'api' => [
        [
            'title' => 'API Authentication',
            'content' => 'Understanding API authentication methods and security protocols.',
            'icon' => 'fas fa-lock'
        ],
        [
            'title' => 'Available Endpoints',
            'content' => 'Complete list of available API endpoints and their usage.',
            'icon' => 'fas fa-plug'
        ],
        [
            'title' => 'Integration Examples',
            'content' => 'Code examples and integration patterns for common use cases.',
            'icon' => 'fas fa-code'
        ]
    ],
    'troubleshooting' => [
        [
            'title' => 'Common Issues',
            'content' => 'Solutions to common issues and problems you may encounter.',
            'icon' => 'fas fa-exclamation-triangle'
        ],
        [
            'title' => 'Error Codes',
            'content' => 'Complete reference of error codes and their meanings.',
            'icon' => 'fas fa-bug'
        ],
        [
            'title' => 'Performance Optimization',
            'content' => 'Tips and techniques for optimizing system performance.',
            'icon' => 'fas fa-tachometer-alt'
        ]
    ]
];

// Get current section
$active_section = $_GET['section'] ?? 'getting-started';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation - NetSa Bingo Admin</title>
    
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

        /* Documentation Sidebar */
        .doc-sidebar {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .doc-nav {
            list-style: none;
            padding: 0;
        }

        .doc-nav-item {
            margin-bottom: 0.5rem;
        }

        .doc-nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: #6b7280;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .doc-nav-link:hover {
            background: rgba(99, 102, 241, 0.05);
            color: var(--primary-color);
        }

        .doc-nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        /* Documentation Content */
        .doc-content {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .doc-section {
            margin-bottom: 3rem;
        }

        .doc-section-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .doc-article {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
        }

        .doc-article-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .doc-article-title i {
            color: var(--primary-color);
        }

        .doc-article-content {
            color: #4b5563;
            line-height: 1.6;
        }

        /* Search */
        .search-box {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .quick-action-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            background: white;
            color: #6b7280;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quick-action-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-1px);
        }

        /* Document List */
        .document-list {
            margin-top: 2rem;
        }

        .document-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.2s ease;
        }

        .document-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .document-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .document-meta {
            display: flex;
            gap: 1rem;
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.75rem;
        }

        .document-excerpt {
            color: #4b5563;
            line-height: 1.5;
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

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .content-card {
                padding: 1.5rem;
            }
            
            .doc-sidebar {
                padding: 1rem;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .quick-action-btn {
                width: 100%;
                justify-content: center;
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
                <i class="fas fa-book" style="color: var(--primary-color);"></i>
                Documentation
            </h1>
            <p class="dashboard-subtitle">Comprehensive guides and documentation for managing NetSa Bingo</p>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Documentation Sidebar -->
            <div class="col-lg-3">
                <div class="doc-sidebar">
                    <h5 class="mb-3">
                        <i class="fas fa-list me-2"></i>
                        Documentation
                    </h5>
                    <ul class="doc-nav">
                        <?php foreach ($categories as $key => $label): ?>
                            <li class="doc-nav-item">
                                <a href="?section=<?php echo $key; ?>" class="doc-nav-link <?php echo $active_section === $key ? 'active' : ''; ?>">
                                    <i class="fas fa-<?php echo getSectionIcon($key); ?>"></i>
                                    <?php echo $label; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <hr class="my-3">
                    
                    <h6 class="mb-3">
                        <i class="fas fa-tools me-2"></i>
                        Quick Actions
                    </h6>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="printDocumentation()">
                            <i class="fas fa-print me-2"></i>
                            Print Guide
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="downloadPDF()">
                            <i class="fas fa-download me-2"></i>
                            Download PDF
                        </button>
                    </div>
                </div>
            </div>

            <!-- Documentation Content -->
            <div class="col-lg-9">
                <!-- Search Bar -->
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Search documentation..." id="searchInput">
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="#" class="quick-action-btn">
                        <i class="fas fa-video"></i>
                        Video Tutorials
                    </a>
                    <a href="#" class="quick-action-btn">
                        <i class="fas fa-comments"></i>
                        Live Chat Support
                    </a>
                    <a href="support.php" class="quick-action-btn">
                        <i class="fas fa-ticket-alt"></i>
                        Create Support Ticket
                    </a>
                    <a href="faq.php" class="quick-action-btn">
                        <i class="fas fa-question-circle"></i>
                        View FAQ
                    </a>
                </div>

                <!-- Documentation Content -->
                <div class="doc-content">
                    <?php if (isset($static_docs[$active_section])): ?>
                        <div class="doc-section">
                            <h2 class="doc-section-title">
                                <?php echo $categories[$active_section]; ?>
                            </h2>
                            
                            <?php foreach ($static_docs[$active_section] as $article): ?>
                                <div class="doc-article">
                                    <h3 class="doc-article-title">
                                        <i class="<?php echo $article['icon']; ?>"></i>
                                        <?php echo $article['title']; ?>
                                    </h3>
                                    <div class="doc-article-content">
                                        <?php echo $article['content']; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Custom Documents -->
                    <?php if (!empty($documents)): ?>
                        <div class="document-list">
                            <h3 class="doc-section-title">
                                <i class="fas fa-folder-open me-2"></i>
                                Custom Documents
                            </h3>
                            
                            <?php foreach ($documents as $doc): ?>
                                <div class="document-item">
                                    <h4 class="document-title">
                                        <?php echo htmlspecialchars($doc['title']); ?>
                                    </h4>
                                    <div class="document-meta">
                                        <span><i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($doc['created_by_name']); ?></span>
                                        <span><i class="fas fa-calendar me-1"></i> <?php echo date('M j, Y', strtotime($doc['updated_at'])); ?></span>
                                        <span><i class="fas fa-folder me-1"></i> <?php echo $categories[$doc['category']] ?? $doc['category']; ?></span>
                                    </div>
                                    <div class="document-excerpt">
                                        <?php echo substr(strip_tags($doc['content']), 0, 200) . '...'; ?>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-primary btn-sm" onclick="viewDocument(<?php echo $doc['id']; ?>)">
                                            <i class="fas fa-eye me-2"></i>
                                            View Document
                                        </button>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="editDocument(<?php echo $doc['id']; ?>)">
                                            <i class="fas fa-edit me-2"></i>
                                            Edit
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Getting Started Overview -->
                    <?php if ($active_section === 'getting-started'): ?>
                        <div class="doc-section">
                            <h2 class="doc-section-title">
                                <i class="fas fa-rocket me-2"></i>
                                Getting Started Quick Guide
                            </h2>
                            
                            <div class="doc-article">
                                <h3 class="doc-article-title">
                                    <i class="fas fa-check-circle"></i>
                                    5-Minute Setup Checklist
                                </h3>
                                <div class="doc-article-content">
                                    <ol>
                                        <li><strong>Verify Database Connection:</strong> Ensure your database is properly configured</li>
                                        <li><strong>Set Admin Password:</strong> Change the default admin password</li>
                                        <li><strong>Configure Basic Settings:</strong> Update site name, email, and contact info</li>
                                        <li><strong>Test Payment System:</strong> Verify deposit and withdrawal functionality</li>
                                        <li><strong>Create Backup:</strong> Set up automated backup system</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="doc-article">
                                <h3 class="doc-article-title">
                                    <i class="fas fa-tachometer-alt"></i>
                                    Dashboard Navigation
                                </h3>
                                <div class="doc-article-content">
                                    <p>The admin dashboard is organized into several key sections:</p>
                                    <ul>
                                        <li><strong>Dashboard:</strong> Overview of platform statistics and metrics</li>
                                        <li><strong>Users:</strong> Manage user accounts, roles, and permissions</li>
                                        <li><strong>Games:</strong> Create and manage bingo games and cards</li>
                                        <li><strong>Payments:</strong> Process deposits, withdrawals, and transactions</li>
                                        <li><strong>Reports:</strong> View detailed analytics and reports</li>
                                        <li><strong>Settings:</strong> Configure system-wide settings</li>
                                        <li><strong>Maintenance:</strong> Manage maintenance mode and backups</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const articles = document.querySelectorAll('.doc-article, .document-item');
            
            articles.forEach(function(article) {
                const text = article.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    article.style.display = 'block';
                } else {
                    article.style.display = 'none';
                }
            });
        });

        // View document function
        function viewDocument(id) {
            // This would typically open a modal or navigate to document view
            window.open('view_document.php?id=' + id, '_blank');
        }

        // Edit document function
        function editDocument(id) {
            // This would typically open an edit modal
            window.location.href = 'edit_document.php?id=' + id;
        }

        // Print documentation
        function printDocumentation() {
            window.print();
        }

        // Download PDF function
        function downloadPDF() {
            // This would generate and download a PDF
            alert('PDF download functionality would be implemented here.');
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K for search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
            
            // Escape to clear search
            if (e.key === 'Escape') {
                document.getElementById('searchInput').value = '';
                document.getElementById('searchInput').dispatchEvent(new Event('input'));
            }
        });

        // Smooth scroll for navigation
        document.querySelectorAll('.doc-nav-link').forEach(function(link) {
            link.addEventListener('click', function(e) {
                // Add smooth transition effect
                document.querySelector('.doc-content').style.opacity = '0.5';
                setTimeout(function() {
                    document.querySelector('.doc-content').style.opacity = '1';
                }, 300);
            });
        });
    </script>
</body>
</html>

<?php
// Helper function to get section icon
function getSectionIcon($section) {
    $icons = [
        'getting-started' => 'home',
        'user-management' => 'users',
        'games' => 'gamepad',
        'payments' => 'credit-card',
        'security' => 'shield-alt',
        'maintenance' => 'tools',
        'api' => 'code',
        'troubleshooting' => 'wrench'
    ];
    return $icons[$section] ?? 'file';
}
?>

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
$active_category = 'general';

// Handle FAQ actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_faq':
            try {
                $question = sanitizeInput($_POST['question'] ?? '');
                $answer = $_POST['answer'] ?? '';
                $category = sanitizeInput($_POST['category'] ?? 'general');
                $order_index = intval($_POST['order_index'] ?? 0);
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                
                if (empty($question) || empty($answer)) {
                    throw new Exception('Question and answer are required');
                }
                
                // Add FAQ to database
                $conn = getConnection();
                $stmt = $conn->prepare("INSERT INTO faqs (question, answer, category, order_index, is_featured, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->bind_param("sssiii", $question, $answer, $category, $order_index, $is_featured, $currentUser['id']);
                $stmt->execute();
                
                $message = "FAQ added successfully!";
                $message_type = 'success';
                
                // Log FAQ addition
                logAdminActivity($currentUser['id'], 'faq_added', "Added FAQ: $question");
                
            } catch (Exception $e) {
                $message = "Error adding FAQ: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'update_faq':
            try {
                $id = intval($_POST['id'] ?? 0);
                $question = sanitizeInput($_POST['question'] ?? '');
                $answer = $_POST['answer'] ?? '';
                $category = sanitizeInput($_POST['category'] ?? '');
                $order_index = intval($_POST['order_index'] ?? 0);
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                
                if ($id <= 0 || empty($question) || empty($answer)) {
                    throw new Exception('Invalid FAQ data');
                }
                
                // Update FAQ in database
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE faqs SET question = ?, answer = ?, category = ?, order_index = ?, is_featured = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("sssiiii", $question, $answer, $category, $order_index, $is_featured, $currentUser['id'], $id);
                $stmt->execute();
                
                $message = "FAQ updated successfully!";
                $message_type = 'success';
                
                // Log FAQ update
                logAdminActivity($currentUser['id'], 'faq_updated', "Updated FAQ: $question");
                
            } catch (Exception $e) {
                $message = "Error updating FAQ: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'delete_faq':
            try {
                $id = intval($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('Invalid FAQ ID');
                }
                
                // Get FAQ question for logging
                $conn = getConnection();
                $stmt = $conn->prepare("SELECT question FROM faqs WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $faq = $result->fetch_assoc();
                
                // Delete FAQ
                $stmt = $conn->prepare("DELETE FROM faqs WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                $message = "FAQ deleted successfully!";
                $message_type = 'success';
                
                // Log FAQ deletion
                logAdminActivity($currentUser['id'], 'faq_deleted', "Deleted FAQ: " . ($faq['question'] ?? 'Unknown'));
                
            } catch (Exception $e) {
                $message = "Error deleting FAQ: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'toggle_featured':
            try {
                $id = intval($_POST['id'] ?? 0);
                $is_featured = intval($_POST['is_featured'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('Invalid FAQ ID');
                }
                
                // Toggle featured status
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE faqs SET is_featured = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ii", $is_featured, $id);
                $stmt->execute();
                
                $message = "FAQ featured status updated!";
                $message_type = 'success';
                
            } catch (Exception $e) {
                $message = "Error updating FAQ: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
    }
}

// Functions for FAQ management
function getFAQs($category = null, $featured = null, $search = null) {
    $conn = getConnection();
    $sql = "SELECT f.*, u.username as created_by_name FROM faqs f LEFT JOIN users u ON f.created_by = u.id WHERE 1=1";
    $params = [];
    $types = "";
    
    if ($category) {
        $sql .= " AND f.category = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if ($featured !== null) {
        $sql .= " AND f.is_featured = ?";
        $params[] = $featured;
        $types .= "i";
    }
    
    if ($search) {
        $sql .= " AND (f.question LIKE ? OR f.answer LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "ss";
    }
    
    $sql .= " ORDER BY f.category, f.order_index, f.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $faqs = [];
    while ($row = $result->fetch_assoc()) {
        $faqs[] = $row;
    }
    return $faqs;
}

function getFAQById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT f.*, u.username as created_by_name FROM faqs f LEFT JOIN users u ON f.created_by = u.id WHERE f.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getFAQCategories() {
    return [
        'general' => 'General',
        'account' => 'Account & Security',
        'payments' => 'Payments & Deposits',
        'games' => 'Games & Cards',
        'technical' => 'Technical Issues',
        'billing' => 'Billing & Refunds',
        'features' => 'Features & Updates',
        'troubleshooting' => 'Troubleshooting'
    ];
}

// Get FAQs for display
$category_filter = $_GET['category'] ?? null;
$featured_filter = $_GET['featured'] ?? null;
$search_filter = $_GET['search'] ?? null;
$faqs = getFAQs($category_filter, $featured_filter, $search_filter);
$categories = getFAQCategories();

// Get current category for display
$active_category = $_GET['category'] ?? 'general';

// Static FAQ content for initial setup
$static_faqs = [
    'general' => [
        [
            'question' => 'What is NetSa Bingo?',
            'answer' => 'NetSa Bingo is Ethiopia\'s premier online bingo platform that offers exciting games, secure payments, and a vibrant community of players.'
        ],
        [
            'question' => 'How do I get started?',
            'answer' => 'Simply register an account, make a deposit, and start playing! Our platform is designed to be user-friendly and intuitive.'
        ],
        [
            'question' => 'Is NetSa Bingo legal?',
            'answer' => 'Yes, NetSa Bingo operates legally in Ethiopia with proper licensing and regulatory compliance.'
        ]
    ],
    'account' => [
        [
            'question' => 'How do I reset my password?',
            'answer' => 'Click on the "Forgot Password" link on the login page and follow the instructions sent to your email.'
        ],
        [
            'question' => 'How can I update my profile information?',
            'answer' => 'Navigate to the Profile section in your account dashboard where you can update your personal information and preferences.'
        ],
        [
            'question' => 'Is my account secure?',
            'answer' => 'Yes, we use industry-standard encryption and security measures to protect your account and personal information.'
        ]
    ],
    'payments' => [
        [
            'question' => 'What payment methods are accepted?',
            'answer' => 'We accept various payment methods including bank transfers, mobile money, and other local payment options.'
        ],
        [
            'question' => 'How long do deposits take to process?',
            'answer' => 'Deposits are typically processed instantly, but some methods may take up to 24 hours for verification.'
        ],
        [
            'question' => 'What is the minimum deposit amount?',
            'answer' => 'The minimum deposit amount is 10 ETB, but this may vary based on your chosen payment method.'
        ]
    ],
    'games' => [
        [
            'question' => 'How do I play bingo?',
            'answer' => 'Purchase cards, wait for the game to start, and mark off numbers as they are called. Complete patterns to win!'
        ],
        [
            'question' => 'What are the different game types?',
            'answer' => 'We offer various bingo game types including 75-ball, 90-ball, and special pattern games with different prizes.'
        ],
        [
            'question' => 'How are winners determined?',
            'answer' => 'Winners are automatically determined when a player completes the required pattern first. Our system ensures fair play.'
        ]
    ],
    'technical' => [
        [
            'question' => 'What browsers are supported?',
            'answer' => 'We support all modern browsers including Chrome, Firefox, Safari, and Edge. For the best experience, use the latest version.'
        ],
        [
            'question' => 'Why is the game running slowly?',
            'answer' => 'Slow performance can be due to internet connection, browser cache, or device performance. Try clearing your cache or using a different browser.'
        ],
        [
            'question' => 'Can I play on mobile devices?',
            'answer' => 'Yes, NetSa Bingo is fully optimized for mobile devices and works on both iOS and Android platforms.'
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - NetSa Bingo Admin</title>
    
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

        /* FAQ Sidebar */
        .faq-sidebar {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .faq-nav {
            list-style: none;
            padding: 0;
        }

        .faq-nav-item {
            margin-bottom: 0.5rem;
        }

        .faq-nav-link {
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

        .faq-nav-link:hover {
            background: rgba(99, 102, 241, 0.05);
            color: var(--primary-color);
        }

        .faq-nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        /* FAQ Content */
        .faq-content {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .faq-section {
            margin-bottom: 3rem;
        }

        .faq-section-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e5e7eb;
        }

        /* FAQ Items */
        .faq-item {
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            transition: all 0.2s ease;
        }

        .faq-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .faq-item.featured {
            border-left: 4px solid var(--warning-color);
            background: rgba(245, 158, 11, 0.05);
        }

        .faq-question {
            padding: 1.5rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--dark-color);
            transition: all 0.2s ease;
        }

        .faq-question:hover {
            background: rgba(99, 102, 241, 0.05);
        }

        .faq-question i {
            color: var(--primary-color);
            transition: transform 0.2s ease;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0 1.5rem 1.5rem;
            color: #4b5563;
            line-height: 1.6;
            display: none;
        }

        .faq-item.active .faq-answer {
            display: block;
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

        /* Stats */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-item {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 0.5rem;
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

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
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

        /* Featured Badge */
        .featured-badge {
            background: var(--warning-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 0.5rem;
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
            
            .faq-sidebar {
                padding: 1rem;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .quick-action-btn {
                width: 100%;
                justify-content: center;
            }
            
            .stats-row {
                grid-template-columns: 1fr;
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
                <i class="fas fa-question-circle" style="color: var(--primary-color);"></i>
                Frequently Asked Questions
            </h1>
            <p class="dashboard-subtitle">Manage and organize frequently asked questions for users</p>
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
        <div class="stats-row">
            <div class="stat-item">
                <div class="stat-value"><?php echo count($faqs); ?></div>
                <div class="stat-label">Total FAQs</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo count(array_filter($faqs, function($faq) { return $faq['is_featured']; })); ?></div>
                <div class="stat-label">Featured</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo count($categories); ?></div>
                <div class="stat-label">Categories</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo count(getFAQs(null, null, null)); ?></div>
                <div class="stat-label">Search Results</div>
            </div>
        </div>

        <div class="row">
            <!-- FAQ Sidebar -->
            <div class="col-lg-3">
                <div class="faq-sidebar">
                    <h5 class="mb-3">
                        <i class="fas fa-list me-2"></i>
                        Categories
                    </h5>
                    <ul class="faq-nav">
                        <li class="faq-nav-item">
                            <a href="?category=all" class="faq-nav-link <?php echo !$category_filter || $category_filter === 'all' ? 'active' : ''; ?>">
                                <i class="fas fa-globe"></i>
                                All Categories
                            </a>
                        </li>
                        <li class="faq-nav-item">
                            <a href="?featured=1" class="faq-nav-link <?php echo $featured_filter === '1' ? 'active' : ''; ?>">
                                <i class="fas fa-star"></i>
                                Featured Only
                            </a>
                        </li>
                        <?php foreach ($categories as $key => $label): ?>
                            <li class="faq-nav-item">
                                <a href="?category=<?php echo $key; ?>" class="faq-nav-link <?php echo $category_filter === $key ? 'active' : ''; ?>">
                                    <i class="fas fa-<?php echo getCategoryIcon($key); ?>"></i>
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
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFAQModal">
                            <i class="fas fa-plus me-2"></i>
                            Add FAQ
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportFAQs()">
                            <i class="fas fa-download me-2"></i>
                            Export FAQs
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="printFAQs()">
                            <i class="fas fa-print me-2"></i>
                            Print FAQs
                        </button>
                    </div>
                </div>
            </div>

            <!-- FAQ Content -->
            <div class="col-lg-9">
                <!-- Search Bar -->
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Search FAQs..." id="searchInput" value="<?php echo htmlspecialchars($search_filter ?? ''); ?>">
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFAQModal">
                        <i class="fas fa-plus"></i>
                        Add New FAQ
                    </button>
                    <a href="support.php" class="quick-action-btn">
                        <i class="fas fa-headset"></i>
                        Support Center
                    </a>
                    <a href="documentation.php" class="quick-action-btn">
                        <i class="fas fa-book"></i>
                        Documentation
                    </a>
                    <button type="button" class="quick-action-btn" onclick="toggleEditMode()">
                        <i class="fas fa-edit"></i>
                        Edit Mode
                    </button>
                </div>

                <!-- FAQ Content -->
                <div class="faq-content">
                    <?php if ($category_filter && isset($static_faqs[$category_filter])): ?>
                        <div class="faq-section">
                            <h2 class="faq-section-title">
                                <?php echo $categories[$category_filter]; ?>
                            </h2>
                            
                            <?php foreach ($static_faqs[$category_filter] as $index => $faq): ?>
                                <div class="faq-item" onclick="toggleFAQ(this)">
                                    <div class="faq-question">
                                        <span>
                                            <?php echo htmlspecialchars($faq['question']); ?>
                                            <?php if ($index === 0): ?>
                                                <span class="featured-badge">Featured</span>
                                            <?php endif; ?>
                                        </span>
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-answer">
                                        <?php echo htmlspecialchars($faq['answer']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Database FAQs -->
                    <?php if (!empty($faqs)): ?>
                        <div class="faq-section">
                            <h2 class="faq-section-title">
                                <i class="fas fa-database me-2"></i>
                                Custom FAQs
                                <?php if ($category_filter): ?>
                                    - <?php echo $categories[$category_filter] ?? $category_filter; ?>
                                <?php endif; ?>
                            </h2>
                            
                            <?php foreach ($faqs as $faq): ?>
                                <div class="faq-item <?php echo $faq['is_featured'] ? 'featured' : ''; ?>" id="faq-<?php echo $faq['id']; ?>">
                                    <div class="faq-question" onclick="toggleFAQ(this)">
                                        <span>
                                            <?php echo htmlspecialchars($faq['question']); ?>
                                            <?php if ($faq['is_featured']): ?>
                                                <span class="featured-badge">Featured</span>
                                            <?php endif; ?>
                                        </span>
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-answer">
                                        <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                                        <div class="mt-3 d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editFAQ(<?php echo $faq['id']; ?>)">
                                                <i class="fas fa-edit me-1"></i>
                                                Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="toggleFeatured(<?php echo $faq['id']; ?>, <?php echo $faq['is_featured'] ? '0' : '1'; ?>)">
                                                <i class="fas fa-star me-1"></i>
                                                <?php echo $faq['is_featured'] ? 'Unfeature' : 'Feature'; ?>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteFAQ(<?php echo $faq['id']; ?>)">
                                                <i class="fas fa-trash me-1"></i>
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No FAQs found</h5>
                            <p class="text-muted">Create your first FAQ to get started</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFAQModal">
                                <i class="fas fa-plus me-2"></i>
                                Add FAQ
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Add FAQ Modal -->
    <div class="modal fade" id="addFAQModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>
                        Add New FAQ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_faq">
                        <div class="mb-3">
                            <label for="question" class="form-label">Question *</label>
                            <input type="text" class="form-control" id="question" name="question" required>
                        </div>
                        <div class="mb-3">
                            <label for="answer" class="form-label">Answer *</label>
                            <textarea class="form-control" id="answer" name="answer" rows="5" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category</label>
                                    <select name="category" class="form-select" id="category">
                                        <?php foreach ($categories as $key => $label): ?>
                                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="order_index" class="form-label">Order Index</label>
                                    <input type="number" class="form-control" id="order_index" name="order_index" value="0" min="0">
                                    <div class="form-text">Lower numbers appear first</div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured">
                                <label class="form-check-label" for="is_featured">
                                    <strong>Featured FAQ</strong>
                                    <br><small class="text-muted">Show this FAQ prominently</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            Add FAQ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle FAQ answer
        function toggleFAQ(element) {
            const faqItem = element.parentElement;
            faqItem.classList.toggle('active');
        }

        // Edit FAQ function
        function editFAQ(id) {
            // This would typically open an edit modal with pre-filled data
            window.location.href = 'edit_faq.php?id=' + id;
        }

        // Toggle featured status
        function toggleFeatured(id, isFeatured) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="toggle_featured">
                <input type="hidden" name="id" value="${id}">
                <input type="hidden" name="is_featured" value="${isFeatured}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        // Delete FAQ function
        function deleteFAQ(id) {
            if (confirm('Are you sure you want to delete this FAQ?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_faq">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const faqItems = document.querySelectorAll('.faq-item');
            
            faqItems.forEach(function(item) {
                const text = item.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Export FAQs function
        function exportFAQs() {
            // This would generate and download a CSV/JSON file
            alert('FAQ export functionality would be implemented here.');
        }

        // Print FAQs function
        function printFAQs() {
            window.print();
        }

        // Toggle edit mode
        let editMode = false;
        function toggleEditMode() {
            editMode = !editMode;
            const buttons = document.querySelectorAll('.faq-answer .btn');
            buttons.forEach(function(btn) {
                btn.style.display = editMode ? 'inline-flex' : 'none';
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

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K for search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
            
            // Ctrl/Cmd + N for new FAQ
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                const modal = new bootstrap.Modal(document.getElementById('addFAQModal'));
                modal.show();
            }
            
            // Escape to clear search
            if (e.key === 'Escape') {
                document.getElementById('searchInput').value = '';
                document.getElementById('searchInput').dispatchEvent(new Event('input'));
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

        // Initialize - hide edit buttons by default
        document.addEventListener('DOMContentLoaded', function() {
            toggleEditMode();
        });
    </script>
</body>
</html>

<?php
// Helper function to get category icon
function getCategoryIcon($category) {
    $icons = [
        'general' => 'globe',
        'account' => 'user',
        'payments' => 'credit-card',
        'games' => 'gamepad',
        'technical' => 'cog',
        'billing' => 'file-invoice',
        'features' => 'star',
        'troubleshooting' => 'wrench'
    ];
    return $icons[$category] ?? 'question';
}
?>

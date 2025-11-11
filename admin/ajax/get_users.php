<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $conn = getConnection();
        
        $stmt = $conn->prepare("
            SELECT id, username, email, role, created_at 
            FROM users 
            WHERE status = 'active' 
            ORDER BY username ASC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
        echo json_encode(['success' => true, 'users' => $users]);
        
    } catch (Exception $e) {
        error_log("Get users error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to fetch users']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

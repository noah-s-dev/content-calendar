<?php
// Common functions for Content Calendar CMS

// Include configuration
require_once __DIR__ . '/../config/config.php';

// Include security configuration
require_once __DIR__ . '/../config/security.php';

// Start session if not already started
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Check if user is logged in
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    startSession();
    // Check both possible session keys for backward compatibility
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') ||
           (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// Redirect to login if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect('index.php');
    }
}

// Get current user information
function getCurrentUser() {
    startSession();
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, username, email, full_name, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return null;
    }
}

// Sanitize input data
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Generate CSRF token
function generateCSRFToken() {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Format date for display
function formatDate($date, $format = 'M j, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

// Format datetime for display
function formatDateTime($datetime, $format = 'M j, Y g:i A') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

// Get content type by ID
function getContentType($id) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM content_types WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error getting content type: " . $e->getMessage());
        return null;
    }
}

// Get all content types
function getAllContentTypes() {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SELECT * FROM content_types ORDER BY name");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting content types: " . $e->getMessage());
        return [];
    }
}

// Get content entries for a specific date range
function getContentByDateRange($startDate, $endDate, $userId = null) {
    try {
        $pdo = getDBConnection();
        $sql = "SELECT * FROM content_calendar_view WHERE publish_date BETWEEN ? AND ?";
        $params = [$startDate, $endDate];
        
        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY publish_date, publish_time";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting content by date range: " . $e->getMessage());
        return [];
    }
}

// Get content statistics
function getContentStats($userId = null) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("CALL GetContentStats(?)");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error getting content stats: " . $e->getMessage());
        return [
            'total_content' => 0,
            'draft_count' => 0,
            'scheduled_count' => 0,
            'published_count' => 0,
            'today_count' => 0,
            'week_count' => 0
        ];
    }
}

// Create content entry
function createContentEntry($data) {
    try {
        $pdo = getDBConnection();
        $sql = "INSERT INTO content_entries (user_id, content_type_id, title, description, content_url, 
                publish_date, publish_time, status, priority, notes, tags) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $data['user_id'],
            $data['content_type_id'],
            $data['title'],
            $data['description'],
            $data['content_url'],
            $data['publish_date'],
            $data['publish_time'],
            $data['status'],
            $data['priority'],
            $data['notes'],
            $data['tags']
        ]);
        
        return $result ? $pdo->lastInsertId() : false;
    } catch (Exception $e) {
        error_log("Error creating content entry: " . $e->getMessage());
        return false;
    }
}

// Update content entry
function updateContentEntry($id, $data) {
    try {
        $pdo = getDBConnection();
        $sql = "UPDATE content_entries SET 
                content_type_id = ?, title = ?, description = ?, content_url = ?,
                publish_date = ?, publish_time = ?, status = ?, priority = ?, notes = ?, tags = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            $data['content_type_id'],
            $data['title'],
            $data['description'],
            $data['content_url'],
            $data['publish_date'],
            $data['publish_time'],
            $data['status'],
            $data['priority'],
            $data['notes'],
            $data['tags'],
            $id
        ]);
    } catch (Exception $e) {
        error_log("Error updating content entry: " . $e->getMessage());
        return false;
    }
}

// Delete content entry
function deleteContentEntry($id, $userId = null) {
    try {
        $pdo = getDBConnection();
        $sql = "DELETE FROM content_entries WHERE id = ?";
        $params = [$id];
        
        // If not admin, only allow deletion of own content
        if ($userId && !isAdmin()) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (Exception $e) {
        error_log("Error deleting content entry: " . $e->getMessage());
        return false;
    }
}

// Get content entry by ID
function getContentEntry($id, $userId = null) {
    try {
        $pdo = getDBConnection();
        $sql = "SELECT * FROM content_calendar_view WHERE id = ?";
        $params = [$id];
        
        // If not admin, only allow viewing own content
        if ($userId && !isAdmin()) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error getting content entry: " . $e->getMessage());
        return null;
    }
}

// Generate pagination links
function generatePagination($currentPage, $totalPages, $baseUrl) {
    $pagination = '';
    
    if ($totalPages <= 1) {
        return $pagination;
    }
    
    $pagination .= '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($currentPage > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . ($currentPage - 1) . '">Previous</a></li>';
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $currentPage) ? ' active' : '';
        $pagination .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . '&page=' . $i . '">' . $i . '</a></li>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $pagination .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . ($currentPage + 1) . '">Next</a></li>';
    }
    
    $pagination .= '</ul></nav>';
    
    return $pagination;
}

// Log user activity
function logActivity($userId, $action, $details = '') {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (Exception $e) {
        error_log("Error logging activity: " . $e->getMessage());
    }
}

// Show success message
function showSuccessMessage($message) {
    startSession();
    $_SESSION['success_message'] = $message;
}

// Show error message
function showErrorMessage($message) {
    startSession();
    $_SESSION['error_message'] = $message;
}

// Get and clear flash messages
function getFlashMessages() {
    startSession();
    $messages = [];
    
    if (isset($_SESSION['success_message'])) {
        $messages['success'] = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
    }
    
    if (isset($_SESSION['error_message'])) {
        $messages['error'] = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
    }
    
    return $messages;
}
?>


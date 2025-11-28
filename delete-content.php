<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentId = intval($_POST['content_id'] ?? 0);
    
    if (!$contentId) {
        showErrorMessage('Invalid content ID.');
        redirect('content.php');
    }
    
    // Check if content exists and user has permission
    $content = getContentEntry($contentId, $currentUser['id']);
    
    if (!$content) {
        showErrorMessage('Content not found or you do not have permission to delete it.');
        redirect('content.php');
    }
    
    // Delete the content
    if (deleteContentEntry($contentId, $currentUser['id'])) {
        showSuccessMessage('Content entry deleted successfully.');
    } else {
        showErrorMessage('Failed to delete content entry. Please try again.');
    }
} else {
    showErrorMessage('Invalid request method.');
}

redirect('content.php');
?>


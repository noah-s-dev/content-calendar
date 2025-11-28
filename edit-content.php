<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();
$contentTypes = getAllContentTypes();
$error = '';
$success = '';

// Get content ID from URL
$contentId = intval($_GET['id'] ?? 0);

if (!$contentId) {
    showErrorMessage('Invalid content ID.');
    redirect('content.php');
}

// Get content entry
$content = getContentEntry($contentId, $currentUser['id']);

if (!$content) {
    showErrorMessage('Content not found or you do not have permission to edit it.');
    redirect('content.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'content_type_id' => sanitizeInput($_POST['content_type_id'] ?? ''),
        'title' => sanitizeInput($_POST['title'] ?? ''),
        'description' => sanitizeInput($_POST['description'] ?? ''),
        'content_url' => sanitizeInput($_POST['content_url'] ?? ''),
        'publish_date' => sanitizeInput($_POST['publish_date'] ?? ''),
        'publish_time' => sanitizeInput($_POST['publish_time'] ?? '09:00'),
        'status' => sanitizeInput($_POST['status'] ?? 'draft'),
        'priority' => sanitizeInput($_POST['priority'] ?? 'medium'),
        'notes' => sanitizeInput($_POST['notes'] ?? ''),
        'tags' => sanitizeInput($_POST['tags'] ?? '')
    ];
    
    // Validation
    if (empty($data['title'])) {
        $error = 'Title is required.';
    } elseif (empty($data['content_type_id'])) {
        $error = 'Content type is required.';
    } elseif (empty($data['publish_date'])) {
        $error = 'Publish date is required.';
    } elseif (strtotime($data['publish_date']) === false) {
        $error = 'Invalid publish date format.';
    } else {
        if (updateContentEntry($contentId, $data)) {
            showSuccessMessage('Content entry updated successfully!');
            redirect('content.php');
        } else {
            $error = 'Failed to update content entry. Please try again.';
        }
    }
}

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = 'Edit Content';
$page_header = 'Edit Content';
$page_subtitle = 'Update content details and scheduling information.';
$page_actions = '<a href="view-content.php?id=' . $content['id'] . '" class="btn btn-outline-secondary"><i class="fas fa-eye me-2"></i>View Content</a>';

// Include header
include 'includes/header.php';
?>

    <div class="container-fluid mt-4">
        <!-- Flash Messages -->
        <?php if (isset($messages['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($messages['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($messages['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($messages['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">
                            <i class="fas fa-edit me-2"></i>Edit Content
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="title" class="form-label">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($_POST['title'] ?? $content['title']); ?>" 
                                           placeholder="Enter content title" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="content_type_id" class="form-label">Content Type *</label>
                                    <select class="form-select" id="content_type_id" name="content_type_id" required>
                                        <option value="">Select Type</option>
                                        <?php foreach ($contentTypes as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" 
                                                    <?php echo (($_POST['content_type_id'] ?? $content['content_type_id']) == $type['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Brief description of the content"><?php echo htmlspecialchars($_POST['description'] ?? $content['description']); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content_url" class="form-label">Content URL</label>
                                <input type="url" class="form-control" id="content_url" name="content_url" 
                                       value="<?php echo htmlspecialchars($_POST['content_url'] ?? $content['content_url']); ?>" 
                                       placeholder="https://example.com/content">
                                <div class="form-text">URL where the content will be published (optional)</div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="publish_date" class="form-label">Publish Date *</label>
                                    <input type="date" class="form-control" id="publish_date" name="publish_date" 
                                           value="<?php echo htmlspecialchars($_POST['publish_date'] ?? $content['publish_date']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="publish_time" class="form-label">Publish Time</label>
                                    <input type="time" class="form-control" id="publish_time" name="publish_time" 
                                           value="<?php echo htmlspecialchars($_POST['publish_time'] ?? $content['publish_time']); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="draft" <?php echo ($_POST['status'] ?? $content['status']) === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                        <option value="scheduled" <?php echo ($_POST['status'] ?? $content['status']) === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                        <option value="published" <?php echo ($_POST['status'] ?? $content['status']) === 'published' ? 'selected' : ''; ?>>Published</option>
                                        <option value="cancelled" <?php echo ($_POST['status'] ?? $content['status']) === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="low" <?php echo ($_POST['priority'] ?? $content['priority']) === 'low' ? 'selected' : ''; ?>>Low</option>
                                        <option value="medium" <?php echo ($_POST['priority'] ?? $content['priority']) === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="high" <?php echo ($_POST['priority'] ?? $content['priority']) === 'high' ? 'selected' : ''; ?>>High</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo htmlspecialchars($_POST['tags'] ?? $content['tags']); ?>" 
                                       placeholder="tag1, tag2, tag3">
                                <div class="form-text">Separate tags with commas</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="Additional notes or instructions"><?php echo htmlspecialchars($_POST['notes'] ?? $content['notes']); ?></textarea>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="content.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Content
                                </a>
                                
                                <div>
                                    <a href="view-content.php?id=<?php echo $content['id']; ?>" class="btn btn-outline-info me-2">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Content
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Content History -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Content Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Created:</strong> <?php echo formatDateTime($content['created_at']); ?></p>
                                <p><strong>Last Updated:</strong> <?php echo formatDateTime($content['updated_at']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Author:</strong> <?php echo htmlspecialchars($content['author_name']); ?></p>
                                <p><strong>Content ID:</strong> #<?php echo $content['id']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Include footer
include 'includes/footer.php';
?>


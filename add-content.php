<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();
$contentTypes = getAllContentTypes();
$error = '';
$success = '';

// Pre-select content type if provided in URL
$selectedTypeId = $_GET['type'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'user_id' => $currentUser['id'],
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
        $contentId = createContentEntry($data);
        
        if ($contentId) {
            showSuccessMessage('Content entry created successfully!');
            redirect('content.php');
        } else {
            $error = 'Failed to create content entry. Please try again.';
        }
    }
}

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = 'Add Content';
$page_header = 'Add New Content';
$page_subtitle = 'Create and schedule new content for your calendar.';
$page_actions = '<a href="content.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Content</a>';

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
                            <i class="fas fa-plus me-2"></i>Add New Content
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
                                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                                           placeholder="Enter content title" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="content_type_id" class="form-label">Content Type *</label>
                                    <select class="form-select" id="content_type_id" name="content_type_id" required>
                                        <option value="">Select Type</option>
                                        <?php foreach ($contentTypes as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" 
                                                    <?php echo ($selectedTypeId == $type['id'] || ($_POST['content_type_id'] ?? '') == $type['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Brief description of the content"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content_url" class="form-label">Content URL</label>
                                <input type="url" class="form-control" id="content_url" name="content_url" 
                                       value="<?php echo htmlspecialchars($_POST['content_url'] ?? ''); ?>" 
                                       placeholder="https://example.com/content">
                                <div class="form-text">URL where the content will be published (optional)</div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="publish_date" class="form-label">Publish Date *</label>
                                    <input type="date" class="form-control" id="publish_date" name="publish_date" 
                                           value="<?php echo htmlspecialchars($_POST['publish_date'] ?? date('Y-m-d')); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="publish_time" class="form-label">Publish Time</label>
                                    <input type="time" class="form-control" id="publish_time" name="publish_time" 
                                           value="<?php echo htmlspecialchars($_POST['publish_time'] ?? '09:00'); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="draft" <?php echo ($_POST['status'] ?? 'draft') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                        <option value="scheduled" <?php echo ($_POST['status'] ?? '') === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                        <option value="published" <?php echo ($_POST['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="low" <?php echo ($_POST['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option>
                                        <option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>" 
                                       placeholder="tag1, tag2, tag3">
                                <div class="form-text">Separate tags with commas</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="Additional notes or instructions"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="content.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Content
                                </a>
                                
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save Content
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Include footer
include 'includes/footer.php';
?>


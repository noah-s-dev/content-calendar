<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();

// Get content ID from URL
$contentId = intval($_GET['id'] ?? 0);

if (!$contentId) {
    showErrorMessage('Invalid content ID.');
    redirect('content.php');
}

// Get content entry
$content = getContentEntry($contentId, $currentUser['id']);

if (!$content) {
    showErrorMessage('Content not found or you do not have permission to view it.');
    redirect('content.php');
}

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = htmlspecialchars($content['title']);
$page_header = 'Content Details';
$page_subtitle = 'View detailed information about this content entry.';
$page_actions = '<a href="edit-content.php?id=' . $content['id'] . '" class="btn btn-primary"><i class="fas fa-edit me-2"></i>Edit Content</a>';

// Include header
include 'includes/header.php';
?>

    <div class="container mt-4">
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

        <div class="row">
            <div class="col-lg-8">
                <!-- Content Details -->
                <div class="card">
                    <div class="card-header" style="background-color: <?php echo $content['type_color']; ?>; color: white;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><?php echo htmlspecialchars($content['title']); ?></h3>
                                <span class="badge bg-light text-dark">
                                    <?php echo htmlspecialchars($content['content_type']); ?>
                                </span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-<?php 
                                    echo $content['status'] === 'published' ? 'success' : 
                                        ($content['status'] === 'scheduled' ? 'info' : 'warning'); 
                                ?> fs-6">
                                    <?php echo ucfirst($content['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($content['description']): ?>
                            <div class="mb-4">
                                <h5>Description</h5>
                                <p class="text-muted"><?php echo nl2br(htmlspecialchars($content['description'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fas fa-calendar me-2"></i>Publish Date</h6>
                                <p><?php echo formatDate($content['publish_date'], 'l, F j, Y'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-clock me-2"></i>Publish Time</h6>
                                <p><?php echo $content['publish_time'] !== '00:00:00' ? date('g:i A', strtotime($content['publish_time'])) : 'Not specified'; ?></p>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fas fa-flag me-2"></i>Priority</h6>
                                <span class="badge bg-<?php 
                                    echo $content['priority'] === 'high' ? 'danger' : 
                                        ($content['priority'] === 'medium' ? 'warning' : 'secondary'); 
                                ?> fs-6">
                                    <?php echo ucfirst($content['priority']); ?>
                                </span>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-user me-2"></i>Author</h6>
                                <p><?php echo htmlspecialchars($content['author_name']); ?></p>
                            </div>
                        </div>

                        <?php if ($content['content_url']): ?>
                            <div class="mb-4">
                                <h6><i class="fas fa-link me-2"></i>Content URL</h6>
                                <a href="<?php echo htmlspecialchars($content['content_url']); ?>" 
                                   target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-external-link-alt me-1"></i>
                                    <?php echo htmlspecialchars($content['content_url']); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($content['tags']): ?>
                            <div class="mb-4">
                                <h6><i class="fas fa-tags me-2"></i>Tags</h6>
                                <div>
                                    <?php 
                                    $tags = explode(',', $content['tags']);
                                    foreach ($tags as $tag): 
                                        $tag = trim($tag);
                                        if ($tag):
                                    ?>
                                        <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($content['notes']): ?>
                            <div class="mb-4">
                                <h6><i class="fas fa-sticky-note me-2"></i>Notes</h6>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($content['notes'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted">
                                    <i class="fas fa-plus me-1"></i>Created: <?php echo formatDateTime($content['created_at']); ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-edit me-1"></i>Updated: <?php echo formatDateTime($content['updated_at']); ?>
                                </small>
                            </div>
                            <div>
                                <a href="edit-content.php?id=<?php echo $content['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-edit me-1"></i>Edit Content
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="edit-content.php?id=<?php echo $content['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-edit me-1"></i>Edit Content
                            </a>
                            
                            <?php if ($content['status'] === 'draft'): ?>
                                <form method="POST" action="edit-content.php?id=<?php echo $content['id']; ?>" class="d-inline">
                                    <input type="hidden" name="status" value="scheduled">
                                    <input type="hidden" name="content_type_id" value="<?php echo $content['content_type_id']; ?>">
                                    <input type="hidden" name="title" value="<?php echo htmlspecialchars($content['title']); ?>">
                                    <input type="hidden" name="description" value="<?php echo htmlspecialchars($content['description']); ?>">
                                    <input type="hidden" name="content_url" value="<?php echo htmlspecialchars($content['content_url']); ?>">
                                    <input type="hidden" name="publish_date" value="<?php echo $content['publish_date']; ?>">
                                    <input type="hidden" name="publish_time" value="<?php echo $content['publish_time']; ?>">
                                    <input type="hidden" name="priority" value="<?php echo $content['priority']; ?>">
                                    <input type="hidden" name="notes" value="<?php echo htmlspecialchars($content['notes']); ?>">
                                    <input type="hidden" name="tags" value="<?php echo htmlspecialchars($content['tags']); ?>">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-calendar-check me-1"></i>Schedule Content
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($content['status'] === 'scheduled'): ?>
                                <form method="POST" action="edit-content.php?id=<?php echo $content['id']; ?>" class="d-inline">
                                    <input type="hidden" name="status" value="published">
                                    <input type="hidden" name="content_type_id" value="<?php echo $content['content_type_id']; ?>">
                                    <input type="hidden" name="title" value="<?php echo htmlspecialchars($content['title']); ?>">
                                    <input type="hidden" name="description" value="<?php echo htmlspecialchars($content['description']); ?>">
                                    <input type="hidden" name="content_url" value="<?php echo htmlspecialchars($content['content_url']); ?>">
                                    <input type="hidden" name="publish_date" value="<?php echo $content['publish_date']; ?>">
                                    <input type="hidden" name="publish_time" value="<?php echo $content['publish_time']; ?>">
                                    <input type="hidden" name="priority" value="<?php echo $content['priority']; ?>">
                                    <input type="hidden" name="notes" value="<?php echo htmlspecialchars($content['notes']); ?>">
                                    <input type="hidden" name="tags" value="<?php echo htmlspecialchars($content['tags']); ?>">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-check-circle me-1"></i>Mark as Published
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <a href="add-content.php?type=<?php echo $content['content_type_id']; ?>&date=<?php echo $content['publish_date']; ?>" 
                               class="btn btn-outline-primary">
                                <i class="fas fa-copy me-1"></i>Duplicate Content
                            </a>
                            
                            <button type="button" class="btn btn-outline-danger" 
                                    onclick="deleteContent(<?php echo $content['id']; ?>)">
                                <i class="fas fa-trash me-1"></i>Delete Content
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-compass me-2"></i>Navigation
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="content.php" class="btn btn-outline-secondary">
                                <i class="fas fa-list me-1"></i>All Content
                            </a>
                            <a href="calendar.php?month=<?php echo date('n', strtotime($content['publish_date'])); ?>&year=<?php echo date('Y', strtotime($content['publish_date'])); ?>" 
                               class="btn btn-outline-secondary">
                                <i class="fas fa-calendar me-1"></i>View in Calendar
                            </a>
                            <a href="content.php?type=<?php echo $content['content_type_id']; ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-filter me-1"></i>Similar Content
                            </a>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                            </a>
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


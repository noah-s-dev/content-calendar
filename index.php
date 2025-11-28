<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();
$stats = getContentStats($currentUser['id']);

// Get upcoming content (next 7 days)
$today = date('Y-m-d');
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$upcomingContent = getContentByDateRange($today, $nextWeek, $currentUser['id']);

// Get recent content (last 30 days)
$lastMonth = date('Y-m-d', strtotime('-30 days'));
$recentContent = getContentByDateRange($lastMonth, $today, $currentUser['id']);

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = 'Dashboard';
$page_header = 'Dashboard';
$page_subtitle = 'Welcome back! Here\'s an overview of your content calendar.';
$page_actions = '<a href="add-content.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add New Content</a>';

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

        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-gradient-primary text-white">
                    <div class="card-body">
                        <h2 class="mb-1">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h2>
                        <p class="mb-0">Here's your content overview for today.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-file-alt fa-2x mb-2"></i>
                        <h3 class="stats-number"><?php echo $stats['total_content']; ?></h3>
                        <p class="mb-0">Total Content</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card bg-warning text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-edit fa-2x mb-2"></i>
                        <h3 class="stats-number"><?php echo $stats['draft_count']; ?></h3>
                        <p class="mb-0">Drafts</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h3 class="stats-number"><?php echo $stats['scheduled_count']; ?></h3>
                        <p class="mb-0">Scheduled</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h3 class="stats-number"><?php echo $stats['published_count']; ?></h3>
                        <p class="mb-0">Published</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Upcoming Content -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-day me-2"></i>Upcoming Content (Next 7 Days)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($upcomingContent)): ?>
                            <p class="text-muted mb-0">No upcoming content scheduled.</p>
                            <a href="add-content.php" class="btn btn-primary btn-sm mt-2">
                                <i class="fas fa-plus me-1"></i>Add Content
                            </a>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($upcomingContent, 0, 5) as $content): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start">
                                        <div class="ms-2 me-auto">
                                            <div class="fw-bold"><?php echo htmlspecialchars($content['title']); ?></div>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo formatDate($content['publish_date']); ?>
                                                <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($content['content_type']); ?></span>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php 
                                            echo $content['status'] === 'published' ? 'success' : 
                                                ($content['status'] === 'scheduled' ? 'info' : 'warning'); 
                                        ?> rounded-pill">
                                            <?php echo ucfirst($content['status']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($upcomingContent) > 5): ?>
                                <div class="text-center mt-3">
                                    <a href="content.php" class="btn btn-outline-primary btn-sm">View All</a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="add-content.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add New Content
                            </a>
                            <a href="calendar.php" class="btn btn-outline-primary">
                                <i class="fas fa-calendar me-2"></i>View Calendar
                            </a>
                            <a href="content.php?status=draft" class="btn btn-outline-warning">
                                <i class="fas fa-edit me-2"></i>Review Drafts
                            </a>
                            <a href="content.php?status=scheduled" class="btn btn-outline-info">
                                <i class="fas fa-clock me-2"></i>Scheduled Content
                            </a>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">Content Types</h6>
                        <div class="row">
                            <?php 
                            $contentTypes = getAllContentTypes();
                            foreach (array_slice($contentTypes, 0, 4) as $type): 
                            ?>
                                <div class="col-6 mb-2">
                                    <a href="add-content.php?type=<?php echo $type['id']; ?>" 
                                       class="btn btn-outline-secondary btn-sm w-100">
                                        <span class="badge me-1" style="background-color: <?php echo $type['color']; ?>;">&nbsp;</span>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Content Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentContent)): ?>
                            <p class="text-muted mb-0">No recent content activity.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Publish Date</th>
                                            <th>Status</th>
                                            <th>Priority</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($recentContent, 0, 10) as $content): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($content['title']); ?></strong>
                                                    <?php if ($content['description']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($content['description'], 0, 50)) . '...'; ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: <?php echo $content['type_color']; ?>;">
                                                        <?php echo htmlspecialchars($content['content_type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($content['publish_date']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $content['status'] === 'published' ? 'success' : 
                                                            ($content['status'] === 'scheduled' ? 'info' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($content['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $content['priority'] === 'high' ? 'danger' : 
                                                            ($content['priority'] === 'medium' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($content['priority']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="edit-content.php?id=<?php echo $content['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (count($recentContent) > 10): ?>
                                <div class="text-center">
                                    <a href="content.php" class="btn btn-outline-primary">View All Content</a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Include footer
include 'includes/footer.php';
?>


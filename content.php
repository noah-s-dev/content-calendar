<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();
$contentTypes = getAllContentTypes();

// Pagination settings
$itemsPerPage = 10;
$currentPage = max(1, intval($_GET['page'] ?? 1));
$offset = ($currentPage - 1) * $itemsPerPage;

// Filter parameters
$statusFilter = sanitizeInput($_GET['status'] ?? '');
$typeFilter = sanitizeInput($_GET['type'] ?? '');
$priorityFilter = sanitizeInput($_GET['priority'] ?? '');
$searchQuery = sanitizeInput($_GET['search'] ?? '');
$sortBy = sanitizeInput($_GET['sort'] ?? 'publish_date');
$sortOrder = sanitizeInput($_GET['order'] ?? 'ASC');

// Build WHERE clause
$whereConditions = [];
$params = [];

// User filter (non-admin users can only see their own content)
if (!isAdmin()) {
    $whereConditions[] = "user_id = ?";
    $params[] = $currentUser['id'];
}

if ($statusFilter) {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $whereConditions[] = "content_type_id = ?";
    $params[] = $typeFilter;
}

if ($priorityFilter) {
    $whereConditions[] = "priority = ?";
    $params[] = $priorityFilter;
}

if ($searchQuery) {
    $whereConditions[] = "(title LIKE ? OR description LIKE ? OR tags LIKE ?)";
    $searchTerm = "%$searchQuery%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Valid sort columns
$validSortColumns = ['title', 'publish_date', 'status', 'priority', 'content_type', 'created_at'];
if (!in_array($sortBy, $validSortColumns)) {
    $sortBy = 'publish_date';
}

$validSortOrders = ['ASC', 'DESC'];
if (!in_array($sortOrder, $validSortOrders)) {
    $sortOrder = 'ASC';
}

try {
    $pdo = getDBConnection();
    
    // Get total count for pagination
    $countSql = "SELECT COUNT(*) FROM content_calendar_view $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);
    
    // Get content entries
    $sql = "SELECT * FROM content_calendar_view $whereClause ORDER BY $sortBy $sortOrder LIMIT $itemsPerPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contentEntries = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching content: " . $e->getMessage());
    $contentEntries = [];
    $totalItems = 0;
    $totalPages = 0;
}

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = 'Content';
$page_header = 'Content Management';
$page_subtitle = 'Manage and organize all your content entries in one place.';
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

        <!-- Header -->
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-file-alt me-2"></i>Content Management</h2>
                <p class="text-muted">Manage your scheduled content entries</p>
            </div>
            <div class="col-md-6 text-end">
                <a href="add-content.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Add New Content
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($searchQuery); ?>" 
                               placeholder="Search title, description, tags...">
                    </div>
                    
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="scheduled" <?php echo $statusFilter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                            <option value="published" <?php echo $statusFilter === 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <?php foreach ($contentTypes as $type): ?>
                                <option value="<?php echo $type['id']; ?>" 
                                        <?php echo $typeFilter == $type['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label for="priority" class="form-label">Priority</label>
                        <select class="form-select" id="priority" name="priority">
                            <option value="">All Priorities</option>
                            <option value="low" <?php echo $priorityFilter === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo $priorityFilter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo $priorityFilter === 'high' ? 'selected' : ''; ?>>High</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label for="sort" class="form-label">Sort By</label>
                        <select class="form-select" id="sort" name="sort">
                            <option value="publish_date" <?php echo $sortBy === 'publish_date' ? 'selected' : ''; ?>>Publish Date</option>
                            <option value="title" <?php echo $sortBy === 'title' ? 'selected' : ''; ?>>Title</option>
                            <option value="status" <?php echo $sortBy === 'status' ? 'selected' : ''; ?>>Status</option>
                            <option value="priority" <?php echo $sortBy === 'priority' ? 'selected' : ''; ?>>Priority</option>
                            <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Created Date</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label for="order" class="form-label">Order</label>
                        <select class="form-select" id="order" name="order">
                            <option value="ASC" <?php echo $sortOrder === 'ASC' ? 'selected' : ''; ?>>ASC</option>
                            <option value="DESC" <?php echo $sortOrder === 'DESC' ? 'selected' : ''; ?>>DESC</option>
                        </select>
                    </div>
                    
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Filter
                        </button>
                        <a href="content.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Content List -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Content Entries (<?php echo $totalItems; ?> total)</h5>
                <div class="btn-group btn-group-sm" role="group">
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['view' => 'list'])); ?>" 
                       class="btn btn-outline-primary <?php echo ($_GET['view'] ?? 'list') === 'list' ? 'active' : ''; ?>">
                        <i class="fas fa-list"></i>
                    </a>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['view' => 'grid'])); ?>" 
                       class="btn btn-outline-primary <?php echo ($_GET['view'] ?? '') === 'grid' ? 'active' : ''; ?>">
                        <i class="fas fa-th"></i>
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($contentEntries)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No content entries found</h5>
                        <p class="text-muted">Start by creating your first content entry.</p>
                        <a href="add-content.php" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Add Content
                        </a>
                    </div>
                <?php else: ?>
                    <?php if (($_GET['view'] ?? 'list') === 'grid'): ?>
                        <!-- Grid View -->
                        <div class="row">
                            <?php foreach ($contentEntries as $content): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header" style="background-color: <?php echo $content['type_color']; ?>; color: white;">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($content['content_type']); ?></h6>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($content['title']); ?></h6>
                                            <?php if ($content['description']): ?>
                                                <p class="card-text text-muted small">
                                                    <?php echo htmlspecialchars(substr($content['description'], 0, 100)) . '...'; ?>
                                                </p>
                                            <?php endif; ?>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i><?php echo formatDate($content['publish_date']); ?>
                                                </small>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="badge bg-<?php 
                                                        echo $content['status'] === 'published' ? 'success' : 
                                                            ($content['status'] === 'scheduled' ? 'info' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($content['status']); ?>
                                                    </span>
                                                    <span class="badge bg-<?php 
                                                        echo $content['priority'] === 'high' ? 'danger' : 
                                                            ($content['priority'] === 'medium' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($content['priority']); ?>
                                                    </span>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit-content.php?id=<?php echo $content['id']; ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="view-content.php?id=<?php echo $content['id']; ?>" 
                                                       class="btn btn-outline-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- List View -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'title', 'order' => $sortBy === 'title' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" 
                                               class="text-decoration-none">
                                                Title
                                                <?php if ($sortBy === 'title'): ?>
                                                    <i class="fas fa-sort-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>Type</th>
                                        <th>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'publish_date', 'order' => $sortBy === 'publish_date' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" 
                                               class="text-decoration-none">
                                                Publish Date
                                                <?php if ($sortBy === 'publish_date'): ?>
                                                    <i class="fas fa-sort-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <?php if (isAdmin()): ?>
                                            <th>Author</th>
                                        <?php endif; ?>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contentEntries as $content): ?>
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
                                            <td>
                                                <?php echo formatDate($content['publish_date']); ?>
                                                <?php if ($content['publish_time'] !== '00:00:00'): ?>
                                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($content['publish_time'])); ?></small>
                                                <?php endif; ?>
                                            </td>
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
                                            <?php if (isAdmin()): ?>
                                                <td>
                                                    <small><?php echo htmlspecialchars($content['author_name']); ?></small>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view-content.php?id=<?php echo $content['id']; ?>" 
                                                       class="btn btn-outline-info" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="edit-content.php?id=<?php echo $content['id']; ?>" 
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="deleteContent(<?php echo $content['id']; ?>)" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Content pagination" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($currentPage > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $currentPage - 1])); ?>">
                                            Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                                    <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($currentPage < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $currentPage + 1])); ?>">
                                            Next
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php
// Include footer
include 'includes/footer.php';
?>


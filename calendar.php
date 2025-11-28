<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$currentUser = getCurrentUser();
$contentTypes = getAllContentTypes();

// Get current month and year from URL parameters
$currentMonth = intval($_GET['month'] ?? date('n'));
$currentYear = intval($_GET['year'] ?? date('Y'));

// Validate month and year
if ($currentMonth < 1 || $currentMonth > 12) {
    $currentMonth = date('n');
}
if ($currentYear < 2020 || $currentYear > 2030) {
    $currentYear = date('Y');
}

// Calculate first and last day of the month
$firstDay = mktime(0, 0, 0, $currentMonth, 1, $currentYear);
$lastDay = mktime(0, 0, 0, $currentMonth + 1, 0, $currentYear);
$daysInMonth = date('t', $firstDay);
$startDayOfWeek = date('w', $firstDay); // 0 = Sunday

// Calculate previous and next month
$prevMonth = $currentMonth - 1;
$prevYear = $currentYear;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $currentMonth + 1;
$nextYear = $currentYear;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

// Get content for the current month
$startDate = date('Y-m-01', $firstDay);
$endDate = date('Y-m-t', $firstDay);
$monthContent = getContentByDateRange($startDate, $endDate, isAdmin() ? null : $currentUser['id']);

// Group content by date
$contentByDate = [];
foreach ($monthContent as $content) {
    $date = $content['publish_date'];
    if (!isset($contentByDate[$date])) {
        $contentByDate[$date] = [];
    }
    $contentByDate[$date][] = $content;
}

$messages = getFlashMessages();
?>
<?php
define('SECURE_ACCESS', true);

// Set page variables for header
$page_title = 'Calendar';
$page_header = 'Content Calendar';
$page_subtitle = 'Plan and visualize your content schedule across different time periods.';
$page_actions = '<a href="add-content.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Content</a>';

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

        <div class="row">
            <!-- Calendar -->
            <div class="col-lg-9">
                <div class="calendar-container">
                    <!-- Calendar Header -->
                    <div class="calendar-header">
                        <div class="d-flex align-items-center">
                            <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" 
                               class="btn btn-outline-primary me-3">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <h2 class="mb-0 me-3"><?php echo date('F Y', $firstDay); ?></h2>
                            <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" 
                               class="btn btn-outline-primary">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                        <div class="d-flex align-items-center">
                            <a href="calendar.php" class="btn btn-outline-secondary me-2">Today</a>
                            <a href="add-content.php" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Add Content
                            </a>
                        </div>
                    </div>

                    <!-- Calendar Grid -->
                    <div class="calendar-grid">
                        <!-- Day Headers -->
                        <div class="calendar-day-header">Sun</div>
                        <div class="calendar-day-header">Mon</div>
                        <div class="calendar-day-header">Tue</div>
                        <div class="calendar-day-header">Wed</div>
                        <div class="calendar-day-header">Thu</div>
                        <div class="calendar-day-header">Fri</div>
                        <div class="calendar-day-header">Sat</div>

                        <?php
                        // Add empty cells for days before the first day of the month
                        for ($i = 0; $i < $startDayOfWeek; $i++) {
                            echo '<div class="calendar-day other-month"></div>';
                        }

                        // Add days of the month
                        for ($day = 1; $day <= $daysInMonth; $day++) {
                            $currentDate = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
                            $isToday = $currentDate === date('Y-m-d');
                            $dayContent = $contentByDate[$currentDate] ?? [];
                            
                            $dayClass = 'calendar-day';
                            if ($isToday) {
                                $dayClass .= ' today';
                            }
                            
                            echo '<div class="' . $dayClass . '" data-date="' . $currentDate . '">';
                            echo '<div class="calendar-day-number">' . $day . '</div>';
                            
                            // Display content entries for this day
                            foreach (array_slice($dayContent, 0, 3) as $content) {
                                $contentClass = 'calendar-event';
                                echo '<div class="' . $contentClass . '" style="background-color: ' . $content['type_color'] . ';" 
                                          title="' . htmlspecialchars($content['title']) . ' (' . $content['content_type'] . ')" 
                                          onclick="viewContent(' . $content['id'] . ')">';
                                echo htmlspecialchars(substr($content['title'], 0, 20));
                                if (strlen($content['title']) > 20) echo '...';
                                echo '</div>';
                            }
                            
                            // Show "more" indicator if there are additional events
                            if (count($dayContent) > 3) {
                                echo '<div class="calendar-event-more">+' . (count($dayContent) - 3) . ' more</div>';
                            }
                            
                            echo '</div>';
                        }

                        // Add empty cells to complete the grid
                        $totalCells = $startDayOfWeek + $daysInMonth;
                        $remainingCells = 42 - $totalCells; // 6 rows × 7 days = 42 cells
                        for ($i = 0; $i < $remainingCells; $i++) {
                            echo '<div class="calendar-day other-month"></div>';
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-3">
                <!-- Quick Add -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus me-2"></i>Quick Add
                        </h5>
                    </div>
                    <div class="card-body">
                        <form action="add-content.php" method="GET">
                            <div class="mb-3">
                                <label for="quick-date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="quick-date" name="date" 
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="quick-type" class="form-label">Type</label>
                                <select class="form-select" id="quick-type" name="type">
                                    <option value="">Select Type</option>
                                    <?php foreach ($contentTypes as $type): ?>
                                        <option value="<?php echo $type['id']; ?>">
                                            <?php echo htmlspecialchars($type['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-1"></i>Add Content
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Content Types Legend -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-palette me-2"></i>Content Types
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($contentTypes as $type): ?>
                            <div class="d-flex align-items-center mb-2">
                                <div class="me-2" style="width: 16px; height: 16px; background-color: <?php echo $type['color']; ?>; border-radius: 3px;"></div>
                                <span class="small"><?php echo htmlspecialchars($type['name']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Month Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>This Month
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $monthStats = [
                            'total' => count($monthContent),
                            'draft' => 0,
                            'scheduled' => 0,
                            'published' => 0
                        ];
                        
                        foreach ($monthContent as $content) {
                            $monthStats[$content['status']]++;
                        }
                        ?>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="h4 text-primary"><?php echo $monthStats['total']; ?></div>
                                <small class="text-muted">Total</small>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="h4 text-warning"><?php echo $monthStats['draft']; ?></div>
                                <small class="text-muted">Drafts</small>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-info"><?php echo $monthStats['scheduled']; ?></div>
                                <small class="text-muted">Scheduled</small>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-success"><?php echo $monthStats['published']; ?></div>
                                <small class="text-muted">Published</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Modal -->
    <div class="modal fade" id="contentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Content Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View content details
        function viewContent(contentId) {
            // You can implement AJAX loading here
            window.location.href = 'view-content.php?id=' + contentId;
        }

        // Calendar day click handler
        document.querySelectorAll('.calendar-day').forEach(day => {
            day.addEventListener('click', function(e) {
                if (e.target === this || e.target.classList.contains('calendar-day-number')) {
                    const date = this.dataset.date;
                    if (date) {
                        window.location.href = 'add-content.php?date=' + date;
                    }
                }
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowLeft') {
                document.querySelector('.calendar-header .btn:first-child').click();
            } else if (e.key === 'ArrowRight') {
                document.querySelector('.calendar-header .btn:nth-child(3)').click();
            }
        });

        // Auto-fill date in quick add form when clicking on a calendar day
        document.querySelectorAll('.calendar-day[data-date]').forEach(day => {
            day.addEventListener('dblclick', function() {
                const date = this.dataset.date;
                document.getElementById('quick-date').value = date;
            });
        });
    </script>

    <style>
        .calendar-day-header {
            background-color: #f8f9fa;
            padding: 10px;
            text-align: center;
            font-weight: 600;
            border-bottom: 1px solid #dee2e6;
        }

        .calendar-day {
            min-height: 120px;
            padding: 8px;
            border: 1px solid #e9ecef;
            background: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .calendar-day:hover {
            background-color: #f8f9fa;
        }

        .calendar-day.other-month {
            background-color: #f8f9fa;
            color: #6c757d;
        }

        .calendar-day.today {
            background-color: #e3f2fd;
            border: 2px solid #2196f3;
        }

        .calendar-day-number {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .calendar-event {
            background: #007bff;
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.75rem;
            margin-bottom: 2px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .calendar-event:hover {
            transform: scale(1.05);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .calendar-event-more {
            font-size: 0.7rem;
            color: #6c757d;
            font-style: italic;
            margin-top: 2px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .calendar-day {
                min-height: 80px;
                padding: 4px;
            }
            
            .calendar-event {
                font-size: 0.65rem;
                padding: 1px 4px;
            }
            
            .calendar-day-number {
                font-size: 0.875rem;
            }
        }
    </style>

<?php
// Include footer
include 'includes/footer.php';
?>


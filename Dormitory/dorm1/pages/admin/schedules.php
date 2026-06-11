<?php
/**
 * Schedule Management Page - Admin
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

// Get admin information
$admin = $auth->getCurrentUser();
$db = Database::getInstance();

// Get admin's database ID for foreign key relationships
$adminData = $db->selectOne("SELECT id FROM admins WHERE user_id = ?", [$admin['id']]);
$adminDbId = $adminData ? $adminData['id'] : null;

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_schedule'])) {
        $wardenId = $_POST['warden_id'] ?? '';
        $shiftDate = $_POST['shift_date'] ?? '';
        $shiftType = $_POST['shift_type'] ?? '';
        $blockAssigned = $_POST['block_assigned'] ?? '';
        $notes = $_POST['notes'] ?? '';

        if (empty($wardenId) || empty($shiftDate) || empty($shiftType)) {
            $message = 'Warden, date, and shift type are required';
            $messageType = 'error';
        } elseif (!$adminDbId) {
            $message = 'Admin account not found. Please contact system administrator.';
            $messageType = 'error';
        } else {
            try {
                $db->execute(
                    "INSERT INTO warden_schedules (warden_id, shift_date, shift_type, block_assigned, notes, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$wardenId, $shiftDate, $shiftType, $blockAssigned, $notes, $adminDbId]
                );

                $message = 'Schedule created successfully!';
                $messageType = 'success';
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'unique_schedule') !== false) {
                    $message = 'This warden already has a schedule for the selected date';
                } else {
                    $message = 'Failed to create schedule: ' . $e->getMessage();
                }
                $messageType = 'error';
            }
        }
    } elseif (isset($_POST['update_schedule'])) {
        $scheduleId = $_POST['schedule_id'] ?? '';
        $shiftType = $_POST['shift_type'] ?? '';
        $blockAssigned = $_POST['block_assigned'] ?? '';
        $notes = $_POST['notes'] ?? '';

        try {
            $db->execute(
                "UPDATE warden_schedules SET shift_type = ?, block_assigned = ?, notes = ? WHERE id = ?",
                [$shiftType, $blockAssigned, $notes, $scheduleId]
            );

            $message = 'Schedule updated successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to update schedule: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif (isset($_POST['delete_schedule'])) {
        $scheduleId = $_POST['schedule_id'] ?? '';

        try {
            $db->execute("DELETE FROM warden_schedules WHERE id = ?", [$scheduleId]);
            $message = 'Schedule deleted successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to delete schedule: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$viewType = $_GET['view'] ?? 'calendar'; // calendar, list
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$wardenFilter = $_GET['warden'] ?? 'all';

// Get wardens for dropdown
$wardens = $db->select("
    SELECT w.id, u.first_name, u.last_name
    FROM wardens w
    JOIN users u ON w.user_id = u.id
    WHERE u.is_active = 1
    ORDER BY u.first_name, u.last_name
");

// Build query for schedules
$query = "
    SELECT ws.*,
           w.warden_id,
           u.first_name, u.last_name,
           CONCAT(u.first_name, ' ', u.last_name) as warden_name
    FROM warden_schedules ws
    JOIN wardens w ON ws.warden_id = w.id
    JOIN users u ON w.user_id = u.id
";

$params = [];

if ($wardenFilter !== 'all') {
    $query .= " WHERE ws.warden_id = ?";
    $params[] = $wardenFilter;
}

$query .= " ORDER BY ws.shift_date DESC, ws.shift_type ASC";

$schedules = $db->select($query, $params);

// Group schedules by date for calendar view
$schedulesByDate = [];
foreach ($schedules as $schedule) {
    $date = $schedule['shift_date'];
    if (!isset($schedulesByDate[$date])) {
        $schedulesByDate[$date] = [];
    }
    $schedulesByDate[$date][] = $schedule;
}

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_schedules,
        COUNT(DISTINCT warden_id) as wardens_scheduled,
        COUNT(CASE WHEN shift_date >= CURDATE() THEN 1 END) as upcoming_schedules,
        COUNT(DISTINCT CASE WHEN shift_date = CURDATE() THEN warden_id END) as today_wardens
    FROM warden_schedules
    WHERE shift_date >= CURDATE()
";
$stats = $db->selectOne($statsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Management - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="fas fa-user-shield me-2"></i>
                <?php echo APP_NAME; ?> - Admin
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="students.php">
                            <i class="fas fa-users me-1"></i>Students
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="issues.php">
                            <i class="fas fa-exclamation-triangle me-1"></i>Issues
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="announcements.php">
                            <i class="fas fa-bullhorn me-1"></i>Announcements
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="wardens.php">
                            <i class="fas fa-user-tie me-1"></i>Wardens
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="schedules.php">
                            <i class="fas fa-calendar me-1"></i>Schedules
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i><?php echo $admin['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="sidebar-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users me-2"></i>Student List
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="issues.php">
                                <i class="fas fa-exclamation-triangle me-2"></i>Issue Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="announcements.php">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="wardens.php">
                                <i class="fas fa-user-tie me-2"></i>Warden List
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="schedules.php">
                                <i class="fas fa-calendar me-2"></i>Warden Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="rules.php">
                                <i class="fas fa-book me-2"></i>Rules & Regulations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Schedule Overview</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_schedules'] ?? 0; ?> Total</p>
                        <small class="text-info">
                            <?php echo $stats['upcoming_schedules'] ?? 0; ?> Upcoming
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Warden Schedule Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                                <i class="fas fa-plus me-1"></i>Add Schedule
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshSchedules()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-calendar text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_schedules'] ?? 0; ?></h4>
                                <small class="text-muted">Total Schedules</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-user-tie text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['wardens_scheduled'] ?? 0; ?></h4>
                                <small class="text-muted">Wardens Scheduled</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['upcoming_schedules'] ?? 0; ?></h4>
                                <small class="text-muted">Upcoming Shifts</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-calendar-day text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['today_wardens'] ?? 0; ?></h4>
                                <small class="text-muted">On Duty Today</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- View Controls and Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <label class="form-label">View Type</label>
                                <div class="btn-group w-100" role="group">
                                    <a href="?view=calendar&date=<?php echo $selectedDate; ?>&warden=<?php echo $wardenFilter; ?>" class="btn btn-outline-primary <?php echo $viewType === 'calendar' ? 'active' : ''; ?>">
                                        <i class="fas fa-calendar me-1"></i>Calendar
                                    </a>
                                    <a href="?view=list&date=<?php echo $selectedDate; ?>&warden=<?php echo $wardenFilter; ?>" class="btn btn-outline-primary <?php echo $viewType === 'list' ? 'active' : ''; ?>">
                                        <i class="fas fa-list me-1"></i>List
                                    </a>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label for="warden_filter" class="form-label">Filter by Warden</label>
                                <select class="form-select" id="warden_filter" onchange="filterByWarden(this.value)">
                                    <option value="all" <?php echo $wardenFilter === 'all' ? 'selected' : ''; ?>>All Wardens</option>
                                    <?php foreach ($wardens as $warden): ?>
                                        <option value="<?php echo $warden['id']; ?>" <?php echo $wardenFilter == $warden['id'] ? 'selected' : ''; ?>>
                                            <?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="date_navigator" class="form-label">Navigate to Date</label>
                                <input type="date" class="form-control" id="date_navigator" value="<?php echo $selectedDate; ?>"
                                       onchange="navigateToDate(this.value)">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Quick Actions</label>
                                <div class="btn-group w-100">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="navigateToDate('<?php echo date('Y-m-d'); ?>')">Today</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearFilters()">Clear</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Schedule Display -->
                <?php if ($viewType === 'calendar'): ?>
                    <!-- Monthly Calendar View -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>
                                Schedule Overview - <?php echo date('F Y', strtotime($selectedDate)); ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $monthStart = new DateTime($selectedDate);
                            $monthStart->modify('first day of this month');
                            $monthEnd = new DateTime($selectedDate);
                            $monthEnd->modify('last day of this month');

                            $calendarStart = clone $monthStart;
                            $calendarStart->modify('monday this week');

                            $calendarEnd = clone $monthEnd;
                            $calendarEnd->modify('sunday this week');
                            ?>

                            <div class="calendar-grid">
                                <!-- Day headers -->
                                <div class="calendar-header">
                                    <?php
                                    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                                    foreach ($days as $day) {
                                        echo "<div class='calendar-day-header'>$day</div>";
                                    }
                                    ?>
                                </div>

                                <!-- Calendar days -->
                                <div class="calendar-body">
                                    <?php
                                    $current = clone $calendarStart;
                                    while ($current <= $calendarEnd) {
                                        $dateStr = $current->format('Y-m-d');
                                        $isCurrentMonth = $current->format('Y-m') === date('Y-m', strtotime($selectedDate));
                                        $isToday = $dateStr === date('Y-m-d');
                                        $daySchedules = $schedulesByDate[$dateStr] ?? [];

                                        $classes = ['calendar-day'];
                                        if (!$isCurrentMonth) $classes[] = 'other-month';
                                        if ($isToday) $classes[] = 'today';
                                        if (!empty($daySchedules)) $classes[] = 'has-schedule';

                                        echo "<div class='" . implode(' ', $classes) . "'>";
                                        echo "<div class='day-number'>" . $current->format('j') . "</div>";

                                        if (!empty($daySchedules)) {
                                            echo "<div class='schedule-indicators'>";
                                            foreach ($daySchedules as $schedule) {
                                                $shiftClass = match($schedule['shift_type']) {
                                                    'Morning' => 'shift-morning',
                                                    'Afternoon' => 'shift-afternoon',
                                                    'Night' => 'shift-night',
                                                    'Full Day' => 'shift-full-day',
                                                    default => 'shift-other'
                                                };
                                                echo "<div class='schedule-indicator $shiftClass' title='{$schedule['warden_name']} - {$schedule['shift_type']}' onclick='viewDaySchedule(\"$dateStr\")'></div>";
                                            }
                                            echo "</div>";
                                        }

                                        echo "</div>";

                                        $current->modify('+1 day');
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: // List view ?>
                    <!-- List View -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>
                                Schedule List (<?php echo count($schedules); ?> schedules)
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($schedules)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Warden</th>
                                                <th>Shift Type</th>
                                                <th>Block Assigned</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($schedules as $schedule): ?>
                                                <tr class="<?php echo $schedule['shift_date'] === date('Y-m-d') ? 'table-warning' : ($schedule['shift_date'] < date('Y-m-d') ? 'table-secondary' : ''); ?>">
                                                    <td>
                                                        <strong><?php echo date('M d, Y', strtotime($schedule['shift_date'])); ?></strong>
                                                        <br><small><?php echo date('l', strtotime($schedule['shift_date'])); ?></small>
                                                    </td>
                                                    <td><?php echo $schedule['warden_name']; ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php
                                                            echo match($schedule['shift_type']) {
                                                                'Morning' => 'warning',
                                                                'Afternoon' => 'info',
                                                                'Night' => 'dark',
                                                                'Full Day' => 'success',
                                                                default => 'secondary'
                                                            };
                                                        ?>">
                                                            <?php echo $schedule['shift_type']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $schedule['block_assigned'] ?: 'All Blocks'; ?></td>
                                                    <td>
                                                        <?php if ($schedule['notes']): ?>
                                                            <span title="<?php echo htmlspecialchars($schedule['notes']); ?>">
                                                                <?php echo strlen($schedule['notes']) > 30 ? substr($schedule['notes'], 0, 30) . '...' : $schedule['notes']; ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-outline-info btn-sm" onclick="viewSchedule(<?php echo $schedule['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-outline-secondary btn-sm" onclick="editSchedule(<?php echo $schedule['id']; ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-outline-danger btn-sm" onclick="deleteSchedule(<?php echo $schedule['id']; ?>, '<?php echo addslashes($schedule['warden_name']); ?>', '<?php echo date('M d, Y', strtotime($schedule['shift_date'])); ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-times fa-4x text-muted mb-4"></i>
                                    <h3 class="text-muted mb-3">No Schedules Found</h3>
                                    <p class="text-muted mb-4">
                                        <?php if ($wardenFilter !== 'all'): ?>
                                            No schedules found for the selected warden.
                                        <?php else: ?>
                                            No warden schedules have been created yet.
                                        <?php endif; ?>
                                    </p>
                                    <div class="d-flex justify-content-center gap-2">
                                        <?php if ($wardenFilter !== 'all'): ?>
                                            <a href="schedules.php" class="btn btn-outline-secondary">Clear Filter</a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                                            <i class="fas fa-plus me-1"></i>Create First Schedule
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="warden_id" class="form-label">Warden *</label>
                                <select class="form-select" id="warden_id" name="warden_id" required>
                                    <option value="">Select Warden</option>
                                    <?php foreach ($wardens as $warden): ?>
                                        <option value="<?php echo $warden['id']; ?>">
                                            <?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="shift_date" class="form-label">Shift Date *</label>
                                <input type="date" class="form-control" id="shift_date" name="shift_date"
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="shift_type" class="form-label">Shift Type *</label>
                                <select class="form-select" id="shift_type" name="shift_type" required>
                                    <option value="">Select Shift Type</option>
                                    <option value="Morning">Morning (6 AM - 2 PM)</option>
                                    <option value="Afternoon">Afternoon (2 PM - 10 PM)</option>
                                    <option value="Night">Night (10 PM - 6 AM)</option>
                                    <option value="Full Day">Full Day (24 hours)</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="block_assigned" class="form-label">Block Assigned</label>
                                <input type="text" class="form-control" id="block_assigned" name="block_assigned"
                                       placeholder="e.g., Block A, Block B-C, All Blocks">
                                <div class="form-text">Leave empty for all blocks</div>
                            </div>

                            <div class="col-12 mb-3">
                                <label for="notes" class="form-label">Additional Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"
                                          placeholder="Any special instructions or notes for this shift..."></textarea>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Schedule Guidelines:</h6>
                            <ul class="mb-0">
                                <li>Each warden can only have one shift per day</li>
                                <li>Morning shifts: 6:00 AM - 2:00 PM</li>
                                <li>Afternoon shifts: 2:00 PM - 10:00 PM</li>
                                <li>Night shifts: 10:00 PM - 6:00 AM</li>
                                <li>Full day shifts: 24-hour coverage for special occasions</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_schedule" class="btn btn-primary">Create Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #e2e8f0;
        }

        .calendar-header, .calendar-body {
            display: contents;
        }

        .calendar-day-header {
            background: #f8fafc;
            padding: 1rem 0.5rem;
            text-align: center;
            font-weight: 600;
            color: #374151;
        }

        .calendar-day {
            background: white;
            min-height: 100px;
            padding: 0.5rem;
            position: relative;
            cursor: pointer;
        }

        .calendar-day.other-month {
            background: #f9fafb;
            color: #9ca3af;
        }

        .calendar-day.today {
            background: #fef3c7;
            border: 2px solid #f59e0b;
        }

        .calendar-day.has-schedule {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        }

        .calendar-day:hover {
            box-shadow: inset 0 0 0 2px #2563eb;
        }

        .day-number {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .schedule-indicators {
            display: flex;
            flex-wrap: wrap;
            gap: 2px;
        }

        .schedule-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .schedule-indicator:hover {
            transform: scale(1.5);
        }

        .shift-morning { background: #10b981; }
        .shift-afternoon { background: #f59e0b; }
        .shift-night { background: #8b5cf6; }
        .shift-full-day { background: #ef4444; }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshSchedules() {
            location.reload();
        }

        function filterByWarden(wardenId) {
            const url = new URL(window.location);
            url.searchParams.set('warden', wardenId);
            window.location.href = url.toString();
        }

        function navigateToDate(date) {
            const url = new URL(window.location);
            url.searchParams.set('date', date);
            window.location.href = url.toString();
        }

        function clearFilters() {
            window.location.href = 'schedules.php';
        }

        function viewSchedule(scheduleId) {
            // Redirect to schedule details page (to be implemented)
            window.location.href = `schedule-details.php?id=${scheduleId}`;
        }

        function editSchedule(scheduleId) {
            // Redirect to edit schedule page (to be implemented)
            window.location.href = `edit-schedule.php?id=${scheduleId}`;
        }

        function viewDaySchedule(date) {
            // Navigate to day view for specific date
            const url = new URL(window.location);
            url.searchParams.set('view', 'list');
            url.searchParams.set('date', date);
            window.location.href = url.toString();
        }

        function deleteSchedule(scheduleId, wardenName, date) {
            Swal.fire({
                title: 'Delete Schedule?',
                text: `Are you sure you want to delete ${wardenName}'s schedule for ${date}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'schedule_id';
                    idInput.value = scheduleId;

                    const submitInput = document.createElement('input');
                    submitInput.type = 'hidden';
                    submitInput.name = 'delete_schedule';
                    submitInput.value = '1';

                    form.appendChild(idInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>

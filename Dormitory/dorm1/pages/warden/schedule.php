<?php
/**
 * Warden Schedule Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('warden');

// Get warden information
$warden = $auth->getCurrentUser();
$db = Database::getInstance();

// Get current date and month
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');

// Get filter parameters
$viewType = $_GET['view'] ?? 'month'; // month, week, day
$selectedDate = $_GET['date'] ?? $currentDate;

// Get warden's schedules
$schedulesQuery = "
    SELECT ws.*, u.first_name, u.last_name
    FROM warden_schedules ws
    JOIN wardens w ON ws.warden_id = w.id
    JOIN users u ON w.user_id = u.id
    WHERE w.user_id = ?
    ORDER BY ws.shift_date DESC, ws.shift_type ASC
";
$allSchedules = $db->select($schedulesQuery, [$warden['id']]);

// Filter schedules based on view type
$schedules = [];
switch ($viewType) {
    case 'month':
        $monthStart = date('Y-m-01', strtotime($selectedDate));
        $monthEnd = date('Y-m-t', strtotime($selectedDate));
        $schedules = array_filter($allSchedules, function($schedule) use ($monthStart, $monthEnd) {
            return $schedule['shift_date'] >= $monthStart && $schedule['shift_date'] <= $monthEnd;
        });
        break;
    case 'week':
        $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($selectedDate)));
        $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($selectedDate)));
        $schedules = array_filter($allSchedules, function($schedule) use ($weekStart, $weekEnd) {
            return $schedule['shift_date'] >= $weekStart && $schedule['shift_date'] <= $weekEnd;
        });
        break;
    case 'day':
        $schedules = array_filter($allSchedules, function($schedule) use ($selectedDate) {
            return $schedule['shift_date'] === $selectedDate;
        });
        break;
}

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
$totalShifts = count($allSchedules);
$thisMonthShifts = count(array_filter($allSchedules, function($schedule) use ($currentMonth) {
    return strpos($schedule['shift_date'], $currentMonth) === 0;
}));
$upcomingShifts = count(array_filter($allSchedules, function($schedule) use ($currentDate) {
    return $schedule['shift_date'] >= $currentDate;
}));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="fas fa-user-tie me-2"></i>
                <?php echo APP_NAME; ?> - Warden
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
                        <a class="nav-link active" href="schedule.php">
                            <i class="fas fa-calendar me-1"></i>My Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="issues.php">
                            <i class="fas fa-tasks me-1"></i>My Tasks
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notifications.php">
                            <i class="fas fa-bell me-1"></i>Notifications
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-tie me-1"></i><?php echo $warden['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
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
                            <a class="nav-link active" href="schedule.php">
                                <i class="fas fa-calendar me-2"></i>My Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="issues.php">
                                <i class="fas fa-tasks me-2"></i>Assigned Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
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
                        <p class="mb-1 fw-bold"><?php echo $totalShifts; ?> Total Shifts</p>
                        <small class="text-info">
                            <?php echo $upcomingShifts; ?> Upcoming
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Schedule</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="refreshSchedule()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="printSchedule()">
                                <i class="fas fa-print me-1"></i>Print
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-calendar text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $totalShifts; ?></h4>
                                <small class="text-muted">Total Shifts</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-calendar-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $thisMonthShifts; ?></h4>
                                <small class="text-muted">This Month</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-calendar-plus text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $upcomingShifts; ?></h4>
                                <small class="text-muted">Upcoming</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- View Controls -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <label class="form-label">View Type</label>
                                <div class="btn-group w-100" role="group">
                                    <a href="?view=month&date=<?php echo $selectedDate; ?>" class="btn btn-outline-primary <?php echo $viewType === 'month' ? 'active' : ''; ?>">
                                        <i class="fas fa-calendar-alt me-1"></i>Month
                                    </a>
                                    <a href="?view=week&date=<?php echo $selectedDate; ?>" class="btn btn-outline-primary <?php echo $viewType === 'week' ? 'active' : ''; ?>">
                                        <i class="fas fa-calendar-week me-1"></i>Week
                                    </a>
                                    <a href="?view=day&date=<?php echo $selectedDate; ?>" class="btn btn-outline-primary <?php echo $viewType === 'day' ? 'active' : ''; ?>">
                                        <i class="fas fa-calendar-day me-1"></i>Day
                                    </a>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="date-navigator" class="form-label">Navigate Date</label>
                                <input type="date" class="form-control" id="date-navigator" value="<?php echo $selectedDate; ?>"
                                       onchange="navigateToDate(this.value)">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Quick Navigation</label>
                                <div class="btn-group w-100">
                                    <button type="button" class="btn btn-outline-secondary" onclick="navigateToDate('<?php echo date('Y-m-d', strtotime('last month', strtotime($selectedDate))); ?>')">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="navigateToDate('<?php echo $currentDate; ?>')">Today</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="navigateToDate('<?php echo date('Y-m-d', strtotime('next month', strtotime($selectedDate))); ?>')">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Schedule Display -->
                <?php if ($viewType === 'month'): ?>
                    <!-- Monthly Calendar View -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>
                                <?php echo date('F Y', strtotime($selectedDate)); ?>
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
                                        $isToday = $dateStr === $currentDate;
                                        $hasSchedule = isset($schedulesByDate[$dateStr]);

                                        $classes = ['calendar-day'];
                                        if (!$isCurrentMonth) $classes[] = 'other-month';
                                        if ($isToday) $classes[] = 'today';
                                        if ($hasSchedule) $classes[] = 'has-schedule';

                                        echo "<div class='" . implode(' ', $classes) . "'>";
                                        echo "<div class='day-number'>" . $current->format('j') . "</div>";

                                        if ($hasSchedule) {
                                            echo "<div class='schedule-indicators'>";
                                            foreach ($schedulesByDate[$dateStr] as $schedule) {
                                                $shiftClass = match($schedule['shift_type']) {
                                                    'Morning' => 'shift-morning',
                                                    'Afternoon' => 'shift-afternoon',
                                                    'Night' => 'shift-night',
                                                    'Full Day' => 'shift-full-day',
                                                    default => 'shift-other'
                                                };
                                                echo "<div class='schedule-indicator $shiftClass' title='{$schedule['shift_type']}'></div>";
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

                <?php elseif ($viewType === 'week'): ?>
                    <!-- Weekly View -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-week me-2"></i>
                                Week of <?php echo date('M j, Y', strtotime('monday this week', strtotime($selectedDate))); ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="week-view">
                                <?php
                                $weekStart = new DateTime();
                                $weekStart->setTimestamp(strtotime('monday this week', strtotime($selectedDate)));

                                for ($i = 0; $i < 7; $i++) {
                                    $date = clone $weekStart;
                                    $date->modify("+$i days");
                                    $dateStr = $date->format('Y-m-d');
                                    $hasSchedule = isset($schedulesByDate[$dateStr]);
                                    ?>
                                    <div class="week-day <?php echo $dateStr === $currentDate ? 'today' : ''; ?>">
                                        <div class="week-day-header">
                                            <strong><?php echo $date->format('D'); ?></strong>
                                            <span><?php echo $date->format('j'); ?></span>
                                        </div>
                                        <div class="week-day-content">
                                            <?php if ($hasSchedule): ?>
                                                <?php foreach ($schedulesByDate[$dateStr] as $schedule): ?>
                                                    <div class="schedule-item" onclick="viewScheduleDetails(<?php echo $schedule['id']; ?>)">
                                                        <div class="schedule-time"><?php echo $schedule['shift_type']; ?></div>
                                                        <div class="schedule-location">
                                                            <?php echo $schedule['block_assigned'] ? 'Block ' . $schedule['block_assigned'] : 'All Blocks'; ?>
                                                        </div>
                                                        <?php if ($schedule['notes']): ?>
                                                            <div class="schedule-notes"><?php echo htmlspecialchars($schedule['notes']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="no-schedule">No shifts scheduled</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>

                <?php else: // Day view ?>
                    <!-- Daily View -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-day me-2"></i>
                                <?php echo date('l, F j, Y', strtotime($selectedDate)); ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (isset($schedulesByDate[$selectedDate]) && !empty($schedulesByDate[$selectedDate])): ?>
                                <div class="day-schedules">
                                    <?php foreach ($schedulesByDate[$selectedDate] as $schedule): ?>
                                        <div class="schedule-detail-card">
                                            <div class="schedule-header">
                                                <h6><?php echo $schedule['shift_type']; ?> Shift</h6>
                                                <span class="badge bg-primary"><?php echo $schedule['block_assigned'] ?: 'All Blocks'; ?></span>
                                            </div>
                                            <div class="schedule-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <strong>Date:</strong> <?php echo date('F j, Y', strtotime($schedule['shift_date'])); ?>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong>Block Assigned:</strong> <?php echo $schedule['block_assigned'] ?: 'All Blocks'; ?>
                                                    </div>
                                                    <?php if ($schedule['notes']): ?>
                                                        <div class="col-12 mt-2">
                                                            <strong>Notes:</strong>
                                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($schedule['notes'])); ?></p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-times fa-4x text-muted mb-4"></i>
                                    <h4 class="text-muted mb-3">No Shifts Scheduled</h4>
                                    <p class="text-muted">You don't have any shifts scheduled for this day.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Upcoming Shifts Summary -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Upcoming Shifts</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $upcomingSchedules = array_filter($allSchedules, function($schedule) use ($currentDate) {
                                    return $schedule['shift_date'] >= $currentDate;
                                });
                                $upcomingSchedules = array_slice($upcomingSchedules, 0, 5); // Show next 5
                                ?>

                                <?php if (!empty($upcomingSchedules)): ?>
                                    <div class="upcoming-shifts">
                                        <?php foreach ($upcomingSchedules as $schedule): ?>
                                            <div class="upcoming-shift-item">
                                                <div class="shift-date">
                                                    <strong><?php echo date('M j', strtotime($schedule['shift_date'])); ?></strong>
                                                    <small><?php echo date('D', strtotime($schedule['shift_date'])); ?></small>
                                                </div>
                                                <div class="shift-details">
                                                    <div class="shift-type"><?php echo $schedule['shift_type']; ?></div>
                                                    <div class="shift-location"><?php echo $schedule['block_assigned'] ?: 'All Blocks'; ?></div>
                                                </div>
                                                <div class="shift-status">
                                                    <span class="badge bg-success">Scheduled</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-3">
                                        <p class="text-muted mb-0">No upcoming shifts scheduled</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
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
            min-height: 120px;
            padding: 0.5rem;
            position: relative;
        }

        .calendar-day.other-month {
            background: #f9fafb;
            color: #9ca3af;
        }

        .calendar-day.today {
            background: #fef3c7;
        }

        .calendar-day.has-schedule {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        }

        .day-number {
            font-weight: 600;
            margin-bottom: 0.5rem;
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
            flex-shrink: 0;
        }

        .shift-morning { background: #10b981; }
        .shift-afternoon { background: #f59e0b; }
        .shift-night { background: #8b5cf6; }
        .shift-full-day { background: #ef4444; }

        .week-view {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #e2e8f0;
        }

        .week-day {
            background: white;
            min-height: 200px;
        }

        .week-day.today {
            background: #fef3c7;
        }

        .week-day-header {
            background: #f8fafc;
            padding: 0.75rem;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }

        .week-day-content {
            padding: 0.75rem;
        }

        .schedule-item {
            background: #f0f9ff;
            border: 1px solid #0ea5e9;
            border-radius: 0.375rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .schedule-item:hover {
            background: #e0f2fe;
            transform: translateY(-1px);
        }

        .schedule-time {
            font-weight: 600;
            color: #0c4a6e;
            font-size: 0.875rem;
        }

        .schedule-location {
            color: #0369a1;
            font-size: 0.75rem;
        }

        .schedule-notes {
            color: #64748b;
            font-size: 0.75rem;
            margin-top: 0.25rem;
        }

        .no-schedule {
            color: #9ca3af;
            font-style: italic;
            text-align: center;
            padding: 1rem 0;
        }

        .schedule-detail-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .upcoming-shifts {
            max-height: 300px;
            overflow-y: auto;
        }

        .upcoming-shift-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .upcoming-shift-item:last-child {
            border-bottom: none;
        }

        .shift-date {
            min-width: 60px;
            text-align: center;
            margin-right: 1rem;
        }

        .shift-details {
            flex: 1;
        }

        .shift-type {
            font-weight: 600;
            color: #1f2937;
        }

        .shift-location {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .shift-status {
            margin-left: 1rem;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshSchedule() {
            location.reload();
        }

        function printSchedule() {
            window.print();
        }

        function navigateToDate(date) {
            const url = new URL(window.location);
            url.searchParams.set('date', date);
            window.location.href = url.toString();
        }

        function viewScheduleDetails(scheduleId) {
            // This would redirect to a detailed schedule view
            console.log('View schedule details for ID:', scheduleId);
        }

        // Auto-refresh every 5 minutes
        setInterval(refreshSchedule, 300000);
    </script>
</body>
</html>

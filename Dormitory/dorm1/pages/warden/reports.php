<?php
/**
 * Warden Reports Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('warden');

$db = Database::getInstance();
$warden = $auth->getCurrentUser();

// Get warden details
$wardenDetails = $db->selectOne("
    SELECT wd.*, u.*
    FROM wardens wd
    JOIN users u ON wd.user_id = u.id
    WHERE u.id = ?
", [$warden['id']]);

// Get current date range (default to current month)
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$reportType = $_GET['report_type'] ?? 'my_performance';

// Get warden's assigned issues statistics
$myIssuesStats = $db->selectOne("
    SELECT
        COUNT(*) as total_assigned,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_issues,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as active_issues,
        SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as pending_issues,
        AVG(CASE WHEN status = 'Resolved' THEN DATEDIFF(updated_at, created_at) ELSE NULL END) as avg_resolution_days
    FROM issues
    WHERE assigned_warden = ? AND DATE(created_at) BETWEEN ? AND ?
", [$wardenDetails['id'], $startDate, $endDate]);

// Get issues by type for this warden
$issuesByType = $db->select("
    SELECT issue_type, COUNT(*) as count
    FROM issues
    WHERE assigned_warden = ? AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY issue_type
    ORDER BY count DESC
", [$wardenDetails['id'], $startDate, $endDate]);

// Get issues by priority for this warden
$issuesByPriority = $db->select("
    SELECT priority, COUNT(*) as count
    FROM issues
    WHERE assigned_warden = ? AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY priority
    ORDER BY count DESC
", [$wardenDetails['id'], $startDate, $endDate]);

// Get recent issues handled by this warden
$recentIssues = $db->select("
    SELECT i.*, u.first_name, u.last_name, s.student_id
    FROM issues i
    JOIN students st ON i.student_id = st.id
    JOIN users u ON st.user_id = u.id
    WHERE i.assigned_warden = ?
    ORDER BY i.updated_at DESC
    LIMIT 10
", [$wardenDetails['id']]);

// Get schedule adherence report
$scheduleStats = $db->selectOne("
    SELECT
        COUNT(*) as total_scheduled_shifts,
        COUNT(CASE WHEN date < CURDATE() THEN 1 END) as completed_shifts
    FROM warden_schedules
    WHERE warden_id = ?
", [$wardenDetails['id']]);

// Get blocks assigned to this warden
$assignedBlocks = $db->select("
    SELECT DISTINCT block_name, COUNT(ra.id) as rooms_count
    FROM warden_schedules ws
    LEFT JOIN room_allocations ra ON ws.block_name = ra.block_name
    WHERE ws.warden_id = ?
    GROUP BY ws.block_name
", [$wardenDetails['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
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
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-1"></i>My Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="issues.php">
                            <i class="fas fa-exclamation-triangle me-1"></i>Assigned Issues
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
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-calendar me-2"></i>My Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="issues.php">
                                <i class="fas fa-exclamation-triangle me-2"></i>Assigned Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>My Reports
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Dormitory Warden</small>
                        <p class="mb-1 fw-bold"><?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?></p>
                        <small class="text-primary">Performance Reports</small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Performance Reports</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                                <i class="fas fa-print me-1"></i>Print Report
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="report_type" class="form-label">Report Type</label>
                                <select class="form-control" id="report_type" name="report_type">
                                    <option value="my_performance" <?php echo $reportType === 'my_performance' ? 'selected' : ''; ?>>My Performance</option>
                                    <option value="issue_details" <?php echo $reportType === 'issue_details' ? 'selected' : ''; ?>>Issue Details</option>
                                    <option value="schedule_summary" <?php echo $reportType === 'schedule_summary' ? 'selected' : ''; ?>>Schedule Summary</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Generate Report
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($reportType === 'my_performance'): ?>
                <!-- Performance Overview -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-tasks fa-2x text-primary mb-2"></i>
                                <h4><?php echo $myIssuesStats['total_assigned'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Issues Assigned</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <h4><?php echo $myIssuesStats['resolved_issues'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Issues Resolved</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                <h4><?php echo $myIssuesStats['active_issues'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Active Issues</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-hourglass-half fa-2x text-info mb-2"></i>
                                <h4><?php echo $myIssuesStats['pending_issues'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Pending Issues</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Issues by Type</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="issuesByTypeChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Issues by Priority</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="issuesByPriorityChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Summary -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Performance Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="performance-metric">
                                    <h5>Resolution Rate</h5>
                                    <div class="progress mb-2">
                                        <?php
                                        $resolutionRate = $myIssuesStats['total_assigned'] > 0
                                            ? round(($myIssuesStats['resolved_issues'] / $myIssuesStats['total_assigned']) * 100, 1)
                                            : 0;
                                        ?>
                                        <div class="progress-bar bg-success" role="progressbar"
                                             style="width: <?php echo $resolutionRate; ?>%"
                                             aria-valuenow="<?php echo $resolutionRate; ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?php echo $resolutionRate; ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted">Issues resolved out of total assigned</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="performance-metric">
                                    <h5>Average Resolution Time</h5>
                                    <div class="metric-value">
                                        <?php echo $myIssuesStats['avg_resolution_days'] ? round($myIssuesStats['avg_resolution_days'], 1) . ' days' : 'N/A'; ?>
                                    </div>
                                    <small class="text-muted">Average time to resolve issues</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($reportType === 'issue_details'): ?>
                <!-- Issue Details Report -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Detailed Issue Report</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Issue ID</th>
                                        <th>Title</th>
                                        <th>Student</th>
                                        <th>Type</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Resolved</th>
                                        <th>Resolution Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentIssues as $issue):
                                        $resolutionTime = '';
                                        if ($issue['status'] === 'Resolved' && $issue['updated_at']) {
                                            $created = strtotime($issue['created_at']);
                                            $resolved = strtotime($issue['updated_at']);
                                            $days = floor(($resolved - $created) / (60 * 60 * 24));
                                            $hours = floor((($resolved - $created) % (60 * 60 * 24)) / (60 * 60));
                                            $resolutionTime = $days > 0 ? $days . 'd ' . $hours . 'h' : $hours . 'h';
                                        }
                                    ?>
                                        <tr>
                                            <td><?php echo $issue['id']; ?></td>
                                            <td><?php echo htmlspecialchars(substr($issue['title'], 0, 30)); ?></td>
                                            <td><?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($issue['issue_type']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $issue['priority'] === 'High' ? 'danger' :
                                                         ($issue['priority'] === 'Medium' ? 'warning' : 'success');
                                                ?>">
                                                    <?php echo $issue['priority']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $issue['status'] === 'Resolved' ? 'success' :
                                                         ($issue['status'] === 'In Progress' ? 'warning' : 'secondary');
                                                ?>">
                                                    <?php echo $issue['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, H:i', strtotime($issue['created_at'])); ?></td>
                                            <td><?php echo $issue['status'] === 'Resolved' ? date('M d, H:i', strtotime($issue['updated_at'])) : 'N/A'; ?></td>
                                            <td><?php echo $resolutionTime ?: 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($reportType === 'schedule_summary'): ?>
                <!-- Schedule Summary Report -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                                <h4><?php echo $scheduleStats['total_scheduled_shifts'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Total Scheduled Shifts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-check-double fa-2x text-success mb-2"></i>
                                <h4><?php echo $scheduleStats['completed_shifts'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Completed Shifts</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assigned Blocks -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Blocks Under My Supervision</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($assignedBlocks)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No blocks assigned yet</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($assignedBlocks as $block): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="block-card">
                                            <div class="block-header">
                                                <i class="fas fa-building"></i>
                                                <?php echo htmlspecialchars($block['block_name']); ?>
                                            </div>
                                            <div class="block-body">
                                                <div class="block-stat">
                                                    <span class="stat-number"><?php echo $block['rooms_count']; ?></span>
                                                    <span class="stat-label">Rooms</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Schedule -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Recent Schedule Activity</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $recentSchedules = $db->select("
                            SELECT * FROM warden_schedules
                            WHERE warden_id = ? AND date >= CURDATE()
                            ORDER BY date ASC, start_time ASC
                            LIMIT 5
                        ", [$wardenDetails['id']]);

                        if (empty($recentSchedules)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No upcoming schedules</p>
                            </div>
                        <?php else: ?>
                            <div class="schedule-timeline">
                                <?php foreach ($recentSchedules as $schedule): ?>
                                    <div class="schedule-item">
                                        <div class="schedule-date">
                                            <div class="date"><?php echo date('d', strtotime($schedule['date'])); ?></div>
                                            <div class="month"><?php echo date('M', strtotime($schedule['date'])); ?></div>
                                        </div>
                                        <div class="schedule-details">
                                            <h6><?php echo htmlspecialchars($schedule['block_name']); ?> Block</h6>
                                            <p class="mb-1">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('H:i', strtotime($schedule['start_time'])); ?> -
                                                <?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                            </p>
                                            <small class="text-muted">
                                                <?php echo date('l, F j, Y', strtotime($schedule['date'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <style>
        .card {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border: none;
            border-radius: 0.5rem;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 0.5rem 0.5rem 0 0 !important;
        }

        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
        }

        .performance-metric {
            margin-bottom: 2rem;
        }

        .performance-metric h5 {
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .metric-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 0.25rem;
        }

        .block-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .block-header {
            background: #f8fafc;
            padding: 1rem;
            font-weight: 600;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .block-body {
            padding: 1rem;
            text-align: center;
        }

        .block-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2563eb;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .schedule-timeline {
            position: relative;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .schedule-item:last-child {
            border-bottom: none;
        }

        .schedule-date {
            width: 60px;
            text-align: center;
            margin-right: 1rem;
        }

        .schedule-date .date {
            font-size: 1.25rem;
            font-weight: bold;
            color: #2563eb;
        }

        .schedule-date .month {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: uppercase;
        }

        .schedule-details h6 {
            margin-bottom: 0.25rem;
            color: #374151;
        }

        @media print {
            .navbar, .sidebar, .btn, .card-header {
                display: none !important;
            }

            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        // Issues by Type Chart
        const issuesByTypeData = <?php echo json_encode($issuesByType); ?>;
        const issuesByTypeCtx = document.getElementById('issuesByTypeChart');
        if (issuesByTypeCtx) {
            new Chart(issuesByTypeCtx, {
                type: 'doughnut',
                data: {
                    labels: issuesByTypeData.map(item => item.issue_type),
                    datasets: [{
                        data: issuesByTypeData.map(item => item.count),
                        backgroundColor: [
                            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        // Issues by Priority Chart
        const issuesByPriorityData = <?php echo json_encode($issuesByPriority); ?>;
        const issuesByPriorityCtx = document.getElementById('issuesByPriorityChart');
        if (issuesByPriorityCtx) {
            new Chart(issuesByPriorityCtx, {
                type: 'pie',
                data: {
                    labels: issuesByPriorityData.map(item => item.priority),
                    datasets: [{
                        data: issuesByPriorityData.map(item => item.count),
                        backgroundColor: [
                            '#dc3545', '#ffc107', '#28a745'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>

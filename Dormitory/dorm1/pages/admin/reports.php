<?php
/**
 * Admin Reports Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/config/database.php';
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

$db = Database::getInstance();

// Get current date range (default to current month)
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$reportType = $_GET['report_type'] ?? 'overview';

// Get overview statistics
$overviewStats = $db->selectOne("
    SELECT
        (SELECT COUNT(*) FROM users WHERE user_type = 'student' AND is_active = 1) as total_students,
        (SELECT COUNT(*) FROM users WHERE user_type = 'warden' AND is_active = 1) as total_wardens,
        (SELECT COUNT(*) FROM issues WHERE DATE(created_at) BETWEEN ? AND ?) as issues_reported,
        (SELECT COUNT(*) FROM issues WHERE status = 'Resolved' AND DATE(updated_at) BETWEEN ? AND ?) as issues_resolved,
        (SELECT COUNT(*) FROM room_allocations WHERE is_active = 1) as occupied_rooms,
        (SELECT COUNT(*) FROM announcements WHERE DATE(created_date) BETWEEN ? AND ?) as announcements_created
", [$startDate, $endDate, $startDate, $endDate, $startDate, $endDate]);

// Get issues by type
$issuesByType = $db->select("
    SELECT issue_type, COUNT(*) as count
    FROM issues
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY issue_type
    ORDER BY count DESC
", [$startDate, $endDate]);

// Get issues by status
$issuesByStatus = $db->select("
    SELECT status, COUNT(*) as count
    FROM issues
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status
    ORDER BY count DESC
", [$startDate, $endDate]);

// Get student issues report
$studentIssues = $db->select("
    SELECT
        u.first_name, u.last_name, s.student_id,
        COUNT(i.id) as total_issues,
        SUM(CASE WHEN i.status = 'Resolved' THEN 1 ELSE 0 END) as resolved_issues,
        MAX(i.created_at) as last_issue_date
    FROM users u
    JOIN students s ON u.id = s.user_id
    LEFT JOIN issues i ON s.id = i.student_id AND DATE(i.created_at) BETWEEN ? AND ?
    WHERE u.user_type = 'student' AND u.is_active = 1
    GROUP BY u.id, s.id
    HAVING total_issues > 0
    ORDER BY total_issues DESC
    LIMIT 20
", [$startDate, $endDate]);

// Get warden performance report
$wardenPerformance = $db->select("
    SELECT
        u.first_name, u.last_name, wd.warden_id,
        COUNT(i.id) as issues_assigned,
        SUM(CASE WHEN i.status = 'Resolved' THEN 1 ELSE 0 END) as issues_resolved,
        AVG(CASE WHEN i.status = 'Resolved' THEN DATEDIFF(i.updated_at, i.created_at) ELSE NULL END) as avg_resolution_days
    FROM users u
    JOIN wardens wd ON u.id = wd.user_id
    LEFT JOIN issues i ON wd.id = i.assigned_warden AND DATE(i.created_at) BETWEEN ? AND ?
    WHERE u.user_type = 'warden' AND u.is_active = 1
    GROUP BY u.id, wd.id
    ORDER BY issues_assigned DESC
", [$startDate, $endDate]);

// Get room occupancy report
$roomOccupancy = $db->select("
    SELECT
        block_name,
        COUNT(*) as total_rooms,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as occupied_rooms,
        ROUND((SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as occupancy_rate
    FROM room_allocations
    GROUP BY block_name
    ORDER BY block_name
");

// Get monthly trends (last 12 months)
$monthlyTrends = $db->select("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as issues_count
    FROM issues
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link" href="schedules.php">
                            <i class="fas fa-calendar me-1"></i>Schedules
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i><?php echo $auth->getCurrentUser()['first_name']; ?>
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
                            <a class="nav-link" href="schedules.php">
                                <i class="fas fa-calendar me-2"></i>Warden Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="rules.php">
                                <i class="fas fa-book me-2"></i>Rules & Regulations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $auth->getCurrentUser()['first_name'] . ' ' . $auth->getCurrentUser()['last_name']; ?></p>
                        <small class="text-primary">Reports & Analytics</small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Reports & Analytics</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                                <i class="fas fa-print me-1"></i>Print Report
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="exportReport()">
                                <i class="fas fa-download me-1"></i>Export CSV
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
                                    <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                                    <option value="issues" <?php echo $reportType === 'issues' ? 'selected' : ''; ?>>Issues Report</option>
                                    <option value="students" <?php echo $reportType === 'students' ? 'selected' : ''; ?>>Student Report</option>
                                    <option value="wardens" <?php echo $reportType === 'wardens' ? 'selected' : ''; ?>>Warden Report</option>
                                    <option value="rooms" <?php echo $reportType === 'rooms' ? 'selected' : ''; ?>>Room Report</option>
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

                <?php if ($reportType === 'overview'): ?>
                <!-- Overview Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                                <h4><?php echo $overviewStats['total_students'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Active Students</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-user-tie fa-2x text-success mb-2"></i>
                                <h4><?php echo $overviewStats['total_wardens'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Active Wardens</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                                <h4><?php echo $overviewStats['issues_reported'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Issues Reported</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x text-info mb-2"></i>
                                <h4><?php echo $overviewStats['issues_resolved'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Issues Resolved</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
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
                                <h6 class="mb-0">Issues by Status</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="issuesByStatusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Trends -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Monthly Issue Trends (Last 12 Months)</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                </div>

                <?php elseif ($reportType === 'issues'): ?>
                <!-- Issues Report -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Issues Report (<?php echo date('M d, Y', strtotime($startDate)); ?> - <?php echo date('M d, Y', strtotime($endDate)); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Issue Type</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $totalIssues = array_sum(array_column($issuesByType, 'count'));
                                    foreach ($issuesByType as $issue):
                                        $percentage = $totalIssues > 0 ? round(($issue['count'] / $totalIssues) * 100, 1) : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($issue['issue_type']); ?></td>
                                            <td><?php echo $issue['count']; ?></td>
                                            <td><?php echo $percentage; ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($reportType === 'students'): ?>
                <!-- Student Report -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Student Issues Report</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Student ID</th>
                                        <th>Total Issues</th>
                                        <th>Resolved Issues</th>
                                        <th>Resolution Rate</th>
                                        <th>Last Issue Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($studentIssues as $student):
                                        $resolutionRate = $student['total_issues'] > 0 ? round(($student['resolved_issues'] / $student['total_issues']) * 100, 1) : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                            <td><?php echo $student['total_issues']; ?></td>
                                            <td><?php echo $student['resolved_issues']; ?></td>
                                            <td><?php echo $resolutionRate; ?>%</td>
                                            <td><?php echo $student['last_issue_date'] ? date('M d, Y', strtotime($student['last_issue_date'])) : 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($reportType === 'wardens'): ?>
                <!-- Warden Report -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Warden Performance Report</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Warden Name</th>
                                        <th>Warden ID</th>
                                        <th>Issues Assigned</th>
                                        <th>Issues Resolved</th>
                                        <th>Resolution Rate</th>
                                        <th>Avg. Resolution Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($wardenPerformance as $warden):
                                        $resolutionRate = $warden['issues_assigned'] > 0 ? round(($warden['issues_resolved'] / $warden['issues_assigned']) * 100, 1) : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($warden['first_name'] . ' ' . $warden['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($warden['warden_id']); ?></td>
                                            <td><?php echo $warden['issues_assigned']; ?></td>
                                            <td><?php echo $warden['issues_resolved']; ?></td>
                                            <td><?php echo $resolutionRate; ?>%</td>
                                            <td><?php echo $warden['avg_resolution_days'] ? round($warden['avg_resolution_days'], 1) . ' days' : 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($reportType === 'rooms'): ?>
                <!-- Room Report -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Room Occupancy Report</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Block Name</th>
                                        <th>Total Rooms</th>
                                        <th>Occupied Rooms</th>
                                        <th>Occupancy Rate</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($roomOccupancy as $block): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($block['block_name']); ?></td>
                                            <td><?php echo $block['total_rooms']; ?></td>
                                            <td><?php echo $block['occupied_rooms']; ?></td>
                                            <td><?php echo $block['occupancy_rate']; ?>%</td>
                                            <td>
                                                <?php if ($block['occupancy_rate'] >= 90): ?>
                                                    <span class="badge bg-success">High</span>
                                                <?php elseif ($block['occupancy_rate'] >= 70): ?>
                                                    <span class="badge bg-warning">Medium</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Low</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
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

        // Issues by Status Chart
        const issuesByStatusData = <?php echo json_encode($issuesByStatus); ?>;
        const issuesByStatusCtx = document.getElementById('issuesByStatusChart');
        if (issuesByStatusCtx) {
            new Chart(issuesByStatusCtx, {
                type: 'pie',
                data: {
                    labels: issuesByStatusData.map(item => item.status),
                    datasets: [{
                        data: issuesByStatusData.map(item => item.count),
                        backgroundColor: [
                            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'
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

        // Monthly Trends Chart
        const monthlyTrendsData = <?php echo json_encode($monthlyTrends); ?>;
        const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart');
        if (monthlyTrendsCtx) {
            new Chart(monthlyTrendsCtx, {
                type: 'line',
                data: {
                    labels: monthlyTrendsData.map(item => {
                        const date = new Date(item.month + '-01');
                        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short' });
                    }),
                    datasets: [{
                        label: 'Issues Reported',
                        data: monthlyTrendsData.map(item => item.issues_count),
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }

        function exportReport() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            const reportType = document.getElementById('report_type').value;

            // Create a simple CSV export
            let csvContent = "data:text/csv;charset=utf-8,";
            csvContent += "Report Type," + reportType + "\n";
            csvContent += "Date Range," + startDate + " to " + endDate + "\n\n";

            // Add data based on report type
            if (reportType === 'overview') {
                csvContent += "Metric,Value\n";
                csvContent += "Active Students,<?php echo $overviewStats['total_students'] ?? 0; ?>\n";
                csvContent += "Active Wardens,<?php echo $overviewStats['total_wardens'] ?? 0; ?>\n";
                csvContent += "Issues Reported,<?php echo $overviewStats['issues_reported'] ?? 0; ?>\n";
                csvContent += "Issues Resolved,<?php echo $overviewStats['issues_resolved'] ?? 0; ?>\n";
            }

            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "dormitory_report_" + reportType + "_" + startDate + "_to_" + endDate + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>

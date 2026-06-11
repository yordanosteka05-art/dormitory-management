<?php
/**
 * Admin Dashboard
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

// Get dashboard statistics
$statsQuery = "
    SELECT
        (SELECT COUNT(*) FROM students) as total_students,
        (SELECT COUNT(*) FROM students s JOIN room_allocations ra ON s.id = ra.student_id WHERE ra.is_active = 1) as allocated_rooms,
        (SELECT COUNT(*) FROM issues WHERE status IN ('Submitted', 'In Progress')) as active_issues,
        (SELECT COUNT(*) FROM wardens) as total_wardens,
        (SELECT COUNT(*) FROM announcements WHERE is_active = 1) as active_announcements
";
$stats = $db->selectOne($statsQuery);

// Get recent issues (last 10)
$recentIssuesQuery = "
    SELECT i.*, s.student_id, u.first_name, u.last_name, st.first_name as student_first, st.last_name as student_last
    FROM issues i
    JOIN students s ON i.student_id = s.id
    JOIN users st ON s.user_id = st.id
    LEFT JOIN wardens w ON i.assigned_warden_id = w.id
    LEFT JOIN users u ON w.user_id = u.id
    ORDER BY i.submitted_date DESC LIMIT 10
";
$recentIssues = $db->select($recentIssuesQuery);

// Get recent announcements (last 5)
$announcementsQuery = "
    SELECT a.*, u.first_name, u.last_name
    FROM announcements a
    JOIN admins ad ON a.created_by = ad.id
    JOIN users u ON ad.user_id = u.id
    ORDER BY a.created_date DESC LIMIT 5
";
$announcements = $db->select($announcementsQuery);

// Get warden schedules for today
$today = date('Y-m-d');
$todaySchedulesQuery = "
    SELECT ws.*, u.first_name, u.last_name
    FROM warden_schedules ws
    JOIN wardens w ON ws.warden_id = w.id
    JOIN users u ON w.user_id = u.id
    WHERE ws.shift_date = ?
    ORDER BY ws.shift_type
";
$todaySchedules = $db->select($todaySchedulesQuery, [$today]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../index.php">
                <?php echo APP_NAME; ?> - Admin
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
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
                    <li class="nav-item">
                        <a class="nav-link" href="notifications.php">
                            <i class="fas fa-bell me-1"></i>Notifications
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
                            <a class="nav-link active" href="dashboard.php">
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
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $admin['first_name'] . ' ' . $admin['last_name']; ?></p>
                        <small class="text-muted">ID: <?php echo $admin['admin_id'] ?? 'N/A'; ?></small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Admin Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshDashboard()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="exportData()">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-users text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_students'] ?? 0; ?></h4>
                                <small class="text-muted">Total Students</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-home text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['allocated_rooms'] ?? 0; ?></h4>
                                <small class="text-muted">Allocated Rooms</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-exclamation-triangle text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['active_issues'] ?? 0; ?></h4>
                                <small class="text-muted">Active Issues</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-user-tie text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_wardens'] ?? 0; ?></h4>
                                <small class="text-muted">Total Wardens</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-secondary mx-auto mb-2">
                                    <i class="fas fa-bullhorn text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['active_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">Announcements</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-dark mx-auto mb-2">
                                    <i class="fas fa-calendar text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo count($todaySchedules); ?></h4>
                                <small class="text-muted">Today's Shifts</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Issues Overview</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="issuesChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Today's Schedule</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($todaySchedules)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($todaySchedules as $schedule): ?>
                                            <div class="list-group-item px-0">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo $schedule['first_name'] . ' ' . $schedule['last_name']; ?></strong>
                                                        <br><small class="text-muted"><?php echo $schedule['shift_type']; ?></small>
                                                    </div>
                                                    <span class="badge bg-primary"><?php echo $schedule['block_assigned'] ?? 'All'; ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No schedules for today</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Recent Issues</h5>
                                <a href="issues.php" class="btn btn-sm btn-outline-primary">Manage Issues</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($recentIssues)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recentIssues as $issue): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo ucfirst($issue['issue_type']); ?></h6>
                                                        <p class="mb-1 text-muted small">
                                                            <?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?> (<?php echo $issue['student_id']; ?>)
                                                        </p>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, Y H:i', strtotime($issue['submitted_date'])); ?>
                                                            <?php if ($issue['assigned_warden_id']): ?>
                                                                • Assigned to <?php echo $issue['first_name'] . ' ' . $issue['last_name']; ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                    <span class="badge bg-<?php
                                                        echo match($issue['status']) {
                                                            'Submitted' => 'warning',
                                                            'In Progress' => 'info',
                                                            'Resolved' => 'success',
                                                            'Declined' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?> ms-2"><?php echo $issue['status']; ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                        <p class="text-muted mb-0">No issues reported</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Recent Announcements</h5>
                                <a href="announcements.php" class="btn btn-sm btn-outline-primary">Manage</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($announcements)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($announcements as $announcement): ?>
                                            <div class="list-group-item">
                                                <h6 class="mb-1"><?php echo $announcement['title']; ?></h6>
                                                <p class="mb-1 text-muted small text-truncate-2">
                                                    <?php echo $announcement['content']; ?>
                                                </p>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($announcement['created_date'])); ?>
                                                    • <?php echo $announcement['first_name'] . ' ' . $announcement['last_name']; ?>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bullhorn fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No announcements</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <a href="announcements.php?action=add" class="btn btn-primary w-100">
                                            <i class="fas fa-plus me-2"></i>Add Announcement
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="students.php?action=add" class="btn btn-success w-100">
                                            <i class="fas fa-user-plus me-2"></i>Add Student
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="wardens.php?action=add" class="btn btn-info w-100">
                                            <i class="fas fa-user-tie me-2"></i>Add Warden
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="schedules.php?action=add" class="btn btn-warning w-100">
                                            <i class="fas fa-calendar-plus me-2"></i>Schedule Shift
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshDashboard() {
            location.reload();
        }

        function exportData() {
            // Export functionality can be implemented later
            Swal.fire({
                icon: 'info',
                title: 'Export Feature',
                text: 'Export functionality will be implemented soon.'
            });
        }

        // Issues Chart
        <?php
        $chartData = $db->selectOne("
            SELECT
                SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as submitted,
                SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN status = 'Declined' THEN 1 ELSE 0 END) as declined
            FROM issues
        ");
        ?>

        const ctx = document.getElementById('issuesChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Submitted', 'In Progress', 'Resolved', 'Declined'],
                datasets: [{
                    data: [
                        <?php echo $chartData['submitted'] ?? 0; ?>,
                        <?php echo $chartData['in_progress'] ?? 0; ?>,
                        <?php echo $chartData['resolved'] ?? 0; ?>,
                        <?php echo $chartData['declined'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#f59e0b',
                        '#0891b2',
                        '#10b981',
                        '#ef4444'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Auto-refresh every 5 minutes
        setInterval(refreshDashboard, 300000);
    </script>
</body>
</html>

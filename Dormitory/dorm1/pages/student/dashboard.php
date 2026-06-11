<?php
/**
 * Student Dashboard
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('student');

// Get student information
$student = $auth->getCurrentUser();
$db = Database::getInstance();

// Get room allocation
$roomQuery = "SELECT ra.*, r.student_id, r.batch
              FROM room_allocations ra
              JOIN students r ON ra.student_id = r.id
              WHERE r.user_id = ?";
$roomInfo = $db->selectOne($roomQuery, [$student['id']]);

// Get recent issues (last 5)
$issuesQuery = "SELECT i.*, u.first_name, u.last_name
                FROM issues i
                LEFT JOIN wardens w ON i.assigned_warden_id = w.id
                LEFT JOIN users u ON w.user_id = u.id
                WHERE i.student_id = (SELECT id FROM students WHERE user_id = ?)
                ORDER BY i.submitted_date DESC LIMIT 5";
$recentIssues = $db->select($issuesQuery, [$student['id']]);

// Get recent announcements (last 3)
$announcementsQuery = "SELECT a.*, u.first_name, u.last_name
                       FROM announcements a
                       JOIN admins ad ON a.created_by = ad.id
                       JOIN users u ON ad.user_id = u.id
                       WHERE a.is_active = 1 AND (a.target_audience = 'All' OR a.target_audience = 'Students')
                       ORDER BY a.created_date DESC LIMIT 3";
$announcements = $db->select($announcementsQuery);

// Get issue statistics
$statsQuery = "SELECT
    COUNT(*) as total_issues,
    SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as pending_issues,
    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_issues,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_issues
    FROM issues WHERE student_id = (SELECT id FROM students WHERE user_id = ?)";
$stats = $db->selectOne($statsQuery, [$student['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../index.php">
                <?php echo APP_NAME; ?>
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
                        <a class="nav-link" href="room-info.php">
                            <i class="fas fa-home me-1"></i>My Room
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="report-issue.php">
                            <i class="fas fa-exclamation-triangle me-1"></i>Report Issue
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="announcements.php">
                            <i class="fas fa-bullhorn me-1"></i>Announcements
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
                            <i class="fas fa-user me-1"></i><?php echo $student['first_name']; ?>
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
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="room-info.php">
                                <i class="fas fa-home me-2"></i>My Room Info
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="report-issue.php">
                                <i class="fas fa-exclamation-triangle me-2"></i>Report Issue
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my-issues.php">
                                <i class="fas fa-list me-2"></i>My Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="announcements.php">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="rules.php">
                                <i class="fas fa-book me-2"></i>Rules & Regulations
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Welcome back,</small>
                        <p class="mb-1 fw-bold"><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></p>
                        <small class="text-muted">ID: <?php echo $student['student_id'] ?? 'N/A'; ?></small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshDashboard()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-primary">
                                        <i class="fas fa-home text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">Room Status</h6>
                                        <h4 class="mb-0"><?php echo $roomInfo ? 'Allocated' : 'Not Allocated'; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-warning">
                                        <i class="fas fa-clock text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">Pending Issues</h6>
                                        <h4 class="mb-0"><?php echo $stats['pending_issues'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-info">
                                        <i class="fas fa-cog text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">In Progress</h6>
                                        <h4 class="mb-0"><?php echo $stats['in_progress_issues'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-success">
                                        <i class="fas fa-check text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">Resolved</h6>
                                        <h4 class="mb-0"><?php echo $stats['resolved_issues'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Room Information & Quick Actions -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-home me-2"></i>My Room Information</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($roomInfo): ?>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="room-info-item">
                                                <label class="text-muted">Block</label>
                                                <h4 class="mb-0"><?php echo $roomInfo['block_name']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="room-info-item">
                                                <label class="text-muted">Floor</label>
                                                <h4 class="mb-0"><?php echo $roomInfo['floor_number']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="room-info-item">
                                                <label class="text-muted">Room</label>
                                                <h4 class="mb-0"><?php echo $roomInfo['room_number']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">Allocated Date</small>
                                            <p class="mb-0"><?php echo date('M d, Y', strtotime($roomInfo['allocated_date'])); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">Batch</small>
                                            <p class="mb-0"><?php echo $roomInfo['batch']; ?></p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-home fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No Room Allocated</h5>
                                        <p class="text-muted">Contact administration for room allocation</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="report-issue.php" class="btn btn-danger">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Report Issue
                                    </a>
                                    <a href="announcements.php" class="btn btn-info">
                                        <i class="fas fa-bullhorn me-2"></i>View Announcements
                                    </a>
                                    <a href="rules.php" class="btn btn-secondary">
                                        <i class="fas fa-book me-2"></i>View Rules
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Issues & Announcements -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recent Issues</h5>
                                <a href="my-issues.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentIssues)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recentIssues as $issue): ?>
                                            <div class="list-group-item px-0">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo ucfirst($issue['issue_type']); ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, Y', strtotime($issue['submitted_date'])); ?>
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
                                                    ?>"><?php echo $issue['status']; ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                        <p class="text-muted mb-0">No issues reported yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Latest Announcements</h5>
                                <a href="announcements.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($announcements)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($announcements as $announcement): ?>
                                            <div class="list-group-item px-0">
                                                <h6 class="mb-1"><?php echo $announcement['title']; ?></h6>
                                                <p class="mb-1 text-muted small">
                                                    <?php echo substr($announcement['content'], 0, 100) . '...'; ?>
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
                                        <p class="text-muted mb-0">No announcements available</p>
                                    </div>
                                <?php endif; ?>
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

        // Auto-refresh every 5 minutes
        setInterval(refreshDashboard, 300000);
    </script>
</body>
</html>

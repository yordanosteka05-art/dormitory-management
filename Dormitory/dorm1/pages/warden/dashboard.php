<?php
/**
 * Warden Dashboard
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

// Get warden's assigned issues
$assignedIssuesQuery = "
    SELECT i.*, s.student_id, u.first_name, u.last_name, st.first_name as student_first, st.last_name as student_last
    FROM issues i
    JOIN students s ON i.student_id = s.id
    JOIN users st ON s.user_id = st.id
    JOIN wardens w ON i.assigned_warden_id = w.id
    JOIN users u ON w.user_id = u.id
    WHERE w.user_id = ? AND i.status IN ('In Progress', 'Assigned')
    ORDER BY i.submitted_date ASC
";
$assignedIssues = $db->select($assignedIssuesQuery, [$warden['id']]);

// Get today's schedule
$today = date('Y-m-d');
$todayScheduleQuery = "
    SELECT ws.*, u.first_name, u.last_name
    FROM warden_schedules ws
    JOIN wardens w ON ws.warden_id = w.id
    JOIN users u ON w.user_id = u.id
    WHERE w.user_id = ? AND ws.shift_date = ?
";
$todaySchedule = $db->selectOne($todayScheduleQuery, [$warden['id'], $today]);

// Get upcoming schedules (next 7 days)
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$upcomingSchedulesQuery = "
    SELECT ws.*
    FROM warden_schedules ws
    JOIN wardens w ON ws.warden_id = w.id
    WHERE w.user_id = ? AND ws.shift_date BETWEEN ? AND ?
    ORDER BY ws.shift_date ASC
";
$upcomingSchedules = $db->select($upcomingSchedulesQuery, [$warden['id'], $today, $nextWeek]);

// Get issue statistics for this warden
$statsQuery = "
    SELECT
        COUNT(*) as total_assigned,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_today
    FROM issues
    WHERE assigned_warden_id = (SELECT id FROM wardens WHERE user_id = ?)
";
$stats = $db->selectOne($statsQuery, [$warden['id']]);

// Get recent notifications
$notificationsQuery = "
    SELECT n.*, u.first_name, u.last_name
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    WHERE n.user_id = ?
    ORDER BY n.created_date DESC LIMIT 5
";
$notifications = $db->select($notificationsQuery, [$warden['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warden Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../index.php">
                <?php echo APP_NAME; ?> - Warden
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
                        <a class="nav-link" href="schedule.php">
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
                            <?php if (!empty($notifications)): ?>
                                <span class="badge bg-danger ms-1"><?php echo count($notifications); ?></span>
                            <?php endif; ?>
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
                            <a class="nav-link active" href="dashboard.php">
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
                                <i class="fas fa-tasks me-2"></i>Assigned Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                                <?php if (!empty($notifications)): ?>
                                    <span class="badge bg-danger ms-1"><?php echo count($notifications); ?></span>
                                <?php endif; ?>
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
                        <small class="text-muted">Warden/Proctor</small>
                        <p class="mb-1 fw-bold"><?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?></p>
                        <small class="text-muted">ID: <?php echo $warden['warden_id'] ?? 'N/A'; ?></small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Warden Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="refreshDashboard()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-warning">
                                        <i class="fas fa-tasks text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">Assigned Issues</h6>
                                        <h4 class="mb-0"><?php echo $stats['total_assigned'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-info">
                                        <i class="fas fa-cog text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">In Progress</h6>
                                        <h4 class="mb-0"><?php echo $stats['in_progress'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stats-icon bg-success">
                                        <i class="fas fa-check text-white"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="card-title mb-0">Resolved Today</h6>
                                        <h4 class="mb-0"><?php echo $stats['resolved_today'] ?? 0; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule & Quick Actions -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Today's Schedule</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($todaySchedule): ?>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="schedule-info-item">
                                                <label class="text-muted">Shift Type</label>
                                                <h5 class="mb-0 text-primary"><?php echo $todaySchedule['shift_type']; ?></h5>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="schedule-info-item">
                                                <label class="text-muted">Block Assigned</label>
                                                <h5 class="mb-0 text-success"><?php echo $todaySchedule['block_assigned'] ?? 'All Blocks'; ?></h5>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="schedule-info-item">
                                                <label class="text-muted">Date</label>
                                                <h5 class="mb-0"><?php echo date('M d, Y', strtotime($todaySchedule['shift_date'])); ?></h5>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($todaySchedule['notes']): ?>
                                        <hr>
                                        <div>
                                            <label class="text-muted">Notes</label>
                                            <p class="mb-0"><?php echo $todaySchedule['notes']; ?></p>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No Schedule for Today</h5>
                                        <p class="text-muted">Contact administration for schedule assignment</p>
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
                                    <a href="issues.php" class="btn btn-warning">
                                        <i class="fas fa-tasks me-2"></i>View Tasks
                                    </a>
                                    <a href="schedule.php" class="btn btn-info">
                                        <i class="fas fa-calendar me-2"></i>My Schedule
                                    </a>
                                    <a href="notifications.php" class="btn btn-secondary">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assigned Issues -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>My Assigned Issues</h5>
                                <a href="issues.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($assignedIssues)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Issue Type</th>
                                                    <th>Student</th>
                                                    <th>Description</th>
                                                    <th>Priority</th>
                                                    <th>Submitted</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assignedIssues as $issue): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-secondary">
                                                                <?php echo ucfirst($issue['issue_type']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?>
                                                            <br><small class="text-muted"><?php echo $issue['student_id']; ?></small>
                                                        </td>
                                                        <td>
                                                            <span title="<?php echo htmlspecialchars($issue['description']); ?>">
                                                                <?php echo strlen($issue['description']) > 50 ?
                                                                    substr($issue['description'], 0, 50) . '...' :
                                                                    $issue['description']; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?php
                                                                echo match($issue['priority']) {
                                                                    'High' => 'danger',
                                                                    'Medium' => 'warning',
                                                                    'Low' => 'success',
                                                                    default => 'secondary'
                                                                };
                                                            ?>"><?php echo $issue['priority']; ?></span>
                                                        </td>
                                                        <td><?php echo date('M d, H:i', strtotime($issue['submitted_date'])); ?></td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $issue['status']; ?></span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <button class="btn btn-outline-success btn-sm"
                                                                        onclick="updateIssueStatus(<?php echo $issue['id']; ?>, 'Resolved')">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                                <button class="btn btn-outline-info btn-sm"
                                                                        onclick="viewIssueDetails(<?php echo $issue['id']; ?>)">
                                                                    <i class="fas fa-eye"></i>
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
                                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                        <h5 class="text-muted">No Assigned Issues</h5>
                                        <p class="text-muted">All caught up! No issues currently assigned to you.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Schedule & Notifications -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Upcoming Schedule</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($upcomingSchedules)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($upcomingSchedules as $schedule): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo date('M d, Y', strtotime($schedule['shift_date'])); ?></strong>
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
                                        <p class="text-muted mb-0">No upcoming schedules</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Recent Notifications</h5>
                                <a href="notifications.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($notifications)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo $notification['title']; ?></h6>
                                                        <p class="mb-1 text-muted small"><?php echo $notification['message']; ?></p>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, H:i', strtotime($notification['created_date'])); ?>
                                                        </small>
                                                    </div>
                                                    <?php if (!$notification['is_read']): ?>
                                                        <span class="badge bg-danger">New</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No notifications</p>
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

        function updateIssueStatus(issueId, status) {
            Swal.fire({
                title: 'Update Issue Status',
                text: `Are you sure you want to mark this issue as ${status}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Update issue status via AJAX
                    fetch('update-issue.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            issue_id: issueId,
                            status: status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', 'Issue status updated successfully.', 'success')
                                .then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message || 'Failed to update issue.', 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error!', 'Network error occurred.', 'error');
                    });
                }
            });
        }

        function viewIssueDetails(issueId) {
            // Redirect to issue details page (to be implemented)
            window.location.href = `issue-details.php?id=${issueId}`;
        }

        // Auto-refresh every 5 minutes
        setInterval(refreshDashboard, 300000);
    </script>
</body>
</html>

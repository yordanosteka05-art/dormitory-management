<?php
/**
 * Warden Issues Page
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

// Handle issue resolution
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_issue'])) {
    $issueId = $_POST['issue_id'] ?? '';
    $resolutionNotes = $_POST['resolution_notes'] ?? '';

    if ($issueId) {
        try {
            $db->execute(
                "UPDATE issues SET status = 'Resolved', resolution_notes = ?, updated_date = NOW() WHERE id = ? AND assigned_warden_id = (SELECT id FROM wardens WHERE user_id = ?)",
                [$resolutionNotes, $issueId, $warden['id']]
            );

            // Create notification for student
            $studentInfo = $db->selectOne("
                SELECT u.id, u.first_name, u.last_name
                FROM issues i
                JOIN students s ON i.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE i.id = ?
            ", [$issueId]);

            if ($studentInfo) {
                $db->execute(
                    "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                    [
                        $studentInfo['id'],
                        'Issue Resolved',
                        'Your maintenance issue has been resolved. Please check the resolution notes.',
                        'Success'
                    ]
                );
            }

            // Create notification for admin
            $adminUsers = $db->select("SELECT u.id FROM users u JOIN admins a ON u.id = a.user_id");
            foreach ($adminUsers as $admin) {
                $db->execute(
                    "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                    [
                        $admin['id'],
                        'Issue Resolved by Warden',
                        'A maintenance issue has been resolved by ' . $warden['first_name'] . ' ' . $warden['last_name'],
                        'Info'
                    ]
                );
            }

            $message = 'Issue resolved successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to resolve issue: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'assigned'; // assigned, in_progress, resolved

// Build query for warden's issues
$query = "
    SELECT i.*,
           s.student_id,
           u.first_name as student_first, u.last_name as student_last,
           ra.block_name, ra.floor_number, ra.room_number
    FROM issues i
    JOIN students s ON i.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.is_active = 1
    WHERE i.assigned_warden_id = (SELECT id FROM wardens WHERE user_id = ?)
";

$params = [$warden['id']];

if ($statusFilter !== 'all') {
    switch ($statusFilter) {
        case 'assigned':
            $query .= " AND i.status IN ('In Progress', 'Assigned')";
            break;
        case 'in_progress':
            $query .= " AND i.status = 'In Progress'";
            break;
        case 'resolved':
            $query .= " AND i.status = 'Resolved'";
            break;
    }
}

$query .= " ORDER BY
    CASE i.priority
        WHEN 'High' THEN 1
        WHEN 'Medium' THEN 2
        WHEN 'Low' THEN 3
    END,
    i.submitted_date DESC";

$issues = $db->select($query, $params);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_assigned,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_today,
        SUM(CASE WHEN priority = 'High' THEN 1 ELSE 0 END) as high_priority
    FROM issues
    WHERE assigned_warden_id = (SELECT id FROM wardens WHERE user_id = ?)
";
$stats = $db->selectOne($statsQuery, [$warden['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-1"></i>My Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="issues.php">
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
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-calendar me-2"></i>My Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="issues.php">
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
                        <small class="text-muted">Task Overview</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_assigned'] ?? 0; ?> Total Tasks</p>
                        <small class="text-warning">
                            <?php echo $stats['in_progress'] ?? 0; ?> In Progress
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Assigned Tasks</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="refreshIssues()">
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
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-tasks text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_assigned'] ?? 0; ?></h4>
                                <small class="text-muted">Total Assigned</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-cog text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['in_progress'] ?? 0; ?></h4>
                                <small class="text-muted">In Progress</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['resolved_today'] ?? 0; ?></h4>
                                <small class="text-muted">Resolved Today</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-danger mx-auto mb-2">
                                    <i class="fas fa-exclamation-triangle text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['high_priority'] ?? 0; ?></h4>
                                <small class="text-muted">High Priority</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-6">
                                <label for="status" class="form-label">Filter by Status</label>
                                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                                    <option value="assigned" <?php echo $statusFilter === 'assigned' ? 'selected' : ''; ?>>Assigned & In Progress</option>
                                    <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress Only</option>
                                    <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Tasks</option>
                                </select>
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <a href="issues.php" class="btn btn-outline-secondary me-2">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                                <div class="form-text ms-auto">
                                    Showing <?php echo count($issues); ?> task(s)
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Issues List -->
                <?php if (!empty($issues)): ?>
                    <div class="row">
                        <?php foreach ($issues as $issue): ?>
                            <div class="col-12 mb-4">
                                <div class="card issue-card <?php echo $issue['priority'] === 'High' ? 'border-danger' : ''; ?>">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-start">
                                                    <div class="issue-icon me-3 <?php echo $issue['priority'] === 'High' ? 'high-priority' : ''; ?>">
                                                        <i class="fas fa-<?php
                                                            echo match($issue['issue_type']) {
                                                                'Electrical' => 'bolt',
                                                                'Water' => 'tint',
                                                                'Key' => 'key',
                                                                'Window' => 'window-maximize',
                                                                'Door' => 'door-open',
                                                                default => 'question-circle'
                                                            };
                                                        ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex align-items-center mb-2">
                                                            <h5 class="card-title mb-0"><?php echo ucfirst($issue['issue_type']); ?> Issue</h5>
                                                            <span class="badge bg-<?php
                                                                echo match($issue['priority']) {
                                                                    'High' => 'danger',
                                                                    'Medium' => 'warning',
                                                                    'Low' => 'success',
                                                                    default => 'secondary'
                                                                };
                                                                ?> ms-2">
                                                                <?php echo $issue['priority']; ?> Priority
                                                            </span>
                                                        </div>

                                                        <p class="card-text text-muted mb-2"><?php echo htmlspecialchars($issue['description']); ?></p>

                                                        <div class="issue-meta">
                                                            <div class="meta-item">
                                                                <i class="fas fa-user me-1"></i>
                                                                <strong><?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?></strong>
                                                                (ID: <?php echo $issue['student_id']; ?>)
                                                            </div>

                                                            <?php if ($issue['block_name']): ?>
                                                                <div class="meta-item">
                                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                                    Room: <?php echo $issue['block_name'] . '-' . $issue['floor_number'] . $issue['room_number']; ?>
                                                                </div>
                                                            <?php endif; ?>

                                                            <div class="meta-item">
                                                                <i class="fas fa-calendar me-1"></i>
                                                                Reported: <?php echo date('M d, Y H:i', strtotime($issue['submitted_date'])); ?>
                                                            </div>

                                                            <?php if ($issue['status'] === 'Resolved' && $issue['resolution_notes']): ?>
                                                                <div class="meta-item">
                                                                    <i class="fas fa-check-circle text-success me-1"></i>
                                                                    <strong>Resolution:</strong> <?php echo htmlspecialchars(substr($issue['resolution_notes'], 0, 100)); ?>
                                                                    <?php if (strlen($issue['resolution_notes']) > 100): ?>...<?php endif; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4 text-md-end">
                                                <div class="issue-status mb-3">
                                                    <span class="badge fs-6 bg-<?php
                                                        echo match($issue['status']) {
                                                            'Submitted' => 'warning',
                                                            'In Progress' => 'info',
                                                            'Resolved' => 'success',
                                                            'Declined' => 'danger',
                                                            'Assigned' => 'primary',
                                                            default => 'secondary'
                                                        };
                                                    ?> px-3 py-2">
                                                        <i class="fas fa-<?php
                                                            echo match($issue['status']) {
                                                                'Submitted' => 'clock',
                                                                'In Progress' => 'cog fa-spin',
                                                                'Resolved' => 'check',
                                                                'Declined' => 'times',
                                                                'Assigned' => 'user-plus',
                                                                default => 'question'
                                                            };
                                                        ?> me-1"></i>
                                                        <?php echo $issue['status']; ?>
                                                    </span>
                                                </div>

                                                <div class="issue-actions">
                                                    <?php if ($issue['status'] === 'Assigned'): ?>
                                                        <div class="btn-group btn-group-sm me-2" role="group">
                                                            <button class="btn btn-success" onclick="updateIssueStatus(<?php echo $issue['id']; ?>, 'accept', '<?php echo addslashes($issue['student_first'] . ' ' . $issue['student_last']); ?>', '<?php echo addslashes(ucfirst($issue['issue_type'])); ?>')">
                                                                <i class="fas fa-check me-1"></i>Accept
                                                            </button>
                                                            <button class="btn btn-outline-danger" onclick="updateIssueStatus(<?php echo $issue['id']; ?>, 'decline', '<?php echo addslashes($issue['student_first'] . ' ' . $issue['student_last']); ?>', '<?php echo addslashes(ucfirst($issue['issue_type'])); ?>')">
                                                                <i class="fas fa-times me-1"></i>Decline
                                                            </button>
                                                        </div>
                                                        <button class="btn btn-outline-secondary btn-sm" onclick="viewIssueDetails(<?php echo $issue['id']; ?>)">
                                                            <i class="fas fa-eye me-1"></i>Details
                                                        </button>
                                                    <?php elseif ($issue['status'] === 'In Progress'): ?>
                                                        <button class="btn btn-success btn-sm me-2" onclick="resolveIssue(<?php echo $issue['id']; ?>, '<?php echo addslashes($issue['student_first'] . ' ' . $issue['student_last']); ?>', '<?php echo addslashes(ucfirst($issue['issue_type'])); ?>')">
                                                            <i class="fas fa-check me-1"></i>Resolve
                                                        </button>
                                                        <button class="btn btn-outline-secondary btn-sm" onclick="viewIssueDetails(<?php echo $issue['id']; ?>)">
                                                            <i class="fas fa-eye me-1"></i>Details
                                                        </button>
                                                    <?php elseif ($issue['status'] === 'Resolved'): ?>
                                                        <button class="btn btn-outline-info btn-sm" onclick="viewResolutionDetails(<?php echo $issue['id']; ?>, '<?php echo addslashes($issue['resolution_notes'] ?? 'No details provided'); ?>')">
                                                            <i class="fas fa-sticky-note me-1"></i>Resolution
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-clipboard-check fa-4x text-success mb-4"></i>
                            <h3 class="text-muted mb-3">
                                <?php
                                if ($statusFilter === 'assigned') {
                                    echo 'No Assigned Tasks';
                                } elseif ($statusFilter === 'in_progress') {
                                    echo 'No Tasks In Progress';
                                } elseif ($statusFilter === 'resolved') {
                                    echo 'No Resolved Tasks';
                                } else {
                                    echo 'No Tasks Found';
                                }
                                ?>
                            </h3>
                            <p class="text-muted mb-4">
                                <?php
                                if ($statusFilter === 'assigned') {
                                    echo 'You currently have no maintenance tasks assigned to you.';
                                } elseif ($statusFilter === 'in_progress') {
                                    echo 'You have no tasks currently in progress.';
                                } elseif ($statusFilter === 'resolved') {
                                    echo 'You haven\'t resolved any tasks yet.';
                                } else {
                                    echo 'No tasks match your current filter criteria.';
                                }
                                ?>
                            </p>
                            <?php if ($statusFilter !== 'all'): ?>
                                <a href="issues.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-tools me-2"></i>Maintenance Tips</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="tip-card">
                                            <i class="fas fa-clock text-primary"></i>
                                            <h6>Response Time</h6>
                                            <p>High priority issues should be addressed within 24 hours.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="tip-card">
                                            <i class="fas fa-sticky-note text-success"></i>
                                            <h6>Documentation</h6>
                                            <p>Always provide detailed resolution notes for completed tasks.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="tip-card">
                                            <i class="fas fa-users text-info"></i>
                                            <h6>Communication</h6>
                                            <p>Keep students informed about the status of their issues.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Resolve Issue Modal -->
    <div class="modal fade" id="resolveIssueModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Resolve Issue</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="resolve_issue_id" name="issue_id">

                        <div class="alert alert-info">
                            <strong>Issue:</strong> <span id="resolve-issue-info"></span>
                        </div>

                        <div class="mb-3">
                            <label for="resolution_notes" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Resolution Notes <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="resolution_notes" name="resolution_notes" rows="4"
                                      placeholder="Describe what was done to resolve this issue..." required></textarea>
                            <div class="form-text">
                                Provide detailed information about the resolution for future reference and student records.
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Resolution Type</label>
                                    <select class="form-select" id="resolution_type">
                                        <option value="repaired">Repaired</option>
                                        <option value="replaced">Replaced</option>
                                        <option value="maintained">Routine Maintenance</option>
                                        <option value="referred">Referred to External Service</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Time Spent</label>
                                    <select class="form-select" id="time_spent">
                                        <option value="< 15 min">Less than 15 minutes</option>
                                        <option value="15-30 min">15-30 minutes</option>
                                        <option value="30-60 min">30-60 minutes</option>
                                        <option value="1-2 hours">1-2 hours</option>
                                        <option value="> 2 hours">More than 2 hours</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="resolve_issue" class="btn btn-success">Mark as Resolved</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .issue-card {
            border: none;
            border-left: 4px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .issue-card:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left-color: #2563eb;
        }

        .issue-card.border-danger {
            border-left-color: #dc2626;
        }

        .issue-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #2563eb;
            flex-shrink: 0;
        }

        .issue-icon.high-priority {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
        }

        .issue-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            font-size: 0.875rem;
            color: #6b7280;
        }

        .issue-status .badge {
            font-weight: 600;
            font-size: 0.875rem;
        }

        .issue-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .tip-card {
            text-align: center;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }

        .tip-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .tip-card h6 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .tip-card p {
            color: #6b7280;
            font-size: 0.875rem;
            margin: 0;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshIssues() {
            location.reload();
        }

        function viewIssueDetails(issueId) {
            // Redirect to detailed issue view (to be implemented)
            window.location.href = `issue-details.php?id=${issueId}`;
        }

        function resolveIssue(issueId, studentName, issueType) {
            document.getElementById('resolve_issue_id').value = issueId;
            document.getElementById('resolve-issue-info').textContent = `${issueType} reported by ${studentName}`;

            const modal = new bootstrap.Modal(document.getElementById('resolveIssueModal'));
            modal.show();
        }

        function updateIssueStatus(issueId, action, studentName, issueType) {
            const actionText = action === 'accept' ? 'Accept' : 'Decline';
            const actionColor = action === 'accept' ? '#28a745' : '#dc3545';

            Swal.fire({
                title: `${actionText} Issue?`,
                text: `Are you sure you want to ${action} the ${issueType} issue reported by ${studentName}?`,
                icon: action === 'accept' ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: actionColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${action} it!`
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Please wait while we update the issue status.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Send AJAX request
                    fetch('update-issue.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            issue_id: issueId,
                            action: action
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: data.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: data.message || 'Failed to update issue status.'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Network Error',
                            text: 'Failed to update issue. Please check your connection and try again.'
                        });
                    });
                }
            });
        }

        function viewResolutionDetails(issueId, notes) {
            Swal.fire({
                title: 'Resolution Details',
                html: `<div style="text-align: left;">${notes.replace(/\n/g, '<br>')}</div>`,
                icon: 'info',
                confirmButtonText: 'OK',
                width: '600px'
            });
        }

        // Auto-insert common phrases into resolution notes
        document.getElementById('resolution_type')?.addEventListener('change', function() {
            const textarea = document.getElementById('resolution_notes');
            const currentValue = textarea.value;
            const resolutionType = this.value;

            let prefix = '';
            switch(resolutionType) {
                case 'repaired':
                    prefix = 'Issue has been repaired. ';
                    break;
                case 'replaced':
                    prefix = 'Component has been replaced. ';
                    break;
                case 'maintained':
                    prefix = 'Routine maintenance performed. ';
                    break;
                case 'referred':
                    prefix = 'Issue referred to external service provider. ';
                    break;
            }

            if (prefix && !currentValue.startsWith(prefix)) {
                textarea.value = prefix + currentValue;
            }
        });

        // Auto-refresh every 3 minutes for active tasks
        setInterval(function() {
            if (!document.hidden && document.querySelector('.badge:contains("In Progress")')) {
                refreshIssues();
            }
        }, 180000); // 3 minutes
    </script>
</body>
</html>

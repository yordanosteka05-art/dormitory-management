<?php
/**
 * Issue Management Page - Admin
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

// Handle actions
$message = '';
$messageType = '';

// Handle issue assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_issue'])) {
    $issueId = $_POST['issue_id'] ?? '';
    $wardenId = $_POST['warden_id'] ?? '';

    if ($issueId && $wardenId) {
        try {
            $db->execute(
                "UPDATE issues SET assigned_warden_id = ?, status = 'In Progress', updated_date = NOW() WHERE id = ?",
                [$wardenId, $issueId]
            );

            // Create notification for the warden
            $wardenInfo = $db->selectOne("SELECT u.id FROM wardens w JOIN users u ON w.user_id = u.id WHERE w.id = ?", [$wardenId]);
            if ($wardenInfo) {
                $db->execute(
                    "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                    [
                        $wardenInfo['id'],
                        'New Issue Assigned',
                        'You have been assigned a new maintenance issue. Please check your dashboard.',
                        'Info'
                    ]
                );
            }

            $message = 'Issue assigned successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to assign issue: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$priorityFilter = $_GET['priority'] ?? 'all';

// Build query for issues
$query = "
    SELECT i.*,
           s.student_id,
           u.first_name as student_first, u.last_name as student_last,
           ra.block_name, ra.floor_number, ra.room_number,
           CASE
               WHEN w.user_id IS NOT NULL THEN CONCAT(wu.first_name, ' ', wu.last_name)
               ELSE 'Unassigned'
           END as warden_name
    FROM issues i
    JOIN students s ON i.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.is_active = 1
    LEFT JOIN wardens w ON i.assigned_warden_id = w.id
    LEFT JOIN users wu ON w.user_id = wu.id
";

$params = [];

if ($statusFilter !== 'all') {
    $query .= " WHERE i.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter !== 'all') {
    $whereClause = isset($params[0]) ? " AND" : " WHERE";
    $query .= "$whereClause i.priority = ?";
    $params[] = $priorityFilter;
}

$query .= " ORDER BY
    CASE i.priority
        WHEN 'High' THEN 1
        WHEN 'Medium' THEN 2
        WHEN 'Low' THEN 3
    END,
    i.submitted_date DESC";

$issues = $db->select($query, $params);

// Get wardens for assignment dropdown
$wardens = $db->select("
    SELECT w.id, u.first_name, u.last_name
    FROM wardens w
    JOIN users u ON w.user_id = u.id
    ORDER BY u.first_name, u.last_name
");

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_issues,
        SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'Declined' THEN 1 ELSE 0 END) as declined,
        SUM(CASE WHEN priority = 'High' THEN 1 ELSE 0 END) as `high_priority`
    FROM issues
";
$stats = $db->selectOne($statsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Management - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="issues.php">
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
                            <a class="nav-link active" href="issues.php">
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
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Issue Overview</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_issues'] ?? 0; ?> Total</p>
                        <small class="text-danger">
                            <?php echo $stats['high_priority'] ?? 0; ?> High Priority
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Issue Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshIssues()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="exportIssues()">
                                <i class="fas fa-download me-1"></i>Export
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
                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-list text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_issues'] ?? 0; ?></h4>
                                <small class="text-muted">Total Issues</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['submitted'] ?? 0; ?></h4>
                                <small class="text-muted">Submitted</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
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

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['resolved'] ?? 0; ?></h4>
                                <small class="text-muted">Resolved</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-danger mx-auto mb-2">
                                    <i class="fas fa-times text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['declined'] ?? 0; ?></h4>
                                <small class="text-muted">Declined</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-6">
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
                            <div class="col-md-4">
                                <label for="status" class="form-label">Filter by Status</label>
                                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                    <option value="Submitted" <?php echo $statusFilter === 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
                                    <option value="In Progress" <?php echo $statusFilter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Resolved" <?php echo $statusFilter === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="Declined" <?php echo $statusFilter === 'Declined' ? 'selected' : ''; ?>>Declined</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="priority" class="form-label">Filter by Priority</label>
                                <select class="form-select" id="priority" name="priority" onchange="this.form.submit()">
                                    <option value="all" <?php echo $priorityFilter === 'all' ? 'selected' : ''; ?>>All Priorities</option>
                                    <option value="High" <?php echo $priorityFilter === 'High' ? 'selected' : ''; ?>>High</option>
                                    <option value="Medium" <?php echo $priorityFilter === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="Low" <?php echo $priorityFilter === 'Low' ? 'selected' : ''; ?>>Low</option>
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <a href="issues.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Issues Table -->
                <?php if (!empty($issues)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Issues (<?php echo count($issues); ?> issues)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Issue</th>
                                            <th>Student</th>
                                            <th>Room</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Assigned To</th>
                                            <th>Submitted</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($issues as $issue): ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong><?php echo ucfirst($issue['issue_type']); ?></strong>
                                                        <br><small class="text-muted"><?php echo substr($issue['description'], 0, 50) . (strlen($issue['description']) > 50 ? '...' : ''); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?>
                                                    <br><small class="text-muted"><?php echo $issue['student_id']; ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($issue['block_name']): ?>
                                                        <?php echo $issue['block_name'] . '-' . $issue['floor_number'] . $issue['room_number']; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        echo match($issue['priority']) {
                                                            'High' => 'danger',
                                                            'Medium' => 'warning',
                                                            'Low' => 'success',
                                                            default => 'secondary'
                                                        };
                                                    ?>">
                                                        <?php echo $issue['priority']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        echo match($issue['status']) {
                                                            'Submitted' => 'warning',
                                                            'In Progress' => 'info',
                                                            'Resolved' => 'success',
                                                            'Declined' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?>">
                                                        <?php echo $issue['status']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $issue['warden_name']; ?></td>
                                                <td><?php echo date('M d, H:i', strtotime($issue['submitted_date'])); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-info btn-sm" onclick="viewIssue(<?php echo $issue['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <?php if ($issue['status'] === 'Submitted' && !empty($wardens)): ?>
                                                            <button class="btn btn-outline-primary btn-sm" onclick="assignIssue(<?php echo $issue['id']; ?>, '<?php echo addslashes($issue['student_first'] . ' ' . $issue['student_last']); ?>', '<?php echo addslashes(ucfirst($issue['issue_type'])); ?>')">
                                                                <i class="fas fa-user-plus"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if ($issue['status'] === 'In Progress'): ?>
                                                            <button class="btn btn-outline-success btn-sm" onclick="resolveIssue(<?php echo $issue['id']; ?>)">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-check-circle fa-4x text-success mb-4"></i>
                            <h3 class="text-muted mb-3">No Issues Found</h3>
                            <p class="text-muted mb-4">
                                <?php if ($statusFilter !== 'all' || $priorityFilter !== 'all'): ?>
                                    No issues match your current filters. Try adjusting your filter criteria.
                                <?php else: ?>
                                    Great! There are no maintenance issues to manage at this time.
                                <?php endif; ?>
                            </p>
                            <?php if ($statusFilter !== 'all' || $priorityFilter !== 'all'): ?>
                                <a href="issues.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Assign Issue Modal -->
    <div class="modal fade" id="assignIssueModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Issue to Warden</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="assign_issue_id" name="issue_id">
                        <div class="mb-3">
                            <label for="assign_warden_id" class="form-label">Select Warden</label>
                            <select class="form-select" id="assign_warden_id" name="warden_id" required>
                                <option value="">Choose a warden...</option>
                                <?php foreach ($wardens as $warden): ?>
                                    <option value="<?php echo $warden['id']; ?>">
                                        <?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="assignment-info" class="alert alert-info">
                            <strong>Issue:</strong> <span id="issue-info"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="assign_issue" class="btn btn-primary">Assign Issue</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshIssues() {
            location.reload();
        }

        function exportIssues() {
            // Export functionality (to be implemented)
            Swal.fire({
                icon: 'info',
                title: 'Export Feature',
                text: 'Issue export functionality will be implemented soon.'
            });
        }

        function viewIssue(issueId) {
            // Redirect to issue details page (to be implemented)
            window.location.href = `issue-details.php?id=${issueId}`;
        }

        function assignIssue(issueId, studentName, issueType) {
            document.getElementById('assign_issue_id').value = issueId;
            document.getElementById('issue-info').textContent = `${issueType} reported by ${studentName}`;

            const modal = new bootstrap.Modal(document.getElementById('assignIssueModal'));
            modal.show();
        }

        function resolveIssue(issueId) {
            Swal.fire({
                title: 'Resolve Issue',
                text: 'Mark this issue as resolved?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, resolve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create a form and submit it
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';

                    const issueInput = document.createElement('input');
                    issueInput.type = 'hidden';
                    issueInput.name = 'resolve_issue_id';
                    issueInput.value = issueId;

                    const submitInput = document.createElement('input');
                    submitInput.type = 'hidden';
                    submitInput.name = 'resolve_issue';
                    submitInput.value = '1';

                    form.appendChild(issueInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>

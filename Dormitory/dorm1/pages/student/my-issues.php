<?php
/**
 * My Issues Page - Student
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

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$priorityFilter = $_GET['priority'] ?? 'all';

// Build query based on filters
$query = "
    SELECT i.*,
           CASE
               WHEN w.user_id IS NOT NULL THEN CONCAT(wu.first_name, ' ', wu.last_name)
               ELSE 'Unassigned'
           END as warden_name,
           wu.first_name as warden_first, wu.last_name as warden_last
    FROM issues i
    LEFT JOIN wardens w ON i.assigned_warden_id = w.id
    LEFT JOIN users wu ON w.user_id = wu.id
    WHERE i.student_id = (SELECT id FROM students WHERE user_id = ?)
";

$params = [$student['id']];

if ($statusFilter !== 'all') {
    $query .= " AND i.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter !== 'all') {
    $query .= " AND i.priority = ?";
    $params[] = $priorityFilter;
}

$query .= " ORDER BY i.submitted_date DESC";

$issues = $db->select($query, $params);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'Declined' THEN 1 ELSE 0 END) as declined
    FROM issues
    WHERE student_id = (SELECT id FROM students WHERE user_id = ?)
";
$stats = $db->selectOne($statsQuery, [$student['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Issues - <?php echo APP_NAME; ?></title>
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
                <i class="fas fa-building me-2"></i>
                <?php echo APP_NAME; ?>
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
                        <a class="nav-link active" href="my-issues.php">
                            <i class="fas fa-list me-1"></i>My Issues
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="announcements.php">
                            <i class="fas fa-bullhorn me-1"></i>Announcements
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
                            <a class="nav-link" href="dashboard.php">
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
                            <a class="nav-link active" href="my-issues.php">
                                <i class="fas fa-list me-2"></i>My Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="announcements.php">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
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
                        <small class="text-muted">Issue Summary</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total'] ?? 0; ?> Total Issues</p>
                        <small class="text-<?php echo ($stats['submitted'] ?? 0) > 0 ? 'warning' : 'success'; ?>">
                            <?php echo $stats['submitted'] ?? 0; ?> Pending
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Issues</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="report-issue.php" class="btn btn-sm btn-danger">
                                <i class="fas fa-plus me-1"></i>Report New Issue
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-list text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h4>
                                <small class="text-muted">Total Issues</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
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
                                <h4 class="mb-0"><?php echo $stats['resolved'] ?? 0; ?></h4>
                                <small class="text-muted">Resolved</small>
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
                                <a href="my-issues.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Issues List -->
                <?php if (!empty($issues)): ?>
                    <div class="row">
                        <?php foreach ($issues as $issue): ?>
                            <div class="col-12 mb-3">
                                <div class="card issue-card">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-start">
                                                    <div class="issue-icon me-3">
                                                        <i class="fas fa-<?php
                                                            echo match($issue['issue_type']) {
                                                                'Electrical' => 'bolt',
                                                                'Water' => 'tint',
                                                                'Key' => 'key',
                                                                'Window' => 'window-maximize',
                                                                'Door' => 'door-open',
                                                                default => 'question-circle'
                                                            };
                                                        ?> text-primary"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h5 class="card-title mb-1"><?php echo ucfirst($issue['issue_type']); ?> Issue</h5>
                                                        <p class="card-text text-muted mb-2"><?php echo $issue['description']; ?></p>

                                                        <div class="issue-meta">
                                                            <small class="text-muted me-3">
                                                                <i class="fas fa-calendar me-1"></i>
                                                                <?php echo date('M d, Y H:i', strtotime($issue['submitted_date'])); ?>
                                                            </small>

                                                            <?php if ($issue['assigned_warden_id']): ?>
                                                                <small class="text-muted me-3">
                                                                    <i class="fas fa-user-tie me-1"></i>
                                                                    Assigned to: <?php echo $issue['warden_name']; ?>
                                                                </small>
                                                            <?php endif; ?>

                                                            <span class="badge bg-<?php
                                                                echo match($issue['priority']) {
                                                                    'High' => 'danger',
                                                                    'Medium' => 'warning',
                                                                    'Low' => 'success',
                                                                    default => 'secondary'
                                                                };
                                                            ?>">
                                                                <?php echo $issue['priority']; ?> Priority
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4 text-md-end">
                                                <div class="issue-status mb-2">
                                                    <span class="badge fs-6 bg-<?php
                                                        echo match($issue['status']) {
                                                            'Submitted' => 'warning',
                                                            'In Progress' => 'info',
                                                            'Resolved' => 'success',
                                                            'Declined' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?> px-3 py-2">
                                                        <i class="fas fa-<?php
                                                            echo match($issue['status']) {
                                                                'Submitted' => 'clock',
                                                                'In Progress' => 'cog fa-spin',
                                                                'Resolved' => 'check',
                                                                'Declined' => 'times',
                                                                default => 'question'
                                                            };
                                                        ?> me-1"></i>
                                                        <?php echo $issue['status']; ?>
                                                    </span>
                                                </div>

                                                <?php if ($issue['status'] === 'Resolved' && !empty($issue['resolution_notes'])): ?>
                                                    <button class="btn btn-sm btn-outline-info" onclick="showResolutionNotes(<?php echo $issue['id']; ?>, '<?php echo addslashes($issue['resolution_notes']); ?>')">
                                                        <i class="fas fa-sticky-note me-1"></i>Resolution Notes
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination could be added here if needed -->

                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-clipboard-list fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">No Issues Found</h3>
                            <p class="text-muted mb-4">
                                <?php if ($statusFilter !== 'all' || $priorityFilter !== 'all'): ?>
                                    No issues match your current filters. Try adjusting your filter criteria.
                                <?php else: ?>
                                    You haven't reported any maintenance issues yet.
                                <?php endif; ?>
                            </p>
                            <div class="d-flex justify-content-center gap-2">
                                <?php if ($statusFilter !== 'all' || $priorityFilter !== 'all'): ?>
                                    <a href="my-issues.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear Filters
                                    </a>
                                <?php endif; ?>
                                <a href="report-issue.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i>Report New Issue
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <style>
        .issue-card {
            border: none;
            border-left: 4px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .issue-card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border-left-color: #2563eb;
        }

        .issue-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .issue-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1rem;
        }

        .issue-status .badge {
            font-weight: 600;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function showResolutionNotes(issueId, notes) {
            Swal.fire({
                title: 'Resolution Notes',
                text: notes,
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }

        // Auto-refresh every 2 minutes to show updated statuses
        setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 120000);
    </script>
</body>
</html>

<?php
/**
 * Issue Details Page
 * Accessible to both admins and wardens
 * Shows detailed information about a specific issue
 */

session_start();
require_once 'includes/classes/Auth.php';
require_once 'includes/classes/Database.php';

$auth = new Auth();
$auth->requireAuth(); // Allow both admins and wardens

$user = $auth->getCurrentUser();
$db = Database::getInstance();

// Get issue ID from URL
$issueId = $_GET['id'] ?? '';

if (!$issueId) {
    header('Location: index.php');
    exit();
}

// Get issue details with related information
$issueQuery = "
    SELECT i.*,
           s.student_id,
           u.first_name as student_first, u.last_name as student_last, u.email as student_email,
           ra.block_name, ra.floor_number, ra.room_number,
           CASE
               WHEN w.user_id IS NOT NULL THEN CONCAT(wu.first_name, ' ', wu.last_name)
               ELSE 'Unassigned'
           END as warden_name,
           wu.email as warden_email
    FROM issues i
    JOIN students s ON i.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.is_active = 1
    LEFT JOIN wardens w ON i.assigned_warden_id = w.id
    LEFT JOIN users wu ON w.user_id = wu.id
    WHERE i.id = ?
";

$issue = $db->selectOne($issueQuery, [$issueId]);

if (!$issue) {
    header('Location: index.php');
    exit();
}

// Check if user has permission to view this issue
$canView = false;
$canEdit = false;

if ($user['user_type'] === 'admin') {
    $canView = true;
    $canEdit = true;
} elseif ($user['user_type'] === 'warden') {
    // Wardens can only view issues assigned to them
    if ($issue['assigned_warden_id']) {
        $wardenQuery = "SELECT id FROM wardens WHERE user_id = ?";
        $wardenInfo = $db->selectOne($wardenQuery, [$user['id']]);
        if ($wardenInfo && $wardenInfo['id'] == $issue['assigned_warden_id']) {
            $canView = true;
            $canEdit = ($issue['status'] === 'In Progress' || $issue['status'] === 'Assigned');
        }
    }
}

if (!$canView) {
    header('Location: unauthorized.php');
    exit();
}

// Handle resolution form submission (for wardens)
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_issue']) && $canEdit) {
    $resolutionNotes = trim($_POST['resolution_notes'] ?? '');

    if (empty($resolutionNotes)) {
        $message = 'Resolution notes are required';
        $messageType = 'error';
    } else {
        try {
            $db->execute(
                "UPDATE issues SET status = 'Resolved', resolution_notes = ?, updated_date = NOW() WHERE id = ?",
                [$resolutionNotes, $issueId]
            );

            // Create notification for student
            $studentQuery = "SELECT u.id FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?";
            $studentInfo = $db->selectOne($studentQuery, [$issue['student_id']]);

            if ($studentInfo) {
                $db->execute(
                    "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                    [
                        $studentInfo['id'],
                        'Issue Resolved',
                        'Your maintenance issue has been resolved. Please check the resolution details.',
                        'Success'
                    ]
                );
            }

            $message = 'Issue resolved successfully!';
            $messageType = 'success';

            // Refresh issue data
            $issue = $db->selectOne($issueQuery, [$issueId]);
        } catch (Exception $e) {
            $message = 'Failed to resolve issue: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle assignment change (for admins)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_assignment']) && $user['user_type'] === 'admin') {
    $newWardenId = $_POST['warden_id'] ?? '';

    try {
        $db->execute(
            "UPDATE issues SET assigned_warden_id = ?, status = 'In Progress', updated_date = NOW() WHERE id = ?",
            [$newWardenId ?: null, $issueId]
        );

        $message = 'Issue assignment updated successfully!';
        $messageType = 'success';

        // Refresh issue data
        $issue = $db->selectOne($issueQuery, [$issueId]);
    } catch (Exception $e) {
        $message = 'Failed to update assignment: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get wardens for assignment dropdown (for admins)
$wardens = [];
if ($user['user_type'] === 'admin') {
    $wardens = $db->select("
        SELECT w.id, u.first_name, u.last_name
        FROM wardens w
        JOIN users u ON w.user_id = u.id
        WHERE u.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
}

// Get issue timeline/updates (could be implemented later)
$timeline = [
    [
        'date' => $issue['submitted_date'],
        'action' => 'Issue Submitted',
        'details' => 'Issue reported by student',
        'user' => $issue['student_first'] . ' ' . $issue['student_last']
    ]
];

if ($issue['assigned_warden_id']) {
    $timeline[] = [
        'date' => $issue['submitted_date'], // Could track actual assignment date
        'action' => 'Assigned to Warden',
        'details' => 'Issue assigned to maintenance team',
        'user' => $issue['warden_name']
    ];
}

if ($issue['status'] === 'Resolved' && $issue['resolution_notes']) {
    $timeline[] = [
        'date' => $issue['updated_date'] ?: $issue['submitted_date'],
        'action' => 'Issue Resolved',
        'details' => 'Maintenance work completed',
        'user' => $issue['warden_name'] ?: 'Maintenance Team'
    ];
}

// Sort timeline by date
usort($timeline, function($a, $b) {
    return strtotime($a['date']) - strtotime($b['date']);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue #<?php echo $issueId; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark <?php echo $user['user_type'] === 'admin' ? 'bg-primary' : 'bg-success'; ?>">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="fas fa-<?php echo $user['user_type'] === 'admin' ? 'user-shield' : 'user-tie'; ?> me-2"></i>
                <?php echo APP_NAME; ?> - <?php echo ucfirst($user['user_type']); ?>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $user['user_type']; ?>/dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo $user['user_type']; ?>/issues.php">
                            <i class="fas fa-exclamation-triangle me-1"></i>Issues
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="javascript:history.back()">
                            <i class="fas fa-arrow-left me-1"></i>Back to Issues
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <small>Issue #<?php echo $issueId; ?></small>
                        </span>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-<?php echo $user['user_type'] === 'admin' ? 'user-shield' : 'user-tie'; ?> me-1"></i><?php echo $user['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php echo $user['user_type']; ?>/profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                            <a class="nav-link" href="<?php echo $user['user_type']; ?>/dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="<?php echo $user['user_type']; ?>/issues.php">
                                <i class="fas fa-exclamation-triangle me-2"></i>Issues
                            </a>
                        </li>
                        <?php if ($user['user_type'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/announcements.php">
                                    <i class="fas fa-bullhorn me-2"></i>Announcements
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/wardens.php">
                                    <i class="fas fa-user-tie me-2"></i>Wardens
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="warden/schedule.php">
                                    <i class="fas fa-calendar me-2"></i>My Schedule
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="warden/notifications.php">
                                    <i class="fas fa-bell me-2"></i>Notifications
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Issue Status</small>
                        <p class="mb-1 fw-bold"><?php echo $issue['status']; ?></p>
                        <small class="text-<?php
                            echo match($issue['status']) {
                                'Submitted' => 'warning',
                                'In Progress' => 'info',
                                'Resolved' => 'success',
                                'Declined' => 'danger',
                                default => 'secondary'
                            };
                        ?>">
                            <?php echo $issue['priority']; ?> Priority
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Issue #<?php echo $issueId; ?> - <?php echo ucfirst($issue['issue_type']); ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                                <i class="fas fa-print me-1"></i>Print
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="history.back()">
                                <i class="fas fa-arrow-left me-1"></i>Back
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

                <div class="row">
                    <!-- Main Issue Details -->
                    <div class="col-lg-8">
                        <!-- Issue Header -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h4 class="mb-1"><?php echo ucfirst($issue['issue_type']); ?> Issue</h4>
                                        <small class="text-muted">Reported by <?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge fs-6 bg-<?php
                                            echo match($issue['status']) {
                                                'Submitted' => 'warning',
                                                'In Progress' => 'info',
                                                'Resolved' => 'success',
                                                'Declined' => 'danger',
                                                default => 'secondary'
                                            };
                                        ?> px-3 py-2">
                                            <?php echo $issue['status']; ?>
                                        </span>
                                        <br>
                                        <small class="text-muted mt-1 d-block"><?php echo $issue['priority']; ?> Priority</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Issue Description -->
                                <div class="mb-4">
                                    <h6 class="text-muted mb-2"><i class="fas fa-comment me-1"></i>Description</h6>
                                    <div class="issue-description">
                                        <?php echo nl2br(htmlspecialchars($issue['description'])); ?>
                                    </div>
                                </div>

                                <!-- Location Information -->
                                <?php if ($issue['block_name']): ?>
                                    <div class="mb-4">
                                        <h6 class="text-muted mb-2"><i class="fas fa-map-marker-alt me-1"></i>Location</h6>
                                        <div class="location-info">
                                            <span class="badge bg-primary me-2">
                                                <i class="fas fa-building me-1"></i><?php echo $issue['block_name']; ?>
                                            </span>
                                            <span class="badge bg-info me-2">
                                                <i class="fas fa-layer-group me-1"></i>Floor <?php echo $issue['floor_number']; ?>
                                            </span>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-door-open me-1"></i>Room <?php echo $issue['room_number']; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Assignment Information -->
                                <div class="mb-4">
                                    <h6 class="text-muted mb-2"><i class="fas fa-user-cog me-1"></i>Assignment</h6>
                                    <?php if ($user['user_type'] === 'admin'): ?>
                                        <!-- Admin can change assignment -->
                                        <form method="POST" action="" class="d-flex align-items-center gap-3">
                                            <div class="flex-grow-1">
                                                <select class="form-select" name="warden_id">
                                                    <option value="">Unassign</option>
                                                    <?php foreach ($wardens as $warden): ?>
                                                        <option value="<?php echo $warden['id']; ?>"
                                                                <?php echo ($issue['assigned_warden_id'] == $warden['id']) ? 'selected' : ''; ?>>
                                                            <?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <button type="submit" name="change_assignment" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-save me-1"></i>Update
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <!-- Warden can only view assignment -->
                                        <div class="assignment-display">
                                            <?php if ($issue['warden_name'] !== 'Unassigned'): ?>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle me-2">
                                                        <i class="fas fa-user-tie text-muted"></i>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo $issue['warden_name']; ?></strong>
                                                        <?php if ($issue['warden_email']): ?>
                                                            <br><small class="text-muted"><?php echo $issue['warden_email']; ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">
                                                    <i class="fas fa-user-slash me-1"></i>Not assigned to any warden yet
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Resolution Notes (if resolved) -->
                                <?php if ($issue['status'] === 'Resolved' && $issue['resolution_notes']): ?>
                                    <div class="mb-4">
                                        <h6 class="text-muted mb-2"><i class="fas fa-check-circle text-success me-1"></i>Resolution Notes</h6>
                                        <div class="resolution-notes">
                                            <?php echo nl2br(htmlspecialchars($issue['resolution_notes'])); ?>
                                        </div>
                                        <small class="text-muted">
                                            Resolved on <?php echo date('M d, Y H:i', strtotime($issue['updated_date'] ?: $issue['submitted_date'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>

                                <!-- Resolution Form (for wardens on assigned issues) -->
                                <?php if ($canEdit && $issue['status'] !== 'Resolved'): ?>
                                    <div class="resolution-form">
                                        <h6 class="text-primary mb-3"><i class="fas fa-tools me-1"></i>Mark Issue as Resolved</h6>
                                        <form method="POST" action="">
                                            <div class="mb-3">
                                                <label for="resolution_notes" class="form-label">Resolution Notes <span class="text-danger">*</span></label>
                                                <textarea class="form-control" id="resolution_notes" name="resolution_notes" rows="4"
                                                          placeholder="Describe what was done to resolve this issue..." required></textarea>
                                                <div class="form-text">
                                                    Provide detailed information about the resolution for records and student reference.
                                                </div>
                                            </div>
                                            <button type="submit" name="resolve_issue" class="btn btn-success">
                                                <i class="fas fa-check me-1"></i>Mark as Resolved
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Information -->
                    <div class="col-lg-4">
                        <!-- Student Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-user me-1"></i>Reported By</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="avatar-circle me-3">
                                        <i class="fas fa-user text-muted"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1"><?php echo $issue['student_first'] . ' ' . $issue['student_last']; ?></h6>
                                        <small class="text-muted">ID: <?php echo $issue['student_id']; ?></small>
                                        <br><small class="text-muted"><?php echo $issue['student_email']; ?></small>
                                    </div>
                                </div>
                                <div class="contact-actions">
                                    <a href="mailto:<?php echo $issue['student_email']; ?>" class="btn btn-outline-primary btn-sm w-100 mb-2">
                                        <i class="fas fa-envelope me-1"></i>Send Email
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Issue Timeline -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-history me-1"></i>Timeline</h6>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <?php foreach ($timeline as $index => $event): ?>
                                        <div class="timeline-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                            <div class="timeline-marker"></div>
                                            <div class="timeline-content">
                                                <h6 class="timeline-title"><?php echo $event['action']; ?></h6>
                                                <p class="timeline-text mb-1"><?php echo $event['details']; ?></p>
                                                <small class="timeline-user">
                                                    <i class="fas fa-user me-1"></i><?php echo $event['user']; ?>
                                                </small>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y H:i', strtotime($event['date'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Issue Statistics -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-chart-bar me-1"></i>Issue Stats</h6>
                            </div>
                            <div class="card-body">
                                <div class="stat-item">
                                    <small class="text-muted d-block">Time Since Reported</small>
                                    <strong>
                                        <?php
                                        $reportedDate = strtotime($issue['submitted_date']);
                                        $now = time();
                                        $diff = $now - $reportedDate;

                                        if ($diff < 3600) {
                                            echo floor($diff / 60) . ' minutes';
                                        } elseif ($diff < 86400) {
                                            echo floor($diff / 3600) . ' hours';
                                        } else {
                                            echo floor($diff / 86400) . ' days';
                                        }
                                        ?>
                                    </strong>
                                </div>

                                <div class="stat-item">
                                    <small class="text-muted d-block">Priority Level</small>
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
                                </div>

                                <div class="stat-item">
                                    <small class="text-muted d-block">Issue Type</small>
                                    <span class="badge bg-info"><?php echo ucfirst($issue['issue_type']); ?></span>
                                </div>

                                <?php if ($issue['status'] === 'Resolved'): ?>
                                    <div class="stat-item">
                                        <small class="text-muted d-block">Resolution Time</small>
                                        <strong>
                                            <?php
                                            $resolvedDate = strtotime($issue['updated_date'] ?: $issue['submitted_date']);
                                            $reportedDate = strtotime($issue['submitted_date']);
                                            $resolutionTime = $resolvedDate - $reportedDate;

                                            if ($resolutionTime < 3600) {
                                                echo floor($resolutionTime / 60) . ' minutes';
                                            } elseif ($resolutionTime < 86400) {
                                                echo floor($resolutionTime / 3600) . ' hours';
                                            } else {
                                                echo floor($resolutionTime / 86400) . ' days';
                                            }
                                            ?>
                                        </strong>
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
        .issue-description {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0.5rem;
            border-left: 4px solid #2563eb;
            line-height: 1.6;
        }

        .location-info {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .assignment-display {
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
        }

        .resolution-notes {
            background: #f0fdf4;
            padding: 1rem;
            border-radius: 0.5rem;
            border-left: 4px solid #10b981;
            line-height: 1.6;
        }

        .resolution-form {
            background: #fefce8;
            padding: 1.5rem;
            border-radius: 0.5rem;
            border: 1px solid #fbbf24;
        }

        .avatar-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .timeline {
            position: relative;
            padding-left: 2rem;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 1rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .timeline-marker {
            position: absolute;
            left: -2rem;
            top: 0.25rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background: #6b7280;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #e2e8f0;
        }

        .timeline-item.active .timeline-marker {
            background: #2563eb;
        }

        .timeline-content {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }

        .timeline-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }

        .timeline-text {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .timeline-user {
            color: #9ca3af;
            font-size: 0.75rem;
        }

        .stat-item {
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .stat-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        @media print {
            .navbar, .sidebar, .btn, .card-header.bg-light {
                display: none !important;
            }

            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }

            .timeline::before {
                background: #000 !important;
            }

            .timeline-marker {
                background: #000 !important;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Auto-resize textarea
        document.getElementById('resolution_notes')?.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });

        // Show success message
        <?php if ($messageType === 'success'): ?>
        if (window.opener) {
            // If opened in new window, refresh parent
            window.opener.location.reload();
        }
        <?php endif; ?>

        // Auto-refresh every 5 minutes for active issues
        <?php if ($issue['status'] !== 'Resolved'): ?>
        setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 300000); // 5 minutes
        <?php endif; ?>
    </script>
</body>
</html>

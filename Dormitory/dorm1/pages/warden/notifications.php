<?php
/**
 * Notifications Page - Warden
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

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notificationId = $_POST['notification_id'] ?? '';

    try {
        $db->execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$notificationId, $warden['id']]);
        $message = 'Notification marked as read!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to update notification: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $db->execute("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0", [$warden['id']]);
        $message = 'All notifications marked as read!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to update notifications: ' . $e->getMessage();
        $messageType = 'error';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notification'])) {
    $notificationId = $_POST['notification_id'] ?? '';

    try {
        $db->execute("DELETE FROM notifications WHERE id = ? AND user_id = ?", [$notificationId, $warden['id']]);
        $message = 'Notification deleted!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to delete notification: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all'; // all, unread, read

// Build query for notifications
$query = "SELECT * FROM notifications WHERE user_id = ?";

$params = [$warden['id']];

if ($filter === 'unread') {
    $query .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $query .= " AND is_read = 1";
}

$query .= " ORDER BY created_date DESC";

$notifications = $db->select($query, $params);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
        SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read,
        COUNT(CASE WHEN created_date >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as last_24h
    FROM notifications
    WHERE user_id = ?
";
$stats = $db->selectOne($statsQuery, [$warden['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link" href="issues.php">
                            <i class="fas fa-tasks me-1"></i>My Tasks
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="notifications.php">
                            <i class="fas fa-bell me-1"></i>Notifications
                            <?php if (($stats['unread'] ?? 0) > 0): ?>
                                <span class="badge bg-danger ms-1"><?php echo $stats['unread']; ?></span>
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
                                <i class="fas fa-tasks me-2"></i>Assigned Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                                <?php if (($stats['unread'] ?? 0) > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $stats['unread']; ?></span>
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
                        <small class="text-muted">Notifications</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total'] ?? 0; ?> Total</p>
                        <small class="text-danger">
                            <?php echo $stats['unread'] ?? 0; ?> Unread
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Notifications</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshNotifications()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                        <?php if (($stats['unread'] ?? 0) > 0): ?>
                            <div class="btn-group me-2">
                                <form method="POST" action="" style="display: inline;">
                                    <button type="submit" name="mark_all_read" class="btn btn-sm btn-success">
                                        <i class="fas fa-check-double me-1"></i>Mark All Read
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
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
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-bell text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h4>
                                <small class="text-muted">Total Notifications</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-danger mx-auto mb-2">
                                    <i class="fas fa-envelope text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['unread'] ?? 0; ?></h4>
                                <small class="text-muted">Unread</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['read'] ?? 0; ?></h4>
                                <small class="text-muted">Read</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['last_24h'] ?? 0; ?></h4>
                                <small class="text-muted">Last 24 Hours</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Filter Notifications</label>
                                <div class="btn-group w-100" role="group">
                                    <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                                        <i class="fas fa-list me-1"></i>All (<?php echo $stats['total'] ?? 0; ?>)
                                    </a>
                                    <a href="?filter=unread" class="btn btn-outline-danger <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                                        <i class="fas fa-envelope me-1"></i>Unread (<?php echo $stats['unread'] ?? 0; ?>)
                                    </a>
                                    <a href="?filter=read" class="btn btn-outline-success <?php echo $filter === 'read' ? 'active' : ''; ?>">
                                        <i class="fas fa-check me-1"></i>Read (<?php echo $stats['read'] ?? 0; ?>)
                                    </a>
                                </div>
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <div class="d-flex gap-2 w-100 justify-content-end">
                                    <a href="notifications.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear Filters
                                    </a>
                                    <small class="text-muted align-self-center">
                                        Showing <?php echo count($notifications); ?> notifications
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications List -->
                <?php if (!empty($notifications)): ?>
                    <div class="notifications-container">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-card <?php echo !$notification['is_read'] ? 'unread' : 'read'; ?>">
                                <div class="notification-header">
                                    <div class="d-flex align-items-center">
                                        <div class="notification-icon me-3">
                                            <i class="fas fa-<?php
                                                echo match($notification['type']) {
                                                    'Info' => 'info-circle text-info',
                                                    'Warning' => 'exclamation-triangle text-warning',
                                                    'Success' => 'check-circle text-success',
                                                    'Error' => 'times-circle text-danger',
                                                    default => 'bell text-primary'
                                                };
                                            ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="notification-title mb-1">
                                                <?php echo htmlspecialchars($notification['title']); ?>
                                                <?php if (!$notification['is_read']): ?>
                                                    <span class="badge bg-danger ms-2">New</span>
                                                <?php endif; ?>
                                            </h6>
                                            <div class="notification-meta">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('M d, Y H:i', strtotime($notification['created_date'])); ?>
                                                    <?php
                                                    $timeAgo = time() - strtotime($notification['created_date']);
                                                    if ($timeAgo < 3600) {
                                                        echo ' • ' . floor($timeAgo / 60) . ' minutes ago';
                                                    } elseif ($timeAgo < 86400) {
                                                        echo ' • ' . floor($timeAgo / 3600) . ' hours ago';
                                                    } elseif ($timeAgo < 604800) {
                                                        echo ' • ' . floor($timeAgo / 86400) . ' days ago';
                                                    }
                                                    ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="notification-actions">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <?php if (!$notification['is_read']): ?>
                                                        <li>
                                                            <form method="POST" action="" style="display: inline;">
                                                                <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                                <button type="submit" name="mark_read" class="dropdown-item">
                                                                    <i class="fas fa-check me-1"></i>Mark as Read
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                    <li>
                                                        <button class="dropdown-item text-danger" onclick="deleteNotification(<?php echo $notification['id']; ?>)">
                                                            <i class="fas fa-trash me-1"></i>Delete
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="notification-body">
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Load More could be implemented here if needed -->

                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-bell-slash fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">
                                <?php
                                if ($filter === 'unread') {
                                    echo 'No Unread Notifications';
                                } elseif ($filter === 'read') {
                                    echo 'No Read Notifications';
                                } else {
                                    echo 'No Notifications';
                                }
                                ?>
                            </h3>
                            <p class="text-muted mb-4">
                                <?php
                                if ($filter === 'unread') {
                                    echo 'You have no unread notifications at this time.';
                                } elseif ($filter === 'read') {
                                    echo 'You have no read notifications.';
                                } else {
                                    echo 'You haven\'t received any notifications yet.';
                                }
                                ?>
                            </p>
                            <?php if ($filter !== 'all'): ?>
                                <a href="notifications.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>View All Notifications
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Notification Preferences -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Notification Preferences</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="preference-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-tasks text-primary me-3 fa-lg"></i>
                                                <div>
                                                    <h6 class="mb-1">Task Assignments</h6>
                                                    <small class="text-muted">Get notified when new issues are assigned to you</small>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" checked disabled>
                                                <label class="form-check-label">Enabled</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="preference-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar text-success me-3 fa-lg"></i>
                                                <div>
                                                    <h6 class="mb-1">Schedule Updates</h6>
                                                    <small class="text-muted">Get notified about schedule changes</small>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" checked disabled>
                                                <label class="form-check-label">Enabled</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="preference-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-bullhorn text-info me-3 fa-lg"></i>
                                                <div>
                                                    <h6 class="mb-1">Announcements</h6>
                                                    <small class="text-muted">Receive important dormitory announcements</small>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" checked disabled>
                                                <label class="form-check-label">Enabled</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="preference-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-exclamation-triangle text-warning me-3 fa-lg"></i>
                                                <div>
                                                    <h6 class="mb-1">System Alerts</h6>
                                                    <small class="text-muted">Important system notifications and alerts</small>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" checked disabled>
                                                <label class="form-check-label">Enabled</label>
                                            </div>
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

    <style>
        .notifications-container {
            max-height: 70vh;
            overflow-y: auto;
        }

        .notification-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .notification-card:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
        }

        .notification-card.unread {
            border-left: 4px solid #dc2626;
            background: linear-gradient(90deg, #fef2f2 0%, white 20%);
        }

        .notification-card.read {
            border-left: 4px solid #10b981;
        }

        .notification-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notification-title {
            color: #1f2937;
            font-weight: 600;
        }

        .notification-meta {
            margin-top: 0.25rem;
        }

        .notification-body {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            color: #374151;
            line-height: 1.6;
        }

        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }

        .preference-item h6 {
            margin: 0;
            font-weight: 600;
        }

        .preference-item small {
            color: #6b7280;
        }

        /* Custom scrollbar */
        .notifications-container::-webkit-scrollbar {
            width: 6px;
        }

        .notifications-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .notifications-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .notifications-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshNotifications() {
            location.reload();
        }

        function deleteNotification(notificationId) {
            Swal.fire({
                title: 'Delete Notification?',
                text: 'Are you sure you want to delete this notification?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'notification_id';
                    idInput.value = notificationId;

                    const submitInput = document.createElement('input');
                    submitInput.type = 'hidden';
                    submitInput.name = 'delete_notification';
                    submitInput.value = '1';

                    form.appendChild(idInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Auto-refresh notifications every 2 minutes
        setInterval(function() {
            if (!document.hidden) {
                refreshNotifications();
            }
        }, 120000); // 2 minutes

        // Mark notifications as read when clicked (could be enhanced)
        document.querySelectorAll('.notification-card.unread').forEach(card => {
            card.addEventListener('click', function() {
                // Could implement AJAX call to mark as read on click
                console.log('Notification clicked - could mark as read');
            });
        });
    </script>
</body>
</html>

<?php
/**
 * Admin Notifications Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

$db = Database::getInstance();
$admin = $auth->getCurrentUser();

// Get admin details
$adminDetails = $db->selectOne("SELECT id FROM admins WHERE user_id = ?", [$admin['id']]);

$message = '';
$messageType = '';

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notificationId = $_POST['notification_id'] ?? '';

    try {
        $db->execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_type = 'admin' AND recipient_id = ?", [$notificationId, $adminDetails['id']]);
        $message = 'Notification marked as read!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to update notification: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $db->execute("UPDATE notifications SET is_read = 1 WHERE recipient_type = 'admin' AND recipient_id = ? AND is_read = 0", [$adminDetails['id']]);
        $message = 'All notifications marked as read!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to update notifications: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle delete notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notification'])) {
    $notificationId = $_POST['notification_id'] ?? '';

    try {
        $db->execute("DELETE FROM notifications WHERE id = ? AND recipient_type = 'admin' AND recipient_id = ?", [$notificationId, $adminDetails['id']]);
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
$query = "SELECT * FROM notifications WHERE recipient_type = 'admin' AND recipient_id = ?";
$params = [$adminDetails['id']];

if ($filter === 'unread') {
    $query .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $query .= " AND is_read = 1";
}

$query .= " ORDER BY created_at DESC";

$notifications = $db->select($query, $params);

// Get notification counts
$counts = $db->selectOne("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
        SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read
    FROM notifications
    WHERE recipient_type = 'admin' AND recipient_id = ?
", [$adminDetails['id']]);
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
                    <li class="nav-item">
                        <a class="nav-link active" href="notifications.php">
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
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $admin['first_name'] . ' ' . $admin['last_name']; ?></p>
                        <small class="text-primary">System Notifications</small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">System Notifications</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshNotifications()">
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
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-bell fa-2x text-primary mb-2"></i>
                                <h4><?php echo $counts['total'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Total Notifications</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-envelope-open fa-2x text-success mb-2"></i>
                                <h4><?php echo $counts['read'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Read</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-envelope fa-2x text-warning mb-2"></i>
                                <h4><?php echo $counts['unread'] ?? 0; ?></h4>
                                <p class="text-muted mb-0">Unread</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Controls -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <label class="form-label">Filter Notifications</label>
                                <div class="btn-group" role="group">
                                    <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                                        All (<?php echo $counts['total'] ?? 0; ?>)
                                    </a>
                                    <a href="?filter=unread" class="btn btn-outline-warning <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                                        Unread (<?php echo $counts['unread'] ?? 0; ?>)
                                    </a>
                                    <a href="?filter=read" class="btn btn-outline-success <?php echo $filter === 'read' ? 'active' : ''; ?>">
                                        Read (<?php echo $counts['read'] ?? 0; ?>)
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <?php if (($counts['unread'] ?? 0) > 0): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <button type="submit" name="mark_all_read" class="btn btn-outline-secondary">
                                            <i class="fas fa-check-double me-1"></i>Mark All as Read
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="notifications.php" class="btn btn-outline-secondary ms-2">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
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
                                    <div class="d-flex justify-content-between align-items-start w-100">
                                        <div class="notification-icon me-3">
                                            <i class="fas fa-<?php
                                                echo match($notification['type']) {
                                                    'assignment' => 'user-plus',
                                                    'update' => 'info-circle',
                                                    'resolution' => 'check-circle',
                                                    'announcement' => 'bullhorn',
                                                    'system' => 'cogs',
                                                    default => 'bell'
                                                };
                                            ?> text-<?php
                                                echo match($notification['type']) {
                                                    'assignment' => 'primary',
                                                    'update' => 'info',
                                                    'resolution' => 'success',
                                                    'announcement' => 'warning',
                                                    'system' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="notification-title mb-1">
                                                <?php echo htmlspecialchars($notification['title']); ?>
                                                <?php if (!$notification['is_read']): ?>
                                                    <span class="badge bg-danger ms-1">New</span>
                                                <?php endif; ?>
                                            </h6>
                                            <div class="notification-meta">
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?>
                                                    <?php
                                                    $timeAgo = time() - strtotime($notification['created_at']);
                                                    if ($timeAgo < 60) {
                                                        echo ' • Just now';
                                                    } elseif ($timeAgo < 3600) {
                                                        echo ' • ' . floor($timeAgo / 60) . ' minutes ago';
                                                    } elseif ($timeAgo < 86400) {
                                                        echo ' • ' . floor($timeAgo / 3600) . ' hours ago';
                                                    } else {
                                                        echo ' • ' . floor($timeAgo / 86400) . ' days ago';
                                                    }
                                                    ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="notification-actions">
                                            <?php if (!$notification['is_read']): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                    <button type="submit" name="mark_read" class="btn btn-sm btn-outline-success" title="Mark as Read">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteNotification(<?php echo $notification['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="notification-body">
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No Notifications</h5>
                            <?php if ($filter === 'unread'): ?>
                                <p class="text-muted">You have no unread notifications at this time.</p>
                            <?php elseif ($filter === 'read'): ?>
                                <p class="text-muted">You have no read notifications.</p>
                            <?php else: ?>
                                <p class="text-muted">You haven't received any notifications yet.</p>
                            <?php endif; ?>
                            <?php if ($filter !== 'all'): ?>
                                <a href="notifications.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>View All Notifications
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- System Overview -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>System Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Notification Types</h6>
                                <div class="notification-types">
                                    <div class="notification-type-item">
                                        <i class="fas fa-user-plus text-primary me-2"></i>
                                        <div>
                                            <strong>Assignments</strong>
                                            <br><small class="text-muted">Issues assigned to wardens</small>
                                        </div>
                                    </div>
                                    <div class="notification-type-item">
                                        <i class="fas fa-info-circle text-info me-2"></i>
                                        <div>
                                            <strong>Updates</strong>
                                            <br><small class="text-muted">Status changes and updates</small>
                                        </div>
                                    </div>
                                    <div class="notification-type-item">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <div>
                                            <strong>Resolutions</strong>
                                            <br><small class="text-muted">Issue resolutions and completions</small>
                                        </div>
                                    </div>
                                    <div class="notification-type-item">
                                        <i class="fas fa-cogs text-danger me-2"></i>
                                        <div>
                                            <strong>System Alerts</strong>
                                            <br><small class="text-muted">Important system notifications</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Administrative Responsibilities</h6>
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-shield-alt me-1"></i>Stay Informed</h6>
                                    <ul class="mb-0">
                                        <li>Monitor all system activities and assignments</li>
                                        <li>Review issue resolutions and warden performance</li>
                                        <li>Stay updated on system-wide announcements</li>
                                        <li>Address critical system notifications promptly</li>
                                        <li>Maintain oversight of dormitory operations</li>
                                    </ul>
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
            border-radius: 0.5rem;
        }

        .notification-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .notification-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-color: #cbd5e0;
        }

        .notification-card.unread {
            border-left: 4px solid #ef4444;
            background: linear-gradient(90deg, rgba(239, 68, 68, 0.05) 0%, transparent 20%);
        }

        .notification-card.read {
            opacity: 0.8;
        }

        .notification-header {
            padding: 1rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 0.5rem 0.5rem 0 0;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid #e2e8f0;
        }

        .notification-title {
            color: #374151;
            margin-bottom: 0.25rem;
        }

        .notification-meta {
            margin-top: 0.25rem;
        }

        .notification-body {
            padding: 1rem;
            background: white;
            border-radius: 0 0 0.5rem 0.5rem;
        }

        .notification-actions {
            display: flex;
            gap: 0.5rem;
        }

        .notification-types {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .notification-type-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }

        .notifications-container::-webkit-scrollbar {
            width: 6px;
        }

        .notifications-container::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        .notifications-container::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 3px;
        }

        .notifications-container::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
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
                text: 'Are you sure you want to delete this notification? This action cannot be undone.',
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

                    form.appendChild(idInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Auto-refresh notifications every 2 minutes
        setInterval(function() {
            // Only refresh if user is active (hasn't switched tabs)
            if (!document.hidden) {
                // Could implement a subtle refresh or notification count update
            }
        }, 120000);

        // Show success message
        <?php if ($messageType === 'success'): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '<?php echo $message; ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php endif; ?>

        // Show error message
        <?php if ($messageType === 'error'): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '<?php echo $message; ?>'
        });
        <?php endif; ?>
    </script>
</body>
</html>

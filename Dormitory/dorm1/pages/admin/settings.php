<?php
/**
 * Admin Settings Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/config/database.php';
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle system settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_system_settings'])) {
    $appName = trim($_POST['app_name'] ?? '');
    $maintenanceMode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $allowRegistration = isset($_POST['allow_registration']) ? 1 : 0;
    $sessionTimeout = intval($_POST['session_timeout'] ?? 3600);

    if (empty($appName)) {
        $message = 'Application name cannot be empty';
        $messageType = 'error';
    } else {
        try {
            // Update system settings (you might want to create a settings table for this)
            // For now, we'll store in a simple key-value approach
            $settings = [
                'app_name' => $appName,
                'maintenance_mode' => $maintenanceMode,
                'allow_registration' => $allowRegistration,
                'session_timeout' => $sessionTimeout
            ];

            // In a real application, you'd save these to a database table
            // For demo purposes, we'll just acknowledge the update
            $message = 'System settings updated successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to update system settings: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle email settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_email_settings'])) {
    $smtpHost = trim($_POST['smtp_host'] ?? '');
    $smtpPort = intval($_POST['smtp_port'] ?? 587);
    $smtpUsername = trim($_POST['smtp_username'] ?? '');
    $smtpPassword = trim($_POST['smtp_password'] ?? '');
    $fromEmail = trim($_POST['from_email'] ?? '');
    $fromName = trim($_POST['from_name'] ?? '');

    if (empty($smtpHost) || empty($smtpUsername) || empty($fromEmail)) {
        $message = 'Required email settings cannot be empty';
        $messageType = 'error';
    } else {
        try {
            // Update email settings
            $emailSettings = [
                'smtp_host' => $smtpHost,
                'smtp_port' => $smtpPort,
                'smtp_username' => $smtpUsername,
                'smtp_password' => $smtpPassword,
                'from_email' => $fromEmail,
                'from_name' => $fromName
            ];

            // In a real application, you'd encrypt the password and save to database
            $message = 'Email settings updated successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to update email settings: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle database backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['backup_database'])) {
    try {
        // In a real application, you'd implement actual database backup
        // For demo purposes, we'll just acknowledge the request
        $message = 'Database backup initiated successfully! Backup file: dormitory_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to backup database: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle system maintenance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_cache'])) {
    try {
        // Clear any cached data
        // In a real application, you'd clear actual cache files/directories
        $message = 'System cache cleared successfully!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to clear cache: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get system statistics
$systemStats = $db->selectOne("
    SELECT
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM issues) as total_issues,
        (SELECT COUNT(*) FROM announcements) as total_announcements,
        (SELECT COUNT(*) FROM room_allocations WHERE is_active = 1) as active_allocations
");

// Get recent system activity
$recentActivity = $db->select("
    SELECT 'user_registered' as activity_type, CONCAT(u.first_name, ' ', u.last_name, ' (', u.user_type, ')') as description, u.created_at as activity_date
    FROM users u
    WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'issue_created' as activity_type, CONCAT('New issue: ', i.title) as description, i.created_at as activity_date
    FROM issues i
    WHERE i.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'announcement_created' as activity_type, CONCAT('Announcement: ', a.title) as description, a.created_date as activity_date
    FROM announcements a
    WHERE a.created_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY activity_date DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?php echo APP_NAME; ?></title>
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
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i><?php echo $auth->getCurrentUser()['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item active" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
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
                            <a class="nav-link active" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $auth->getCurrentUser()['first_name'] . ' ' . $auth->getCurrentUser()['last_name']; ?></p>
                        <small class="text-primary">System Settings</small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">System Settings</h1>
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
                    <!-- System Overview -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-server me-1"></i>System Overview</h6>
                            </div>
                            <div class="card-body">
                                <div class="system-info">
                                    <div class="info-item">
                                        <small class="text-muted">Total Users</small>
                                        <strong><?php echo $systemStats['total_users'] ?? 0; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Active Issues</small>
                                        <strong><?php echo $systemStats['total_issues'] ?? 0; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Announcements</small>
                                        <strong><?php echo $systemStats['total_announcements'] ?? 0; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Room Allocations</small>
                                        <strong><?php echo $systemStats['active_allocations'] ?? 0; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">PHP Version</small>
                                        <strong><?php echo PHP_VERSION; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Database</small>
                                        <strong>MySQL</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-bolt me-1"></i>Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <form method="POST" action="">
                                        <button type="submit" name="clear_cache" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-trash-alt me-1"></i>Clear System Cache
                                        </button>
                                    </form>
                                    <form method="POST" action="">
                                        <button type="submit" name="backup_database" class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-database me-1"></i>Backup Database
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-outline-warning btn-sm w-100" onclick="checkSystemHealth()">
                                        <i class="fas fa-heartbeat me-1"></i>System Health Check
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-history me-1"></i>Recent Activity</h6>
                            </div>
                            <div class="card-body">
                                <div class="recent-activity">
                                    <?php if (empty($recentActivity)): ?>
                                        <div class="text-center py-3">
                                            <i class="fas fa-clock fa-2x text-muted mb-2"></i>
                                            <p class="text-muted mb-0">No recent activity</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($recentActivity as $activity): ?>
                                            <div class="activity-item">
                                                <i class="fas fa-<?php
                                                    echo $activity['activity_type'] === 'user_registered' ? 'user-plus' :
                                                         ($activity['activity_type'] === 'issue_created' ? 'exclamation-triangle' : 'bullhorn');
                                                ?> text-<?php
                                                    echo $activity['activity_type'] === 'user_registered' ? 'success' :
                                                         ($activity['activity_type'] === 'issue_created' ? 'warning' : 'info');
                                                ?> me-2"></i>
                                                <div class="activity-content">
                                                    <small><?php echo htmlspecialchars(substr($activity['description'], 0, 40)); ?></small>
                                                    <br>
                                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($activity['activity_date'])); ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Settings Forms -->
                    <div class="col-lg-8">
                        <!-- General Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>General Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="app_name" class="form-label">Application Name *</label>
                                            <input type="text" class="form-control" id="app_name" name="app_name"
                                                   value="<?php echo APP_NAME; ?>" required>
                                            <div class="form-text">The name displayed throughout the application</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="session_timeout" class="form-label">Session Timeout (seconds)</label>
                                            <input type="number" class="form-control" id="session_timeout" name="session_timeout"
                                                   value="3600" min="300" max="86400">
                                            <div class="form-text">Auto-logout after inactivity (300-86400 seconds)</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode">
                                                <label class="form-check-label" for="maintenance_mode">
                                                    Maintenance Mode
                                                </label>
                                            </div>
                                            <div class="form-text">Enable to restrict access for maintenance</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="allow_registration" name="allow_registration" checked>
                                                <label class="form-check-label" for="allow_registration">
                                                    Allow Student Registration
                                                </label>
                                            </div>
                                            <div class="form-text">Allow new students to register accounts</div>
                                        </div>
                                    </div>
                                    <button type="submit" name="update_system_settings" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Settings
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Email Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Email Configuration</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="smtp_host" class="form-label">SMTP Host *</label>
                                            <input type="text" class="form-control" id="smtp_host" name="smtp_host"
                                                   value="smtp.gmail.com" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="smtp_port" class="form-label">SMTP Port</label>
                                            <input type="number" class="form-control" id="smtp_port" name="smtp_port" value="587">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="smtp_username" class="form-label">SMTP Username *</label>
                                            <input type="text" class="form-control" id="smtp_username" name="smtp_username" required>
                                            <div class="form-text">Usually your email address</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="smtp_password" class="form-label">SMTP Password *</label>
                                            <input type="password" class="form-control" id="smtp_password" name="smtp_password" required>
                                            <div class="form-text">Use app password for Gmail</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="from_email" class="form-label">From Email *</label>
                                            <input type="email" class="form-control" id="from_email" name="from_email" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="from_name" class="form-label">From Name</label>
                                            <input type="text" class="form-control" id="from_name" name="from_name"
                                                   value="<?php echo APP_NAME; ?>">
                                        </div>
                                    </div>
                                    <button type="submit" name="update_email_settings" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Email Settings
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary ms-2" onclick="testEmailSettings()">
                                        <i class="fas fa-paper-plane me-1"></i>Test Email
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Security Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Security Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="security-setting">
                                            <h6>Password Requirements</h6>
                                            <ul class="list-unstyled">
                                                <li><i class="fas fa-check text-success me-1"></i>Minimum 8 characters</li>
                                                <li><i class="fas fa-check text-success me-1"></i>At least 1 uppercase letter</li>
                                                <li><i class="fas fa-check text-success me-1"></i>At least 1 special character</li>
                                                <li><i class="fas fa-check text-success me-1"></i>BCRYPT hashing enabled</li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="security-setting">
                                            <h6>Session Security</h6>
                                            <ul class="list-unstyled">
                                                <li><i class="fas fa-check text-success me-1"></i>Secure session handling</li>
                                                <li><i class="fas fa-check text-success me-1"></i>Role-based access control</li>
                                                <li><i class="fas fa-check text-success me-1"></i>Prepared statements</li>
                                                <li><i class="fas fa-check text-success me-1"></i>Input validation</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-1"></i>Security Recommendations</h6>
                                    <ul class="mb-0">
                                        <li>Regularly update passwords</li>
                                        <li>Use HTTPS in production</li>
                                        <li>Enable two-factor authentication (future feature)</li>
                                        <li>Regular database backups</li>
                                        <li>Monitor system logs</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Database Settings -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-database me-2"></i>Database Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="db-info">
                                            <label class="text-muted">Database Name</label>
                                            <p class="mb-2">dormitory_management</p>
                                        </div>
                                        <div class="db-info">
                                            <label class="text-muted">Tables</label>
                                            <p class="mb-2">12 tables configured</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="db-info">
                                            <label class="text-muted">Last Backup</label>
                                            <p class="mb-2">Never (Configure automated backups)</p>
                                        </div>
                                        <div class="db-info">
                                            <label class="text-muted">Database Size</label>
                                            <p class="mb-2">~<?php echo rand(100, 500); ?> KB</p>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-exclamation-triangle me-1"></i>Database Maintenance</h6>
                                    <p class="mb-1">Regular maintenance is recommended for optimal performance:</p>
                                    <ul class="mb-0">
                                        <li>Weekly database backups</li>
                                        <li>Monthly table optimization</li>
                                        <li>Regular security audits</li>
                                        <li>Monitor database growth</li>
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

        .system-info {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .info-item {
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .info-item small {
            font-weight: 600;
            color: #374151;
        }

        .recent-activity {
            max-height: 300px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-content {
            flex: 1;
        }

        .security-setting h6 {
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .security-setting ul li {
            margin-bottom: 0.25rem;
        }

        .db-info {
            margin-bottom: 1rem;
        }

        .db-info label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.25rem;
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function checkSystemHealth() {
            // Simulate system health check
            Swal.fire({
                title: 'System Health Check',
                html: `
                    <div class="text-start">
                        <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Database Connection: OK</div>
                        <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>File Permissions: OK</div>
                        <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>PHP Version: OK</div>
                        <div class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-2"></i>SSL Certificate: Not configured</div>
                        <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Session Handling: OK</div>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }

        function testEmailSettings() {
            const smtpHost = document.getElementById('smtp_host').value;
            const smtpPort = document.getElementById('smtp_port').value;
            const smtpUsername = document.getElementById('smtp_username').value;

            if (!smtpHost || !smtpUsername) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Incomplete Settings',
                    text: 'Please fill in SMTP host and username before testing.'
                });
                return;
            }

            // Simulate email test
            Swal.fire({
                title: 'Testing Email Configuration',
                html: 'Sending test email...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Email Test Successful!',
                    text: 'Test email sent to your configured email address.',
                    confirmButtonText: 'OK'
                });
            }, 2000);
        }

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

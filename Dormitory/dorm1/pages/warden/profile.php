<?php
/**
 * Warden Profile Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/config/database.php';
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('warden');

// Get warden information
$warden = $auth->getCurrentUser();
$db = Database::getInstance();

// Get additional warden details
$wardenDetails = $db->selectOne("
    SELECT wd.*, u.*
    FROM wardens wd
    JOIN users u ON wd.user_id = u.id
    WHERE u.id = ?
", [$warden['id']]);

// Merge warden details into warden array
if ($wardenDetails) {
    $warden = array_merge($warden, $wardenDetails);
}

$message = '';
$messageType = '';

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../../uploads/profiles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = 'warden_' . $warden['id'] . '_' . uniqid() . '.' . pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
    $targetFile = $uploadDir . $fileName;

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = $_FILES['profile_photo']['type'];

    if (!in_array($fileType, $allowedTypes)) {
        $message = 'Only JPG, PNG, and GIF images are allowed';
        $messageType = 'error';
    } elseif ($_FILES['profile_photo']['size'] > 2 * 1024 * 1024) { // 2MB limit
        $message = 'Image file size must be less than 2MB';
        $messageType = 'error';
    } elseif (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $targetFile)) {
        // Delete old profile photo if exists
        if (!empty($warden['profile_photo']) && file_exists('../../' . $warden['profile_photo'])) {
            unlink('../../' . $warden['profile_photo']);
        }

        // Update database
        $db->execute("UPDATE users SET profile_photo = ? WHERE id = ?", ['uploads/profiles/' . $fileName, $warden['id']]);
        $message = 'Profile photo updated successfully!';
        $messageType = 'success';

        // Refresh user data
        $warden = $auth->getCurrentUser();
    } else {
        $message = 'Failed to upload profile photo';
        $messageType = 'error';
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    if (empty($firstName) || empty($lastName)) {
        $message = 'First name and last name are required';
        $messageType = 'error';
    } elseif ($phone && !preg_match('/^(\+251\d{9}|\d{10})$/', $phone)) {
        $message = 'Invalid phone number format';
        $messageType = 'error';
    } else {
        try {
            // Update user information
            $db->execute(
                "UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?",
                [$firstName, $lastName, $phone, $address, $warden['id']]
            );

            $message = 'Profile updated successfully!';
            $messageType = 'success';

            // Refresh user data
            $warden = $auth->getCurrentUser();
        } catch (Exception $e) {
            $message = 'Failed to update profile: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $message = 'All password fields are required';
        $messageType = 'error';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'New passwords do not match';
        $messageType = 'error';
    } elseif (strlen($newPassword) < 8) {
        $message = 'New password must be at least 8 characters long';
        $messageType = 'error';
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $message = 'New password must contain at least one uppercase letter';
        $messageType = 'error';
    } elseif (!preg_match('/[^A-Za-z0-9]/', $newPassword)) {
        $message = 'New password must contain at least one special character';
        $messageType = 'error';
    } elseif (!password_verify($currentPassword, $warden['password_hash'])) {
        $message = 'Current password is incorrect';
        $messageType = 'error';
    } else {
        try {
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->execute(
                "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?",
                [$hashedPassword, $warden['id']]
            );

            $message = 'Password changed successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to change password: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get warden ID from the details (after merge, id is user_id, so get warden id from wardens table)
$wardenIdResult = $db->selectOne("SELECT id FROM wardens WHERE user_id = ?", [$warden['id']]);
$wardenId = $wardenIdResult ? $wardenIdResult['id'] : null;

// Get warden statistics
$wardenStats = $db->selectOne("
    SELECT
        (SELECT COUNT(*) FROM issues WHERE assigned_warden_id = ? AND status = 'Resolved') as resolved_issues,
        (SELECT COUNT(*) FROM issues WHERE assigned_warden_id = ? AND status = 'In Progress') as active_issues,
        (SELECT COUNT(*) FROM warden_schedules WHERE warden_id = ?) as total_schedules,
        (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) as unread_notifications
", [$wardenId, $wardenId, $wardenId, $warden['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warden Profile - <?php echo APP_NAME; ?></title>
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
                            <i class="fas fa-exclamation-triangle me-1"></i>Assigned Issues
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
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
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
                                <i class="fas fa-exclamation-triangle me-2"></i>Assigned Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell me-2"></i>Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">
                                <i class="fas fa-user me-2"></i>My Profile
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
                        <small class="text-muted">Dormitory Warden</small>
                        <p class="mb-1 fw-bold"><?php echo $warden['first_name'] . ' ' . $warden['last_name']; ?></p>
                        <small class="text-primary">
                            ID: <?php echo $wardenDetails['warden_id'] ?? 'WRD001'; ?>
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Warden Profile</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                                <i class="fas fa-print me-1"></i>Print Profile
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
                    <!-- Profile Overview -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <div class="profile-avatar mb-3">
                                    <?php if (!empty($warden['profile_photo'])): ?>
                                        <img src="../../<?php echo htmlspecialchars($warden['profile_photo']); ?>" alt="Profile Photo" class="profile-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                    <?php endif; ?>
                                    <div class="profile-fallback <?php echo !empty($warden['profile_photo']) ? 'd-none' : ''; ?>">
                                        <i class="fas fa-user-tie fa-4x text-primary"></i>
                                    </div>
                                </div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($warden['first_name'] . ' ' . $warden['last_name']); ?></h4>
                                <p class="text-muted mb-2">Dormitory Warden</p>
                                <div class="mt-3">
                                    <label for="profile_photo_upload" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-camera me-1"></i>Change Photo
                                    </label>
                                    <input type="file" id="profile_photo_upload" name="profile_photo" accept="image/*" style="display: none;" onchange="previewProfilePhoto(this)">
                                </div>
                                <div class="profile-badges">
                                    <span class="badge bg-primary me-1">
                                        <i class="fas fa-id-badge me-1"></i><?php echo $wardenDetails['warden_id'] ?? 'WRD001'; ?>
                                    </span>
                                    <br>
                                    <span class="badge bg-success mt-2">
                                        <i class="fas fa-shield-check me-1"></i>On Duty
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Work Statistics -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-chart-line me-1"></i>Work Statistics</h6>
                            </div>
                            <div class="card-body">
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $wardenStats['resolved_issues'] ?? 0; ?></div>
                                        <div class="stat-label">Issues Resolved</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $wardenStats['active_issues'] ?? 0; ?></div>
                                        <div class="stat-label">Active Issues</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $wardenStats['total_schedules'] ?? 0; ?></div>
                                        <div class="stat-label">Scheduled Shifts</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $wardenStats['unread_notifications'] ?? 0; ?></div>
                                        <div class="stat-label">Unread Notices</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Current Schedule -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-calendar-day me-1"></i>Current Schedule</h6>
                            </div>
                            <div class="card-body">
                                <?php
                                $currentSchedule = $db->selectOne("
                                    SELECT ws.*, ra.block_name
                                    FROM warden_schedules ws
                                    LEFT JOIN room_allocations ra ON ws.block_name = ra.block_name
                                    WHERE ws.warden_id = ? AND ws.date = CURDATE()
                                    ORDER BY ws.date DESC, ws.start_time ASC
                                    LIMIT 1
                                ", [$wardenDetails['id']]);

                                if ($currentSchedule) {
                                    echo "<div class='schedule-info'>";
                                    echo "<div class='schedule-item'>";
                                    echo "<small class='text-muted'>Block</small>";
                                    echo "<strong>" . ($currentSchedule['block_name'] ?? 'All Blocks') . "</strong>";
                                    echo "</div>";
                                    echo "<div class='schedule-item'>";
                                    echo "<small class='text-muted'>Time</small>";
                                    echo "<strong>" . date('H:i', strtotime($currentSchedule['start_time'])) . " - " . date('H:i', strtotime($currentSchedule['end_time'])) . "</strong>";
                                    echo "</div>";
                                    echo "<div class='schedule-item'>";
                                    echo "<small class='text-muted'>Status</small>";
                                    echo "<span class='badge bg-success'>On Duty</span>";
                                    echo "</div>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='text-center py-3'>";
                                    echo "<i class='fas fa-calendar-times fa-2x text-muted mb-2'></i>";
                                    echo "<p class='text-muted mb-0'>No schedule for today</p>";
                                    echo "</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Forms -->
                    <div class="col-lg-8">
                        <!-- Personal Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label">First Name *</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name"
                                                   value="<?php echo htmlspecialchars($warden['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last Name *</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name"
                                                   value="<?php echo htmlspecialchars($warden['last_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($warden['email']); ?>" readonly>
                                            <div class="form-text">Email is managed by system administrators.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone"
                                                   value="<?php echo htmlspecialchars($warden['phone'] ?? ''); ?>">
                                            <div class="form-text">Format: 10 digits or +251XXXXXXXXX</div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label for="address" class="form-label">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($warden['address'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Gender</label>
                                            <input type="text" class="form-control" value="<?php echo ucfirst($warden['gender']); ?>" readonly>
                                            <div class="form-text">Gender information is set during account creation.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Warden ID</label>
                                            <input type="text" class="form-control" value="<?php echo $wardenDetails['warden_id'] ?? 'WRD001'; ?>" readonly>
                                            <div class="form-text">Unique warden identifier.</div>
                                        </div>
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Security Reminder:</strong> As a dormitory warden, maintain a strong password to protect student information.
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="current_password" class="form-label">Current Password *</label>
                                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="new_password" class="form-label">New Password *</label>
                                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                                            <div class="form-text">Minimum 8 characters, 1 uppercase, 1 special character</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key me-1"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Warden Responsibilities -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Warden Responsibilities</h5>
                            </div>
                            <div class="card-body">
                                <div class="responsibilities-grid">
                                    <div class="responsibility-item">
                                        <i class="fas fa-tools text-primary"></i>
                                        <h6>Issue Management</h6>
                                        <small>Respond to and resolve maintenance issues</small>
                                    </div>
                                    <div class="responsibility-item">
                                        <i class="fas fa-clock text-success"></i>
                                        <h6>Scheduled Duties</h6>
                                        <small>Follow assigned shift schedules</small>
                                    </div>
                                    <div class="responsibility-item">
                                        <i class="fas fa-bell text-warning"></i>
                                        <h6>Notifications</h6>
                                        <small>Stay updated with system notifications</small>
                                    </div>
                                    <div class="responsibility-item">
                                        <i class="fas fa-shield-alt text-danger"></i>
                                        <h6>Security</h6>
                                        <small>Ensure dormitory security and safety</small>
                                    </div>
                                    <div class="responsibility-item">
                                        <i class="fas fa-users text-info"></i>
                                        <h6>Student Support</h6>
                                        <small>Assist students with dormitory concerns</small>
                                    </div>
                                    <div class="responsibility-item">
                                        <i class="fas fa-clipboard-check text-secondary"></i>
                                        <h6>Reporting</h6>
                                        <small>Submit reports on activities and incidents</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="recent-activity">
                                    <?php
                                    // Get recent issues resolved by this warden
                                    $recentIssues = $db->select("
                                        SELECT i.title, i.updated_at, s.first_name, s.last_name
                                        FROM issues i
                                        JOIN students st ON i.student_id = st.id
                                        JOIN users s ON st.user_id = s.id
                                        WHERE i.assigned_warden = ? AND i.status = 'Resolved'
                                        ORDER BY i.updated_at DESC
                                        LIMIT 3
                                    ", [$wardenDetails['id']]);

                                    if (!empty($recentIssues)) {
                                        echo "<h6>Recently Resolved Issues:</h6>";
                                        foreach ($recentIssues as $issue) {
                                            echo "<div class='activity-item'>";
                                            echo "<i class='fas fa-check-circle text-success me-2'></i>";
                                            echo "<span>Resolved: <strong>" . htmlspecialchars(substr($issue['title'], 0, 25)) . "</strong></span>";
                                            echo "<small class='text-muted ms-2'>for " . htmlspecialchars($issue['first_name']) . " " . htmlspecialchars($issue['last_name']) . "</small>";
                                            echo "</div>";
                                        }
                                    } else {
                                        echo "<div class='text-center py-3'>";
                                        echo "<i class='fas fa-clock fa-2x text-muted mb-2'></i>";
                                        echo "<p class='text-muted mb-0'>No recent activity</p>";
                                        echo "</div>";
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            position: relative;
        }

        .profile-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .profile-fallback {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        .profile-badges {
            margin-top: 1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2563eb;
            display: block;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        .schedule-info {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .schedule-item {
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 0.5rem;
        }

        .responsibilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .responsibility-item {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }

        .responsibility-item i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .responsibility-item h6 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .responsibility-item small {
            color: #6b7280;
        }

        .recent-activity {
            max-height: 200px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        @media print {
            .navbar, .sidebar, .btn, .card-header {
                display: none !important;
            }

            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        // Password strength indicator
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrengthIndicator(strength);
        });

        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            return strength;
        }

        function updatePasswordStrengthIndicator(strength) {
            const indicator = document.getElementById('password-strength-indicator');
            if (!indicator) {
                // Create indicator if it doesn't exist
                const passwordField = document.getElementById('new_password');
                const indicator = document.createElement('div');
                indicator.id = 'password-strength-indicator';
                indicator.className = 'mt-1 small';
                passwordField.parentNode.appendChild(indicator);
            }

            const colors = ['', 'text-danger', 'text-warning', 'text-info', 'text-success'];
            const texts = ['', 'Weak', 'Fair', 'Good', 'Strong'];

            indicator.className = `mt-1 small ${colors[strength]}`;
            indicator.textContent = strength > 0 ? `Password strength: ${texts[strength]}` : '';
        }

        // Form validation
        document.querySelector('form[action*="change_password"]').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'New password and confirmation do not match.'
                });
                return false;
            }

            if (newPassword.length < 8) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must be at least 8 characters long.'
                });
                return false;
            }
        });

        function previewProfilePhoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    // Update the profile image preview
                    const profileImage = document.querySelector('.profile-image');
                    const fallback = document.querySelector('.profile-fallback');

                    if (profileImage) {
                        profileImage.src = e.target.result;
                        profileImage.style.display = 'block';
                        if (fallback) fallback.style.display = 'none';
                    } else {
                        // If no existing image, create one
                        const avatarDiv = document.querySelector('.profile-avatar');
                        if (avatarDiv) {
                            const newImg = document.createElement('img');
                            newImg.src = e.target.result;
                            newImg.alt = 'Profile Photo Preview';
                            newImg.className = 'profile-image';
                            newImg.style.cssText = 'width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);';
                            avatarDiv.insertBefore(newImg, avatarDiv.firstChild);
                            if (fallback) fallback.style.display = 'none';
                        }
                    }
                };

                reader.readAsDataURL(input.files[0]);
            }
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
    </script>
</body>
</html>

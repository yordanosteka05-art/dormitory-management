<?php
/**
 * Admin Profile Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/config/database.php';
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

// Get admin information
$admin = $auth->getCurrentUser();
$db = Database::getInstance();

// Get additional admin details
$adminDetails = $db->selectOne("
    SELECT ad.*, u.*
    FROM admins ad
    JOIN users u ON ad.user_id = u.id
    WHERE u.id = ?
", [$admin['id']]);

// Merge admin details into admin array
if ($adminDetails) {
    $admin = array_merge($admin, $adminDetails);
}

$message = '';
$messageType = '';

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../../uploads/profiles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = 'admin_' . $admin['id'] . '_' . uniqid() . '.' . pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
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
        if (!empty($admin['profile_photo']) && file_exists('../../' . $admin['profile_photo'])) {
            unlink('../../' . $admin['profile_photo']);
        }

        // Update database
        $db->execute("UPDATE users SET profile_photo = ? WHERE id = ?", ['uploads/profiles/' . $fileName, $admin['id']]);
        $message = 'Profile photo updated successfully!';
        $messageType = 'success';

        // Refresh user data
        $admin = $auth->getCurrentUser();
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
                [$firstName, $lastName, $phone, $address, $admin['id']]
            );

            $message = 'Profile updated successfully!';
            $messageType = 'success';

            // Refresh user data
            $admin = $auth->getCurrentUser();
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
    } elseif (!password_verify($currentPassword, $admin['password_hash'])) {
        $message = 'Current password is incorrect';
        $messageType = 'error';
    } else {
        try {
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->execute(
                "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?",
                [$hashedPassword, $admin['id']]
            );

            $message = 'Password changed successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to change password: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get admin statistics
$adminStats = $db->selectOne("
    SELECT
        (SELECT COUNT(*) FROM announcements WHERE created_by = ?) as announcements_created,
        (SELECT COUNT(*) FROM issues WHERE status = 'Resolved') as total_resolved_issues,
        (SELECT COUNT(*) FROM warden_schedules WHERE created_by = ?) as schedules_created,
        (SELECT COUNT(*) FROM users WHERE user_type = 'student' AND is_active = 1) as active_students
", [$adminDetails['id'], $adminDetails['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - <?php echo APP_NAME; ?></title>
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
                            <i class="fas fa-user-shield me-1"></i><?php echo $admin['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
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
                            <a class="nav-link active" href="profile.php">
                                <i class="fas fa-user me-2"></i>My Profile
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $admin['first_name'] . ' ' . $admin['last_name']; ?></p>
                        <small class="text-primary">
                            ID: <?php echo $adminDetails['admin_id'] ?? 'ADM001'; ?>
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Administrator Profile</h1>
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
                                    <?php if (!empty($admin['profile_photo'])): ?>
                                        <img src="../../<?php echo htmlspecialchars($admin['profile_photo']); ?>" alt="Profile Photo" class="profile-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                    <?php endif; ?>
                                    <div class="profile-fallback <?php echo !empty($admin['profile_photo']) ? 'd-none' : ''; ?>">
                                        <i class="fas fa-user-shield fa-4x text-primary"></i>
                                    </div>
                                </div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></h4>
                                <p class="text-muted mb-2">System Administrator</p>
                                <div class="mt-3">
                                    <label for="profile_photo_upload" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-camera me-1"></i>Change Photo
                                    </label>
                                    <input type="file" id="profile_photo_upload" name="profile_photo" accept="image/*" style="display: none;" onchange="previewProfilePhoto(this)">
                                </div>
                                <div class="profile-badges">
                                    <span class="badge bg-primary me-1">
                                        <i class="fas fa-id-badge me-1"></i><?php echo $adminDetails['admin_id'] ?? 'ADM001'; ?>
                                    </span>
                                    <br>
                                    <span class="badge bg-success mt-2">
                                        <i class="fas fa-shield-alt me-1"></i>Full Access
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Activity Statistics -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-chart-line me-1"></i>Activity Statistics</h6>
                            </div>
                            <div class="card-body">
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $adminStats['announcements_created'] ?? 0; ?></div>
                                        <div class="stat-label">Announcements</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $adminStats['schedules_created'] ?? 0; ?></div>
                                        <div class="stat-label">Schedules</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $adminStats['active_students'] ?? 0; ?></div>
                                        <div class="stat-label">Active Students</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo $adminStats['total_resolved_issues'] ?? 0; ?></div>
                                        <div class="stat-label">Issues Resolved</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- System Information -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-server me-1"></i>System Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="system-info">
                                    <div class="info-item">
                                        <small class="text-muted">System Version</small>
                                        <strong><?php echo APP_VERSION ?? '1.0.0'; ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Last Login</small>
                                        <strong><?php echo date('M d, Y H:i'); ?></strong>
                                    </div>
                                    <div class="info-item">
                                        <small class="text-muted">Account Status</small>
                                        <span class="badge bg-success">Active</span>
                                    </div>
                                </div>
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
                                                   value="<?php echo htmlspecialchars($admin['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last Name *</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name"
                                                   value="<?php echo htmlspecialchars($admin['last_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($admin['email']); ?>" readonly>
                                            <div class="form-text">Email is managed by system administrators.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone"
                                                   value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>">
                                            <div class="form-text">Format: 10 digits or +251XXXXXXXXX</div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label for="address" class="form-label">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Gender</label>
                                            <input type="text" class="form-control" value="<?php echo ucfirst($admin['gender']); ?>" readonly>
                                            <div class="form-text">Gender information is set during account creation.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Admin ID</label>
                                            <input type="text" class="form-control" value="<?php echo $adminDetails['admin_id'] ?? 'ADM001'; ?>" readonly>
                                            <div class="form-text">Unique administrator identifier.</div>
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
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Security Notice:</strong> As a system administrator, ensure your password is strong and regularly updated.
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

                        <!-- Administrative Privileges -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Administrative Privileges</h5>
                            </div>
                            <div class="card-body">
                                <div class="privileges-grid">
                                    <div class="privilege-item">
                                        <i class="fas fa-users text-primary"></i>
                                        <h6>Student Management</h6>
                                        <small>Add, edit, and manage student accounts</small>
                                    </div>
                                    <div class="privilege-item">
                                        <i class="fas fa-user-tie text-success"></i>
                                        <h6>Warden Management</h6>
                                        <small>Manage warden accounts and assignments</small>
                                    </div>
                                    <div class="privilege-item">
                                        <i class="fas fa-exclamation-triangle text-warning"></i>
                                        <h6>Issue Oversight</h6>
                                        <small>Monitor and manage all maintenance issues</small>
                                    </div>
                                    <div class="privilege-item">
                                        <i class="fas fa-bullhorn text-info"></i>
                                        <h6>Communication</h6>
                                        <small>Create system-wide announcements</small>
                                    </div>
                                    <div class="privilege-item">
                                        <i class="fas fa-calendar text-danger"></i>
                                        <h6>Scheduling</h6>
                                        <small>Manage warden schedules and assignments</small>
                                    </div>
                                    <div class="privilege-item">
                                        <i class="fas fa-chart-bar text-secondary"></i>
                                        <h6>Reporting</h6>
                                        <small>Access system reports and analytics</small>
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
                                    // Get recent announcements created by this admin
                                    $recentAnnouncements = $db->select("
                                        SELECT title, created_date
                                        FROM announcements
                                        WHERE created_by = ?
                                        ORDER BY created_date DESC
                                        LIMIT 3
                                    ", [$adminDetails['id']]);

                                    if (!empty($recentAnnouncements)) {
                                        echo "<h6>Recent Announcements:</h6>";
                                        foreach ($recentAnnouncements as $announcement) {
                                            echo "<div class='activity-item'>";
                                            echo "<i class='fas fa-bullhorn text-info me-2'></i>";
                                            echo "<span>Created announcement: <strong>" . htmlspecialchars(substr($announcement['title'], 0, 30)) . "</strong></span>";
                                            echo "<small class='text-muted ms-2'>" . date('M d, H:i', strtotime($announcement['created_date'])) . "</small>";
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

        .system-info {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .info-item {
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 0.5rem;
        }

        .privileges-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .privilege-item {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }

        .privilege-item i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .privilege-item h6 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .privilege-item small {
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

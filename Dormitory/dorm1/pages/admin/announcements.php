<?php
/**
 * Announcements Management Page - Admin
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

// Get admin's database ID for foreign key relationships
$adminData = $db->selectOne("SELECT id FROM admins WHERE user_id = ?", [$admin['id']]);
$adminDbId = $adminData ? $adminData['id'] : null;

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_announcement'])) {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $targetAudience = $_POST['target_audience'] ?? 'All';
        $blockName = trim($_POST['block_name'] ?? '');
        $floorNumber = trim($_POST['floor_number'] ?? '');
        $roomNumber = trim($_POST['room_number'] ?? '');

        if (empty($title) || empty($content)) {
            $message = 'Title and content are required';
            $messageType = 'error';
        } else {
            try {
                if (!$adminDbId) {
                    $message = 'Admin account not found. Please contact system administrator.';
                    $messageType = 'error';
                } else {
                    // Handle image upload
                    $imagePath = null;
                    if (isset($_FILES['announcement_image']) && $_FILES['announcement_image']['error'] === UPLOAD_ERR_OK) {
                        $uploadDir = '../../uploads/announcements/';
                        $fileName = uniqid() . '_' . basename($_FILES['announcement_image']['name']);
                        $targetFile = $uploadDir . $fileName;

                        // Validate file type
                        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                        $fileType = $_FILES['announcement_image']['type'];

                        if (!in_array($fileType, $allowedTypes)) {
                            $message = 'Only JPG, PNG, and GIF images are allowed';
                            $messageType = 'error';
                        } elseif ($_FILES['announcement_image']['size'] > 5 * 1024 * 1024) { // 5MB limit
                            $message = 'Image file size must be less than 5MB';
                            $messageType = 'error';
                        } elseif (move_uploaded_file($_FILES['announcement_image']['tmp_name'], $targetFile)) {
                            $imagePath = 'uploads/announcements/' . $fileName;
                        } else {
                            $message = 'Failed to upload image';
                            $messageType = 'error';
                        }
                    }

                    if ($messageType !== 'error') {
                        $db->execute(
                            "INSERT INTO announcements (title, content, image_path, block_name, floor_number, room_number, created_by, target_audience, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)",
                            [$title, $content, $imagePath, $blockName, $floorNumber, $roomNumber, $adminDbId, $targetAudience]
                        );

                // Create notifications for users based on target audience
                $notificationTitle = 'New Announcement';
                $notificationMessage = substr($content, 0, 100) . '...';

                if ($targetAudience === 'All') {
                    // Notify all users
                    $users = $db->select("SELECT id FROM users WHERE is_active = 1");
                    foreach ($users as $user) {
                        $db->execute(
                            "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                            [$user['id'], $notificationTitle, $notificationMessage, 'announcement']
                        );
                    }
                } elseif ($targetAudience === 'Students') {
                    // Notify only students
                    $students = $db->select("SELECT u.id FROM users u JOIN students s ON u.id = s.user_id WHERE u.is_active = 1");
                    foreach ($students as $student) {
                        $db->execute(
                            "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                            [$student['id'], 'New Student Announcement', $notificationMessage, 'announcement']
                        );
                    }
                } elseif ($targetAudience === 'Block' && !empty($blockName)) {
                    // Notify students in specific block
                    $blockStudents = $db->select("
                        SELECT u.id FROM users u
                        JOIN students s ON u.id = s.user_id
                        JOIN room_allocations ra ON s.id = ra.student_id
                        WHERE u.is_active = 1 AND ra.block_name = ? AND ra.is_active = 1
                    ", [$blockName]);
                    foreach ($blockStudents as $student) {
                        $db->execute(
                            "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                            [$student['id'], "Block {$blockName} Announcement", $notificationMessage, 'announcement']
                        );
                    }
                } elseif ($targetAudience === 'Floor' && !empty($blockName) && !empty($floorNumber)) {
                    // Notify students on specific floor
                    $floorStudents = $db->select("
                        SELECT u.id FROM users u
                        JOIN students s ON u.id = s.user_id
                        JOIN room_allocations ra ON s.id = ra.student_id
                        WHERE u.is_active = 1 AND ra.block_name = ? AND ra.floor_number = ? AND ra.is_active = 1
                    ", [$blockName, $floorNumber]);
                    foreach ($floorStudents as $student) {
                        $db->execute(
                            "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                            [$student['id'], "Floor {$floorNumber}, Block {$blockName} Announcement", $notificationMessage, 'announcement']
                        );
                    }
                } elseif ($targetAudience === 'Room' && !empty($blockName) && !empty($floorNumber) && !empty($roomNumber)) {
                    // Notify students in specific room
                    $roomStudents = $db->select("
                        SELECT u.id FROM users u
                        JOIN students s ON u.id = s.user_id
                        JOIN room_allocations ra ON s.id = ra.student_id
                        WHERE u.is_active = 1 AND ra.block_name = ? AND ra.floor_number = ? AND ra.room_number = ? AND ra.is_active = 1
                    ", [$blockName, $floorNumber, $roomNumber]);
                    foreach ($roomStudents as $student) {
                        $db->execute(
                            "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
                            [$student['id'], "Room {$roomNumber}, Floor {$floorNumber}, Block {$blockName} Announcement", $notificationMessage, 'announcement']
                        );
                    }
                }

                    $message = 'Announcement created successfully!';
                    $messageType = 'success';
                    }
                }
            } catch (Exception $e) {
                $message = 'Failed to create announcement: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif (isset($_POST['toggle_status'])) {
        $announcementId = $_POST['announcement_id'] ?? '';
        $newStatus = $_POST['new_status'] ?? 0;

        try {
            $db->execute(
                "UPDATE announcements SET is_active = ? WHERE id = ?",
                [$newStatus, $announcementId]
            );

            $message = 'Announcement ' . ($newStatus ? 'activated' : 'deactivated') . ' successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to update announcement: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif (isset($_POST['delete_announcement'])) {
        $announcementId = $_POST['announcement_id'] ?? '';

        try {
            $db->execute("DELETE FROM announcements WHERE id = ?", [$announcementId]);
            $message = 'Announcement deleted successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to delete announcement: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$audienceFilter = $_GET['audience'] ?? 'all';

// Build query for announcements
$query = "
    SELECT a.*,
           CONCAT(u.first_name, ' ', u.last_name) as author_name
    FROM announcements a
    JOIN admins ad ON a.created_by = ad.id
    JOIN users u ON ad.user_id = u.id
";

$params = [];

if ($statusFilter === 'active') {
    $query .= " WHERE a.is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $query .= " WHERE a.is_active = 0";
}

if ($audienceFilter !== 'all') {
    $whereClause = strpos($query, 'WHERE') !== false ? " AND" : " WHERE";
    $query .= "$whereClause a.target_audience = ?";
    $params[] = $audienceFilter;
}

$query .= " ORDER BY a.created_date DESC";

$announcements = $db->select($query, $params);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_announcements,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_announcements,
        SUM(CASE WHEN target_audience = 'Students' THEN 1 ELSE 0 END) as student_announcements,
        SUM(CASE WHEN target_audience = 'All' THEN 1 ELSE 0 END) as general_announcements
    FROM announcements
";
$stats = $db->selectOne($statsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Management - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="announcements.php">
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
                            <a class="nav-link" href="issues.php">
                                <i class="fas fa-exclamation-triangle me-2"></i>Issue Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="announcements.php">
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
                        <small class="text-muted">Announcement Stats</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_announcements'] ?? 0; ?> Total</p>
                        <small class="text-success">
                            <?php echo $stats['active_announcements'] ?? 0; ?> Active
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Announcement Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
                                <i class="fas fa-plus me-1"></i>Create Announcement
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshAnnouncements()">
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
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-bullhorn text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">Total Announcements</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['active_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">Active</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-users text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['general_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">General</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-user-graduate text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['student_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">Student-Specific</small>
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
                                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Announcements</option>
                                    <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active Only</option>
                                    <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="audience" class="form-label">Filter by Audience</label>
                                <select class="form-select" id="audience" name="audience" onchange="this.form.submit()">
                                    <option value="all" <?php echo $audienceFilter === 'all' ? 'selected' : ''; ?>>All Audiences</option>
                                    <option value="All" <?php echo $audienceFilter === 'All' ? 'selected' : ''; ?>>General</option>
                                    <option value="Students" <?php echo $audienceFilter === 'Students' ? 'selected' : ''; ?>>Students Only</option>
                                    <option value="Wardens" <?php echo $audienceFilter === 'Wardens' ? 'selected' : ''; ?>>Wardens Only</option>
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <a href="announcements.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Announcements List -->
                <?php if (!empty($announcements)): ?>
                    <div class="row">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="col-12 mb-3">
                                <div class="card announcement-card <?php echo !$announcement['is_active'] ? 'opacity-50' : ''; ?>">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-start">
                                                    <div class="announcement-icon me-3 <?php echo $announcement['is_active'] ? 'text-primary' : 'text-secondary'; ?>">
                                                        <i class="fas fa-bullhorn"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h5 class="card-title mb-1">
                                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                                            <?php if (!$announcement['is_active']): ?>
                                                                <span class="badge bg-secondary ms-2">Inactive</span>
                                                            <?php endif; ?>
                                                        </h5>
                                                        <p class="card-text text-muted mb-2">
                                                            <?php echo htmlspecialchars(substr($announcement['content'], 0, 150)); ?>
                                                            <?php if (strlen($announcement['content']) > 150): ?>...<?php endif; ?>
                                                        </p>

                                                        <div class="announcement-meta">
                                                            <small class="text-muted me-3">
                                                                <i class="fas fa-user me-1"></i><?php echo $announcement['author_name']; ?>
                                                            </small>
                                                            <small class="text-muted me-3">
                                                                <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y H:i', strtotime($announcement['created_date'])); ?>
                                                            </small>
                                                            <span class="badge bg-<?php
                                                                echo match($announcement['target_audience']) {
                                                                    'All' => 'info',
                                                                    'Students' => 'warning',
                                                                    'Wardens' => 'success',
                                                                    default => 'secondary'
                                                                };
                                                            ?>">
                                                                <i class="fas fa-users me-1"></i><?php echo $announcement['target_audience']; ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4 text-md-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-info btn-sm" onclick="viewAnnouncement(<?php echo $announcement['id']; ?>)">
                                                        <i class="fas fa-eye me-1"></i>View
                                                    </button>
                                                    <button class="btn btn-outline-secondary btn-sm" onclick="editAnnouncement(<?php echo $announcement['id']; ?>)">
                                                        <i class="fas fa-edit me-1"></i>Edit
                                                    </button>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-<?php echo $announcement['is_active'] ? 'warning' : 'success'; ?> btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                                            <i class="fas fa-<?php echo $announcement['is_active'] ? 'eye-slash' : 'eye'; ?> me-1"></i>
                                                            <?php echo $announcement['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li>
                                                                <form method="POST" action="" style="display: inline;">
                                                                    <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                                                    <input type="hidden" name="new_status" value="<?php echo $announcement['is_active'] ? 0 : 1; ?>">
                                                                    <button type="submit" name="toggle_status" class="dropdown-item">
                                                                        <i class="fas fa-<?php echo $announcement['is_active'] ? 'eye-slash' : 'eye'; ?> me-1"></i>
                                                                        <?php echo $announcement['is_active'] ? 'Deactivate' : 'Activate'; ?> Announcement
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <button class="dropdown-item text-danger" onclick="deleteAnnouncement(<?php echo $announcement['id']; ?>, '<?php echo addslashes($announcement['title']); ?>')">
                                                                    <i class="fas fa-trash me-1"></i>Delete Announcement
                                                                </button>
                                                            </li>
                                                        </ul>
                                                    </div>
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
                            <i class="fas fa-bullhorn fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">No Announcements Found</h3>
                            <p class="text-muted mb-4">
                                <?php if ($statusFilter !== 'all' || $audienceFilter !== 'all'): ?>
                                    No announcements match your current filters. Try adjusting your filter criteria.
                                <?php else: ?>
                                    No announcements have been created yet.
                                <?php endif; ?>
                            </p>
                            <div class="d-flex justify-content-center gap-2">
                                <?php if ($statusFilter !== 'all' || $audienceFilter !== 'all'): ?>
                                    <a href="announcements.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear Filters
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
                                    <i class="fas fa-plus me-1"></i>Create First Announcement
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Create Announcement Modal -->
    <div class="modal fade" id="createAnnouncementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="content" name="content" rows="6" required></textarea>
                            <div class="form-text">Provide detailed information about the announcement.</div>
                        </div>

                        <div class="mb-3">
                            <label for="target_audience" class="form-label">Target Audience</label>
                            <select class="form-select" id="target_audience" name="target_audience" onchange="toggleLocationFields()">
                                <option value="All">All Users (General Announcement)</option>
                                <option value="Students">Students Only</option>
                                <option value="Wardens">Wardens Only</option>
                                <option value="Block">Specific Block</option>
                                <option value="Floor">Specific Floor</option>
                                <option value="Room">Specific Room</option>
                            </select>
                            <div class="form-text">Choose who should see this announcement.</div>
                        </div>

                        <!-- Location-specific fields -->
                        <div id="locationFields" style="display: none;">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="block_name" class="form-label">Block Name</label>
                                    <input type="text" class="form-control" id="block_name" name="block_name" placeholder="e.g., Block A">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="floor_number" class="form-label">Floor Number</label>
                                    <input type="text" class="form-control" id="floor_number" name="floor_number" placeholder="e.g., 2">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="room_number" class="form-label">Room Number</label>
                                    <input type="text" class="form-control" id="room_number" name="room_number" placeholder="e.g., 201">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="announcement_image" class="form-label">Announcement Image (Optional)</label>
                            <input type="file" class="form-control" id="announcement_image" name="announcement_image"
                                   accept="image/*" onchange="previewImage(this)">
                            <div class="form-text">Upload an image related to the announcement (JPG, PNG, GIF - Max 5MB)</div>
                            <div id="imagePreview" class="mt-2" style="display: none;">
                                <img id="previewImg" src="" alt="Preview" class="img-fluid rounded" style="max-height: 200px;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_announcement" class="btn btn-primary">Create Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshAnnouncements() {
            location.reload();
        }

        function viewAnnouncement(id) {
            // Redirect to announcement details page (to be implemented)
            window.location.href = `announcement-details.php?id=${id}`;
        }

        function editAnnouncement(id) {
            // Redirect to edit announcement page (to be implemented)
            window.location.href = `edit-announcement.php?id=${id}`;
        }

        function deleteAnnouncement(id, title) {
            Swal.fire({
                title: 'Delete Announcement?',
                text: `Are you sure you want to delete "${title}"? This action cannot be undone.`,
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
                    idInput.name = 'announcement_id';
                    idInput.value = id;

                    const submitInput = document.createElement('input');
                    submitInput.type = 'hidden';
                    submitInput.name = 'delete_announcement';
                    submitInput.value = '1';

                    form.appendChild(idInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function toggleLocationFields() {
            const targetAudience = document.getElementById('target_audience').value;
            const locationFields = document.getElementById('locationFields');

            if (targetAudience === 'Block' || targetAudience === 'Floor' || targetAudience === 'Room') {
                locationFields.style.display = 'block';
            } else {
                locationFields.style.display = 'none';
            }
        }

        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');

            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };

                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }

        // Auto-resize textarea
        document.getElementById('content')?.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    </script>
</body>
</html>

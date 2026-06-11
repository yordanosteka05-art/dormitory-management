<?php
/**
 * Announcements Page - Student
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
$categoryFilter = $_GET['category'] ?? 'all';

// Get student's room information for location-based announcements
$roomInfo = $db->selectOne("
    SELECT ra.block_name, ra.floor_number, ra.room_number
    FROM room_allocations ra
    JOIN students s ON ra.student_id = s.id
    WHERE s.user_id = ? AND ra.is_active = 1
", [$student['id']]);

// Build query for announcements
$query = "
    SELECT a.*,
           CONCAT(u.first_name, ' ', u.last_name) as author_name,
           u.email as author_email
    FROM announcements a
    JOIN admins ad ON a.created_by = ad.id
    JOIN users u ON ad.user_id = u.id
    WHERE a.is_active = 1 AND (
        a.target_audience = 'All' OR
        a.target_audience = 'Students' OR
        (a.target_audience = 'Block' AND a.block_name = ?) OR
        (a.target_audience = 'Floor' AND a.block_name = ? AND a.floor_number = ?) OR
        (a.target_audience = 'Room' AND a.block_name = ? AND a.floor_number = ? AND a.room_number = ?)
    )
";

$params = [
    $roomInfo['block_name'] ?? '',
    $roomInfo['block_name'] ?? '',
    $roomInfo['floor_number'] ?? '',
    $roomInfo['block_name'] ?? '',
    $roomInfo['floor_number'] ?? '',
    $roomInfo['room_number'] ?? ''
];

if ($categoryFilter !== 'all') {
    // This would be used if we add categories to announcements later
    // For now, we'll keep it simple
}

$query .= " ORDER BY a.created_date DESC";

$announcements = $db->select($query, $params);

// Mark notifications as read for this user (if they exist)
$db->execute("
    UPDATE notifications
    SET is_read = 1
    WHERE user_id = ? AND is_read = 0
", [$student['id']]);

// Get announcement statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_announcements,
        COUNT(CASE WHEN created_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as recent_announcements,
        COUNT(CASE WHEN target_audience = 'Students' THEN 1 END) as student_specific
    FROM announcements
    WHERE is_active = 1
";
$stats = $db->selectOne($statsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="announcements.php">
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
                            <a class="nav-link" href="my-issues.php">
                                <i class="fas fa-list me-2"></i>My Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="announcements.php">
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
                        <small class="text-muted">Announcements</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_announcements'] ?? 0; ?> Total</p>
                        <small class="text-info">
                            <?php echo $stats['recent_announcements'] ?? 0; ?> This Week
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Announcements</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshAnnouncements()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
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

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-calendar-week text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['recent_announcements'] ?? 0; ?></h4>
                                <small class="text-muted">This Week</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-info mx-auto mb-2">
                                    <i class="fas fa-users text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['student_specific'] ?? 0; ?></h4>
                                <small class="text-muted">Student-Specific</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Announcements List -->
                <?php if (!empty($announcements)): ?>
                    <div class="row">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="col-12 mb-4">
                                <div class="card announcement-card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-9">
                                                <div class="d-flex align-items-start mb-3">
                                                    <div class="announcement-icon me-3">
                                                        <i class="fas fa-bullhorn text-primary"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h4 class="card-title mb-2"><?php echo htmlspecialchars($announcement['title']); ?></h4>

                                                        <?php if ($announcement['target_audience'] !== 'All'): ?>
                                                            <span class="badge bg-info mb-2">
                                                                <i class="fas fa-user-tag me-1"></i>
                                                                <?php
                                                                if ($announcement['target_audience'] === 'Block') {
                                                                    echo "Block {$announcement['block_name']}";
                                                                } elseif ($announcement['target_audience'] === 'Floor') {
                                                                    echo "Floor {$announcement['floor_number']}, Block {$announcement['block_name']}";
                                                                } elseif ($announcement['target_audience'] === 'Room') {
                                                                    echo "Room {$announcement['room_number']}, Floor {$announcement['floor_number']}, Block {$announcement['block_name']}";
                                                                } else {
                                                                    echo $announcement['target_audience'] . ' Only';
                                                                }
                                                                ?>
                                                            </span>
                                                        <?php endif; ?>

                                                        <?php if ($announcement['image_path']): ?>
                                                            <div class="announcement-image mb-3">
                                                                <img src="../../<?php echo htmlspecialchars($announcement['image_path']); ?>"
                                                                     alt="Announcement Image" class="img-fluid rounded">
                                                            </div>
                                                        <?php endif; ?>

                                                        <div class="announcement-content mb-3">
                                                            <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                                                        </div>

                                                        <div class="announcement-meta">
                                                            <small class="text-muted">
                                                                <i class="fas fa-user me-1"></i>
                                                                Posted by <?php echo $announcement['author_name']; ?>
                                                                <i class="fas fa-calendar ms-3 me-1"></i>
                                                                <?php echo date('M d, Y \a\t H:i', strtotime($announcement['created_date'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-3 text-md-end">
                                                <div class="announcement-actions">
                                                    <small class="text-muted d-block mb-2">
                                                        <?php
                                                        $postedDate = strtotime($announcement['created_date']);
                                                        $now = time();
                                                        $diff = $now - $postedDate;

                                                        if ($diff < 3600) {
                                                            echo floor($diff / 60) . ' minutes ago';
                                                        } elseif ($diff < 86400) {
                                                            echo floor($diff / 3600) . ' hours ago';
                                                        } elseif ($diff < 604800) {
                                                            echo floor($diff / 86400) . ' days ago';
                                                        } else {
                                                            echo date('M d, Y', $postedDate);
                                                        }
                                                        ?>
                                                    </small>

                                                    <button class="btn btn-sm btn-outline-primary" onclick="shareAnnouncement(<?php echo $announcement['id']; ?>, '<?php echo addslashes($announcement['title']); ?>')">
                                                        <i class="fas fa-share me-1"></i>Share
                                                    </button>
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
                            <h3 class="text-muted mb-3">No Announcements</h3>
                            <p class="text-muted mb-4">
                                There are no announcements available at this time.
                                Check back later for updates from the administration.
                            </p>
                            <button type="button" class="btn btn-outline-primary" onclick="refreshAnnouncements()">
                                <i class="fas fa-sync-alt me-2"></i>Check for Updates
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Important Notice -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="alert alert-info">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-info-circle fa-2x me-3 text-info"></i>
                                <div>
                                    <h6 class="alert-heading mb-2">Stay Updated!</h6>
                                    <p class="mb-0">
                                        Important dormitory information, maintenance schedules, rule updates, and emergency notices
                                        will be posted here. Make sure to check this page regularly for the latest updates.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        .announcement-card {
            border: none;
            border-left: 4px solid #2563eb;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .announcement-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .announcement-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .announcement-content {
            line-height: 1.6;
            color: #374151;
        }

        .announcement-meta {
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .announcement-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshAnnouncements() {
            location.reload();
        }

        function shareAnnouncement(id, title) {
            const url = window.location.href;
            const shareText = `Check out this announcement: ${title}`;

            if (navigator.share) {
                navigator.share({
                    title: title,
                    text: shareText,
                    url: url
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(`${shareText} - ${url}`).then(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Copied!',
                        text: 'Announcement link copied to clipboard',
                        timer: 2000,
                        showConfirmButton: false
                    });
                });
            }
        }

        // Mark page as read when user spends time on it
        let pageReadTimer;
        document.addEventListener('DOMContentLoaded', function() {
            pageReadTimer = setTimeout(function() {
                // Could add AJAX call here to mark announcements as read
                console.log('User has been reading announcements');
            }, 30000); // 30 seconds
        });

        // Auto-refresh every 5 minutes
        setInterval(function() {
            if (!document.hidden) {
                // Only refresh if page is visible
                refreshAnnouncements();
            }
        }, 300000); // 5 minutes
    </script>
</body>
</html>

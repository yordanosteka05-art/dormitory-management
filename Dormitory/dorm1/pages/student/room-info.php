<?php
/**
 * Student Room Information Page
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

// Get room allocation details
$roomQuery = "
    SELECT ra.*, r.student_id, r.batch,
           CONCAT(u.first_name, ' ', u.last_name) as full_name
    FROM room_allocations ra
    JOIN students r ON ra.student_id = r.id
    JOIN users u ON r.user_id = u.id
    WHERE r.user_id = ?
";
$roomInfo = $db->selectOne($roomQuery, [$student['id']]);

// Get roommate information (other students in same room)
$roommatesQuery = "
    SELECT u.first_name, u.last_name, u.email, u.phone, r.batch
    FROM room_allocations ra
    JOIN students r ON ra.student_id = r.id
    JOIN users u ON r.user_id = u.id
    WHERE ra.block_name = ? AND ra.floor_number = ? AND ra.room_number = ? AND r.user_id != ?
";
$roommates = [];
if ($roomInfo) {
    $roommates = $db->select($roommatesQuery, [
        $roomInfo['block_name'],
        $roomInfo['floor_number'],
        $roomInfo['room_number'],
        $student['id']
    ]);
}

// Get room maintenance history (issues reported for this room)
$maintenanceQuery = "
    SELECT i.*, u.first_name, u.last_name,
           CASE
               WHEN w.user_id IS NOT NULL THEN CONCAT(wu.first_name, ' ', wu.last_name)
               ELSE 'Unassigned'
           END as warden_name
    FROM issues i
    LEFT JOIN wardens w ON i.assigned_warden_id = w.id
    LEFT JOIN users wu ON w.user_id = wu.id
    JOIN students s ON i.student_id = s.id
    JOIN room_allocations ra ON s.id = ra.student_id
    WHERE ra.block_name = ? AND ra.floor_number = ? AND ra.room_number = ?
    ORDER BY i.submitted_date DESC LIMIT 10
";
$maintenanceHistory = [];
if ($roomInfo) {
    $maintenanceHistory = $db->select($maintenanceQuery, [
        $roomInfo['block_name'],
        $roomInfo['floor_number'],
        $roomInfo['room_number']
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Room - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="room-info.php">
                            <i class="fas fa-home me-1"></i>My Room
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="report-issue.php">
                            <i class="fas fa-exclamation-triangle me-1"></i>Report Issue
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
                            <a class="nav-link active" href="room-info.php">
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
                        <small class="text-muted">Room Details</small>
                        <p class="mb-1 fw-bold">
                            <?php echo $roomInfo ? $roomInfo['block_name'] . '-' . $roomInfo['floor_number'] . $roomInfo['room_number'] : 'Not Assigned'; ?>
                        </p>
                        <small class="text-muted"><?php echo $roomInfo ? $roomInfo['batch'] : ''; ?></small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Room Information</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="report-issue.php" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-exclamation-triangle me-1"></i>Report Issue
                            </a>
                        </div>
                    </div>
                </div>

                <?php if ($roomInfo): ?>
                    <!-- Room Details Card -->
                    <div class="row mb-4">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Room Details</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Block</label>
                                                <h4 class="mb-0 text-primary"><?php echo $roomInfo['block_name']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Floor</label>
                                                <h4 class="mb-0 text-success"><?php echo $roomInfo['floor_number']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Room Number</label>
                                                <h4 class="mb-0 text-info"><?php echo $roomInfo['room_number']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Batch/Year</label>
                                                <h4 class="mb-0 text-warning"><?php echo $roomInfo['batch']; ?></h4>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Allocated Date</label>
                                                <p class="mb-0"><?php echo date('M d, Y', strtotime($roomInfo['allocated_date'])); ?></p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="room-detail-item">
                                                <label class="text-muted">Status</label>
                                                <span class="badge bg-<?php echo $roomInfo['is_active'] ? 'success' : 'danger'; ?>">
                                                    <?php echo $roomInfo['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-users me-2"></i>Roommates</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($roommates)): ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($roommates as $roommate): ?>
                                                <div class="list-group-item px-0">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <strong><?php echo $roommate['first_name'] . ' ' . $roommate['last_name']; ?></strong>
                                                            <br><small class="text-muted"><?php echo $roommate['batch']; ?></small>
                                                        </div>
                                                        <small class="text-muted">
                                                            <i class="fas fa-phone me-1"></i><?php echo substr($roommate['phone'], 0, 4) . '...'; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-user-slash fa-2x text-muted mb-2"></i>
                                            <p class="text-muted mb-0">No other roommates</p>
                                            <small class="text-muted">You're the only one in this room</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Room Layout Visualization -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-th-large me-2"></i>Room Layout</h5>
                                </div>
                                <div class="card-body">
                                    <div class="room-layout">
                                        <div class="room-visualization">
                                            <div class="room-grid">
                                                <div class="bed bed-1 <?php echo in_array($student['first_name'] . ' ' . $student['last_name'], array_column($roommates, 'first_name', 'last_name')) || empty($roommates) ? 'occupied' : ''; ?>">
                                                    <i class="fas fa-bed"></i>
                                                    <small>You</small>
                                                </div>
                                                <?php for ($i = 0; $i < count($roommates); $i++): ?>
                                                    <div class="bed bed-<?php echo $i + 2; ?> occupied">
                                                        <i class="fas fa-bed"></i>
                                                        <small><?php echo $roommates[$i]['first_name']; ?></small>
                                                    </div>
                                                <?php endfor; ?>
                                                <?php for ($i = count($roommates) + 1; $i < 4; $i++): ?>
                                                    <div class="bed bed-<?php echo $i + 1; ?> empty">
                                                        <i class="fas fa-bed"></i>
                                                        <small>Vacant</small>
                                                    </div>
                                                <?php endfor; ?>
                                            </div>
                                            <div class="room-facilities">
                                                <div class="facility">
                                                    <i class="fas fa-lightbulb text-warning"></i>
                                                    <small>Lights</small>
                                                </div>
                                                <div class="facility">
                                                    <i class="fas fa-wind text-info"></i>
                                                    <small>Fan</small>
                                                </div>
                                                <div class="facility">
                                                    <i class="fas fa-door-open text-secondary"></i>
                                                    <small>Door</small>
                                                </div>
                                                <div class="facility">
                                                    <i class="fas fa-window-maximize text-primary"></i>
                                                    <small>Window</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Maintenance History -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Room Maintenance History</h5>
                                    <a href="my-issues.php" class="btn btn-sm btn-outline-primary">View All Issues</a>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (!empty($maintenanceHistory)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Issue Type</th>
                                                        <th>Description</th>
                                                        <th>Reported By</th>
                                                        <th>Assigned To</th>
                                                        <th>Status</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($maintenanceHistory as $issue): ?>
                                                        <tr>
                                                            <td>
                                                                <span class="badge bg-secondary">
                                                                    <?php echo ucfirst($issue['issue_type']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span title="<?php echo htmlspecialchars($issue['description']); ?>">
                                                                    <?php echo strlen($issue['description']) > 50 ?
                                                                        substr($issue['description'], 0, 50) . '...' :
                                                                        $issue['description']; ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo $issue['first_name'] . ' ' . $issue['last_name']; ?></td>
                                                            <td><?php echo $issue['warden_name']; ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php
                                                                    echo match($issue['status']) {
                                                                        'Submitted' => 'warning',
                                                                        'In Progress' => 'info',
                                                                        'Resolved' => 'success',
                                                                        'Declined' => 'danger',
                                                                        default => 'secondary'
                                                                    };
                                                                ?>"><?php echo $issue['status']; ?></span>
                                                            </td>
                                                            <td><?php echo date('M d, Y', strtotime($issue['submitted_date'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-5">
                                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                            <h5 class="text-muted">No Maintenance Issues</h5>
                                            <p class="text-muted">Great! No maintenance issues have been reported for your room.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- No Room Assigned -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-home fa-4x text-muted mb-4"></i>
                                    <h3 class="text-muted mb-3">No Room Assigned</h3>
                                    <p class="text-muted mb-4">
                                        You haven't been assigned a dormitory room yet. Please contact the administration office for room allocation.
                                    </p>
                                    <div class="row justify-content-center">
                                        <div class="col-md-6">
                                            <div class="alert alert-info">
                                                <h6><i class="fas fa-info-circle me-2"></i>Contact Information</h6>
                                                <p class="mb-1"><strong>Email:</strong> admin@mizantepi.edu.et</p>
                                                <p class="mb-0"><strong>Phone:</strong> +251-911-000000</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <style>
        .room-detail-item {
            padding: 1rem;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .room-detail-item label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }

        .room-layout {
            max-width: 600px;
            margin: 0 auto;
        }

        .room-visualization {
            background: #f8fafc;
            border-radius: 1rem;
            padding: 2rem;
            border: 2px solid #e2e8f0;
        }

        .room-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .bed {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .bed.occupied {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-color: #3b82f6;
        }

        .bed.empty {
            background: #f9fafb;
            border-color: #d1d5db;
            opacity: 0.6;
        }

        .bed i {
            font-size: 2rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }

        .bed.occupied i {
            color: #2563eb;
        }

        .room-facilities {
            display: flex;
            justify-content: space-around;
            padding: 1rem 0;
            border-top: 1px solid #e2e8f0;
        }

        .facility {
            text-align: center;
        }

        .facility i {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
        }

        .facility small {
            color: #6b7280;
            font-weight: 500;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

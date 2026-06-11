<?php
/**
 * Wardens Management Page - Admin
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

// Get admin information
$admin = $auth->getCurrentUser();
$db = Database::getInstance();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_warden'])) {
        $wardenData = [
            'first_name' => $_POST['first_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'warden_id' => $_POST['warden_id'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'password' => $_POST['password'] ?? '',
            'gender' => $_POST['gender'] ?? ''
        ];

        // Basic validation
        if (empty($wardenData['first_name']) || empty($wardenData['last_name']) ||
            empty($wardenData['warden_id']) || empty($wardenData['email']) ||
            empty($wardenData['password'])) {
            $message = 'All required fields must be filled';
            $messageType = 'error';
        } elseif (!filter_var($wardenData['email'], FILTER_VALIDATE_EMAIL)) {
            $message = 'Invalid email format';
            $messageType = 'error';
        } elseif (strlen($wardenData['password']) < 8) {
            $message = 'Password must be at least 8 characters long';
            $messageType = 'error';
        } else {
            try {
                // Create user account first
                $hashedPassword = password_hash($wardenData['password'], PASSWORD_BCRYPT);

                $db->execute(
                    "INSERT INTO users (user_type, first_name, last_name, email, phone, gender, password_hash, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
                    [
                        'warden',
                        $wardenData['first_name'],
                        $wardenData['last_name'],
                        $wardenData['email'],
                        $wardenData['phone'],
                        $wardenData['gender'],
                        $hashedPassword
                    ]
                );

                $userId = $db->lastInsertId();

                // Create warden record
                $db->execute(
                    "INSERT INTO wardens (user_id, warden_id) VALUES (?, ?)",
                    [$userId, $wardenData['warden_id']]
                );

                $message = 'Warden account created successfully!';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Failed to create warden account: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif (isset($_POST['toggle_status'])) {
        $wardenId = $_POST['warden_id'] ?? '';
        $newStatus = $_POST['new_status'] ?? 0;

        try {
            // Get user_id from warden record
            $wardenInfo = $db->selectOne("SELECT user_id FROM wardens WHERE id = ?", [$wardenId]);
            if ($wardenInfo) {
                $db->execute("UPDATE users SET is_active = ? WHERE id = ?", [$newStatus, $wardenInfo['user_id']]);
                $message = 'Warden account ' . ($newStatus ? 'activated' : 'deactivated') . ' successfully!';
                $messageType = 'success';
            }
        } catch (Exception $e) {
            $message = 'Failed to update warden status: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif (isset($_POST['delete_warden'])) {
        $wardenId = $_POST['warden_id'] ?? '';

        try {
            // Get user_id and delete associated records
            $wardenInfo = $db->selectOne("SELECT user_id FROM wardens WHERE id = ?", [$wardenId]);
            if ($wardenInfo) {
                // Delete schedules first (due to foreign key constraints)
                $db->execute("DELETE FROM warden_schedules WHERE warden_id = ?", [$wardenId]);

                // Delete warden record
                $db->execute("DELETE FROM wardens WHERE id = ?", [$wardenId]);

                // Delete user record
                $db->execute("DELETE FROM users WHERE id = ?", [$wardenInfo['user_id']]);

                $message = 'Warden account deleted successfully!';
                $messageType = 'success';
            }
        } catch (Exception $e) {
            $message = 'Failed to delete warden: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all wardens with their information
$wardens = $db->select("
    SELECT w.*,
           u.first_name, u.last_name, u.email, u.phone, u.gender, u.is_active, u.created_at,
           COUNT(ws.id) as total_shifts,
           COUNT(CASE WHEN ws.shift_date >= CURDATE() THEN 1 END) as upcoming_shifts,
           COUNT(CASE WHEN i.assigned_warden_id = w.id AND i.status IN ('In Progress', 'Assigned') THEN 1 END) as active_issues
    FROM wardens w
    JOIN users u ON w.user_id = u.id
    LEFT JOIN warden_schedules ws ON w.id = ws.warden_id
    LEFT JOIN issues i ON w.id = i.assigned_warden_id
    GROUP BY w.id, u.id
    ORDER BY u.created_at DESC
");

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_wardens,
        SUM(CASE WHEN u.is_active = 1 THEN 1 ELSE 0 END) as active_wardens,
        SUM(CASE WHEN u.is_active = 0 THEN 1 ELSE 0 END) as inactive_wardens
    FROM wardens w
    JOIN users u ON w.user_id = u.id
";
$stats = $db->selectOne($statsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warden Management - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="wardens.php">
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
                            <a class="nav-link" href="announcements.php">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="wardens.php">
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
                        <small class="text-muted">Warden Overview</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_wardens'] ?? 0; ?> Total</p>
                        <small class="text-success">
                            <?php echo $stats['active_wardens'] ?? 0; ?> Active
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Warden Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addWardenModal">
                                <i class="fas fa-user-plus me-1"></i>Add Warden
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshWardens()">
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
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-primary mx-auto mb-2">
                                    <i class="fas fa-user-tie text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_wardens'] ?? 0; ?></h4>
                                <small class="text-muted">Total Wardens</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['active_wardens'] ?? 0; ?></h4>
                                <small class="text-muted">Active</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-calendar text-white"></i>
                                </div>
                                <h4 class="mb-0">
                                    <?php
                                    $totalShifts = array_sum(array_column($wardens, 'total_shifts'));
                                    echo $totalShifts;
                                    ?>
                                </h4>
                                <small class="text-muted">Total Shifts</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Wardens List -->
                <?php if (!empty($wardens)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Wardens List (<?php echo count($wardens); ?> wardens)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Warden</th>
                                            <th>Warden ID</th>
                                            <th>Contact</th>
                                            <th>Statistics</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($wardens as $warden): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-circle me-2">
                                                            <i class="fas fa-user-tie text-muted"></i>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($warden['first_name'] . ' ' . $warden['last_name']); ?></strong>
                                                            <br><small class="text-muted"><?php echo ucfirst($warden['gender']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($warden['warden_id']); ?></td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($warden['email']); ?></small>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($warden['phone'] ?? 'N/A'); ?></small>
                                                </td>
                                                <td>
                                                    <div class="row text-center">
                                                        <div class="col-4">
                                                            <small class="text-muted d-block">Shifts</small>
                                                            <strong><?php echo $warden['total_shifts'] ?? 0; ?></strong>
                                                        </div>
                                                        <div class="col-4">
                                                            <small class="text-muted d-block">Active</small>
                                                            <strong><?php echo $warden['active_issues'] ?? 0; ?></strong>
                                                        </div>
                                                        <div class="col-4">
                                                            <small class="text-muted d-block">Upcoming</small>
                                                            <strong><?php echo $warden['upcoming_shifts'] ?? 0; ?></strong>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $warden['is_active'] ? 'success' : 'danger'; ?>">
                                                        <?php echo $warden['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($warden['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-info btn-sm" onclick="viewWarden(<?php echo $warden['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-outline-secondary btn-sm" onclick="editWarden(<?php echo $warden['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-outline-primary btn-sm" onclick="manageSchedule(<?php echo $warden['id']; ?>)">
                                                            <i class="fas fa-calendar"></i>
                                                        </button>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-outline-<?php echo $warden['is_active'] ? 'warning' : 'success'; ?> btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                                                <i class="fas fa-<?php echo $warden['is_active'] ? 'user-slash' : 'user-check'; ?>"></i>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li>
                                                                    <form method="POST" action="" style="display: inline;">
                                                                        <input type="hidden" name="warden_id" value="<?php echo $warden['id']; ?>">
                                                                        <input type="hidden" name="new_status" value="<?php echo $warden['is_active'] ? 0 : 1; ?>">
                                                                        <button type="submit" name="toggle_status" class="dropdown-item">
                                                                            <i class="fas fa-<?php echo $warden['is_active'] ? 'user-slash' : 'user-check'; ?> me-1"></i>
                                                                            <?php echo $warden['is_active'] ? 'Deactivate' : 'Activate'; ?> Warden
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                                <li><hr class="dropdown-divider"></li>
                                                                <li>
                                                                    <button class="dropdown-item text-danger" onclick="deleteWarden(<?php echo $warden['id']; ?>, '<?php echo addslashes($warden['first_name'] . ' ' . $warden['last_name']); ?>')">
                                                                        <i class="fas fa-trash me-1"></i>Delete Warden
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-user-tie fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">No Wardens Found</h3>
                            <p class="text-muted mb-4">
                                No warden accounts have been created yet.
                                Wardens are responsible for maintaining dormitory facilities and resolving student issues.
                            </p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWardenModal">
                                <i class="fas fa-user-plus me-1"></i>Create First Warden
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Add Warden Modal -->
    <div class="modal fade" id="addWardenModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Warden</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="warden_id" class="form-label">Warden ID *</label>
                                <input type="text" class="form-control" id="warden_id" name="warden_id" required>
                                <div class="form-text">Unique identifier for the warden</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                                <div class="form-text">Will be used for login</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="form-text">Minimum 8 characters</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">Gender *</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Warden Responsibilities:</h6>
                            <ul class="mb-0">
                                <li>Maintain dormitory facilities and common areas</li>
                                <li>Respond to and resolve student maintenance issues</li>
                                <li>Follow scheduled shifts and duty assignments</li>
                                <li>Report major issues to administration</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_warden" class="btn btn-primary">Create Warden Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function refreshWardens() {
            location.reload();
        }

        function viewWarden(wardenId) {
            // Redirect to warden details page (to be implemented)
            window.location.href = `warden-details.php?id=${wardenId}`;
        }

        function editWarden(wardenId) {
            // Redirect to warden edit page (to be implemented)
            window.location.href = `edit-warden.php?id=${wardenId}`;
        }

        function manageSchedule(wardenId) {
            // Redirect to schedule management for this warden
            window.location.href = `schedules.php?warden_id=${wardenId}`;
        }

        function deleteWarden(wardenId, wardenName) {
            Swal.fire({
                title: 'Delete Warden Account?',
                text: `Are you sure you want to delete ${wardenName}'s account? This will also delete all associated schedules and cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete account!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'warden_id';
                    idInput.value = wardenId;

                    const submitInput = document.createElement('input');
                    submitInput.type = 'hidden';
                    submitInput.name = 'delete_warden';
                    submitInput.value = '1';

                    form.appendChild(idInput);
                    form.appendChild(submitInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>

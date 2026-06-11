<?php
/**
 * Student Management Page - Admin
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
$action = $_GET['action'] ?? '';
$message = '';
$messageType = '';

// Handle student creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student'])) {
    $studentData = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'student_id' => $_POST['student_id'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'address' => $_POST['address'] ?? '',
        'batch' => $_POST['batch'] ?? '',
        'password' => $_POST['password'] ?? '',
        'gender' => $_POST['gender'] ?? ''
    ];

    $result = $auth->registerStudent($studentData);
    if ($result['success']) {
        $message = 'Student account created successfully!';
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Get filter parameters
$batchFilter = $_GET['batch'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';

// Build query for students
$query = "
    SELECT u.*, s.student_id, s.batch,
           CASE WHEN ra.id IS NOT NULL THEN 'Allocated' ELSE 'Not Allocated' END as room_status,
           ra.block_name, ra.floor_number, ra.room_number
    FROM users u
    JOIN students s ON u.id = s.user_id
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.is_active = 1
    WHERE u.user_type = 'student'
";

$params = [];

if ($batchFilter !== 'all') {
    $query .= " AND s.batch = ?";
    $params[] = $batchFilter;
}

if ($statusFilter === 'allocated') {
    $query .= " AND ra.id IS NOT NULL";
} elseif ($statusFilter === 'not_allocated') {
    $query .= " AND ra.id IS NULL";
}

$query .= " ORDER BY u.created_at DESC";

$students = $db->select($query, $params);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(*) as total_students,
        COUNT(CASE WHEN ra.id IS NOT NULL THEN 1 END) as allocated_students,
        COUNT(CASE WHEN ra.id IS NULL THEN 1 END) as unallocated_students
    FROM students s
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.is_active = 1
";
$stats = $db->selectOne($statsQuery);

// Get batch distribution
$batchStatsQuery = "
    SELECT batch, COUNT(*) as count
    FROM students
    GROUP BY batch
    ORDER BY batch
";
$batchStats = $db->select($batchStatsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="students.php">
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
                            <a class="nav-link active" href="students.php">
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
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Student Overview</small>
                        <p class="mb-1 fw-bold"><?php echo $stats['total_students'] ?? 0; ?> Total</p>
                        <small class="text-success">
                            <?php echo $stats['allocated_students'] ?? 0; ?> Allocated
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                <i class="fas fa-user-plus me-1"></i>Add Student
                            </button>
                        </div>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="exportStudents()">
                                <i class="fas fa-download me-1"></i>Export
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
                                    <i class="fas fa-users text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['total_students'] ?? 0; ?></h4>
                                <small class="text-muted">Total Students</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-success mx-auto mb-2">
                                    <i class="fas fa-home text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['allocated_students'] ?? 0; ?></h4>
                                <small class="text-muted">Room Allocated</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <div class="stats-icon bg-warning mx-auto mb-2">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <h4 class="mb-0"><?php echo $stats['unallocated_students'] ?? 0; ?></h4>
                                <small class="text-muted">Waiting Allocation</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <label for="batch" class="form-label">Filter by Batch</label>
                                <select class="form-select" id="batch" name="batch" onchange="this.form.submit()">
                                    <option value="all" <?php echo $batchFilter === 'all' ? 'selected' : ''; ?>>All Batches</option>
                                    <option value="Remedial" <?php echo $batchFilter === 'Remedial' ? 'selected' : ''; ?>>Remedial</option>
                                    <option value="1st Year" <?php echo $batchFilter === '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2nd Year" <?php echo $batchFilter === '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3rd Year" <?php echo $batchFilter === '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4th Year" <?php echo $batchFilter === '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                                    <option value="5th Year" <?php echo $batchFilter === '5th Year' ? 'selected' : ''; ?>>5th Year</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="status" class="form-label">Filter by Room Status</label>
                                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Students</option>
                                    <option value="allocated" <?php echo $statusFilter === 'allocated' ? 'selected' : ''; ?>>Room Allocated</option>
                                    <option value="not_allocated" <?php echo $statusFilter === 'not_allocated' ? 'selected' : ''; ?>>Not Allocated</option>
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <a href="students.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Students Table -->
                <?php if (!empty($students)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Student List (<?php echo count($students); ?> students)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Student ID</th>
                                            <th>Batch</th>
                                            <th>Contact</th>
                                            <th>Room Status</th>
                                            <th>Registered</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-circle me-2">
                                                            <i class="fas fa-user text-muted"></i>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                            <br><small class="text-muted"><?php echo ucfirst($student['gender']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $student['batch']; ?></span>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($student['email']); ?></small>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($student['phone']); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($student['room_status'] === 'Allocated'): ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-check me-1"></i><?php echo $student['block_name'] . '-' . $student['floor_number'] . $student['room_number']; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">
                                                            <i class="fas fa-clock me-1"></i>Not Allocated
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-primary btn-sm" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-outline-secondary btn-sm" onclick="editStudent(<?php echo $student['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <?php if ($student['room_status'] !== 'Allocated'): ?>
                                                            <button class="btn btn-outline-success btn-sm" onclick="allocateRoom(<?php echo $student['id']; ?>)">
                                                                <i class="fas fa-home"></i>
                                                            </button>
                                                        <?php endif; ?>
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
                            <i class="fas fa-users fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">No Students Found</h3>
                            <p class="text-muted mb-4">
                                <?php if ($batchFilter !== 'all' || $statusFilter !== 'all'): ?>
                                    No students match your current filters. Try adjusting your filter criteria.
                                <?php else: ?>
                                    No students have been registered yet.
                                <?php endif; ?>
                            </p>
                            <div class="d-flex justify-content-center gap-2">
                                <?php if ($batchFilter !== 'all' || $statusFilter !== 'all'): ?>
                                    <a href="students.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear Filters
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                    <i class="fas fa-user-plus me-1"></i>Add First Student
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Student</h5>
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
                                <label for="student_id" class="form-label">Student ID *</label>
                                <input type="text" class="form-control" id="student_id" name="student_id" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="batch" class="form-label">Batch/Year *</label>
                                <select class="form-select" id="batch" name="batch" required>
                                    <option value="">Select Batch</option>
                                    <option value="Remedial">Remedial</option>
                                    <option value="1st Year">1st Year</option>
                                    <option value="2nd Year">2nd Year</option>
                                    <option value="3rd Year">3rd Year</option>
                                    <option value="4th Year">4th Year</option>
                                    <option value="5th Year">5th Year</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                                <div class="form-text">Must be a Gmail address</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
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
                            <div class="col-12 mb-3">
                                <label for="address" class="form-label">Address *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_student" class="btn btn-primary">Create Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function viewStudent(studentId) {
            // Redirect to student details page (to be implemented)
            window.location.href = `student-details.php?id=${studentId}`;
        }

        function editStudent(studentId) {
            // Redirect to student edit page (to be implemented)
            window.location.href = `edit-student.php?id=${studentId}`;
        }

        function allocateRoom(studentId) {
            // Redirect to room allocation page (to be implemented)
            window.location.href = `allocate-room.php?student_id=${studentId}`;
        }

        function exportStudents() {
            // Export functionality (to be implemented)
            Swal.fire({
                icon: 'info',
                title: 'Export Feature',
                text: 'Student export functionality will be implemented soon.'
            });
        }
    </script>
</body>
</html>

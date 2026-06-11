<?php
/**
 * Report Issue Page - Student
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

// Get student's room information
$roomQuery = "
    SELECT ra.*, r.student_id, r.batch
    FROM room_allocations ra
    JOIN students r ON ra.student_id = r.id
    WHERE r.user_id = ?
";
$roomInfo = $db->selectOne($roomQuery, [$student['id']]);

$message = '';
$messageType = '';

// Handle issue submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issueType = $_POST['issue_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $priority = $_POST['priority'] ?? 'Medium';

    // Validation
    if (empty($issueType) || empty($description)) {
        $message = 'All fields are required';
        $messageType = 'error';
    } elseif (!$roomInfo) {
        $message = 'You must have a room assigned to report issues';
        $messageType = 'error';
    } else {
        try {
            // Insert issue into database
            $insertQuery = "
                INSERT INTO issues (student_id, issue_type, description, priority, submitted_date, status)
                VALUES (?, ?, ?, ?, NOW(), 'Submitted')
            ";

            $result = $db->execute($insertQuery, [
                $roomInfo['student_id'],
                $issueType,
                $description,
                $priority
            ]);

            if ($result) {
                $message = 'Issue reported successfully! Our maintenance team will review it shortly.';
                $messageType = 'success';

                // Create notification for student
                $notificationQuery = "
                    INSERT INTO notifications (user_id, title, message, type)
                    VALUES (?, ?, ?, ?)
                ";
                $db->execute($notificationQuery, [
                    $student['id'],
                    'Issue Reported',
                    'Your maintenance issue has been submitted successfully. You will be notified when it\'s assigned to a warden.',
                    'Info'
                ]);
            } else {
                $message = 'Failed to report issue. Please try again.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            $message = 'An error occurred: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="report-issue.php">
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
                            <a class="nav-link" href="room-info.php">
                                <i class="fas fa-home me-2"></i>My Room Info
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="report-issue.php">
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
                        <small class="text-muted">Report Status</small>
                        <p class="mb-1 fw-bold">
                            <?php echo $roomInfo ? 'Room Assigned' : 'No Room'; ?>
                        </p>
                        <small class="text-<?php echo $roomInfo ? 'success' : 'danger'; ?>">
                            <?php echo $roomInfo ? 'Can Report Issues' : 'Contact Admin'; ?>
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Report Maintenance Issue</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="my-issues.php" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-list me-1"></i>View My Issues
                            </a>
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

                <?php if ($roomInfo): ?>
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Issue Report Form -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Submit Issue Report</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="" id="issueForm">
                                        <!-- Issue Type -->
                                        <div class="mb-3">
                                            <label for="issue_type" class="form-label">
                                                <i class="fas fa-wrench me-1"></i>Issue Type <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select" id="issue_type" name="issue_type" required>
                                                <option value="">Select Issue Type</option>
                                                <option value="Electrical">🔌 Electrical Problem</option>
                                                <option value="Water">🚰 Water/Sanitation Issue</option>
                                                <option value="Plumbing">🔧 Plumbing Issue</option>
                                                <option value="Key">🗝️ Key/Lock Problem</option>
                                                <option value="Window">🪟 Window Issue</option>
                                                <option value="Door">🚪 Door Problem</option>
                                                <option value="Furniture">🪑 Furniture/Bedding Issue</option>
                                                <option value="Cleaning">🧹 Cleaning/Maintenance</option>
                                                <option value="Noise">🔊 Noise Disturbance</option>
                                                <option value="Heating">🌡️ Heating/Cooling Issue</option>
                                                <option value="Internet">📡 Internet/WiFi Problem</option>
                                                <option value="Security">🔒 Security/Safety Concern</option>
                                                <option value="Pest">🐛 Pest Control</option>
                                                <option value="Other">❓ Other</option>
                                            </select>
                                            <div class="form-text">Choose the type of maintenance issue you're experiencing</div>
                                        </div>

                                        <!-- Priority Level -->
                                        <div class="mb-3">
                                            <label for="priority" class="form-label">
                                                <i class="fas fa-exclamation-triangle me-1"></i>Priority Level
                                            </label>
                                            <select class="form-select" id="priority" name="priority">
                                                <option value="Low">🟢 Low - Minor inconvenience</option>
                                                <option value="Medium" selected>🟡 Medium - Needs attention soon</option>
                                                <option value="High">🔴 High - Urgent/Immediate action needed</option>
                                            </select>
                                            <div class="form-text">How urgently does this issue need to be addressed?</div>
                                        </div>

                                        <!-- Description -->
                                        <div class="mb-3">
                                            <label for="description" class="form-label">
                                                <i class="fas fa-comment me-1"></i>Description <span class="text-danger">*</span>
                                            </label>
                                            <textarea class="form-control" id="description" name="description" rows="5"
                                                      placeholder="Please provide detailed description of the issue..." required></textarea>
                                            <div class="form-text">
                                                Be specific about the problem, when it started, and any other relevant details.
                                                Include location details if applicable.
                                            </div>
                                        </div>

                                        <!-- Room Information Display -->
                                        <div class="mb-4">
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    <h6 class="card-title"><i class="fas fa-home me-2"></i>Your Room Information</h6>
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <strong>Block:</strong> <?php echo $roomInfo['block_name']; ?>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <strong>Floor:</strong> <?php echo $roomInfo['floor_number']; ?>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <strong>Room:</strong> <?php echo $roomInfo['room_number']; ?>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2">
                                                        <strong>Batch:</strong> <?php echo $roomInfo['batch']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Submit Button -->
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-danger btn-lg">
                                                <i class="fas fa-paper-plane me-2"></i>Submit Issue Report
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <!-- Guidelines -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Reporting Guidelines</h5>
                                </div>
                                <div class="card-body">
                                    <h6>What to Include:</h6>
                                    <ul class="mb-3">
                                        <li>Clear description of the problem</li>
                                        <li>When the issue first occurred</li>
                                        <li>Specific location in the room</li>
                                        <li>Any unusual sounds/smells</li>
                                        <li>How it affects your daily activities</li>
                                    </ul>

                                    <h6>Response Time:</h6>
                                    <ul class="mb-3">
                                        <li><span class="badge bg-danger">High Priority:</span> Within 24 hours</li>
                                        <li><span class="badge bg-warning">Medium Priority:</span> Within 3 days</li>
                                        <li><span class="badge bg-success">Low Priority:</span> Within 1 week</li>
                                    </ul>

                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fas fa-lightbulb me-1"></i>
                                            <strong>Tip:</strong> Check "My Issues" page to track the status of your reported problems.
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Stats -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Your Issue Stats</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    // Get student's issue statistics
                                    $statsQuery = "
                                        SELECT
                                            COUNT(*) as total_issues,
                                            SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as pending,
                                            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                                            SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
                                        FROM issues
                                        WHERE student_id = (SELECT id FROM students WHERE user_id = ?)
                                    ";
                                    $stats = $db->selectOne($statsQuery, [$student['id']]);
                                    ?>
                                    <div class="row text-center">
                                        <div class="col-6 mb-3">
                                            <div class="p-2 bg-light rounded">
                                                <div class="h4 mb-0 text-primary"><?php echo $stats['total_issues'] ?? 0; ?></div>
                                                <small class="text-muted">Total Issues</small>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="p-2 bg-warning rounded">
                                                <div class="h4 mb-0 text-white"><?php echo $stats['pending'] ?? 0; ?></div>
                                                <small class="text-white">Pending</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 bg-info rounded">
                                                <div class="h4 mb-0 text-white"><?php echo $stats['in_progress'] ?? 0; ?></div>
                                                <small class="text-white">In Progress</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 bg-success rounded">
                                                <div class="h4 mb-0 text-white"><?php echo $stats['resolved'] ?? 0; ?></div>
                                                <small class="text-white">Resolved</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- No Room Assigned Message -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-home fa-4x text-muted mb-4"></i>
                                    <h3 class="text-muted mb-3">Cannot Report Issues</h3>
                                    <p class="text-muted mb-4">
                                        You must be assigned to a dormitory room before you can report maintenance issues.
                                        Please contact the administration office for room allocation.
                                    </p>
                                    <div class="row justify-content-center">
                                        <div class="col-md-6">
                                            <div class="alert alert-warning">
                                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Room Allocation Required</h6>
                                                <p class="mb-1">Contact administration to get assigned to a room first.</p>
                                                <p class="mb-0"><strong>Email:</strong> admin@mizantepi.edu.et</p>
                                            </div>
                                        </div>
                                    </div>
                                    <a href="dashboard.php" class="btn btn-primary mt-3">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        // Form validation and enhancement
        document.getElementById('issueForm').addEventListener('submit', function(e) {
            const issueType = document.getElementById('issue_type').value;
            const description = document.getElementById('description').value;

            if (!issueType || !description.trim()) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select an issue type and provide a description.'
                });
                return false;
            }

            if (description.trim().length < 10) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Description Too Short',
                    text: 'Please provide more details about the issue (at least 10 characters).'
                });
                return false;
            }
        });

        // Auto-resize textarea
        document.getElementById('description').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });

        // Issue type selection enhancement
        document.getElementById('issue_type').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const prioritySelect = document.getElementById('priority');

            // Suggest priority based on issue type
            switch(this.value) {
                case 'Electrical':
                    prioritySelect.value = 'High';
                    break;
                case 'Water':
                    prioritySelect.value = 'High';
                    break;
                case 'Key':
                    prioritySelect.value = 'Medium';
                    break;
                case 'Window':
                case 'Door':
                    prioritySelect.value = 'Medium';
                    break;
                default:
                    prioritySelect.value = 'Medium';
            }
        });

        // Show success message
        <?php if ($messageType === 'success'): ?>
        Swal.fire({
            icon: 'success',
            title: 'Issue Reported!',
            text: 'Your maintenance issue has been submitted successfully.',
            confirmButtonText: 'View My Issues'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'my-issues.php';
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>

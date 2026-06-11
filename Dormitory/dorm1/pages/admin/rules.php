<?php
/**
 * Admin Rules & Regulations Management Page
 * Dormitory Management System
 */

session_start();
require_once '../../includes/config/database.php';
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

$db = Database::getInstance();

// Get admin's database ID for foreign key relationships
$currentUser = $auth->getCurrentUser();
$adminData = $db->selectOne("SELECT id FROM admins WHERE user_id = ?", [$currentUser['id']]);
$adminDbId = $adminData ? $adminData['id'] : null;

$message = '';
$messageType = '';

// Handle rule creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rule'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');

    if (empty($title) || empty($description)) {
        $message = 'Title and description are required';
        $messageType = 'error';
    } elseif (!$adminDbId) {
        $message = 'Admin account not found. Please contact system administrator.';
        $messageType = 'error';
    } else {
        try {
            $db->execute(
                "INSERT INTO rules_regulations (title, description, category, created_by, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$title, $description, $category, $adminDbId]
            );

            $message = 'Rule added successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to add rule: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle rule update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rule'])) {
    $ruleId = $_POST['rule_id'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');

    if (empty($ruleId) || empty($title) || empty($description)) {
        $message = 'All fields are required';
        $messageType = 'error';
    } else {
        try {
            $db->execute(
                "UPDATE rules_regulations SET title = ?, description = ?, category = ?, updated_at = NOW() WHERE id = ?",
                [$title, $description, $category, $ruleId]
            );

            $message = 'Rule updated successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to update rule: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle rule deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $db->execute("DELETE FROM rules_regulations WHERE id = ?", [$_GET['delete']]);
        $message = 'Rule deleted successfully!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Failed to delete rule: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get all rules
$rules = $db->select("
    SELECT rr.*, u.first_name, u.last_name
    FROM rules_regulations rr
    LEFT JOIN users u ON rr.created_by = u.id
    ORDER BY rr.created_at DESC
");

// Get rules by category
$categories = $db->select("SELECT DISTINCT category FROM rules_regulations WHERE category IS NOT NULL AND category != '' ORDER BY category");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rules & Regulations - <?php echo APP_NAME; ?></title>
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
                            <a class="nav-link active" href="rules.php">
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
                        <small class="text-muted">Administrator</small>
                        <p class="mb-1 fw-bold"><?php echo $auth->getCurrentUser()['first_name'] . ' ' . $auth->getCurrentUser()['last_name']; ?></p>
                        <small class="text-primary">Rules Management</small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Rules & Regulations Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addRuleModal">
                                <i class="fas fa-plus me-1"></i>Add New Rule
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
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-book fa-2x text-primary mb-2"></i>
                                <h4><?php echo count($rules); ?></h4>
                                <p class="text-muted mb-0">Total Rules</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-tags fa-2x text-success mb-2"></i>
                                <h4><?php echo count($categories); ?></h4>
                                <p class="text-muted mb-0">Categories</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                <h4><?php echo count(array_filter($rules, function($rule) { return strtotime($rule['created_at']) > strtotime('-30 days'); })); ?></h4>
                                <p class="text-muted mb-0">Added This Month</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-2x text-info mb-2"></i>
                                <h4><?php echo count(array_unique(array_column($rules, 'created_by'))); ?></h4>
                                <p class="text-muted mb-0">Contributors</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rules List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Rules & Regulations</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($rules)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-book fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Rules Found</h5>
                                <p class="text-muted">Start by adding the first dormitory rule.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRuleModal">
                                    <i class="fas fa-plus me-1"></i>Add First Rule
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th>Created By</th>
                                            <th>Created Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rules as $rule): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($rule['title']); ?></strong>
                                                </td>
                                                <td>
                                                    <?php if ($rule['category']): ?>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($rule['category']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">No Category</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="rule-description">
                                                        <?php echo nl2br(htmlspecialchars(substr($rule['description'], 0, 100))); ?>
                                                        <?php if (strlen($rule['description']) > 100): ?>
                                                            <span class="text-muted">...</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars(($rule['first_name'] ?? 'Unknown') . ' ' . ($rule['last_name'] ?? '')); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($rule['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                                onclick="editRule(<?php echo $rule['id']; ?>, '<?php echo htmlspecialchars(addslashes($rule['title'])); ?>', '<?php echo htmlspecialchars(addslashes($rule['description'])); ?>', '<?php echo htmlspecialchars(addslashes($rule['category'])); ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="?delete=<?php echo $rule['id']; ?>" class="btn btn-sm btn-outline-danger"
                                                           onclick="return confirm('Are you sure you want to delete this rule?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Rule Modal -->
    <div class="modal fade" id="addRuleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Rule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="rule_title" class="form-label">Rule Title *</label>
                            <input type="text" class="form-control" id="rule_title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="rule_category" class="form-label">Category</label>
                            <select class="form-control" id="rule_category" name="category">
                                <option value="">Select Category</option>
                                <option value="General">General</option>
                                <option value="Safety">Safety</option>
                                <option value="Cleanliness">Cleanliness</option>
                                <option value="Discipline">Discipline</option>
                                <option value="Visitors">Visitors</option>
                                <option value="Facilities">Facilities</option>
                                <option value="Conduct">Conduct</option>
                                <option value="Emergency">Emergency</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="rule_description" class="form-label">Description *</label>
                            <textarea class="form-control" id="rule_description" name="description" rows="6" required></textarea>
                            <div class="form-text">Provide detailed description of the rule and its implications.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_rule" class="btn btn-primary">Add Rule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Rule Modal -->
    <div class="modal fade" id="editRuleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Rule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" id="edit_rule_id" name="rule_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_rule_title" class="form-label">Rule Title *</label>
                            <input type="text" class="form-control" id="edit_rule_title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_rule_category" class="form-label">Category</label>
                            <select class="form-control" id="edit_rule_category" name="category">
                                <option value="">Select Category</option>
                                <option value="General">General</option>
                                <option value="Safety">Safety</option>
                                <option value="Cleanliness">Cleanliness</option>
                                <option value="Discipline">Discipline</option>
                                <option value="Visitors">Visitors</option>
                                <option value="Facilities">Facilities</option>
                                <option value="Conduct">Conduct</option>
                                <option value="Emergency">Emergency</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_rule_description" class="form-label">Description *</label>
                            <textarea class="form-control" id="edit_rule_description" name="description" rows="6" required></textarea>
                            <div class="form-text">Provide detailed description of the rule and its implications.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_rule" class="btn btn-primary">Update Rule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .rule-description {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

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

        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
        }

        .btn-group .btn {
            border-radius: 0.375rem;
        }

        .btn-group .btn:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .btn-group .btn:not(:first-child) {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            border-left: none;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function editRule(id, title, description, category) {
            document.getElementById('edit_rule_id').value = id;
            document.getElementById('edit_rule_title').value = title;
            document.getElementById('edit_rule_description').value = description;
            document.getElementById('edit_rule_category').value = category;

            const modal = new bootstrap.Modal(document.getElementById('editRuleModal'));
            modal.show();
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

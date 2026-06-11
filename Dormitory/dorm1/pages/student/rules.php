<?php
/**
 * Rules & Regulations Page - Student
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

// Get all active rules and regulations
$rulesQuery = "
    SELECT * FROM rules_regulations
    WHERE is_active = 1
    ORDER BY category ASC, created_date DESC
";
$rules = $db->select($rulesQuery);

// Group rules by category
$rulesByCategory = [];
foreach ($rules as $rule) {
    $category = $rule['category'];
    if (!isset($rulesByCategory[$category])) {
        $rulesByCategory[$category] = [];
    }
    $rulesByCategory[$category][] = $rule;
}

// Get emergency contacts (could be stored in a separate table or config)
$emergencyContacts = [
    [
        'title' => 'Campus Security',
        'phone' => '+251-911-123456',
        'description' => '24/7 emergency response'
    ],
    [
        'title' => 'Medical Center',
        'phone' => '+251-911-654321',
        'description' => 'Campus health services'
    ],
    [
        'title' => 'Maintenance Office',
        'phone' => '+251-911-789012',
        'description' => 'Facility maintenance'
    ],
    [
        'title' => 'Student Affairs',
        'phone' => '+251-911-345678',
        'description' => 'Student support services'
    ]
];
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
                        <a class="nav-link active" href="rules.php">
                            <i class="fas fa-book me-1"></i>Rules & Regulations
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
                            <a class="nav-link" href="announcements.php">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="rules.php">
                                <i class="fas fa-book me-2"></i>Rules & Regulations
                            </a>
                        </li>
                    </ul>

                    <hr>

                    <div class="px-3">
                        <small class="text-muted">Rules Summary</small>
                        <p class="mb-1 fw-bold"><?php echo count($rules); ?> Active Rules</p>
                        <small class="text-info">
                            <?php echo count($rulesByCategory); ?> Categories
                        </small>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Rules & Regulations</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="printRules()">
                                <i class="fas fa-print me-1"></i>Print
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Important Notice -->
                <div class="alert alert-warning mb-4">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle fa-2x me-3 text-warning"></i>
                        <div>
                            <h6 class="alert-heading mb-2">Important Notice</h6>
                            <p class="mb-0">
                                All dormitory residents are required to comply with these rules and regulations.
                                Violation of these rules may result in disciplinary action, including suspension or expulsion from the dormitory.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Rules by Category -->
                <?php if (!empty($rulesByCategory)): ?>
                    <?php foreach ($rulesByCategory as $category => $categoryRules): ?>
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <div class="d-flex align-items-center">
                                    <div class="category-icon me-3">
                                        <i class="fas fa-<?php
                                            echo match($category) {
                                                'General' => 'home',
                                                'Disciplinary' => 'gavel',
                                                'Safety' => 'shield-alt',
                                                'Maintenance' => 'tools',
                                                default => 'file-alt'
                                            };
                                        ?> text-primary"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-0"><?php echo $category; ?> Rules</h4>
                                        <small class="text-muted"><?php echo count($categoryRules); ?> rule(s) in this category</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="accordion" id="rulesAccordion<?php echo $category; ?>">
                                    <?php foreach ($categoryRules as $index => $rule): ?>
                                        <div class="accordion-item">
                                            <h2 class="accordion-header" id="heading<?php echo $category . $index; ?>">
                                                <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $category . $index; ?>"
                                                        aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                                                        aria-controls="collapse<?php echo $category . $index; ?>">
                                                    <strong><?php echo htmlspecialchars($rule['title']); ?></strong>
                                                </button>
                                            </h2>
                                            <div id="collapse<?php echo $category . $index; ?>"
                                                 class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>"
                                                 aria-labelledby="heading<?php echo $category . $index; ?>"
                                                 data-bs-parent="#rulesAccordion<?php echo $category; ?>">
                                                <div class="accordion-body">
                                                    <div class="rule-content">
                                                        <?php echo nl2br(htmlspecialchars($rule['content'])); ?>
                                                    </div>
                                                    <hr>
                                                    <div class="rule-meta text-muted">
                                                        <small>
                                                            <i class="fas fa-calendar me-1"></i>
                                                            Effective from: <?php echo date('M d, Y', strtotime($rule['created_date'])); ?>
                                                            <?php if ($rule['updated_date'] !== $rule['created_date']): ?>
                                                                (Last updated: <?php echo date('M d, Y', strtotime($rule['updated_date'])); ?>)
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-book fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">No Rules Available</h3>
                            <p class="text-muted mb-0">
                                Rules and regulations have not been published yet.
                                Please check back later or contact the administration.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Emergency Contacts -->
                <div class="card mt-4">
                    <div class="card-header bg-danger text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-phone-volume me-3"></i>
                            <div>
                                <h4 class="mb-0">Emergency Contacts</h4>
                                <small>Call these numbers in case of emergency</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($emergencyContacts as $contact): ?>
                                <div class="col-md-6 col-lg-3 mb-3">
                                    <div class="contact-card">
                                        <div class="contact-icon">
                                            <i class="fas fa-phone text-danger"></i>
                                        </div>
                                        <h6 class="contact-title"><?php echo $contact['title']; ?></h6>
                                        <p class="contact-number mb-1"><?php echo $contact['phone']; ?></p>
                                        <small class="text-muted"><?php echo $contact['description']; ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Acknowledgment Section -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="alert alert-info">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-handshake fa-2x me-3 text-info"></i>
                                <div>
                                    <h6 class="alert-heading mb-2">Acknowledgment of Rules</h6>
                                    <p class="mb-2">
                                        By continuing to stay in the dormitory, you acknowledge that you have read,
                                        understood, and agree to comply with all the rules and regulations outlined above.
                                    </p>
                                    <small class="text-muted">
                                        Last reviewed: <?php echo date('M d, Y'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        .category-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .accordion-button:not(.collapsed) {
            background-color: #f8fafc;
            color: #2563eb;
        }

        .accordion-button:focus {
            box-shadow: none;
            border-color: #e2e8f0;
        }

        .rule-content {
            line-height: 1.6;
            color: #374151;
        }

        .rule-meta {
            text-align: right;
            font-style: italic;
        }

        .contact-card {
            background: #f8fafc;
            border-radius: 0.5rem;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .contact-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .contact-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.25rem;
        }

        .contact-title {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .contact-number {
            font-size: 1.1rem;
            font-weight: 700;
            color: #dc2626;
        }

        @media print {
            .navbar, .sidebar, .btn, .alert {
                display: none !important;
            }

            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }

            .accordion-button::after {
                display: none;
            }

            .accordion-collapse {
                display: block !important;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <script>
        function printRules() {
            window.print();
        }

        // Smooth scroll to specific rule if URL has hash
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash;
            if (hash) {
                const element = document.querySelector(hash);
                if (element) {
                    element.scrollIntoView({ behavior: 'smooth' });
                    // Expand the accordion if it's collapsed
                    const collapseElement = element.closest('.accordion-collapse');
                    if (collapseElement && !collapseElement.classList.contains('show')) {
                        const button = document.querySelector(`[data-bs-target="#${collapseElement.id}"]`);
                        if (button) {
                            button.click();
                        }
                    }
                }
            }
        });

        // Add click tracking for rules (could be used for analytics)
        document.querySelectorAll('.accordion-button').forEach(button => {
            button.addEventListener('click', function() {
                const ruleTitle = this.textContent.trim();
                console.log('Rule viewed:', ruleTitle);
                // Could send AJAX request to track rule views
            });
        });
    </script>
</body>
</html>

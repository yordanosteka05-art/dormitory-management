<?php
/**
 * Main Index Page
 * Dormitory Management System
 */

session_start();
require_once 'includes/classes/Auth.php';

$auth = new Auth();

// Redirect authenticated users to their dashboards
if ($auth->isLoggedIn()) {
    $userType = $_SESSION['user_type'];
    switch ($userType) {
        case 'student':
            header('Location: pages/student/dashboard.php');
            break;
        case 'admin':
            header('Location: pages/admin/dashboard.php');
            break;
        case 'warden':
            header('Location: pages/warden/dashboard.php');
            break;
        default:
            $auth->logout();
            header('Location: login.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Mizan Tepi University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <?php echo APP_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Welcome to Mizan Tepi University</h1>
                    <h2 class="h3 mb-4">Dormitory Management System</h2>
                    <p class="lead mb-4">
                        A modern, secure, and efficient system for managing dormitory operations
                        at Tepi Campus. Streamline room allocations, issue tracking, and student services.
                    </p>
                    <a href="login.php" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to System
                    </a>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-user-plus me-2"></i>Student Registration
                    </a>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/university-campus.png?v=1.1" alt="Mizan Tepi University Campus"
                         class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="display-5 fw-bold">System Features</h2>
                    <p class="lead text-muted">Comprehensive dormitory management for students, administrators, and wardens</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- Student Features -->
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-user-graduate fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title">For Students</h5>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>View room allocation</li>
                                <li><i class="fas fa-check text-success me-2"></i>Report maintenance issues</li>
                                <li><i class="fas fa-check text-success me-2"></i>Read announcements</li>
                                <li><i class="fas fa-check text-success me-2"></i>Secure account management</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Admin Features -->
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-user-shield fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title">For Administrators</h5>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Student management</li>
                                <li><i class="fas fa-check text-success me-2"></i>Issue tracking & assignment</li>
                                <li><i class="fas fa-check text-success me-2"></i>Announcement management</li>
                                <li><i class="fas fa-check text-success me-2"></i>Warden schedule planning</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Warden Features -->
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-user-tie fa-3x text-info"></i>
                            </div>
                            <h5 class="card-title">For Wardens</h5>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>View assigned schedules</li>
                                <li><i class="fas fa-check text-success me-2"></i>Manage maintenance tasks</li>
                                <li><i class="fas fa-check text-success me-2"></i>Track issue resolution</li>
                                <li><i class="fas fa-check text-success me-2"></i>Receive notifications</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="bg-light py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="display-5 fw-bold mb-4">About Mizan Tepi University</h2>
                    <p class="lead mb-4">
                        Mizan Tepi University is committed to providing quality education and excellent
                        facilities for our students. Our Tepi Campus dormitory management system ensures
                        a comfortable and secure living environment for all residents.
                    </p>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-shield-alt text-primary me-3 fa-2x"></i>
                                <div>
                                    <h6 class="mb-0">Secure & Safe</h6>
                                    <small class="text-muted">24/7 security monitoring</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-tools text-success me-3 fa-2x"></i>
                                <div>
                                    <h6 class="mb-0">Quick Response</h6>
                                    <small class="text-muted">Fast issue resolution</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-mobile-alt text-info me-3 fa-2x"></i>
                                <div>
                                    <h6 class="mb-0">Mobile Friendly</h6>
                                    <small class="text-muted">Access anywhere, anytime</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-users text-warning me-3 fa-2x"></i>
                                <div>
                                    <h6 class="mb-0">Community</h6>
                                    <small class="text-muted">Supportive environment</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/dormitory.jpg?v=1.1" alt="Modern Dormitory Facilities"
                         class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo APP_NAME; ?></h5>
                    <p>Mizan Tepi University - Tepi Campus</p>
                    <p>Dormitory Management System v<?php echo APP_VERSION; ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>&copy; <?php echo date('Y'); ?> Mizan Tepi University. All rights reserved.</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>

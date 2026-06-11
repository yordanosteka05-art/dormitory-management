<?php
/**
 * Unauthorized Access Page
 * Dormitory Management System
 */

session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - <?php echo APP_NAME ?? 'Dormitory Management System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5 text-center">
                        <!-- Error Icon -->
                        <div class="error-icon mb-4">
                            <i class="fas fa-shield-alt fa-4x text-danger"></i>
                        </div>

                        <!-- Error Title -->
                        <h2 class="fw-bold text-danger mb-3">Access Denied</h2>

                        <!-- Error Message -->
                        <p class="text-muted mb-4">
                            You don't have permission to access this page.
                            Please contact the administrator if you believe this is an error.
                        </p>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2">
                            <a href="login.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                            </a>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home me-2"></i>Back to Home
                            </a>
                        </div>

                        <!-- Additional Info -->
                        <div class="mt-4 pt-4 border-top">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                If you need access to specific features, please contact the system administrator
                                or your department head for appropriate permissions.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="text-center mt-4">
                    <small class="text-muted">
                        Mizan Tepi University - Tepi Campus<br>
                        Dormitory Management System
                    </small>
                </div>
            </div>
        </div>
    </div>

    <style>
        .error-icon {
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        .card {
            animation: slideInUp 0.6s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

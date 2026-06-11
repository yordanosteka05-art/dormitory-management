<?php
/**
 * Forgot Password Page
 * Dormitory Management System
 */

session_start();
require_once 'includes/classes/Auth.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $userType = $_POST['user_type'] ?? '';

    if (empty($email) || empty($userType)) {
        $message = 'Please fill in all fields';
        $messageType = 'error';
    } else {
        // In a real application, you would:
        // 1. Check if the email exists in the database
        // 2. Generate a password reset token
        // 3. Send an email with reset instructions
        // 4. Store the token in the database with expiration

        // For now, we'll just show a success message
        $message = 'If an account with that email exists, you will receive password reset instructions shortly.';
        $messageType = 'success';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo APP_NAME ?? 'Dormitory Management System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <!-- Header -->
                        <div class="text-center mb-4">
                            <i class="fas fa-key fa-3x text-warning mb-3"></i>
                            <h2 class="fw-bold">Forgot Password</h2>
                            <p class="text-muted">Reset your account password</p>
                        </div>

                        <!-- Alert Messages -->
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Password Reset Form -->
                        <form method="POST" action="" id="forgotPasswordForm">
                            <!-- User Type Selection -->
                            <div class="mb-3">
                                <label for="user_type" class="form-label">I am a:</label>
                                <select class="form-select" id="user_type" name="user_type" required>
                                    <option value="">Select User Type</option>
                                    <option value="student">Student</option>
                                    <option value="admin">Administrator</option>
                                    <option value="warden">Warden/Proctor</option>
                                </select>
                            </div>

                            <!-- Email -->
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email"
                                           placeholder="Enter your registered email" required>
                                </div>
                                <div class="form-text">
                                    Enter the email address associated with your account.
                                    <?php if (isset($_GET['type']) && $_GET['type'] === 'student'): ?>
                                        Students must use their Gmail address.
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Send Reset Instructions
                                </button>
                            </div>
                        </form>

                        <!-- Links -->
                        <div class="text-center">
                            <p class="mb-2">
                                Remember your password?
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-sign-in-alt me-1"></i>Sign In
                                </a>
                            </p>
                            <p class="mb-0">
                                New student?
                                <a href="register.php" class="text-decoration-none">
                                    <i class="fas fa-user-plus me-1"></i>Register Here
                                </a>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Back to Home -->
                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-outline-primary">
                        <i class="fas fa-home me-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Password Reset Instructions Modal -->
    <div class="modal fade" id="resetInstructionsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Password Reset Instructions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-envelope-open-text fa-3x text-primary"></i>
                    </div>
                    <h6>What happens next?</h6>
                    <ol class="text-start">
                        <li>Check your email inbox (and spam folder) for a password reset link</li>
                        <li>Click the link in the email</li>
                        <li>Follow the instructions to create a new password</li>
                        <li>Use your new password to sign in</li>
                    </ol>
                    <hr>
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        The reset link will expire in 24 hours for security reasons.
                        If you don't receive the email within a few minutes, please check your spam folder.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            const userType = document.getElementById('user_type').value;
            const email = document.getElementById('email').value;

            if (!userType || !email) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select your user type and enter your email address.'
                });
                return false;
            }

            // Email validation for students
            if (userType === 'student' && !email.endsWith('@gmail.com')) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Students must use Gmail addresses for password reset.'
                });
                return false;
            }
        });

        // Show instructions modal on successful submission
        <?php if ($messageType === 'success'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('resetInstructionsModal'));
            modal.show();
        });
        <?php endif; ?>

        // Auto-focus on appropriate field
        document.addEventListener('DOMContentLoaded', function() {
            const userTypeSelect = document.getElementById('user_type');
            const emailInput = document.getElementById('email');

            userTypeSelect.addEventListener('change', function() {
                if (this.value) {
                    emailInput.focus();
                }
            });
        });
    </script>
</body>
</html>

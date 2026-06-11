<?php
/**
 * Student Registration Page
 * Handles new student account creation
 */

session_start();
require_once 'includes/classes/Auth.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header('Location: pages/student/dashboard.php');
    exit();
}

$message = '';
$messageType = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'student_id' => $_POST['student_id'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'address' => $_POST['address'] ?? '',
        'batch' => $_POST['batch'] ?? '',
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        // 'captcha' => $_POST['captcha'] ?? ''
    ];

    if ($data['password'] !== $data['confirm_password']) {
        $message = 'Passwords do not match';
        $messageType = 'error';
    } else {
        // Attempt registration
        $result = $auth->registerStudent($data);

        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
            // Clear form data
            $data = array_fill_keys(array_keys($data), '');
        } else {
            $message = $result['message'];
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
    <title>Student Registration - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center py-5">
            <div class="col-lg-8">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <!-- Header -->
                        <div class="text-center mb-4">
                            <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                            <h2 class="fw-bold">Student Registration</h2>
                            <p class="text-muted">Create your dormitory management account</p>
                        </div>

                        <!-- Message Display -->
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Registration Form -->
                        <form method="POST" action="" id="registerForm">
                            <div class="row">
                                <!-- Personal Information -->
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name"
                                           value="<?php echo $data['first_name'] ?? ''; ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name"
                                           value="<?php echo $data['last_name'] ?? ''; ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="student_id" class="form-label">Student ID *</label>
                                    <input type="text" class="form-control" id="student_id" name="student_id"
                                           value="<?php echo $data['student_id'] ?? ''; ?>" required>
                                    <div class="form-text">Your university student ID number</div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="batch" class="form-label">Batch/Year *</label>
                                    <select class="form-select" id="batch" name="batch" required>
                                        <option value="">Select Batch</option>
                                        <option value="Remedial" <?php echo ($data['batch'] ?? '') === 'Remedial' ? 'selected' : ''; ?>>Remedial</option>
                                        <option value="1st Year" <?php echo ($data['batch'] ?? '') === '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                                        <option value="2nd Year" <?php echo ($data['batch'] ?? '') === '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                                        <option value="3rd Year" <?php echo ($data['batch'] ?? '') === '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                                        <option value="4th Year" <?php echo ($data['batch'] ?? '') === '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                                        <option value="5th Year" <?php echo ($data['batch'] ?? '') === '5th Year' ? 'selected' : ''; ?>>5th Year</option>
                                    </select>
                                </div>

                                <!-- Contact Information -->
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                           value="<?php echo $data['email'] ?? ''; ?>" required>
                                    <div class="form-text">Must be a Gmail address (e.g., name@gmail.com)</div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone Number *</label>
                                    <input type="tel" class="form-control" id="phone" name="phone"
                                           value="<?php echo $data['phone'] ?? ''; ?>" required>
                                    <div class="form-text">10 digits or start with +251</div>
                                </div>

                                <!-- Address -->
                                <div class="col-12 mb-3">
                                    <label for="address" class="form-label">Address *</label>
                                    <textarea class="form-control" id="address" name="address" rows="3" required><?php echo $data['address'] ?? ''; ?></textarea>
                                </div>

                                <!-- Gender -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Gender *</label>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="male" value="Male"
                                                       <?php echo ($data['gender'] ?? '') === 'Male' ? 'checked' : ''; ?> required>
                                                <label class="form-check-label" for="male">
                                                    <i class="fas fa-mars text-primary me-1"></i>Male
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="female" value="Female"
                                                       <?php echo ($data['gender'] ?? '') === 'Female' ? 'checked' : ''; ?> required>
                                                <label class="form-check-label" for="female">
                                                    <i class="fas fa-venus text-danger me-1"></i>Female
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password -->
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="form-text">Minimum 8 characters, 1 uppercase, 1 special character</div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>

                            </div>

                            <!-- Terms and Conditions -->
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-user-plus me-2"></i>Create Account
                                </button>
                            </div>
                        </form>

                        <!-- Login Link -->
                        <div class="text-center">
                            <p class="mb-0">
                                Already have an account?
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-sign-in-alt me-1"></i>Sign In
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

    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>Dormitory Rules and Regulations:</h6>
                    <ul>
                        <li>Maintain cleanliness in your room and common areas</li>
                        <li>Respect quiet hours (10 PM - 6 AM)</li>
                        <li>No visitors after 8 PM</li>
                        <li>Keep room keys secure and report lost keys immediately</li>
                        <li>Report maintenance issues promptly through the system</li>
                        <li>Follow all university policies and local laws</li>
                    </ul>
                    <p>By registering, you agree to abide by these rules and all dormitory regulations.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrengthIndicator(strength);
        });

        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            return strength;
        }

        function updatePasswordStrengthIndicator(strength) {
            const indicator = document.getElementById('password-strength');
            if (!indicator) return;

            const colors = ['', 'danger', 'warning', 'info', 'success'];
            const texts = ['', 'Weak', 'Fair', 'Good', 'Strong'];

            indicator.className = `text-${colors[strength]}`;
            indicator.textContent = texts[strength];
        }

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;

            // Email validation
            if (!email.endsWith('@gmail.com')) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Email must be a Gmail address.'
                });
                return false;
            }

            // Phone validation
            if (!/^(\+251\d{9}|\d{10})$/.test(phone)) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Phone',
                    text: 'Phone must be 10 digits or start with +251.'
                });
                return false;
            }

            // Password validation
            if (password.length < 8) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must be at least 8 characters long.'
                });
                return false;
            }

            if (!/[A-Z]/.test(password)) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must contain at least one uppercase letter.'
                });
                return false;
            }

            if (!/[^A-Za-z0-9]/.test(password)) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must contain at least one special character.'
                });
                return false;
            }

            // Password confirmation
            if (password !== confirmPassword) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'Passwords do not match.'
                });
                return false;
            }
        });

        // Show success message
        <?php if ($messageType === 'success'): ?>
        Swal.fire({
            icon: 'success',
            title: 'Registration Successful!',
            text: 'Your account has been created. You can now login.',
            confirmButtonText: 'Go to Login'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'login.php';
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
    
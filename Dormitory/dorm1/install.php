<?php
/**
 * Installation Script
 * Sets up the dormitory management system
 */

session_start();

// Prevent access if already installed
if (file_exists('includes/config/installed.php')) {
    header('Location: index.php');
    exit();
}

$message = '';
$messageType = '';

// Define constants if not already defined
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Dormitory Management System');
}

// Check if running from command line
if (php_sapi_name() === 'cli') {
    // Command line installation
    installFromCommandLine();
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = $_POST['db_host'] ?? 'localhost';
    $dbName = $_POST['db_name'] ?? 'dormitory_management';
    $dbUser = $_POST['db_user'] ?? 'root';
    $dbPass = $_POST['db_pass'] ?? '';
    $adminEmail = $_POST['admin_email'] ?? '';
    $adminPassword = $_POST['admin_password'] ?? '';

    try {
        // Test database connection
        $pdo = new PDO("mysql:host=$dbHost", $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName`");
        $pdo->exec("USE `$dbName`");

        // Run schema
        $schema = file_get_contents('db/schema.sql');
        $pdo->exec($schema);

        // Update config file
        $configContent = "<?php\n";
        $configContent .= "define('DB_HOST', '" . addslashes($dbHost) . "');\n";
        $configContent .= "define('DB_NAME', '" . addslashes($dbName) . "');\n";
        $configContent .= "define('DB_USER', '" . addslashes($dbUser) . "');\n";
        $configContent .= "define('DB_PASS', '" . addslashes($dbPass) . "');\n";
        $configContent .= "define('DB_CHARSET', 'utf8mb4');\n";

        // Copy other config constants
        $configContent .= file_get_contents('includes/config/database.php.sample');

        file_put_contents('includes/config/database.php', $configContent);

        // Create admin user if provided
        if (!empty($adminEmail) && !empty($adminPassword)) {
            // Hash password
            $passwordHash = password_hash($adminPassword, PASSWORD_BCRYPT);

            // Insert admin user
            $pdo->exec("USE `$dbName`");
            $stmt = $pdo->prepare("INSERT INTO users (user_type, first_name, last_name, email, phone, address, gender, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute(['admin', 'System', 'Administrator', $adminEmail, '+251911000000', 'Tepi Campus Administration Building', 'Male', $passwordHash]);

            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO admins (user_id, admin_id) VALUES (?, ?)");
            $stmt->execute([$userId, 'ADM001']);
        }

        // Create installed flag
        file_put_contents('includes/config/installed.php', "<?php\n// Installation completed on " . date('Y-m-d H:i:s') . "\ndefine('INSTALLED', true);\n");

        $message = 'Installation completed successfully!';
        $messageType = 'success';

        // Redirect to login after 3 seconds
        header('refresh:3;url=login.php');

    } catch (Exception $e) {
        $message = 'Installation failed: ' . $e->getMessage();
        $messageType = 'error';
    }
}

function installFromCommandLine() {
    echo "Dormitory Management System - Command Line Installation\n";
    echo "======================================================\n\n";

    try {
        // Test database connection
        $pdo = new PDO("mysql:host=localhost", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        echo "✓ Connected to MySQL server\n";

        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS dormitory_management");
        echo "✓ Database 'dormitory_management' created\n";

        // Select database
        $pdo->exec("USE dormitory_management");

        // Run schema
        $schema = file_get_contents('db/schema.sql');
        // Remove the CREATE DATABASE and USE statements since we already did that
        $schema = preg_replace('/CREATE DATABASE.*;\s*USE.*;\s*/s', '', $schema);
        $pdo->exec($schema);

        echo "✓ Database schema installed\n";

        // Create config file
        $configContent = "<?php\n";
        $configContent .= "define('DB_HOST', 'localhost');\n";
        $configContent .= "define('DB_NAME', 'dormitory_management');\n";
        $configContent .= "define('DB_USER', 'root');\n";
        $configContent .= "define('DB_PASS', '');\n";
        $configContent .= "define('DB_CHARSET', 'utf8mb4');\n\n";

        // Add other config constants
        $configContent .= "// PDO Options\n";
        $configContent .= "define('PDO_OPTIONS', [\n";
        $configContent .= "    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,\n";
        $configContent .= "    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n";
        $configContent .= "    PDO::ATTR_EMULATE_PREPARES => false,\n";
        $configContent .= "    PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci\"\n";
        $configContent .= "]);\n\n";

        $configContent .= "// Session Configuration\n";
        $configContent .= "define('SESSION_LIFETIME', 3600);\n";
        $configContent .= "define('SESSION_NAME', 'dorm_session');\n\n";

        $configContent .= "// Security Settings\n";
        $configContent .= "define('PASSWORD_MIN_LENGTH', 8);\n";
        $configContent .= "define('MAX_LOGIN_ATTEMPTS', 5);\n";
        $configContent .= "define('LOCKOUT_TIME', 900);\n\n";

        $configContent .= "// Application Settings\n";
        $configContent .= "define('APP_NAME', 'Dormitory Management System');\n";
        $configContent .= "define('APP_VERSION', '1.0.0');\n";
        $configContent .= "define('TIMEZONE', 'Africa/Addis_Ababa');\n";

        file_put_contents('includes/config/database.php', $configContent);
        echo "✓ Configuration file created\n";

        // Create installed flag
        file_put_contents('includes/config/installed.php', "<?php\ndefine('INSTALLED', true);\n");
        echo "✓ Installation completed\n\n";

        echo "Default admin login:\n";
        echo "Email: admin@mizantepi.edu.et\n";
        echo "Password: Admin@123\n\n";

        echo "You can now access the system at: http://localhost/dorm1/\n";

    } catch (Exception $e) {
        echo "✗ Installation failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - <?php echo APP_NAME ?? 'Dormitory Management System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-6">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <!-- Header -->
                        <div class="text-center mb-4">
                            <i class="fas fa-cogs fa-3x text-primary mb-3"></i>
                            <h2 class="fw-bold">System Installation</h2>
                            <p class="text-muted">Set up the Dormitory Management System</p>
                        </div>

                        <!-- Message Display -->
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Installation Form -->
                        <form method="POST" action="" id="installForm">
                            <h5 class="mb-3"><i class="fas fa-database me-2"></i>Database Configuration</h5>

                            <div class="mb-3">
                                <label for="db_host" class="form-label">Database Host</label>
                                <input type="text" class="form-control" id="db_host" name="db_host"
                                       value="localhost" required>
                            </div>

                            <div class="mb-3">
                                <label for="db_name" class="form-label">Database Name</label>
                                <input type="text" class="form-control" id="db_name" name="db_name"
                                       value="dormitory_management" required>
                            </div>

                            <div class="mb-3">
                                <label for="db_user" class="form-label">Database Username</label>
                                <input type="text" class="form-control" id="db_user" name="db_user"
                                       value="root" required>
                            </div>

                            <div class="mb-3">
                                <label for="db_pass" class="form-label">Database Password</label>
                                <input type="password" class="form-control" id="db_pass" name="db_pass"
                                       placeholder="Leave empty if no password">
                            </div>

                            <hr class="my-4">

                            <h5 class="mb-3"><i class="fas fa-user-shield me-2"></i>Administrator Account (Optional)</h5>

                            <div class="mb-3">
                                <label for="admin_email" class="form-label">Admin Email</label>
                                <input type="email" class="form-control" id="admin_email" name="admin_email"
                                       placeholder="admin@example.com">
                                <div class="form-text">Leave empty to use default admin account</div>
                            </div>

                            <div class="mb-3">
                                <label for="admin_password" class="form-label">Admin Password</label>
                                <input type="password" class="form-control" id="admin_password" name="admin_password"
                                       placeholder="Minimum 8 characters">
                                <div class="form-text">Required if email is provided</div>
                            </div>

                            <!-- Submit Button -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-rocket me-2"></i>Install System
                                </button>
                            </div>
                        </form>

                        <!-- Requirements Check -->
                        <div class="mt-4">
                            <h6 class="mb-3"><i class="fas fa-check-circle me-2"></i>System Requirements</h6>
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">PHP Version:</small>
                                    <br><span class="badge bg-<?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'success' : 'danger'; ?>">
                                        <?php echo PHP_VERSION; ?>
                                    </span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">MySQL:</small>
                                    <br><span class="badge bg-success">Available</span>
                                </div>
                            </div>
                        </div>

                        <!-- Default Credentials -->
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Default Login Credentials</h6>
                            <small class="text-muted">
                                After installation, you can login with:<br>
                                <strong>Email:</strong> admin@mizantepi.edu.et<br>
                                <strong>Password:</strong> Admin@123
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.getElementById('installForm').addEventListener('submit', function(e) {
            const adminEmail = document.getElementById('admin_email').value;
            const adminPassword = document.getElementById('admin_password').value;

            if (adminEmail && !adminPassword) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Password',
                    text: 'Please provide a password for the admin account.'
                });
                return false;
            }

            if (!adminEmail && adminPassword) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Email',
                    text: 'Please provide an email for the admin account.'
                });
                return false;
            }

            if (adminPassword && adminPassword.length < 8) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Admin password must be at least 8 characters long.'
                });
                return false;
            }
        });

        // Auto-fill database fields based on common configurations
        document.getElementById('db_host').addEventListener('change', function() {
            if (this.value === 'localhost') {
                document.getElementById('db_user').value = 'root';
                document.getElementById('db_pass').value = '';
            }
        });
    </script>
</body>
</html>

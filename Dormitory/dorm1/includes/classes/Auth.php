<?php
/**
 * Authentication Class
 * Handles user authentication, registration, and session management
 */

require_once __DIR__ . '/Database.php';

class Auth {
    private $db;
    private $sessionName;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->sessionName = SESSION_NAME;

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_name($this->sessionName);
            session_start();
        }

        // Set timezone
        date_default_timezone_set(TIMEZONE);

        // Check session timeout
        $this->checkSessionTimeout();
    }

    // Register a new student
    public function registerStudent($data) {
        try {
            // Validate input
            $this->validateStudentData($data);

            // Check if email already exists
            if ($this->emailExists($data['email'])) {
                throw new Exception("Email already registered");
            }

            // Check if student ID already exists
            if ($this->studentIdExists($data['student_id'])) {
                throw new Exception("Student ID already registered");
            }

            // Hash password
            $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

            // Begin transaction
            $this->db->beginTransaction();

            // Insert into users table
            $userQuery = "INSERT INTO users (user_type, first_name, last_name, email, phone, address, gender, password_hash)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $userParams = [
                'student',
                $this->db->sanitize($data['first_name']),
                $this->db->sanitize($data['last_name']),
                $this->db->sanitize($data['email']),
                $this->db->sanitize($data['phone']),
                $this->db->sanitize($data['address']),
                $data['gender'],
                $passwordHash
            ];

            $this->db->execute($userQuery, $userParams);
            $userId = $this->db->lastInsertId();

            // Insert into students table
            $studentQuery = "INSERT INTO students (user_id, student_id, batch) VALUES (?, ?, ?)";
            $studentParams = [
                $userId,
                $this->db->sanitize($data['student_id']),
                $data['batch']
            ];

            $this->db->execute($studentQuery, $studentParams);

            // Commit transaction
            $this->db->commit();

            return ['success' => true, 'message' => 'Registration successful'];

        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Login user
    public function login($email, $password, $userType) {
        try {
            // Get user by email and type
            $query = "SELECT u.id, u.password_hash, u.is_active,
                             CASE
                                 WHEN u.user_type = 'student' THEN s.id
                                 WHEN u.user_type = 'admin' THEN a.id
                                 WHEN u.user_type = 'warden' THEN w.id
                             END as role_id
                      FROM users u
                      LEFT JOIN students s ON u.id = s.user_id AND u.user_type = 'student'
                      LEFT JOIN admins a ON u.id = a.user_id AND u.user_type = 'admin'
                      LEFT JOIN wardens w ON u.id = w.user_id AND u.user_type = 'warden'
                      WHERE u.email = ? AND u.user_type = ?";

            $user = $this->db->selectOne($query, [$email, $userType]);

            if (!$user) {
                throw new Exception("Invalid email or user type");
            }

            if (!$user['is_active']) {
                throw new Exception("Account is deactivated");
            }

            if (!password_verify($password, $user['password_hash'])) {
                throw new Exception("Invalid password");
            }

            // Create session
            $sessionToken = $this->generateSessionToken();
            $this->createSession($user['id'], $sessionToken);

            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $userType;
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['session_token'] = $sessionToken;
            $_SESSION['login_time'] = time();

            return ['success' => true, 'message' => 'Login successful'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['session_token']);
    }

    // Get current user info
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        try {
            $query = "SELECT u.*, s.student_id, a.admin_id, w.warden_id
                      FROM users u
                      LEFT JOIN students s ON u.id = s.user_id AND u.user_type = 'student'
                      LEFT JOIN admins a ON u.id = a.user_id AND u.user_type = 'admin'
                      LEFT JOIN wardens w ON u.id = w.user_id AND u.user_type = 'warden'
                      WHERE u.id = ?";

            return $this->db->selectOne($query, [$_SESSION['user_id']]);
        } catch (Exception $e) {
            return null;
        }
    }

    // Logout user
    public function logout() {
        if (isset($_SESSION['session_token'])) {
            $this->destroySession($_SESSION['session_token']);
        }

        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    // Check role-based access
    public function hasRole($requiredRole) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        return $_SESSION['user_type'] === $requiredRole;
    }

    // Require authentication
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: ../login.php');
            exit();
        }
    }

    // Require specific role
    public function requireRole($role) {
        $this->requireAuth();

        if (!$this->hasRole($role)) {
            header('Location: ../unauthorized.php');
            exit();
        }
    }

    // Validate student registration data
    private function validateStudentData($data) {
        $required = ['first_name', 'last_name', 'student_id', 'email', 'phone', 'address', 'batch', 'password', 'gender'];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("$field is required");
            }
        }

        // Email validation
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || !str_ends_with($data['email'], '@gmail.com')) {
            throw new Exception("Email must be a valid Gmail address");
        }

        // Phone validation
        if (!preg_match('/^(\+251\d{9}|\d{10})$/', $data['phone'])) {
            throw new Exception("Phone must be 10 digits or start with +251");
        }

        // Password validation
        if (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
            throw new Exception("Password must be at least " . PASSWORD_MIN_LENGTH . " characters long");
        }

        if (!preg_match('/[A-Z]/', $data['password'])) {
            throw new Exception("Password must contain at least one uppercase letter");
        }

        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $data['password'])) {
            throw new Exception("Password must contain at least one special character");
        }
    }

    // Check if email exists
    private function emailExists($email) {
        $result = $this->db->selectOne("SELECT id FROM users WHERE email = ?", [$email]);
        return $result !== false;
    }

    // Check if student ID exists
    private function studentIdExists($studentId) {
        $result = $this->db->selectOne("SELECT id FROM students WHERE student_id = ?", [$studentId]);
        return $result !== false;
    }

    // Generate session token
    private function generateSessionToken() {
        return bin2hex(random_bytes(32));
    }

    // Create session in database
    private function createSession($userId, $token) {
        $query = "INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent)
                 VALUES (?, ?, ?, ?)";
        $params = [
            $userId,
            $token,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];

        $this->db->execute($query, $params);
    }

    // Destroy session
    private function destroySession($token) {
        $this->db->execute("UPDATE user_sessions SET is_active = FALSE WHERE session_token = ?", [$token]);
    }

    // Check session timeout
    private function checkSessionTimeout() {
        if (isset($_SESSION['login_time'])) {
            if (time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
                $this->logout();
                header('Location: ../login.php?timeout=1');
                exit();
            }
        }
    }

    // Update session activity
    public function updateSessionActivity() {
        if ($this->isLoggedIn() && isset($_SESSION['session_token'])) {
            $this->db->execute(
                "UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP WHERE session_token = ?",
                [$_SESSION['session_token']]
            );
            $_SESSION['login_time'] = time();
        }
    }
}
?>

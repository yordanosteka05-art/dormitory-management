<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'dormitory_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// PDO Options
define('PDO_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// Session Configuration
define('SESSION_LIFETIME', 3600);
define('SESSION_NAME', 'dorm_session');

// Security Settings
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);

// Application Settings
define('APP_NAME', 'Dormitory Management System');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'Africa/Addis_Ababa');

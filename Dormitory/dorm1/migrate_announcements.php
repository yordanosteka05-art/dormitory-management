<?php
/**
 * Migration Script: Add missing columns to announcements table
 * 
 * Access this file via browser: http://localhost/dorm1/migrate_announcements.php
 * Run once to update your database schema
 * Delete this file after running for security
 */

session_start();

// Simple security check - remove this check if you want to run it without login
// For security, you can add a password check or delete this file after running

require_once 'includes/config/database.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Database Migration - Announcements</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
            .success { color: green; }
            .error { color: red; }
            .info { color: blue; }
            .skip { color: #666; }
        </style>
    </head>
    <body>
        <h2>Database Migration: Announcements Table</h2>
        <p>Adding missing columns to announcements table...</p>
        <hr>
    <?php

    $errors = [];
    $successes = [];
    $skips = [];

    // Check if columns exist and add them if they don't
    $columnsToAdd = [
        'image_path' => ['type' => "VARCHAR(500)", 'after' => 'content'],
        'block_name' => ['type' => "VARCHAR(50)", 'after' => 'image_path'],
        'floor_number' => ['type' => "VARCHAR(10)", 'after' => 'block_name'],
        'room_number' => ['type' => "VARCHAR(10)", 'after' => 'floor_number']
    ];

    foreach ($columnsToAdd as $columnName => $columnInfo) {
        try {
            // Check if column exists
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = ? 
                AND TABLE_NAME = 'announcements' 
                AND COLUMN_NAME = ?
            ");
            $stmt->execute([DB_NAME, $columnName]);
            $exists = $stmt->fetch()['count'] > 0;

            if (!$exists) {
                $position = "AFTER " . $columnInfo['after'];
                $pdo->exec("ALTER TABLE announcements ADD COLUMN `$columnName` {$columnInfo['type']} $position");
                $successes[] = "Added column: <strong>$columnName</strong>";
            } else {
                $skips[] = "Column already exists: <strong>$columnName</strong>";
            }
        } catch (PDOException $e) {
            // If error is "Duplicate column", it already exists
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $skips[] = "Column already exists: <strong>$columnName</strong>";
            } else {
                $errors[] = "Error adding column $columnName: " . $e->getMessage();
            }
        }
    }

    // Update target_audience ENUM if needed
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM announcements WHERE Field = 'target_audience'");
        $columnInfo = $stmt->fetch();
        
        if ($columnInfo) {
            $enumValues = $columnInfo['Type'];
            // Check if Block, Floor, Room are in the ENUM
            if (strpos($enumValues, 'Block') === false || 
                strpos($enumValues, 'Floor') === false || 
                strpos($enumValues, 'Room') === false) {
                
                $pdo->exec("ALTER TABLE announcements MODIFY COLUMN target_audience ENUM('All', 'Students', 'Wardens', 'Block', 'Floor', 'Room') DEFAULT 'All'");
                $successes[] = "Updated target_audience ENUM to include Block, Floor, Room";
            } else {
                $skips[] = "target_audience ENUM already up to date";
            }
        }
    } catch (PDOException $e) {
        $errors[] = "Error updating target_audience: " . $e->getMessage();
    }

    // Display results
    foreach ($successes as $msg) {
        echo "<p class='success'>✅ $msg</p>";
    }
    
    foreach ($skips as $msg) {
        echo "<p class='skip'>⏭️  $msg</p>";
    }
    
    foreach ($errors as $msg) {
        echo "<p class='error'>❌ $msg</p>";
    }

    if (empty($errors)) {
        echo "<hr>";
        echo "<h3 class='success'>✅ Migration completed successfully!</h3>";
        echo "<p><strong>Important:</strong> Delete this file (migrate_announcements.php) for security after running.</p>";
        echo "<p><a href='pages/admin/dashboard.php'>Go to Admin Dashboard</a></p>";
    } else {
        echo "<hr>";
        echo "<h3 class='error'>⚠️ Migration completed with errors. Please review the errors above.</h3>";
    }

    ?>
    </body>
    </html>
    <?php

} catch (PDOException $e) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Migration Error</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
            .error { color: red; }
        </style>
    </head>
    <body>
        <h3 class="error">❌ Database Connection Error</h3>
        <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
        <p>Please check your database configuration in <code>includes/config/database.php</code> and try again.</p>
    </body>
    </html>
    <?php
}
?>


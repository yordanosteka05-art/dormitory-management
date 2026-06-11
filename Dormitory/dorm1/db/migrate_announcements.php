<?php
/**
 * Migration Script: Add missing columns to announcements table
 * Run this file once to update your database schema
 */

require_once '../includes/config/database.php';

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

    echo "<h2>Database Migration: Announcements Table</h2>";
    echo "<p>Adding missing columns to announcements table...</p><br>";

    // Check if columns exist and add them if they don't
    $columnsToAdd = [
        'image_path' => "VARCHAR(500)",
        'block_name' => "VARCHAR(50)",
        'floor_number' => "VARCHAR(10)",
        'room_number' => "VARCHAR(10)"
    ];

    foreach ($columnsToAdd as $columnName => $columnDefinition) {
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
            // Determine position (after content for image_path, sequentially for others)
            if ($columnName === 'image_path') {
                $position = "AFTER content";
            } elseif ($columnName === 'block_name') {
                $position = "AFTER image_path";
            } elseif ($columnName === 'floor_number') {
                $position = "AFTER block_name";
            } elseif ($columnName === 'room_number') {
                $position = "AFTER floor_number";
            } else {
                $position = "";
            }

            $pdo->exec("ALTER TABLE announcements ADD COLUMN `$columnName` $columnDefinition $position");
            echo "✅ Added column: <strong>$columnName</strong><br>";
        } else {
            echo "⏭️  Column already exists: <strong>$columnName</strong><br>";
        }
    }

    // Update target_audience ENUM if needed
    $stmt = $pdo->query("SHOW COLUMNS FROM announcements WHERE Field = 'target_audience'");
    $columnInfo = $stmt->fetch();
    
    if ($columnInfo) {
        $enumValues = $columnInfo['Type'];
        // Check if Block, Floor, Room are in the ENUM
        if (strpos($enumValues, 'Block') === false || 
            strpos($enumValues, 'Floor') === false || 
            strpos($enumValues, 'Room') === false) {
            
            $pdo->exec("ALTER TABLE announcements MODIFY COLUMN target_audience ENUM('All', 'Students', 'Wardens', 'Block', 'Floor', 'Room') DEFAULT 'All'");
            echo "✅ Updated target_audience ENUM to include Block, Floor, Room<br>";
        } else {
            echo "⏭️  target_audience ENUM already up to date<br>";
        }
    }

    echo "<br><h3 style='color: green;'>✅ Migration completed successfully!</h3>";
    echo "<p><a href='../pages/admin/dashboard.php'>Go to Admin Dashboard</a></p>";

} catch (PDOException $e) {
    echo "<h3 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>


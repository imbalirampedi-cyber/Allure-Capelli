<?php
// ================================================================
// FILE: update_db_reset.php
// PURPOSE: Remote DB Migration to Add Reset Columns
// ================================================================

require_once 'includes/db.php';

echo "<h2>Allure Capelli Database Migration</h2>";

try {
    // Check if reset_token column already exists
    $check = $pdo->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
    $exists = $check->fetch();

    if (!$exists) {
        // Add reset_token and reset_expires columns
        $pdo->exec("
            ALTER TABLE users 
            ADD COLUMN reset_token VARCHAR(64) DEFAULT NULL,
            ADD COLUMN reset_expires DATETIME DEFAULT NULL
        ");
        echo "<p style='color: green; font-weight: bold;'>Success: Database migrated. Added 'reset_token' and 'reset_expires' columns to 'users' table.</p>";
    } else {
        echo "<p style='color: orange; font-weight: bold;'>Info: Columns already exist in the database. No changes made.</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>Error: " . $e->getMessage() . "</p>";
}

echo "<p style='color: gray;'>Please delete this script (update_db_reset.php) from your server for security.</p>";
?>

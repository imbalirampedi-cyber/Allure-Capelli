<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Allure Capelli System Diagnostics</h2>";

// Test db.php (PDO)
echo "<h3>1. Testing db.php Connection (PDO):</h3>";
if (file_exists(__DIR__ . '/includes/db.php')) {
    try {
        include __DIR__ . '/includes/db.php';
        if ($pdo) {
            echo "<span style='color:green;'> db.php connected successfully!</span><br>";
        } else {
            echo "<span style='color:red;'> db.php loaded but \$pdo is null.</span><br>";
        }
    } catch (Exception $e) {
        echo "<span style='color:red;'> db.php connection failed: " . $e->getMessage() . "</span><br>";
    }
} else {
    echo "<span style='color:red;'> includes/db.php does not exist!</span><br>";
}

// Test config.php (MySQLi)
echo "<h3>2. Testing config.php Connection (MySQLi):</h3>";
if (file_exists(__DIR__ . '/includes/config.php')) {
    try {
        include __DIR__ . '/includes/config.php';
        if ($conn) {
            echo "<span style='color:green;'> config.php connected successfully!</span><br>";
        } else {
            echo "<span style='color:red;'> config.php loaded but \$conn is null.</span><br>";
        }
    } catch (Exception $e) {
        echo "<span style='color:red;'> config.php connection failed: " . $e->getMessage() . "</span><br>";
    }
} else {
    echo "<span style='color:red;'> includes/config.php does not exist!</span><br>";
}

// Test File System and Images
echo "<h3>3. Checking Directories and Assets:</h3>";
$folders = ['uploads', 'images', 'includes', 'admin'];
foreach ($folders as $folder) {
    $path = __DIR__ . '/' . $folder;
    if (is_dir($path)) {
        echo "<span style='color:green;'> Folder /$folder exists.</span><br>";
        // List first 3 files
        $files = glob($path . '/*');
        echo "  - Contains " . count($files) . " files. Previews: ";
        $previews = array_slice($files, 0, 3);
        foreach ($previews as $f) {
            echo basename($f) . ", ";
        }
        echo "...<br>";
    } else {
        echo "<span style='color:red;'> Folder /$folder does not exist!</span><br>";
    }
}

// Session info
session_start();
echo "<h3>4. Current Session Info:</h3>";
echo "Active Session User ID: " . ($_SESSION['user_id'] ?? 'None (Not Logged In)') . "<br>";
echo "Active Session Username: " . ($_SESSION['username'] ?? 'None') . "<br>";
echo "Active Session Role: " . ($_SESSION['role'] ?? 'None') . "<br>";

?>

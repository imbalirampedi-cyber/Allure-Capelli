<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Allure Capelli - Automated Configuration & File Fixer</h2>";

$host = "sql112.infinityfree.com";
$dbname = "if0_42094780_allurecapelli";
$username = "if0_42094780";
$password = "Mbstl1aUzrhBnxB";

// Path to configuration files
$db_file = __DIR__ . '/includes/db.php';
$config_file = __DIR__ . '/includes/config.php';

// Fix db.php
if (file_exists($db_file)) {
    $db_code = "<?php
\$host = \"$host\";
\$dbname = \"$dbname\";
\$username = \"$username\";
\$password = \"$password\";

try {
    \$pdo = new PDO(
        \"mysql:host=\$host;dbname=\$dbname;charset=utf8\",
        \$username,
        \$password
    );
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException \$e) {
    die(\"Database Connection Failed: \" . \$e->getMessage());
}
?>";
    if (file_put_contents($db_file, $db_code) !== false) {
        echo "<span style='color:green;'> Successfully fixed and updated includes/db.php!</span><br>";
    } else {
        echo "<span style='color:red;'> Failed to write to includes/db.php!</span><br>";
    }
} else {
    echo "<span style='color:red;'> includes/db.php not found!</span><br>";
}

// Fix config.php
if (file_exists($config_file)) {
    $config_code = "<?php
\$host = \"$host\";
\$dbname = \"$dbname\";
\$username = \"$username\";
\$password = \"$password\";

\$conn = mysqli_connect(\$host, \$username, \$password, \$dbname);

if(!\$conn){
    die(\"Database connection failed: \" . mysqli_connect_error());
}
?>";
    if (file_put_contents($config_file, $config_code) !== false) {
        echo "<span style='color:green;'> Successfully fixed and updated includes/config.php!</span><br>";
    } else {
        echo "<span style='color:red;'> Failed to write to includes/config.php!</span><br>";
    }
} else {
    echo "<span style='color:red;'> includes/config.php not found!</span><br>";
}

// Perform connection tests
echo "<h3>Testing Connections:</h3>";
try {
    include $db_file;
    if ($pdo) {
        echo "<span style='color:green;'> PDO connection (db.php) test passed!</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red;'> PDO test failed: " . $e->getMessage() . "</span><br>";
}

try {
    include $config_file;
    if ($conn) {
        echo "<span style='color:green;'> MySQLi connection (config.php) test passed!</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red;'> MySQLi test failed: " . $e->getMessage() . "</span><br>";
}

echo "<br><h3>All fixes applied! Please refresh your homepage and check the website.</h3>";
?>

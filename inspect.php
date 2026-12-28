<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Directory and File Inspector</h2>";

echo "<h3>Files in /htdocs:</h3><ul>";
foreach (glob(__DIR__ . "/*") as $file) {
    $name = basename($file);
    $type = is_dir($file) ? "[DIR]" : "[FILE]";
    $size = is_dir($file) ? "" : " (" . filesize($file) . " bytes)";
    echo "<li>$type $name $size</li>";
}
echo "</ul>";

$subdir = __DIR__ . "/allure_capelli";
if (is_dir($subdir)) {
    echo "<h3>Files in /htdocs/allure_capelli:</h3><ul>";
    foreach (glob($subdir . "/*") as $file) {
        $name = basename($file);
        $type = is_dir($file) ? "[DIR]" : "[FILE]";
        $size = is_dir($file) ? "" : " (" . filesize($file) . " bytes)";
        echo "<li>$type $name $size</li>";
    }
    echo "</ul>";
} else {
    echo "<h3 style='color: red;'>Directory /htdocs/allure_capelli DOES NOT EXIST</h3>";
}

function show_preview($path) {
    if (file_exists($path)) {
        echo "<h4>Preview of " . basename(dirname($path)) . "/" . basename($path) . "</h4>";
        echo "<pre style='background:#f4f4f4; padding:10px; border:1.5px solid #ccc;'>";
        $content = file_get_contents($path);
        echo htmlspecialchars(substr($content, 0, 300));
        echo "</pre>";
    } else {
        echo "<h4 style='color: red;'>" . basename(dirname($path)) . "/" . basename($path) . " does not exist</h4>";
    }
}

show_preview(__DIR__ . "/index.php");
show_preview(__DIR__ . "/allure_capelli/index.php");
?>

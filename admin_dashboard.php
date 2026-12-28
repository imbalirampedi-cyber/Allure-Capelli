<?php
require_once __DIR__ . '/includes/auth.php';

require_login();

if ($_SESSION['role'] === 'admin') {
    header("Location: /allure_capelli/admin/admin.php");
    exit();
} elseif ($_SESSION['role'] === 'seller') {
    header("Location: /allure_capelli/seller_dashboard.php");
    exit();
} else {
    die("Access Denied: Admin or Seller access only.");
}
?>
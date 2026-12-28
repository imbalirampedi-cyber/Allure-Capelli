<?php

$host = "sql112.infinityfree.com";
$dbname = "if0_42094780_allurecapelli";
$username = "if0_42094780";
$password = "Mbstl1aUzrhBnxB";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch(PDOException $e){

    die("Database Connection Failed: " . $e->getMessage());

}

// ================================================================
// PAYFAST INTEGRATION CONFIGURATION
// ================================================================
define('PAYFAST_SANDBOX', true); // Set to false when going live
define('PAYFAST_MERCHANT_ID', '10000100'); // Default sandbox ID
define('PAYFAST_MERCHANT_KEY', '46f0cd694581a'); // Default sandbox key
define('PAYFAST_PASSPHRASE', 'jt7NOE43FZPn'); // Default sandbox passphrase
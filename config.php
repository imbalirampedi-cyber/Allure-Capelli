<?php

$host = "sql112.infinityfree.com";
$dbname = "if0_42094780_allurecapelli";
$username = "if0_42094780";
$password = "Mbstl1aUzrhBnxB";

$conn = mysqli_connect($host, $username, $password, $dbname);

if(!$conn){
    die("Database connection failed");
}

?>
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if(!isset($_SESSION['user_id'])){
    header('Location: /allure_capelli/login.php');
    exit;
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: /allure_capelli/index.php');
    exit;
}

$sender_id   = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id'] ?? 0);
$listing_id  = intval($_POST['listing_id'] ?? 0);
$message     = trim($_POST['message'] ?? '');

if(!$receiver_id || !$message){
    header('Location: /allure_capelli/listings.php');
    exit;
}

if($sender_id === $receiver_id){
    header('Location: /allure_capelli/listings.php');
    exit;
}

// Check if conversation already exists between these two users for this listing
$check = $pdo->prepare("
    SELECT conversation_id FROM messages
    WHERE listing_id = ?
    AND (
        (sender_id = ? AND receiver_id = ?)
        OR
        (sender_id = ? AND receiver_id = ?)
    )
    LIMIT 1
");
$check->execute([$listing_id, $sender_id, $receiver_id, $receiver_id, $sender_id]);
$existing = $check->fetch();

if($existing){
    $conv_id = $existing['conversation_id'];
} else {
    // Generate a new conversation ID
    $conv_id = uniqid('conv_', true);
}

$insert = $pdo->prepare("
    INSERT INTO messages (conversation_id, sender_id, receiver_id, listing_id, message, is_read, created_at)
    VALUES (?, ?, ?, ?, ?, 0, NOW())
");
$insert->execute([$conv_id, $sender_id, $receiver_id, $listing_id ?: null, $message]);

header("Location: /allure_capelli/messages.php?conv=$conv_id");
exit;
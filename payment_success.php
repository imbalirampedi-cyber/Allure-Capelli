<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Clear shopping cart on successful checkout
if (isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$page_title = 'Payment Successful';
include 'includes/header.php';
?>

<style>
.success-page{ background:#faf7ff; min-height:80vh; display:flex; align-items:center; justify-content:center; padding:60px 20px; }
.success-card{
    background:white;
    border-radius:28px;
    box-shadow:0 10px 40px rgba(107,45,139,.12);
    padding:60px 50px;
    text-align:center;
    max-width:560px;
    width:100%;
}
.success-icon{ font-size:72px; color:#22c55e; margin-bottom:25px; }
.success-card h2{ font-size:34px; font-weight:800; color:#4B1D66; margin-bottom:14px; }
.success-card p{ color:#777; font-size:16px; line-height:1.8; margin-bottom:30px; }
.btn-home{
    display:inline-block;
    padding:15px 35px;
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    border-radius:14px;
    text-decoration:none;
    font-weight:700;
    font-size:16px;
    transition:.3s;
    margin:6px;
}
.btn-home:hover{ opacity:.9; transform:translateY(-2px); color:white; }
.btn-outline{
    display:inline-block;
    padding:15px 35px;
    background:white;
    color:#6B2D8B;
    border:2px solid #E9D8FD;
    border-radius:14px;
    text-decoration:none;
    font-weight:700;
    font-size:16px;
    transition:.3s;
    margin:6px;
}
.btn-outline:hover{ border-color:#6B2D8B; color:#4B1D66; }
</style>

<div class="success-page">
    <div class="success-card">
        <div class="success-icon"><i class="bi bi-check-circle-fill"></i></div>
        <h2>Payment Successful!</h2>
        <p>
            Thank you for your purchase on Allure Capelli.<br>
            The seller will be in touch with you shortly to arrange delivery.
        </p>
        <div>
            <a href="/allure_capelli/index.php" class="btn-home">
                <i class="bi bi-house me-2"></i>Back to Home
            </a>
            <a href="/allure_capelli/messages.php" class="btn-outline">
                <i class="bi bi-chat-dots me-2"></i>Messages
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<?php
if(session_status() === PHP_SESSION_NONE){ session_start(); }
$page_title = isset($page_title) ? $page_title : 'Allure Capelli';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title); ?> | Allure Capelli</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{
    --ac-purple:#6B2D8B;
    --ac-purple-dark:#4B1D66;
    --ac-purple-mid:#9C4DCC;
    --ac-purple-light:#F3E8FF;
    --ac-gold:#D4AF37;
    --ac-gold-dark:#AA7C11;
    --ac-gold-light:#FDFBF7;
    --border:rgba(107, 45, 139, 0.08);
    --shadow-sm:0 8px 20px rgba(75, 29, 102, 0.04);
    --shadow-md:0 20px 40px rgba(75, 29, 102, 0.06);
    --shadow-lg:0 30px 60px rgba(75, 29, 102, 0.12);
}
body{ 
    font-family:'Poppins',sans-serif; 
    background:radial-gradient(circle at 10% 20%, #FDFBFF 0%, #FAFAFA 90%) !important; 
    color:#1B1B1B;
}
/* ELEGANT SERIF HEADINGS */
h1, h2, h3, .serif-font { 
    font-family:'Playfair Display',Georgia,serif !important; 
}
/* PREMIUM GLOBAL CARDS */
.card, .dashboard-card, .listing-card, .review-card, .cart-card, .profile-card {
    background:white !important;
    border-radius:28px !important;
    box-shadow:var(--shadow-md) !important;
    border:1.5px solid var(--border) !important;
    transition:all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
}
.card:hover, .dashboard-card:hover, .listing-card:hover, .review-card:hover, .cart-card:hover {
    transform:translateY(-5px) !important;
    box-shadow:var(--shadow-lg) !important;
}
/* ELEGANT BUTTONS */
.btn-primary, .btn-submit, .btn-auth, .btn-small {
    background:linear-gradient(135deg,var(--ac-purple),var(--ac-purple-mid)) !important;
    border:none !important;
    border-radius:14px !important;
    color:white !important;
    font-weight:700 !important;
    box-shadow:0 8px 20px rgba(107,45,139,0.2) !important;
    transition:all 0.3s !important;
}
.btn-primary:hover, .btn-submit:hover, .btn-auth:hover, .btn-small:hover {
    opacity:0.95 !important;
    transform:translateY(-2px) !important;
    box-shadow:0 12px 25px rgba(107,45,139,0.3) !important;
}
.ac-navbar{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B,#9C4DCC);
    padding:15px 0;
    box-shadow:0 8px 25px rgba(0,0,0,.15);
    border-bottom: 3px solid #D4AF37;
}
.ac-logo{
    font-family:'Playfair Display',Georgia,serif;
    font-size:28px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:1px;
    background:linear-gradient(135deg,#FFE082,#D4AF37,#F5C542);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:8px;
    transition:.3s;
}
.ac-logo:hover{ opacity:.85; }
.ac-search-input{ border:none !important; border-radius:12px 0 0 12px !important; padding:11px 16px !important; font-size:15px; outline:none !important; box-shadow:none !important; }
.ac-search-btn{ background:white !important; color:#4B1D66 !important; border:none !important; border-radius:0 12px 12px 0 !important; padding:11px 18px !important; font-weight:700; }
.ac-search-btn:hover{ background:#F3E8FF !important; }
.ac-nav-link{ color:white !important; font-weight:500; text-decoration:none; padding:8px 14px; border-radius:10px; display:flex; align-items:center; gap:6px; font-size:15px; transition:.2s; }
.ac-nav-link:hover{ background:rgba(255,255,255,.15); color:white !important; }
.ac-signup-btn{ background:white; color:#4B1D66 !important; padding:10px 22px; border-radius:12px; font-weight:700; text-decoration:none; transition:.2s; font-size:15px; display:inline-block; }
.ac-signup-btn:hover{ background:#F3E8FF; }
.ac-user-badge{ background:rgba(255,255,255,.15); padding:8px 16px; border-radius:30px; color:white; font-size:14px; display:flex; align-items:center; gap:6px; }
.navbar-toggler{ border:2px solid rgba(255,255,255,.5) !important; border-radius:8px !important; }
.navbar-toggler-icon{ filter:invert(1); }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg ac-navbar">
    <div class="container">
        <a class="ac-logo" href="/allure_capelli/index.php">
            <i class="bi bi-scissors"></i> Allure Capelli
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <form class="d-flex mx-auto my-2 my-lg-0" style="max-width:400px;width:100%;" action="/allure_capelli/listings.php" method="GET">
                <input class="form-control ac-search-input" type="search" name="q" placeholder="Search wigs, bundles...">
                <button class="btn ac-search-btn" type="submit"><i class="bi bi-search"></i></button>
            </form>
            <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-1 ms-lg-2 mt-2 mt-lg-0">
                <a class="ac-nav-link" href="/allure_capelli/index.php"><i class="bi bi-house-door"></i> Home</a>
                <a class="ac-nav-link" href="/allure_capelli/listings.php"><i class="bi bi-grid"></i> Shop</a>
                <div class="nav-item dropdown">
                    <a class="ac-nav-link dropdown-toggle" href="#" id="infoDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-info-circle"></i> Info
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="infoDropdown" style="border-radius:12px; box-shadow:0 8px 25px rgba(0,0,0,.1); border:1px solid #E9D8FD; margin-top: 8px;">
                        <li><a class="dropdown-item py-2" href="/allure_capelli/index.php#about" style="font-size:14px; font-weight:500; color:#4B1D66;"><i class="bi bi-info-circle me-2"></i> About Us</a></li>
                        <li><a class="dropdown-item py-2" href="/allure_capelli/index.php#how-to-order" style="font-size:14px; font-weight:500; color:#4B1D66;"><i class="bi bi-question-circle me-2"></i> How To Order</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2" href="/allure_capelli/policies.php" style="font-size:14px; font-weight:500; color:#4B1D66;"><i class="bi bi-shield-lock me-2"></i> Policies & Terms</a></li>
                    </ul>
                </div>
                <a class="ac-nav-link" href="/allure_capelli/reviews.php"><i class="bi bi-star"></i> Reviews</a>
                <a class="ac-nav-link" href="/allure_capelli/cart.php">
                    <i class="bi bi-cart3"></i> Cart
                    <?php 
                    $cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
                    if ($cart_count > 0): 
                    ?>
                        <span class="badge bg-danger rounded-pill" style="font-size:11px; padding:3px 6.5px;"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a class="ac-nav-link" href="/allure_capelli/admin/admin.php" style="background:rgba(243, 210, 122, 0.2);color:#F3D27A !important;border:1px solid rgba(243, 210, 122, 0.3);"><i class="bi bi-shield-lock-fill"></i> Admin Panel</a>
                    <?php endif; ?>
                    <a class="ac-nav-link" href="/allure_capelli/create-listing.php"><i class="bi bi-plus-circle"></i> Sell</a>
                    <a class="ac-nav-link" href="/allure_capelli/messages.php"><i class="bi bi-chat-dots"></i> Messages</a>
                    <a class="ac-nav-link" href="/allure_capelli/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a class="ac-nav-link" href="/allure_capelli/profile.php?id=<?php echo $_SESSION['user_id']; ?>" style="background:rgba(255,255,255,.15);"><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?></a>
                    <a class="ac-nav-link" href="/allure_capelli/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                <?php else: ?>
                    <a class="ac-nav-link" href="/allure_capelli/login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a>
                    <a class="ac-signup-btn" href="/allure_capelli/register.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
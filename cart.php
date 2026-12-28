<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$page_title = 'Shopping Cart';
$errors = [];
$success = '';

// Handle cart actions
if (isset($_GET['remove'])) {
    $remove_id = intval($_GET['remove']);
    if (isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array_diff($_SESSION['cart'], [$remove_id]);
    }
    header('Location: /allure_capelli/cart.php');
    exit;
}

if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: /allure_capelli/cart.php');
    exit;
}

// Fetch listings in cart
$cart_items = [];
$subtotal = 0;
$has_unavailable = false;

if (!empty($_SESSION['cart'])) {
    // Sanitize and filter out invalid IDs
    $cart_ids = array_map('intval', $_SESSION['cart']);
    if (!empty($cart_ids)) {
        $in_clause = implode(',', $cart_ids);
        
        // Fetch details of listings in cart
        $stmt = $pdo->query("
            SELECT l.*, u.username AS seller_name, u.user_id AS seller_id
            FROM listings l
            JOIN users u ON l.seller_id = u.user_id
            WHERE l.listing_id IN ($in_clause)
        ");
        $items_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Check if any listing has become unavailable (e.g. sold or deleted)
        foreach ($items_raw as $item) {
            if ($item['status'] !== 'active') {
                $has_unavailable = true;
                $item['is_available'] = false;
            } else {
                $item['is_available'] = true;
                $subtotal += floatval($item['price']);
            }
            $cart_items[] = $item;
        }
    }
}

include 'includes/header.php';
?>

<style>
.cart-page { background: #faf7ff; min-height: 100vh; padding: 60px 0; }
.cart-title { font-size: 38px; font-weight: 800; color: #4B1D66; margin-bottom: 40px; }
.card-premium { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px rgba(107,45,139,.05); border: 1px solid #E9D8FD; }
.cart-item { display: flex; align-items: center; padding: 20px 0; border-bottom: 1.5px solid #F3E8FF; gap: 20px; }
.cart-item:last-child { border-bottom: none; }
.cart-img { width: 100px; height: 100px; object-fit: cover; border-radius: 16px; border: 1.5px solid #E9D8FD; }
.cart-details { flex-grow: 1; }
.cart-details h4 { font-weight: 700; color: #1B1B1B; margin-bottom: 6px; font-size: 18px; }
.cart-details h4 a { text-decoration: none; color: inherit; transition: .2s; }
.cart-details h4 a:hover { color: #6B2D8B; }
.cart-seller { font-size: 13px; color: #888; }
.cart-seller a { color: #6B2D8B; text-decoration: none; font-weight: 600; }
.cart-price { font-size: 20px; font-weight: 800; color: #6B2D8B; }
.btn-remove { color: #ef4444; background: none; border: none; font-size: 20px; cursor: pointer; transition: .2s; padding: 5px; }
.btn-remove:hover { color: #dc2626; transform: scale(1.1); }
.summary-title { font-size: 22px; font-weight: 800; color: #4B1D66; margin-bottom: 20px; border-bottom: 1.5px solid #F3E8FF; padding-bottom: 12px; }
.summary-row { display: flex; justify-content: space-between; font-size: 16px; margin-bottom: 12px; color: #555; }
.summary-row.total { font-weight: 800; color: #4B1D66; font-size: 22px; border-top: 1.5px solid #F3E8FF; padding-top: 15px; margin-top: 15px; }
.btn-checkout { background: linear-gradient(135deg, #4B1D66, #6B2D8B); color: white !important; border: none; padding: 15px; border-radius: 14px; font-weight: 700; width: 100%; font-size: 16px; text-decoration: none; text-align: center; display: block; transition: .3s; }
.btn-checkout:hover { opacity: .92; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(107,45,139,0.2); }
.btn-clear { background: none; border: 1.5px solid #E9D8FD; color: #6B2D8B; padding: 10px 20px; border-radius: 12px; font-weight: 600; text-decoration: none; transition: .2s; font-size: 14px; }
.btn-clear:hover { background: #fee2e2; border-color: #fecaca; color: #ef4444; }
.empty-cart-box { text-align: center; padding: 80px 40px; background: white; border-radius: 28px; box-shadow: 0 10px 30px rgba(107,45,139,.05); border: 1px solid #E9D8FD; }
.empty-cart-box i { font-size: 72px; color: #C084FC; display: block; margin-bottom: 25px; }
.empty-cart-box h3 { font-size: 28px; font-weight: 800; color: #4B1D66; margin-bottom: 10px; }
.empty-cart-box p { color: #777; margin-bottom: 30px; }
.btn-browse { background: linear-gradient(135deg, #4B1D66, #6B2D8B); color: white; padding: 14px 30px; border-radius: 12px; font-weight: 700; text-decoration: none; transition: .2s; }
.btn-browse:hover { opacity: .9; color: white; }
.badge-unavailable { background: #fee2e2; color: #ef4444; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 6px; display: inline-block; margin-top: 5px; }
</style>

<div class="cart-page">
<div class="container">
    <h1 class="cart-title"><i class="bi bi-cart3 me-2"></i> Shopping Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart-box">
            <i class="bi bi-cart-x"></i>
            <h3>Your Cart is Empty</h3>
            <p>You haven't added any luxury hair pieces or styling accessories to your cart yet.</p>
            <a href="/allure_capelli/listings.php" class="btn-browse">Explore Wigs & Bundles</a>
        </div>
    <?php else: ?>
        <?php if ($has_unavailable): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert" style="border-radius:12px; margin-bottom:30px;">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Some items in your cart have been sold and cannot be checked out. Please remove them to proceed.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; float:right; font-size:18px;"><i class="bi bi-x"></i></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Side: Cart Items -->
            <div class="col-lg-8">
                <div class="card-premium">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1.5px solid #F3E8FF; padding-bottom:15px;">
                        <h4 style="font-weight:800; color:#4B1D66; margin:0;">Items Overview</h4>
                        <a href="/allure_capelli/cart.php?clear=1" class="btn-clear" onclick="return confirm('Are you sure you want to clear your cart?')">
                            <i class="bi bi-trash3 me-1"></i> Clear Cart
                        </a>
                    </div>
                    
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($item['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                 class="cart-img"
                                 onerror="this.src='/allure_capelli/images/default-product.jpg'">
                            
                            <div class="cart-details">
                                <h4>
                                    <a href="/allure_capelli/listing_details.php?id=<?php echo $item['listing_id']; ?>">
                                        <?php echo htmlspecialchars($item['title']); ?>
                                    </a>
                                </h4>
                                <div class="cart-seller">
                                    Seller: <a href="/allure_capelli/profile.php?id=<?php echo $item['seller_id']; ?>">@<?php echo htmlspecialchars($item['seller_name']); ?></a>
                                </div>
                                <?php if (!$item['is_available']): ?>
                                    <span class="badge-unavailable">
                                        <i class="bi bi-x-circle-fill me-1"></i> Sold Out
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div style="text-align:right;">
                                <div class="cart-price <?php echo !$item['is_available'] ? 'text-decoration-line-through text-muted' : ''; ?>">
                                    R<?php echo number_format($item['price'], 2); ?>
                                </div>
                                <a href="/allure_capelli/cart.php?remove=<?php echo $item['listing_id']; ?>" class="btn-remove" title="Remove from Cart">
                                    <i class="bi bi-trash3-fill"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right Side: Order Summary -->
            <div class="col-lg-4">
                <div class="card-premium" style="position: sticky; top: 100px;">
                    <h3 class="summary-title">Summary</h3>
                    
                    <div class="summary-row">
                        <span>Items Count</span>
                        <span><?php echo count($cart_items); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>R<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Secure Shipping</span>
                        <span class="text-success" style="font-weight:600;">FREE</span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total (ZAR)</span>
                        <span>R<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div class="mt-4">
                        <?php if ($has_unavailable): ?>
                            <button class="btn-checkout" style="background:#ccc; cursor:not-allowed;" disabled>
                                <i class="bi bi-shield-lock-fill me-2"></i> Resolve Errors to Pay
                            </button>
                        <?php else: ?>
                            <a href="/allure_capelli/checkout.php" class="btn-checkout">
                                <i class="bi bi-shield-lock-fill me-2"></i> Proceed to Checkout
                            </a>
                        <?php endif; ?>
                    </div>
                    <p style="text-align: center; color: #888; font-size: 12px; margin-top: 15px; margin-bottom: 0;">
                        <i class="bi bi-shield-lock text-success"></i> Pay securely using Credit Card or EFT.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
</div>

<?php include 'includes/footer.php'; ?>

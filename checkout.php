<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$page_title = 'Secure Checkout';

$listing_id = intval($_GET['id'] ?? 0);
$checkout_listings = [];
$is_cart_checkout = false;

if ($listing_id > 0) {
    // Single Item Checkout
    $stmt = $pdo->prepare("
        SELECT l.*, u.username AS seller_name, u.user_id AS seller_id
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        WHERE l.listing_id = ? AND l.status = 'active'
    ");
    $stmt->execute([$listing_id]);
    $listing = $stmt->fetch();
    if (!$listing) {
        header('Location: /allure_capelli/listings.php');
        exit;
    }
    $checkout_listings[] = $listing;
} else {
    // Cart Checkout
    $is_cart_checkout = true;
    if (empty($_SESSION['cart'])) {
        header('Location: /allure_capelli/cart.php');
        exit;
    }
    $cart_ids = array_map('intval', $_SESSION['cart']);
    if (empty($cart_ids)) {
        header('Location: /allure_capelli/cart.php');
        exit;
    }
    $in_clause = implode(',', $cart_ids);
    $stmt = $pdo->query("
        SELECT l.*, u.username AS seller_name, u.user_id AS seller_id
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        WHERE l.listing_id IN ($in_clause) AND l.status = 'active'
    ");
    $checkout_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($checkout_listings)) {
        header('Location: /allure_capelli/cart.php');
        exit;
    }
}

// Calculate totals
$total_price = 0;
foreach ($checkout_listings as $cl) {
    $total_price += floatval($cl['price']);
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay'])) {
    $shipping_name = trim($_POST['shipping_name'] ?? '');
    $shipping_phone = trim($_POST['shipping_phone'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $shipping_zip = trim($_POST['shipping_zip'] ?? '');

    if (empty($shipping_name)) $errors[] = 'Recipient name is required.';
    if (empty($shipping_phone)) $errors[] = 'Phone number is required.';
    if (empty($shipping_address)) $errors[] = 'Delivery address is required.';
    if (empty($shipping_zip)) $errors[] = 'Postal Code is required.';

    if (empty($errors)) {
        // Fetch buyer email and username
        $user_stmt = $pdo->prepare("SELECT email, username FROM users WHERE user_id = ?");
        $user_stmt->execute([$_SESSION['user_id']]);
        $buyer = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Ensure buyer email and username are not empty for PayFast processing
        $buyer_email = !empty($buyer['email']) ? $buyer['email'] : 'buyer@allurecapelli.co.za';
        $buyer_username = !empty($buyer['username']) ? $buyer['username'] : 'Buyer';

        $pdo->beginTransaction();
        try {
            $order_refs = [];
            foreach ($checkout_listings as $item) {
                // Generate a unique order ref
                $ref_number = 'AC-' . strtoupper(bin2hex(random_bytes(4)));
                $order_refs[] = $ref_number;
                
                // Create order in db with shipping info and 'pending' status
                $order_stmt = $pdo->prepare("
                    INSERT INTO orders (buyer_id, seller_id, listing_id, amount, ref_number, status, shipping_name, shipping_phone, shipping_address, shipping_zip, created_at)
                    VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, NOW())
                ");
                $order_stmt->execute([
                    $_SESSION['user_id'],
                    $item['seller_id'],
                    $item['listing_id'],
                    $item['price'],
                    $ref_number,
                    $shipping_name,
                    $shipping_phone,
                    $shipping_address,
                    $shipping_zip
                ]);
            }
            
            $pdo->commit();

            // Load merchant config options with local fallbacks in case includes/db.php on server is not updated yet
            $merchant_id = defined('PAYFAST_MERCHANT_ID') ? PAYFAST_MERCHANT_ID : '10000100';
            $merchant_key = defined('PAYFAST_MERCHANT_KEY') ? PAYFAST_MERCHANT_KEY : '46f0cd694581a';
            $is_sandbox = defined('PAYFAST_SANDBOX') ? PAYFAST_SANDBOX : true;
            $passphrase = (defined('PAYFAST_PASSPHRASE') && PAYFAST_PASSPHRASE !== '') ? PAYFAST_PASSPHRASE : ($is_sandbox ? 'jt7NOE43FZPn' : '');

            // Dynamically construct return, cancel, and notify URLs
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $domainName = $_SERVER['HTTP_HOST'];
            $base_url = $protocol . $domainName . '/allure_capelli/';

            $return_url = $base_url . 'payment_success.php';
            $cancel_url = $base_url . 'checkout.php';
            if (!$is_cart_checkout) {
                $cancel_url .= '?id=' . $listing_id;
            }
            $notify_url = $base_url . 'payment_notify.php';

            // PayFast standard POST variables
            $payfast_url = $is_sandbox ? 'https://sandbox.payfast.co.za/eng/process' : 'https://www.payfast.co.za/eng/process';
            
            $item_titles = [];
            foreach ($checkout_listings as $item) {
                $item_titles[] = $item['title'];
            }
            $item_name_str = 'Allure Capelli: ' . implode(', ', $item_titles);
            if (strlen($item_name_str) > 100) {
                $item_name_str = substr($item_name_str, 0, 97) . '...';
            }

            // Define fields in the EXACT order defined in PayFast documentation (do NOT use ksort)
            $pf_data = [
                'merchant_id' => $merchant_id,
                'merchant_key' => $merchant_key,
                'return_url' => $return_url,
                'cancel_url' => $cancel_url,
                'notify_url' => $notify_url,
                'name_first' => $buyer_username,
                'email_address' => $buyer_email,
                'm_payment_id' => $order_refs[0], // First order ref as unique transaction ID
                'amount' => number_format($total_price, 2, '.', ''),
                'item_name' => $item_name_str,
                'custom_str1' => implode(',', $order_refs) // Store all order references comma-separated
            ];

            // Uppercase hex percent-encoding function required by PayFast signature algorithm
            if (!function_exists('payfast_urlencode')) {
                function payfast_urlencode($str) {
                    return preg_replace_callback('/%[0-9a-f]{2}/', function($matches) {
                        return strtoupper($matches[0]);
                    }, urlencode(trim($str)));
                }
            }

            // Generate signature string in the correct parameter order
            $pf_output = '';
            foreach ($pf_data as $k => $val) {
                if ($val !== '') {
                    $pf_output .= $k . '=' . payfast_urlencode($val) . '&';
                }
            }
            $getString = substr($pf_output, 0, -1);
            if ($passphrase !== '') {
                $getString .= '&passphrase=' . payfast_urlencode($passphrase);
            }
            $signature = md5($getString);
            $pf_data['signature'] = $signature;

            // Output auto-submitting form to PayFast
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Redirecting to PayFast...</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
                <style>
                    body {
                        background: #faf7ff;
                        font-family: 'Inter', sans-serif;
                        min-height: 100vh;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .redirect-card {
                        background: white;
                        border-radius: 24px;
                        box-shadow: 0 10px 45px rgba(107, 45, 139, 0.08);
                        padding: 50px 40px;
                        text-align: center;
                        max-width: 480px;
                        border: 1px solid #E9D8FD;
                    }
                    .spinner-purple {
                        color: #6B2D8B;
                        width: 3rem;
                        height: 3rem;
                    }
                    .logo-text {
                        font-size: 24px;
                        font-weight: 800;
                        color: #4B1D66;
                        margin-bottom: 20px;
                    }
                    .info-text {
                        color: #666;
                        font-size: 15px;
                        margin-top: 15px;
                    }
                </style>
            </head>
            <body>
                <div class="redirect-card">
                    <div class="logo-text">Allure Capelli</div>
                    <div class="spinner-border spinner-purple mb-4" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h4>Secure Checkout</h4>
                    <p class="info-text">We are redirecting you to PayFast to complete your payment securely. Please do not close this window or click back.</p>
                    
                    <form id="payfast_form" action="<?php echo htmlspecialchars($payfast_url); ?>" method="POST">
                        <?php foreach ($pf_data as $name => $value): ?>
                            <input type="hidden" name="<?php echo htmlspecialchars($name); ?>" value="<?php echo htmlspecialchars($value); ?>">
                        <?php endforeach; ?>
                    </form>
                </div>
                <script>
                    window.onload = function() {
                        document.getElementById('payfast_form').submit();
                    };
                </script>
            </body>
            </html>
            <?php
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Transaction failed: ' . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<style>
.checkout-page { background: #faf7ff; min-height: 100vh; padding: 60px 0; }
.checkout-title { font-size: 36px; font-weight: 800; color: #4B1D66; text-align: center; margin-bottom: 40px; }
.card-premium { background: white; border-radius: 24px; padding: 35px; box-shadow: 0 10px 30px rgba(107,45,139,.05); border: 1px solid #E9D8FD; margin-bottom: 30px; }
.card-premium h3 { font-size: 22px; font-weight: 800; color: #4B1D66; margin-bottom: 25px; border-bottom: 1.5px solid #F3E8FF; padding-bottom: 12px; }
.form-label { font-weight: 600; color: #4B1D66; margin-bottom: 8px; font-size: 14px; }
.form-control { border-radius: 12px !important; border: 1.5px solid #E9D8FD !important; padding: 12px 16px !important; font-size: 15px; }
.form-control:focus { border-color: #6B2D8B !important; box-shadow: 0 0 0 4px rgba(107,45,139,.1) !important; outline: none; }
.btn-pay { background: linear-gradient(135deg, #4B1D66, #6B2D8B); color: white; border: none; padding: 16px; border-radius: 14px; font-weight: 700; width: 100%; font-size: 17px; cursor: pointer; transition: .3s; }
.btn-pay:hover { opacity: .92; transform: translateY(-2px); color: white; }
.product-summary { display: flex; gap: 20px; align-items: center; }
.product-img { width: 90px; height: 90px; object-fit: cover; border-radius: 16px; border: 1.5px solid #E9D8FD; }
.product-details h4 { font-weight: 700; color: #1B1B1B; margin-bottom: 6px; font-size: 18px; }
.product-price { color: #6B2D8B; font-weight: 800; font-size: 20px; }
.price-row { display: flex; justify-content: space-between; font-size: 16px; margin-bottom: 12px; color: #555; }
.price-row.total { font-weight: 800; color: #4B1D66; font-size: 22px; border-top: 1.5px solid #F3E8FF; padding-top: 15px; margin-top: 15px; }
.alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 12px; padding: 15px 20px; margin-bottom: 25px; }
.card-input-group { position: relative; }
.card-input-group i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #9C4DCC; font-size: 18px; }
</style>

<div class="checkout-page">
<div class="container">
    <h1 class="checkout-title"><i class="bi bi-shield-check text-success"></i> Secure Checkout</h1>

    <?php if ($errors): ?>
        <div class="alert-error">
            <?php foreach ($errors as $e): ?>
                <div><i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
        <div class="row g-4">
            
            <!-- LEFT: Shipping & Payment Details -->
            <div class="col-lg-7">
                
                <!-- Shipping Info -->
                <div class="card-premium">
                    <h3><i class="bi bi-truck me-2"></i> Delivery Information</h3>
                    <div class="mb-3">
                        <label class="form-label">Recipient Full Name *</label>
                        <input type="text" name="shipping_name" class="form-control" placeholder="e.g. Lerato Khoza" required
                            value="<?php echo htmlspecialchars($_POST['shipping_name'] ?? ''); ?>">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" name="shipping_phone" class="form-control" placeholder="e.g. 0821234567" required
                                value="<?php echo htmlspecialchars($_POST['shipping_phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Postal Code *</label>
                            <input type="text" name="shipping_zip" class="form-control" placeholder="e.g. 2001" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Delivery Address *</label>
                        <textarea name="shipping_address" class="form-control" rows="3" placeholder="Street Address, Suburb, City, Province" required><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card-premium">
                    <h3><i class="bi bi-shield-lock-fill me-2 text-success"></i> Secure Payment</h3>
                    <p style="color: #666; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">
                        You will be redirected to the secure PayFast payment portal to complete your order. 
                        PayFast supports multiple safe and trusted payment options:
                    </p>
                    <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                        <span class="badge bg-light text-dark p-2 border" style="font-size: 13px;"><i class="bi bi-credit-card me-1 text-primary"></i> Credit / Debit Card</span>
                        <span class="badge bg-light text-dark p-2 border" style="font-size: 13px;"><i class="bi bi-bank me-1 text-success"></i> Instant EFT</span>
                        <span class="badge bg-light text-dark p-2 border" style="font-size: 13px;"><i class="bi bi-phone me-1 text-warning"></i> Masterpass / SnapScan</span>
                    </div>
                </div>

            </div>

            <!-- RIGHT: Product Summary & Total -->
            <div class="col-lg-5">
                <div class="card-premium" style="position: sticky; top: 100px;">
                    <h3>Order Summary</h3>
                    
                    <div style="max-height: 240px; overflow-y: auto; margin-bottom: 20px; border-bottom: 1.5px solid #F3E8FF; padding-bottom: 10px;">
                        <?php foreach ($checkout_listings as $item): ?>
                            <div class="product-summary mb-3" style="display: flex; gap: 15px; align-items: center;">
                                <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($item['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                     class="product-img"
                                     style="width: 70px; height: 70px; object-fit: cover; border-radius: 12px; border: 1.5px solid #E9D8FD;"
                                     onerror="this.src='/allure_capelli/images/default-product.jpg'">
                                <div class="product-details" style="flex:1;">
                                    <h4 style="font-size: 15px; font-weight: 700; color: #1B1B1B; margin-bottom: 3px;"><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <div class="product-price" style="color: #6B2D8B; font-weight: 800; font-size: 16px;">R<?php echo number_format($item['price'], 2); ?></div>
                                    <small style="color: #777; font-size: 12px;">Seller: @<?php echo htmlspecialchars($item['seller_name']); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="price-row">
                        <span>Subtotal</span>
                        <span>R<?php echo number_format($total_price, 2); ?></span>
                    </div>
                    <div class="price-row">
                        <span>Secure Delivery</span>
                        <span class="text-success">FREE</span>
                    </div>
                    <div class="price-row total">
                        <span>Total (ZAR)</span>
                        <span>R<?php echo number_format($total_price, 2); ?></span>
                    </div>

                    <button type="submit" name="pay" class="btn-pay mt-4">
                        <i class="bi bi-shield-check me-2"></i> Proceed to PayFast
                    </button>
                    <p style="text-align: center; color: #888; font-size: 12px; margin-top: 15px; margin-bottom: 0;">
                        <i class="bi bi-shield-lock-fill text-success"></i> Your transaction is encrypted and secure.
                    </p>
                </div>
            </div>

        </div>
    </form>
</div>
</div>

<!-- No payment JS required as PayFast handles processing securely -->

<?php include 'includes/footer.php'; ?>

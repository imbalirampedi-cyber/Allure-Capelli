<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Listing Details';

$id = intval($_GET['id'] ?? 0);
if(!$id){ header('Location: /allure_capelli/listings.php'); exit; }

// Add to Cart handler
if (isset($_GET['add_to_cart'])) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (!in_array($id, $_SESSION['cart'])) {
        $_SESSION['cart'][] = $id;
        $_SESSION['cart_success'] = 'Item added to your cart!';
    } else {
        $_SESSION['cart_info'] = 'Item is already in your cart.';
    }
    header("Location: /allure_capelli/listing_details.php?id=" . $id);
    exit;
}

$stmt = $pdo->prepare("
    SELECT l.*, u.username, u.email, u.whatsapp AS seller_whatsapp, u.user_id AS uid
    FROM listings l
    JOIN users u ON l.seller_id = u.user_id
    WHERE l.listing_id = ? AND l.status IN ('active', 'sold')
");
$stmt->execute([$id]);
$listing = $stmt->fetch();

if(!$listing){ header('Location: /allure_capelli/listings.php'); exit; }

$page_title = htmlspecialchars($listing['title']);

// Related listings
$related = $pdo->prepare("
    SELECT l.*, u.username
    FROM listings l
    JOIN users u ON l.seller_id = u.user_id
    WHERE l.category_id = ? AND l.listing_id != ? AND l.status = 'active'
    LIMIT 4
");
$related->execute([$listing['category_id'], $id]);
$related_listings = $related->fetchAll();

// Reviews
$reviews_stmt = $pdo->prepare("
    SELECT r.*, u.username
    FROM reviews r
    JOIN users u ON r.reviewer_id = u.user_id
    JOIN orders o ON r.order_id = o.order_id
    WHERE o.listing_id = ?
    ORDER BY r.created_at DESC
");
$reviews_stmt->execute([$id]);
$reviews = $reviews_stmt->fetchAll();

$avg_rating = 0;
if($reviews){
    $avg_rating = round(array_sum(array_column($reviews,'rating')) / count($reviews), 1);
}

// Check if buyer has a completed, unreviewed order for this listing
$unreviewed_order_id = null;
if (isset($_SESSION['user_id'])) {
    $unreviewed_stmt = $pdo->prepare("
        SELECT o.order_id 
        FROM orders o
        LEFT JOIN reviews r ON o.order_id = r.order_id
        WHERE o.buyer_id = ? AND o.listing_id = ? AND o.status = 'completed' AND r.review_id IS NULL
        LIMIT 1
    ");
    $unreviewed_stmt->execute([$_SESSION['user_id'], $id]);
    $unreviewed_order_id = $unreviewed_stmt->fetchColumn();
}

// Submit review
$review_error = '';
$review_success = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])){
    if(!isset($_SESSION['user_id'])){
        $review_error = 'You must be logged in to leave a review.';
    } elseif($_SESSION['user_id'] == $listing['uid']){
        $review_error = 'You cannot review your own listing.';
    } elseif(!$unreviewed_order_id) {
        $review_error = 'You can only review items you have purchased and completed.';
    } else {
        $rating  = intval($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        
        // Handle photo upload
        $review_image = null;
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === 0) {
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!in_array($_FILES['review_image']['type'], $allowed)) {
                $review_error = 'Only JPG, PNG, WEBP or GIF images are allowed for the review photo.';
            } else {
                $ext = pathinfo($_FILES['review_image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('review_') . '.' . $ext;
                $dest = __DIR__ . '/uploads/' . $filename;
                if (move_uploaded_file($_FILES['review_image']['tmp_name'], $dest)) {
                    $review_image = $filename;
                } else {
                    $review_error = 'Failed to save uploaded photo.';
                }
            }
        }
        
        if (!$review_error) {
            if($rating < 1 || $rating > 5) $review_error = 'Please select a rating.';
            elseif(!$comment) $review_error = 'Please write a comment.';
            else {
                $rs = $pdo->prepare("
                    INSERT INTO reviews (reviewer_id, seller_id, order_id, listing_id, rating, comment, review_image, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $rs->execute([$_SESSION['user_id'], $listing['uid'], $unreviewed_order_id, $id, $rating, $comment, $review_image]);
                header("Location: /allure_capelli/listing_details.php?id=$id#reviews");
                exit;
            }
        }
    }
}

// PayFast config — replace with your real details
define('PAYFAST_MERCHANT_ID',  '10000100');
define('PAYFAST_MERCHANT_KEY', '46f0cd694581a');
define('PAYFAST_URL',          'https://sandbox.payfast.co.za/eng/process');

include 'includes/header.php';
?>

<style>
.detail-page{ background:#faf7ff; padding:60px 0; min-height:100vh; }
.detail-card{
    background:white;
    border-radius:28px;
    box-shadow:0 10px 40px rgba(107,45,139,.1);
    overflow:hidden;
}
.detail-img{
    width:100%;
    height:480px;
    object-fit:cover;
}
.detail-body{ padding:40px; }
.badge-condition{
    background:#f3e8ff;
    color:#6B2D8B;
    border-radius:20px;
    padding:6px 16px;
    font-size:13px;
    font-weight:600;
    display:inline-block;
    margin-bottom:16px;
}
.detail-title{ font-size:34px; font-weight:800; color:#1B1B1B; margin-bottom:10px; }
.detail-price{ font-size:42px; font-weight:800; color:#6B2D8B; margin-bottom:20px; }
.detail-seller{ color:#777; margin-bottom:20px; font-size:15px; }
.detail-desc{ color:#444; line-height:1.9; font-size:16px; margin-bottom:30px; }
.action-btn{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    width:100%;
    padding:16px;
    border-radius:14px;
    font-weight:700;
    font-size:16px;
    cursor:pointer;
    transition:.3s;
    text-decoration:none;
    border:none;
    margin-bottom:14px;
}
.btn-buy{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B,#A855F7);
    color:white;
}
.btn-buy:hover{ opacity:.9; transform:translateY(-2px); color:white; }
.btn-whatsapp{ background:#25D366; color:white; }
.btn-whatsapp:hover{ opacity:.9; transform:translateY(-2px); color:white; }
.btn-message{ background:#f3e8ff; color:#6B2D8B; }
.btn-message:hover{ background:#e9d5ff; color:#4B1D66; }
.seller-card{
    background:#faf7ff;
    border-radius:16px;
    padding:25px;
    margin-top:20px;
}
.seller-card h5{ font-weight:700; color:#4B1D66; margin-bottom:5px; }
/* STARS */
.stars{ color:#f59e0b; font-size:20px; }
.star-input label{ font-size:28px; color:#ddd; cursor:pointer; transition:.2s; }
.star-input input:checked ~ label,
.star-input label:hover,
.star-input label:hover ~ label{ color:#f59e0b; }
.star-input{ display:flex; flex-direction:row-reverse; justify-content:flex-end; }
/* REVIEW CARDS */
.review-card{
    background:white;
    border-radius:16px;
    padding:22px;
    margin-bottom:16px;
    box-shadow:0 4px 15px rgba(0,0,0,.05);
}
/* RELATED */
.related-card{
    background:white;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 6px 20px rgba(0,0,0,.07);
    transition:.3s;
    text-decoration:none;
    color:inherit;
    display:block;
}
.related-card:hover{ transform:translateY(-6px); color:inherit; }
.related-card img{ width:100%; height:200px; object-fit:cover; }
.related-card-body{ padding:16px; }
.related-price{ color:#6B2D8B; font-weight:800; font-size:20px; }
/* MESSAGE MODAL */
.modal-content{ border-radius:20px; border:none; }
.modal-header{ background:linear-gradient(135deg,#4B1D66,#6B2D8B); color:white; border-radius:20px 20px 0 0; border:none; }
.modal-header .btn-close{ filter:invert(1); }
</style>

<div class="detail-page">
<div class="container">

    <?php if (isset($_SESSION['cart_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between" role="alert" style="border-radius:12px; margin-bottom:25px; padding:15px 20px; background:#d1fae5; color:#065f46; border:1px solid #a7f3d0;">
            <div><i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['cart_success']; ?> <a href="/allure_capelli/cart.php" class="alert-link ms-2" style="color:#047857; font-weight:700; text-decoration:underline;">View Cart</a></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; font-size:20px; color:#065f46; cursor:pointer;"><i class="bi bi-x"></i></button>
        </div>
        <?php unset($_SESSION['cart_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['cart_info'])): ?>
        <div class="alert alert-info alert-dismissible fade show d-flex align-items-center justify-content-between" role="alert" style="border-radius:12px; margin-bottom:25px; padding:15px 20px; background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;">
            <div><i class="bi bi-info-circle-fill me-2"></i> <?php echo $_SESSION['cart_info']; ?> <a href="/allure_capelli/cart.php" class="alert-link ms-2" style="color:#0284c7; font-weight:700; text-decoration:underline;">View Cart</a></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; font-size:20px; color:#0369a1; cursor:pointer;"><i class="bi bi-x"></i></button>
        </div>
        <?php unset($_SESSION['cart_info']); ?>
    <?php endif; ?>

    <div class="row g-4">

        <!-- LEFT: IMAGE + DETAILS -->
        <div class="col-lg-8">
            <div class="detail-card">
                <img
                    src="/allure_capelli/uploads/<?php echo htmlspecialchars($listing['image_path']); ?>"
                    alt="<?php echo htmlspecialchars($listing['title']); ?>"
                    class="detail-img"
                    onerror="this.src='/allure_capelli/images/default-product.jpg'"
                >
                <div class="detail-body">
                    <?php if ($listing['status'] === 'sold'): ?>
                        <span class="badge-condition" style="background:#fee2e2; color:#ef4444;"><i class="bi bi-tag-fill me-1"></i>Sold / Unavailable</span>
                    <?php else: ?>
                        <span class="badge-condition"><?php echo htmlspecialchars($listing['condition'] ?? 'New'); ?></span>
                    <?php endif; ?>
                    <h1 class="detail-title"><?php echo htmlspecialchars($listing['title']); ?></h1>
                    <div class="detail-price">R<?php echo number_format($listing['price'], 2); ?></div>
                    <p class="detail-seller">
                        <i class="bi bi-person-circle me-1"></i>
                        Sold by <strong><a href="/allure_capelli/profile.php?id=<?php echo $listing['uid']; ?>" style="color:#6B2D8B;text-decoration:none;">@<?php echo htmlspecialchars($listing['username']); ?></a></strong>
                        &nbsp;|&nbsp;
                        <i class="bi bi-clock me-1"></i>
                        <?php echo date('d M Y', strtotime($listing['created_at'])); ?>
                        <?php if($avg_rating > 0): ?>
                            &nbsp;|&nbsp;
                            <span class="text-warning">★</span> <?php echo $avg_rating; ?>/5
                            (<?php echo count($reviews); ?> review<?php echo count($reviews) != 1 ? 's' : ''; ?>)
                        <?php endif; ?>
                    </p>
                    <p class="detail-desc"><?php echo nl2br(htmlspecialchars($listing['description'])); ?></p>
                </div>
            </div>
        </div>

        <!-- RIGHT: ACTIONS -->
        <div class="col-lg-4">
            <div style="position:sticky;top:100px;">

                <!-- BUY WITH PAYFAST -->
                <div style="background:white;border-radius:20px;padding:30px;box-shadow:0 10px 30px rgba(107,45,139,.1);margin-bottom:20px;">
                    <h5 style="font-weight:700;color:#4B1D66;margin-bottom:20px;">Purchase This Item</h5>

                    <?php if ($listing['status'] === 'sold'): ?>
                        <div class="alert alert-danger text-center mb-0" style="border-radius:14px; font-weight:700;">
                            <i class="bi bi-exclamation-circle-fill me-1"></i> This item has been sold.
                        </div>
                    <?php else: ?>
                        <a href="/allure_capelli/checkout.php?id=<?php echo $id; ?>" class="action-btn btn-buy">
                            <i class="bi bi-bag-check-fill"></i>
                            Buy Now — R<?php echo number_format($listing['price'], 2); ?>
                        </a>

                        <?php if (isset($_SESSION['cart']) && in_array($id, $_SESSION['cart'])): ?>
                            <a href="/allure_capelli/cart.php" class="action-btn btn-message" style="background:#e9d5ff; color:#4B1D66;">
                                <i class="bi bi-cart-check-fill"></i>
                                In Cart — Go to Cart
                            </a>
                        <?php else: ?>
                            <a href="/allure_capelli/listing_details.php?id=<?php echo $id; ?>&add_to_cart=1" class="action-btn btn-message">
                                <i class="bi bi-cart-plus"></i>
                                Add to Cart
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- WHATSAPP -->
                    <?php
                    $wa_number = $listing['whatsapp'] ?? $listing['seller_whatsapp'] ?? '';
                    $wa_number = preg_replace('/\D/','',$wa_number);
                    if(strlen($wa_number) === 10) $wa_number = '27' . ltrim($wa_number,'0');
                    $wa_msg = urlencode("Hi! I'm interested in your listing: {$listing['title']} (R{$listing['price']}) on Allure Capelli.");
                    ?>
                    <?php if($wa_number): ?>
                    <a href="https://wa.me/<?php echo $wa_number; ?>?text=<?php echo $wa_msg; ?>"
                       class="action-btn btn-whatsapp" target="_blank">
                        <i class="bi bi-whatsapp"></i>
                        Chat on WhatsApp
                    </a>
                    <?php endif; ?>

                    <!-- MESSAGE -->
                    <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] != $listing['uid']): ?>
                    <button class="action-btn btn-message" data-bs-toggle="modal" data-bs-target="#msgModal">
                        <i class="bi bi-chat-dots"></i>
                        Send Message
                    </button>
                    <?php elseif(!isset($_SESSION['user_id'])): ?>
                    <a href="/allure_capelli/login.php" class="action-btn btn-message">
                        <i class="bi bi-chat-dots"></i>
                        Login to Message
                    </a>
                    <?php endif; ?>
                </div>

                <!-- SELLER INFO -->
                <div class="seller-card">
                    <h5><i class="bi bi-person-circle me-2"></i><?php echo htmlspecialchars($listing['username']); ?></h5>
                    <p style="color:#777;font-size:14px;margin:0;">Seller on Allure Capelli</p>
                </div>

            </div>
        </div>

    </div>

    <!-- REVIEWS -->
    <div id="reviews" style="margin-top:60px;">
        <h3 style="font-size:32px;font-weight:800;color:#4B1D66;margin-bottom:30px;">
            Reviews
            <?php if($avg_rating > 0): ?>
                <span style="font-size:20px;color:#f59e0b;margin-left:10px;">★ <?php echo $avg_rating; ?></span>
            <?php endif; ?>
        </h3>

        <?php if($reviews): ?>
            <?php foreach($reviews as $r): ?>
                <div class="review-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <strong style="color:#4B1D66;">
                            <a href="/allure_capelli/profile.php?id=<?php echo $r['reviewer_id']; ?>" style="color:#4B1D66; text-decoration:none;">
                                @<?php echo htmlspecialchars($r['username']); ?>
                            </a>
                        </strong>
                        <span class="stars"><?php echo str_repeat('★',$r['rating']) . str_repeat('☆',5-$r['rating']); ?></span>
                    </div>
                    <p style="color:#555;margin:0;"><?php echo htmlspecialchars($r['comment']); ?></p>
                    
                    <?php if (!empty($r['review_image']) && file_exists(__DIR__ . '/uploads/' . $r['review_image'])): ?>
                        <div style="overflow:hidden; border-radius:12px; border:1.5px solid #f3e8ff; max-width:200px; margin:10px 0;">
                            <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($r['review_image']); ?>" 
                                 alt="Reviewed product" 
                                 style="width: 100%; height: 120px; object-fit: cover; cursor: pointer;"
                                 onclick="window.open(this.src, '_blank')">
                        </div>
                    <?php endif; ?>
                    
                    <small style="color:#aaa;"><?php echo date('d M Y', strtotime($r['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#aaa;">No reviews yet. Be the first!</p>
        <?php endif; ?>

        <!-- LEAVE REVIEW -->
        <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] != $listing['uid']): ?>
            <?php if($unreviewed_order_id): ?>
            <div style="background:white;border-radius:20px;padding:35px;margin-top:30px;box-shadow:0 6px 20px rgba(0,0,0,.06);">
                <h5 style="font-weight:700;color:#4B1D66;margin-bottom:20px;">Leave a Review</h5>
                <?php if($review_error): ?>
                    <div class="alert alert-danger"><?php echo $review_error; ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label style="font-weight:600;color:#4B1D66;">Rating</label>
                        <div class="star-input mt-2">
                            <?php for($i=5;$i>=1;$i--): ?>
                            <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" style="display:none;">
                            <label for="star<?php echo $i; ?>">★</label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label style="font-weight:600;color:#4B1D66;">Comment</label>
                        <textarea name="comment" class="form-control mt-1" rows="3" placeholder="Share your experience..."></textarea>
                    </div>
                    <div class="mb-4">
                        <label style="font-weight:600;color:#4B1D66;">Upload Photo (Optional)</label>
                        <input type="file" name="review_image" class="form-control mt-1" accept="image/*">
                        <small style="color:#888; font-size:12px; display:block; margin-top:4px;">Upload a photo of the hair you received.</small>
                    </div>
                    <button type="submit" name="submit_review"
                        style="background:linear-gradient(135deg,#4B1D66,#6B2D8B);color:white;border:none;border-radius:12px;padding:13px 30px;font-weight:700;cursor:pointer;">
                        Submit Review
                    </button>
                </form>
            </div>
            <?php else: ?>
            <div style="background:white;border-radius:20px;padding:25px;margin-top:30px;box-shadow:0 6px 20px rgba(0,0,0,.04);text-align:center;color:#666;">
                <p style="margin:0;"><i class="bi bi-info-circle me-1"></i> You can leave a review after purchasing and completing an order for this item.</p>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- RELATED LISTINGS -->
    <?php if($related_listings): ?>
    <div style="margin-top:70px;">
        <h3 style="font-size:32px;font-weight:800;color:#4B1D66;margin-bottom:30px;">Related Listings</h3>
        <div class="row g-4">
            <?php foreach($related_listings as $r): ?>
            <div class="col-sm-6 col-lg-3">
                <a href="/allure_capelli/listing_details.php?id=<?php echo $r['listing_id']; ?>" class="related-card">
                    <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($r['image_path']); ?>"
                         onerror="this.src='/allure_capelli/images/default-product.jpg'"
                         alt="<?php echo htmlspecialchars($r['title']); ?>">
                    <div class="related-card-body">
                        <div style="font-weight:700;margin-bottom:6px;"><?php echo htmlspecialchars($r['title']); ?></div>
                        <div class="related-price">R<?php echo number_format($r['price'],2); ?></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>

<!-- MESSAGE MODAL -->
<div class="modal fade" id="msgModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-dots me-2"></i>Message <?php echo htmlspecialchars($listing['username']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST" action="/allure_capelli/send_message.php">
                    <input type="hidden" name="receiver_id" value="<?php echo $listing['uid']; ?>">
                    <input type="hidden" name="listing_id"  value="<?php echo $id; ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Your Message</label>
                        <textarea name="message" class="form-control" rows="5"
                            placeholder="Hi! I'm interested in this listing..."></textarea>
                    </div>
                    <button type="submit" class="btn w-100 py-3 fw-bold"
                        style="background:linear-gradient(135deg,#4B1D66,#6B2D8B);color:white;border-radius:12px;">
                        Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
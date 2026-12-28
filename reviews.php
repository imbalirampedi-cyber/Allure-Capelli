<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Customer Reviews';
$errors = [];
$success = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!is_logged_in()) {
        $errors[] = 'You must be logged in to leave a review.';
    } else {
        $order_id = intval($_POST['order_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');

        if (!$order_id) $errors[] = 'Please select a valid order.';
        if ($rating < 1 || $rating > 5) $errors[] = 'Rating must be between 1 and 5.';
        if (empty($comment)) $errors[] = 'Please write a review comment.';

        // Photo Upload Handling
        $review_image = null;
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === 0) {
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!in_array($_FILES['review_image']['type'], $allowed)) {
                $errors[] = 'Only JPG, PNG, WEBP or GIF images are allowed for the product photo.';
            } else {
                $ext = pathinfo($_FILES['review_image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('review_') . '.' . $ext;
                $dest = __DIR__ . '/uploads/' . $filename;
                if (move_uploaded_file($_FILES['review_image']['tmp_name'], $dest)) {
                    $review_image = $filename;
                } else {
                    $errors[] = 'Failed to save uploaded photo. Check permissions.';
                }
            }
        }

        if (empty($errors)) {
            // Verify order belongs to buyer and is completed
            $stmt = $pdo->prepare("
                SELECT order_id, seller_id, listing_id
                FROM orders 
                WHERE order_id = ? AND buyer_id = ? AND status = 'completed'
            ");
            $stmt->execute([$order_id, $_SESSION['user_id']]);
            $order = $stmt->fetch();

            if (!$order) {
                $errors[] = 'Invalid order or order is not completed yet.';
            } else {
                // Check if already reviewed
                $chk = $pdo->prepare("SELECT review_id FROM reviews WHERE order_id = ?");
                $chk->execute([$order_id]);
                if ($chk->fetch()) {
                    $errors[] = 'You have already reviewed this order.';
                } else {
                    // Insert review with review_image and listing_id
                    $ins = $pdo->prepare("
                        INSERT INTO reviews (reviewer_id, seller_id, order_id, listing_id, rating, comment, review_image, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $ins->execute([
                        $_SESSION['user_id'],
                        $order['seller_id'],
                        $order_id,
                        $order['listing_id'],
                        $rating,
                        $comment,
                        $review_image
                    ]);
                    $success = 'Thank you! Your review has been published.';
                }
            }
        }
    }
}

// Fetch unreviewed orders for current user
$unreviewed_orders = [];
if (is_logged_in()) {
    $stmt = $pdo->prepare("
        SELECT o.order_id, o.ref_number, l.title, u.username AS seller_name
        FROM orders o
        JOIN listings l ON o.listing_id = l.listing_id
        JOIN users u ON o.seller_id = u.user_id
        LEFT JOIN reviews r ON o.order_id = r.order_id
        WHERE o.buyer_id = ? AND o.status = 'completed' AND r.review_id IS NULL
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $unreviewed_orders = $stmt->fetchAll();
}

// Fetch all reviews
$all_reviews = $pdo->query("
    SELECT r.*, u1.username AS reviewer_name, u2.username AS seller_name, l.title AS listing_title
    FROM reviews r
    JOIN users u1 ON r.reviewer_id = u1.user_id
    JOIN users u2 ON r.seller_id = u2.user_id
    JOIN orders o ON r.order_id = o.order_id
    JOIN listings l ON o.listing_id = l.listing_id
    ORDER BY r.created_at DESC
")->fetchAll();

include 'includes/header.php';
?>

<style>
.reviews-page { background: #faf7ff; min-height: 100vh; padding: 60px 0; }
.reviews-title-section { text-align: center; margin-bottom: 50px; }
.reviews-title-section h1 { font-size: 46px; font-weight: 800; color: #4B1D66; margin-bottom: 12px; }
.reviews-title-section p { color: #777; font-size: 16px; max-width: 600px; margin: auto; }
.card-premium { background: white; border-radius: 24px; padding: 40px; box-shadow: 0 10px 30px rgba(107,45,139,.05); border: 1px solid #E9D8FD; margin-bottom: 40px; }
.card-premium h2 { font-size: 26px; font-weight: 800; color: #4B1D66; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
.form-label { font-weight: 600; color: #4B1D66; margin-bottom: 8px; font-size: 14px; }
.form-control, .form-select { border-radius: 12px !important; border: 1.5px solid #E9D8FD !important; padding: 12px 16px !important; font-size: 15px; transition: 0.3s; }
.form-control:focus, .form-select:focus { border-color: #6B2D8B !important; box-shadow: 0 0 0 4px rgba(107,45,139,.1) !important; outline: none; }
.btn-submit { background: linear-gradient(135deg, #4B1D66, #6B2D8B); color: white; border: none; padding: 14px 28px; border-radius: 12px; font-weight: 700; transition: .3s; font-size: 15px; cursor: pointer; }
.btn-submit:hover { opacity: .92; transform: translateY(-2px); color: white; }
.reviews-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px; }
.review-card { background: white; border-radius: 22px; padding: 28px; box-shadow: 0 10px 30px rgba(107,45,139,.03); border: 1px solid #f3e8ff; transition: .3s; display: flex; flex-direction: column; justify-content: space-between; }
.review-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(107,45,139,.08); }
.stars { color: #F3D27A; font-size: 17px; margin-bottom: 15px; }
.review-author { font-size: 14px; color: #666; margin-bottom: 12px; }
.review-author strong { color: #4B1D66; font-weight: 700; }
.review-comment { font-size: 15px; line-height: 1.7; color: #333; font-style: italic; margin-bottom: 15px; flex-grow: 1; }
.review-meta { font-size: 12px; color: #aaa; margin-top: 15px; border-top: 1px solid #f3e8ff; padding-top: 12px; display: flex; justify-content: space-between; font-weight: 500; }
.review-meta span.order-ref { color: #9C4DCC; }
.alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 12px; padding: 15px 20px; font-weight: 500; }
.alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 12px; padding: 15px 20px; }
</style>

<div class="reviews-page">
<div class="container">

    <div class="reviews-title-section">
        <h1>Customer Reviews</h1>
        <p>Real feedback from beautiful buyers and hair extensions lovers across South Africa.</p>
    </div>

    <!-- SUBMIT REVIEW FORM -->
    <?php if (is_logged_in() && !empty($unreviewed_orders)): ?>
        <div class="card-premium">
            <h2><i class="bi bi-star-fill text-warning"></i> Share Your Feedback</h2>
            <p style="color: #666; font-size: 15px; margin-bottom: 25px;">You have successfully completed purchases! Leave a review to help other buyers on the marketplace.</p>

            <?php if ($success): ?>
                <div class="alert-success mb-4"><i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="alert-error mb-4">
                    <?php foreach ($errors as $e): ?>
                        <div><i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($e); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Select Your Completed Order *</label>
                        <select name="order_id" class="form-select" required>
                            <option value="">Choose an order...</option>
                            <?php foreach ($unreviewed_orders as $ord): ?>
                                <option value="<?php echo $ord['order_id']; ?>">
                                    <?php echo htmlspecialchars($ord['title']); ?> (Order: <?php echo htmlspecialchars($ord['ref_number']); ?>) - Seller: @<?php echo htmlspecialchars($ord['seller_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Your Rating *</label>
                        <select name="rating" class="form-select" required>
                            <option value="5">5 Stars - Excellent</option>
                            <option value="4">4 Stars - Very Good</option>
                            <option value="3">3 Stars - Good</option>
                            <option value="2">2 Stars - Fair</option>
                            <option value="1">1 Star - Poor</option>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Review Comment *</label>
                    <textarea name="comment" class="form-control" rows="4" placeholder="How was the hair? The packaging? The seller response?" required></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label">Upload a photo of the product you received (Optional)</label>
                    <input type="file" name="review_image" class="form-control" accept="image/*">
                    <small style="color: #777; font-size: 13px; margin-top: 5px; display: block;">Sharing a real photo of the hair helps other buyers see the texture and quality!</small>
                </div>
                <button type="submit" name="submit_review" class="btn-submit"><i class="bi bi-send me-2"></i>Publish Review</button>
            </form>
        </div>
    <?php elseif ($success): ?>
        <div class="card-premium">
            <div class="alert-success"><i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <!-- LIST OF REVIEWS -->
    <div class="card-premium">
        <h2><i class="bi bi-chat-left-heart-fill" style="color: #6B2D8B;"></i> Recent Reviews</h2>
        <?php if (!empty($all_reviews)): ?>
            <div class="reviews-grid">
                <?php foreach ($all_reviews as $rev): ?>
                    <div class="review-card">
                        <div>
                            <!-- Stars -->
                            <div class="stars">
                                <?php
                                $r = intval($rev['rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $r) {
                                        echo '<i class="bi bi-star-fill"></i>';
                                    } else {
                                        echo '<i class="bi bi-star"></i>';
                                    }
                                }
                                ?>
                            </div>
                            
                            <!-- Comment -->
                            <p class="review-comment">"<?php echo htmlspecialchars($rev['comment']); ?>"</p>

                            <!-- Review Image -->
                            <?php if (!empty($rev['review_image']) && file_exists(__DIR__ . '/uploads/' . $rev['review_image'])): ?>
                                <div class="review-image-container mb-3" style="overflow:hidden; border-radius:14px; border:1.5px solid #f3e8ff;">
                                    <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($rev['review_image']); ?>" 
                                         alt="Product received" 
                                         style="width: 100%; height: 180px; object-fit: cover; cursor: pointer; transition: 0.3s;"
                                         onclick="window.open(this.src, '_blank')">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <!-- Author & Target -->
                            <div class="review-author">
                                Buyer <strong><a href="/allure_capelli/profile.php?id=<?php echo $rev['reviewer_id']; ?>" style="color:#6B2D8B; text-decoration:none;">@<?php echo htmlspecialchars($rev['reviewer_name']); ?></a></strong> reviewed 
                                Seller <strong><a href="/allure_capelli/profile.php?id=<?php echo $rev['seller_id']; ?>" style="color:#6B2D8B; text-decoration:none;">@<?php echo htmlspecialchars($rev['seller_name']); ?></a></strong>
                            </div>
                            
                            <!-- Meta Info -->
                            <div class="review-meta">
                                <span class="order-ref"><?php echo htmlspecialchars($rev['listing_title']); ?></span>
                                <span><?php echo date('d M Y', strtotime($rev['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #999; font-size: 16px; padding: 40px 0;">No customer reviews have been published yet.</p>
        <?php endif; ?>
    </div>

</div>
</div>

<?php include 'includes/footer.php'; ?>

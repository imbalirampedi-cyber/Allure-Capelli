<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Profile';

$profile_id = intval($_GET['id'] ?? 0);
if(!$profile_id){ header('Location: /allure_capelli/index.php'); exit; }

$user = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user->execute([$profile_id]);
$profile = $user->fetch();
if(!$profile){ header('Location: /allure_capelli/index.php'); exit; }

$page_title = htmlspecialchars($profile['username']) . "'s Profile";

// Handle Profile Updates
$edit_errors = [];
$edit_success = '';
$is_own_profile = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $profile['user_id'];

if ($is_own_profile && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $bio = trim($_POST['bio'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $profile_image = $profile['profile_image'];
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($_FILES['profile_image']['type'], $allowed)) {
            $edit_errors[] = 'Only JPG, PNG, WEBP or GIF images are allowed for the avatar.';
        } else {
            $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('avatar_') . '.' . $ext;
            $dest = __DIR__ . '/uploads/' . $filename;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest)) {
                $profile_image = $filename;
            } else {
                $edit_errors[] = 'Failed to save avatar image.';
            }
        }
    }
    
    if (empty($edit_errors)) {
        $upd = $pdo->prepare("UPDATE users SET bio = ?, whatsapp = ?, profile_image = ? WHERE user_id = ?");
        $upd->execute([$bio, $whatsapp, $profile_image, $profile_id]);
        $edit_success = 'Profile updated successfully!';
        
        // Reload profile details
        $user->execute([$profile_id]);
        $profile = $user->fetch();
    }
}

// 1. STATS & DATA FOR SELLERS/ADMINS
$listings = $pdo->prepare("
    SELECT * FROM listings
    WHERE seller_id = ? AND status = 'active'
    ORDER BY created_at DESC
");
$listings->execute([$profile_id]);
$user_listings = $listings->fetchAll();

$reviews_received_stmt = $pdo->prepare("
    SELECT r.*, u.username AS reviewer_name, l.title AS listing_title
    FROM reviews r
    JOIN users u ON u.user_id = r.reviewer_id
    JOIN orders o ON o.order_id = r.order_id
    JOIN listings l ON l.listing_id = o.listing_id
    WHERE r.seller_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$reviews_received_stmt->execute([$profile_id]);
$user_reviews = $reviews_received_stmt->fetchAll();

$avg = 0;
if($user_reviews){
    $avg = round(array_sum(array_column($user_reviews,'rating')) / count($user_reviews), 1);
}

// 2. STATS & DATA FOR BUYERS
$purchases_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id = ? AND status = 'completed'");
$purchases_stmt->execute([$profile_id]);
$num_purchases = $purchases_stmt->fetchColumn();

$reviews_written_stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE reviewer_id = ?");
$reviews_written_stmt->execute([$profile_id]);
$num_reviews_written = $reviews_written_stmt->fetchColumn();

$written_reviews_stmt = $pdo->prepare("
    SELECT r.*, u.username AS seller_name, l.title AS listing_title, r.seller_id AS reviewed_seller_id
    FROM reviews r
    JOIN users u ON u.user_id = r.seller_id
    JOIN orders o ON o.order_id = r.order_id
    JOIN listings l ON l.listing_id = o.listing_id
    WHERE r.reviewer_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$written_reviews_stmt->execute([$profile_id]);
$user_written_reviews = $written_reviews_stmt->fetchAll();

include 'includes/header.php';
?>

<style>
.profile-page{ background:#faf7ff; padding:60px 0; min-height:100vh; }
.profile-hero{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B,#A855F7);
    border-radius:28px;
    padding:50px 40px;
    color:white;
    display:flex;
    align-items:center;
    gap:35px;
    margin-bottom:40px;
    flex-wrap:wrap;
}
.profile-avatar{
    width:110px;
    height:110px;
    border-radius:50%;
    background:rgba(255,255,255,.2);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:48px;
    font-weight:800;
    flex-shrink:0;
    border:4px solid rgba(255,255,255,.3);
}
.profile-name{ font-size:36px; font-weight:800; margin-bottom:8px; }
.profile-meta{ opacity:.85; font-size:15px; }
.stat-pill{
    background:rgba(255,255,255,.15);
    border-radius:12px;
    padding:10px 20px;
    text-align:center;
    margin-top:15px;
}
.stat-pill .num{ font-size:26px; font-weight:800; }
.stat-pill .lbl{ font-size:12px; opacity:.8; }
.section-head{
    font-size:28px;
    font-weight:800;
    color:#4B1D66;
    margin-bottom:25px;
}
.listing-card{
    background:white;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 6px 20px rgba(0,0,0,.06);
    transition:.3s;
    text-decoration:none;
    color:inherit;
    display:block;
}
.listing-card:hover{ transform:translateY(-6px); color:inherit; }
.listing-card img{ width:100%; height:200px; object-fit:cover; }
.listing-card-body{ padding:18px; }
.listing-price{ color:#6B2D8B; font-weight:800; font-size:22px; }
.review-card{
    background:white;
    border-radius:16px;
    padding:22px;
    margin-bottom:16px;
    box-shadow:0 4px 15px rgba(0,0,0,.05);
}
.stars{ color:#f59e0b; }
</style>

<div class="profile-page">
<div class="container">

    <!-- Alerts -->
    <?php if ($edit_success): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between" role="alert" style="border-radius:16px; margin-bottom:30px; padding:15px 20px; font-weight:500; background:#d1fae5; color:#065f46; border:1px solid #a7f3d0;">
            <div><i class="bi bi-check-circle-fill me-2"></i> <?php echo $edit_success; ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; font-size:20px; color:#065f46; cursor:pointer;"><i class="bi bi-x"></i></button>
        </div>
    <?php endif; ?>
    <?php if ($edit_errors): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:16px; margin-bottom:30px; padding:15px 20px;">
            <?php foreach ($edit_errors as $err): ?>
                <div><i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo htmlspecialchars($err); ?></div>
            <?php endforeach; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; float:right; font-size:18px;"><i class="bi bi-x"></i></button>
        </div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="profile-hero">
        <div class="profile-avatar" style="overflow:hidden; display:flex; align-items:center; justify-content:center;">
            <?php if($profile['profile_image'] && $profile['profile_image'] !== 'default.png' && file_exists(__DIR__ . '/uploads/' . $profile['profile_image'])): ?>
                <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($profile['profile_image']); ?>" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <?php echo strtoupper(substr($profile['username'],0,1)); ?>
            <?php endif; ?>
        </div>
        
        <div style="flex:1;">
            <div class="profile-name d-flex align-items-center flex-wrap gap-2">
                <span><?php echo htmlspecialchars($profile['username']); ?></span>
                <span class="badge bg-warning text-dark" style="font-size:12px; font-weight:700; border-radius:20px; padding:5px 12px; text-transform:uppercase;">
                    <?php echo htmlspecialchars($profile['role']); ?>
                </span>
            </div>
            
            <div class="profile-meta">
                <i class="bi bi-calendar3 me-1"></i>
                Member since <?php echo date('F Y', strtotime($profile['created_at'])); ?>
                <?php if ($profile['role'] !== 'buyer' && $avg > 0): ?>
                    &nbsp;·&nbsp;
                    <span style="color:#fbbf24;">★</span> <?php echo $avg; ?> avg rating
                <?php endif; ?>
                <?php if (!empty($profile['whatsapp'])): ?>
                    &nbsp;·&nbsp;
                    <i class="bi bi-whatsapp text-success me-1"></i> <?php echo htmlspecialchars($profile['whatsapp']); ?>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($profile['bio'])): ?>
                <p style="margin-top:12px; margin-bottom:0; font-style:italic; opacity:.9; max-width:600px; line-height:1.6;">
                    "<?php echo htmlspecialchars($profile['bio']); ?>"
                </p>
            <?php endif; ?>
        </div>
        
        <div style="display:flex;flex-direction:column;gap:15px;align-items:flex-end;justify-content:center;">
            <div style="display:flex;gap:16px;flex-wrap:wrap;">
                <?php if ($profile['role'] === 'buyer'): ?>
                    <div class="stat-pill">
                        <div class="num"><?php echo $num_purchases; ?></div>
                        <div class="lbl">Purchases</div>
                    </div>
                    <div class="stat-pill">
                        <div class="num"><?php echo $num_reviews_written; ?></div>
                        <div class="lbl">Reviews Written</div>
                    </div>
                <?php else: ?>
                    <div class="stat-pill">
                        <div class="num"><?php echo count($user_listings); ?></div>
                        <div class="lbl">Listings</div>
                    </div>
                    <div class="stat-pill">
                        <div class="num"><?php echo count($user_reviews); ?></div>
                        <div class="lbl">Reviews</div>
                    </div>
                    <?php if($avg > 0): ?>
                    <div class="stat-pill">
                        <div class="num"><?php echo $avg; ?></div>
                        <div class="lbl">Rating</div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <?php if ($is_own_profile): ?>
                <button onclick="toggleEditForm()" class="btn btn-sm btn-light" style="border-radius:12px; font-weight:700; padding:10px 20px; box-shadow:0 4px 10px rgba(0,0,0,.15); display:inline-flex; align-items:center; gap:8px;">
                    <i class="bi bi-pencil-square"></i> Edit Profile
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- EDIT PROFILE FORM CONTAINER -->
    <?php if ($is_own_profile): ?>
        <div id="editProfileForm" class="card-premium mb-5" style="display:none; transition:0.3s; border-color:#c084fc; background:#faf5ff;">
            <h4 style="font-weight:800; color:#4B1D66; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                <i class="bi bi-person-gear"></i> Account Settings
            </h4>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-4">
                    <div class="col-md-4 text-center">
                        <div class="mb-3" style="width:120px; height:120px; border-radius:50%; overflow:hidden; border:3px solid #6B2D8B; margin:0 auto 15px; display:flex; align-items:center; justify-content:center; background:#f3e8ff;">
                            <?php if($profile['profile_image'] && $profile['profile_image'] !== 'default.png' && file_exists(__DIR__ . '/uploads/' . $profile['profile_image'])): ?>
                                <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($profile['profile_image']); ?>" style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <span style="font-size:42px; font-weight:800; color:#6B2D8B;"><?php echo strtoupper(substr($profile['username'],0,1)); ?></span>
                            <?php endif; ?>
                        </div>
                        <label class="form-label" style="display:block;">Upload Avatar Photo</label>
                        <input type="file" name="profile_image" class="form-control" accept="image/*" style="font-size:13px;">
                    </div>
                    
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label">WhatsApp Number</label>
                            <input type="text" name="whatsapp" class="form-control" placeholder="e.g. 0821234567" value="<?php echo htmlspecialchars($profile['whatsapp'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Profile Bio / Description</label>
                            <textarea name="bio" class="form-control" rows="4" placeholder="Tell the marketplace about yourself, your hair business, styling details..."><?php echo htmlspecialchars($profile['bio'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div style="text-align:right; border-top:1.5px solid #E9D8FD; padding-top:20px; margin-top:20px;">
                    <button type="button" onclick="toggleEditForm()" class="btn btn-outline-secondary me-2" style="border-radius:12px; font-weight:600; padding:10px 22px;">Cancel</button>
                    <button type="submit" name="update_profile" class="btn btn-purple" style="background:#6B2D8B; color:white; border:none; border-radius:12px; font-weight:700; padding:10px 25px; cursor:pointer;">Save Changes</button>
                </div>
            </form>
        </div>
        
        <script>
        function toggleEditForm() {
            var f = document.getElementById('editProfileForm');
            if(f.style.display === 'none') {
                f.style.display = 'block';
                f.scrollIntoView({ behavior: 'smooth' });
            } else {
                f.style.display = 'none';
            }
        }
        </script>
    <?php endif; ?>

    <!-- DYNAMIC BODY CONTENT -->
    <?php if ($profile['role'] === 'buyer'): ?>
        
        <!-- REVIEWS WRITTEN SECTION -->
        <h3 class="section-head">
            <i class="bi bi-chat-left-text me-2"></i>Reviews Written
        </h3>
        
        <?php if($user_written_reviews): ?>
            <?php foreach($user_written_reviews as $r): ?>
                <div class="review-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <div>
                            Reviewed Seller <strong><a href="/allure_capelli/profile.php?id=<?php echo $r['reviewed_seller_id']; ?>" style="color:#6B2D8B; text-decoration:none;">@<?php echo htmlspecialchars($r['seller_name']); ?></a></strong>
                            <span style="color:#aaa;font-size:13px;margin-left:8px;">
                                on "<?php echo htmlspecialchars($r['listing_title']); ?>"
                            </span>
                        </div>
                        <span class="stars"><?php echo str_repeat('★',$r['rating']) . str_repeat('☆',5-$r['rating']); ?></span>
                    </div>
                    
                    <p style="color:#555;margin:0; font-style:italic;">"<?php echo htmlspecialchars($r['comment']); ?>"</p>
                    
                    <?php if (!empty($r['review_image']) && file_exists(__DIR__ . '/uploads/' . $r['review_image'])): ?>
                        <div style="overflow:hidden; border-radius:12px; border:1.5px solid #f3e8ff; max-width: 200px; margin: 10px 0;">
                            <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($r['review_image']); ?>" 
                                 alt="Reviewed product" 
                                 style="width: 100%; height: 120px; object-fit: cover; cursor: pointer;"
                                 onclick="window.open(this.src, '_blank')">
                        </div>
                    <?php endif; ?>
                    
                    <small style="color:#bbb;"><?php echo date('d M Y', strtotime($r['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#aaa;">No reviews written yet.</p>
        <?php endif; ?>
        
    <?php else: ?>
        
        <!-- ACTIVE LISTINGS SECTION -->
        <h3 class="section-head">
            <i class="bi bi-grid me-2"></i>Active Listings
        </h3>
        
        <?php if($user_listings): ?>
            <div class="row g-4 mb-5">
                <?php foreach($user_listings as $l): ?>
                    <div class="col-sm-6 col-lg-3">
                        <a href="/allure_capelli/listing_details.php?id=<?php echo $l['listing_id']; ?>" class="listing-card">
                            <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($l['image_path']); ?>"
                                 onerror="this.src='/allure_capelli/images/default-product.jpg'"
                                 alt="<?php echo htmlspecialchars($l['title']); ?>">
                            <div class="listing-card-body">
                                <div style="font-weight:700;margin-bottom:6px;"><?php echo htmlspecialchars($l['title']); ?></div>
                                <div class="listing-price">R<?php echo number_format($l['price'],2); ?></div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:#aaa;margin-bottom:40px;">No active listings yet.</p>
        <?php endif; ?>

        <!-- REVIEWS RECEIVED SECTION -->
        <h3 class="section-head">
            <i class="bi bi-star me-2"></i>Reviews Received
        </h3>
        
        <?php if($user_reviews): ?>
            <?php foreach($user_reviews as $r): ?>
                <div class="review-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <div>
                            Buyer <strong><a href="/allure_capelli/profile.php?id=<?php echo $r['reviewer_id']; ?>" style="color:#6B2D8B; text-decoration:none;">@<?php echo htmlspecialchars($r['reviewer_name']); ?></a></strong>
                            <span style="color:#aaa;font-size:13px;margin-left:8px;">
                                on "<?php echo htmlspecialchars($r['listing_title']); ?>"
                            </span>
                        </div>
                        <span class="stars"><?php echo str_repeat('★',$r['rating']) . str_repeat('☆',5-$r['rating']); ?></span>
                    </div>
                    
                    <p style="color:#555;margin:0; font-style:italic;">"<?php echo htmlspecialchars($r['comment']); ?>"</p>
                    
                    <?php if (!empty($r['review_image']) && file_exists(__DIR__ . '/uploads/' . $r['review_image'])): ?>
                        <div style="overflow:hidden; border-radius:12px; border:1.5px solid #f3e8ff; max-width: 200px; margin: 10px 0;">
                            <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($r['review_image']); ?>" 
                                 alt="Product received" 
                                 style="width: 100%; height: 120px; object-fit: cover; cursor: pointer;"
                                 onclick="window.open(this.src, '_blank')">
                        </div>
                    <?php endif; ?>
                    
                    <small style="color:#bbb;"><?php echo date('d M Y', strtotime($r['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#aaa;">No reviews received yet.</p>
        <?php endif; ?>
        
    <?php endif; ?>

</div>
</div>

<?php include 'includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Home';

// Categories
try {
    $cats_stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $cats_stmt->fetchAll();
} catch(Exception $e) {
    $categories = [];
}

// Listings
try {
    $listings_stmt = $pdo->query("
        SELECT l.*, u.username
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        WHERE l.status = 'active'
        ORDER BY l.created_at DESC
        LIMIT 8
    ");
    $listings = $listings_stmt->fetchAll();
} catch(Exception $e) {
    $listings = [];
}

// Best Sellers
try {
    $best_sellers_stmt = $pdo->query("
        SELECT l.*, u.username, COALESCE(AVG(r.rating), 5) AS avg_rating, COUNT(r.review_id) AS review_count
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        LEFT JOIN reviews r ON l.listing_id = r.listing_id OR (r.seller_id = l.seller_id AND r.listing_id IS NULL)
        WHERE l.status = 'active'
        GROUP BY l.listing_id
        ORDER BY avg_rating DESC, review_count DESC, l.price DESC
        LIMIT 4
    ");
    $best_sellers = $best_sellers_stmt->fetchAll();
} catch(Exception $e) {
    $best_sellers = [];
}

include 'includes/header.php';
?>

<style>
:root{
    --purple:#6B2D8B;
    --purple-dark:#4B1D66;
    --purple-light:#FBF8FF;
    --purple-mid:#A855F7;
    --text:#1B1B1B;
    --muted:#666;
    --white:#fff;
    --border:rgba(107, 45, 139, 0.08);
    --shadow-sm:0 8px 20px rgba(75, 29, 102, 0.04);
    --shadow-md:0 20px 40px rgba(75, 29, 102, 0.06);
    --shadow-lg:0 30px 60px rgba(75, 29, 102, 0.12);
    --gold:#D4AF37;
    --gold-dark:#AA7C11;
    --gold-light:#FDFBF7;
}
body{ font-family:'Segoe UI',sans-serif; background:radial-gradient(circle at 10% 20%, #FDFBFF 0%, #FAFAFA 90%); color:var(--text); overflow-x:hidden; }
.container-custom{ width:100%; max-width:1300px; margin:auto; padding:0 20px; }
.section{ padding:100px 0; }
.section-title{ text-align:center; margin-bottom:55px; }
.section-title span{ color:var(--purple); font-weight:700; text-transform:uppercase; letter-spacing:2px; font-size:13px; }
.section-title h2{ font-family:'Playfair Display',Georgia,serif; font-size:48px; color:var(--purple-dark); font-weight:800; margin:15px 0; background:linear-gradient(135deg,var(--purple-dark),var(--purple)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.section-title p{ max-width:700px; margin:auto; color:var(--muted); line-height:1.9; font-size:16px; }

/* HERO */
.hero{ position:relative; min-height:100vh; display:flex; align-items:center; justify-content:center; text-align:center; overflow:hidden; }
.hero-video{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; z-index:-2; }
.hero-overlay{ position:absolute; inset:0; background:linear-gradient(rgba(10,10,22,.85),rgba(45,15,65,.85)); z-index:-1; }
.hero-content{ position:relative; z-index:1; max-width:900px; padding:20px; margin:auto; }
.hero-badge{ display:inline-block; padding:12px 24px; border-radius:50px; background:rgba(255,255,255,.1); backdrop-filter:blur(12px); border:1px solid rgba(255,255,255,.2); color:#FFE082; margin-bottom:30px; font-size:14px; font-weight:600; letter-spacing:1px; box-shadow:0 10px 30px rgba(0,0,0,0.15); }
.hero-content h1{ font-family:'Playfair Display',Georgia,serif; font-size:92px; font-weight:900; color:white; line-height:1.1; margin-bottom:30px; background:linear-gradient(135deg,#FFFFFF, #FFE082, #FFFFFF); -webkit-background-clip:text; -webkit-text-fill-color:transparent; text-shadow:0 15px 30px rgba(0,0,0,0.3); }
.hero-content p{ font-size:21px; color:white; opacity:.92; line-height:1.9; margin:auto; margin-bottom:40px; max-width:760px; text-shadow:0 2px 8px rgba(0,0,0,0.5); }
.hero-search{ width:100%; max-width:700px; margin:0 auto 35px; display:flex; align-items:center; box-shadow:0 20px 40px rgba(0,0,0,0.25); border-radius:18px; overflow:hidden; border:1px solid rgba(255,255,255,0.15); }
.hero-search input{ flex:1; padding:20px 24px; border:none; outline:none; font-size:16px; background:rgba(255,255,255,0.95); backdrop-filter:blur(8px); }
.hero-search button{ padding:20px 35px; border:none; background:linear-gradient(135deg,var(--purple),var(--purple-mid)); color:white; font-weight:700; cursor:pointer; transition:.3s; }
.hero-search button:hover{ background:linear-gradient(135deg,var(--purple-dark),var(--purple)); }
.hero-buttons{ display:flex; justify-content:center; align-items:center; gap:20px; flex-wrap:wrap; }
.hero-btn{ display:inline-flex; align-items:center; justify-content:center; min-width:200px; padding:18px 32px; border-radius:16px; text-decoration:none; font-weight:700; transition:.3s; }
.hero-btn-primary{ background:white; color:var(--purple-dark); box-shadow:0 10px 25px rgba(255,255,255,0.1); }
.hero-btn-primary:hover{ background:var(--gold-light); transform:translateY(-3px); box-shadow:0 15px 30px rgba(212,175,55,0.25); }
.hero-btn-secondary{ background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.2); color:white; backdrop-filter:blur(8px); }
.hero-btn-secondary:hover{ background:rgba(255,255,255,.18); transform:translateY(-3px); }

/* CATEGORIES */
.categories-section{ background:white; border-bottom:1px solid var(--border); }
.categories{ display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:18px; }
.cat-pill{ padding:16px 30px; border-radius:50px; background:white; border:1.5px solid var(--border); text-decoration:none; color:var(--purple-dark); font-weight:600; transition:.35s; box-shadow:var(--shadow-sm); }
.cat-pill:hover{ background:var(--purple); color:white; border-color:transparent; transform:translateY(-4px); box-shadow:var(--shadow-md); }

/* FEATURES */
.features{ background:linear-gradient(180deg, #FAFAFA, #FAF6FF); }
.features-grid{ display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:35px; }
.feature-card{ background:white; padding:55px 45px; border-radius:32px; text-align:center; box-shadow:var(--shadow-md); border:1.5px solid var(--border); transition:all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); }
.feature-card:hover{ transform:translateY(-8px); box-shadow:var(--shadow-lg); border-color:rgba(107,45,139,.2); }
.feature-line{ width:70px; height:5px; background:linear-gradient(90deg,var(--gold),var(--purple)); border-radius:20px; margin:0 auto 25px; }
.feature-card h3{ font-family:'Playfair Display',Georgia,serif; font-size:32px; color:var(--purple-dark); margin-bottom:18px; font-weight:700; }
.feature-card p{ color:var(--muted); line-height:1.9; font-size:15px; }

/* PRODUCTS & BEST SELLERS */
.products{ display:grid; grid-template-columns:repeat(auto-fit,minmax(290px,1fr)); gap:35px; }
.product-card{ background:white; border-radius:32px; overflow:hidden; box-shadow:var(--shadow-md); border:1.5px solid var(--border); transition:all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); position:relative; }
.product-card:hover{ transform:translateY(-8px); box-shadow:var(--shadow-lg); }
.product-image{ height:340px; overflow:hidden; position:relative; }
.product-image::after { content:''; position:absolute; inset:0; background:linear-gradient(180deg, transparent 70%, rgba(75, 29, 102, 0.15)); pointer-events:none; }
.product-image img{ width:100%; height:100%; object-fit:cover; transition:.6s ease-out; }
.product-card:hover img{ transform:scale(1.07); }
.product-info{ padding:30px; text-align:center; }
.product-info h3{ font-family:'Playfair Display',Georgia,serif; font-size:24px; margin-bottom:12px; font-weight:700; color:var(--purple-dark); }
.price{ font-size:36px; color:var(--purple); font-weight:800; margin-bottom:12px; }
.seller{ color:#777; margin-bottom:24px; font-size:14px; font-weight:500; display:flex; align-items:center; justify-content:center; gap:6px; }
.seller img { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border); }
.btn-small{ display:inline-block; padding:15px 30px; border-radius:14px; background:linear-gradient(135deg,var(--purple),var(--purple-mid)); color:white; text-decoration:none; font-weight:700; transition:.3s; box-shadow:0 8px 20px rgba(107,45,139,0.25); }
.btn-small:hover{ opacity:.95; color:white; transform:translateY(-2px); box-shadow:0 12px 25px rgba(107,45,139,0.35); }

/* BEST SELLERS SPECIFICS */
.best-sellers-section{ background:linear-gradient(180deg, #FFF, #FCFAF5); border-bottom:1px solid var(--border); }
.best-seller-card { border: 2.5px solid var(--gold); }
.best-seller-card:hover { border-color: var(--gold-dark); box-shadow: 0 30px 60px rgba(75, 29, 102, 0.12), 0 10px 25px rgba(212, 175, 55, 0.15); }
.best-seller-badge {
    position: absolute;
    top: 20px;
    left: 20px;
    background: linear-gradient(135deg, var(--gold), var(--gold-dark));
    color: white;
    padding: 8px 18px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
    z-index: 10;
}
.rating-stars {
    color: var(--gold);
    font-size: 15px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-weight: 600;
}

/* ABOUT US SECTION */
.about-section { background:#fff; border-bottom:1px solid var(--border); }
.about-grid { display:grid; grid-template-columns:1.2fr 1fr; gap:75px; align-items:center; }
.about-text h3 { font-family:'Playfair Display',Georgia,serif; font-size:42px; color:var(--purple-dark); font-weight:800; margin-bottom:25px; }
.about-text p { color:var(--muted); font-size:17px; line-height:1.95; margin-bottom:30px; }
.about-stats { display:grid; grid-template-columns:repeat(2,1fr); gap:25px; }
.about-stat-card {
    background: var(--purple-light);
    border: 1.5px solid var(--border);
    border-radius: 28px;
    padding: 40px 20px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    box-shadow: var(--shadow-sm);
}
.about-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-md);
    border-color: var(--purple-mid);
}
.about-stat-card h4 { font-size:46px; font-weight:900; color:var(--purple); margin-bottom:8px; }
.about-stat-card p { font-size:14px; color:var(--purple-dark); font-weight:700; margin:0; }

/* HOW TO ORDER GUIDE */
.order-guide-section { background:linear-gradient(180deg, #FCFBFF, #FAFAFA); }
.guide-steps { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:35px; }
.guide-card {
    background: white;
    border-radius: 32px;
    padding: 45px 30px;
    text-align: center;
    box-shadow: var(--shadow-md);
    border: 1.5px solid var(--border);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    position: relative;
}
.guide-card:hover {
    transform: translateY(-8px);
    border-color: var(--purple-mid);
    box-shadow: var(--shadow-lg);
}
.guide-icon {
    width: 80px;
    height: 80px;
    background: var(--purple-light);
    color: var(--purple);
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    margin: 0 auto 26px;
    border: 1px solid rgba(107, 45, 139, 0.05);
}
.guide-card h4 { font-family:'Playfair Display',Georgia,serif; font-size:22px; color:var(--purple-dark); font-weight:800; margin-bottom:14px; }
.guide-card p { font-size:14px; color:var(--muted); line-height:1.8; margin:0; }

/* CTA */
.cta-section{ background:linear-gradient(135deg,var(--purple-dark),var(--purple)); padding:130px 20px; text-align:center; color:white; position:relative; overflow:hidden; }
.cta-section::before { content:''; position:absolute; width:400px; height:400px; border-radius:50%; background:rgba(212,175,55,0.06); top:-200px; right:-100px; }
.cta-section h2{ font-family:'Playfair Display',Georgia,serif; font-size:62px; font-weight:800; margin-bottom:25px; }
.cta-section p{ max-width:720px; margin:0 auto 40px; line-height:1.95; opacity:.92; font-size:17.5px; }
.cta-btn{ display:inline-block; padding:18px 38px; border-radius:16px; background:white; color:var(--purple-dark); text-decoration:none; font-weight:700; transition:.3s; box-shadow:0 10px 30px rgba(0,0,0,0.1); }
.cta-btn:hover{ background:var(--gold-light); color:var(--purple-dark); transform:translateY(-3px); box-shadow:0 15px 30px rgba(212,175,55,0.3); }

/* MOBILE */
@media(max-width:991px){
    .about-grid { grid-template-columns:1fr; gap:45px; }
}
@media(max-width:768px){
    .hero-content h1{ font-size:56px; }
    .hero-content p{ font-size:18px; }
    .hero-search{ flex-direction:column; }
    .hero-search input{ width:100%; border-radius:14px; }
    .hero-search button{ width:100%; margin-top:10px; border-radius:14px; }
    .section-title h2{ font-size:38px; }
    .cta-section h2{ font-size:44px; }
}
</style>

<!-- HERO -->
<section class="hero">
    <video autoplay muted loop playsinline class="hero-video">
        <source src="/allure_capelli/videos/hair-video.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="hero-badge">South Africa's Premium Hair Marketplace</div>
        <h1>Luxury Hair Marketplace</h1>
        <p>Buy and sell premium wigs, bundles, frontals and beauty essentials from trusted sellers across South Africa.</p>
        <div class="hero-search">
            <input type="text" id="hero-search" placeholder="Search wigs, bundles, frontals...">
            <button onclick="window.location='/allure_capelli/listings.php?q='+encodeURIComponent(document.getElementById('hero-search').value)">
                Search
            </button>
        </div>
        <div class="hero-buttons">
            <a href="/allure_capelli/listings.php" class="hero-btn hero-btn-primary">Browse Listings</a>
            <a href="/allure_capelli/register.php" class="hero-btn hero-btn-secondary">Create Account</a>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section class="section categories-section">
    <div class="container-custom">
        <div class="section-title">
            <span>Categories</span>
            <h2>Shop By Category</h2>
            <p>Explore premium hair collections for every style.</p>
        </div>
        <div class="categories">
            <a href="/allure_capelli/listings.php" class="cat-pill">All Products</a>
            <?php foreach($categories as $cat): ?>
                <a href="/allure_capelli/listings.php?category=<?php echo $cat['category_id']; ?>" class="cat-pill">
                    <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- BEST SELLERS -->
<section class="section best-sellers-section" id="best-sellers">
    <div class="container-custom">
        <div class="section-title">
            <span>Customer Favorites</span>
            <h2>Our Best Sellers</h2>
            <p>Shop our highest-rated luxury hair products loved by customers across South Africa.</p>
        </div>
        <?php if(!empty($best_sellers)): ?>
        <div class="products">
            <?php foreach($best_sellers as $l): ?>
            <div class="product-card best-seller-card">
                <span class="best-seller-badge">BEST SELLER</span>
                <div class="product-image">
                    <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($l['image_path']); ?>"
                         alt="<?php echo htmlspecialchars($l['title']); ?>"
                         onerror="this.src='/allure_capelli/images/default-product.jpg'">
                </div>
                <div class="product-info">
                    <div class="rating-stars">
                        <i class="bi bi-star-fill"></i>
                        <span><?php echo number_format($l['avg_rating'], 1); ?></span>
                        <span style="color:#aaa; font-weight:400; font-size:13px;">(<?php echo $l['review_count']; ?> reviews)</span>
                    </div>
                    <h3><?php echo htmlspecialchars($l['title']); ?></h3>
                    <p class="price">R<?php echo number_format($l['price'],2); ?></p>
                    <p class="seller">Seller: <?php echo htmlspecialchars($l['username']); ?></p>
                    <a href="/allure_capelli/listing_details.php?id=<?php echo $l['listing_id']; ?>" class="btn-small">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="text-align:center;color:#aaa;font-size:18px;">No listings available at this moment.</p>
        <?php endif; ?>
    </div>
</section>

<!-- FEATURES -->
<section class="section features">
    <div class="container-custom">
        <div class="section-title">
            <span>Why Choose Us</span>
            <h2>Built For Beauty Entrepreneurs</h2>
            <p>Everything you need to grow your beauty business online.</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-line"></div>
                <h3>Premium Marketplace</h3>
                <p>Discover quality wigs, bundles and hair products from trusted sellers.</p>
            </div>
            <div class="feature-card">
                <div class="feature-line"></div>
                <h3>Easy Product Listings</h3>
                <p>Upload products in minutes and connect directly with buyers.</p>
            </div>
            <div class="feature-card">
                <div class="feature-line"></div>
                <h3>Secure Experience</h3>
                <p>Safe accounts and a smooth marketplace experience for everyone.</p>
            </div>
        </div>
    </div>
</section>

<!-- TRENDING -->
<section class="section">
    <div class="container-custom">
        <div class="section-title">
            <span>Trending</span>
            <h2>Latest Listings</h2>
            <p>Explore the newest products added to the marketplace.</p>
        </div>
        <?php if($listings): ?>
        <div class="products">
            <?php foreach($listings as $l): ?>
            <div class="product-card">
                <div class="product-image">
                    <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($l['image_path']); ?>"
                         alt="<?php echo htmlspecialchars($l['title']); ?>"
                         onerror="this.src='/allure_capelli/images/default-product.jpg'">
                </div>
                <div class="product-info">
                    <h3><?php echo htmlspecialchars($l['title']); ?></h3>
                    <p class="price">R<?php echo number_format($l['price'],2); ?></p>
                    <p class="seller">Seller: <?php echo htmlspecialchars($l['username']); ?></p>
                    <a href="/allure_capelli/listing_details.php?id=<?php echo $l['listing_id']; ?>" class="btn-small">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="text-align:center;color:#aaa;font-size:18px;">No listings yet. Be the first to sell!</p>
        <?php endif; ?>
    </div>
</section>

<!-- ABOUT US -->
<section class="section about-section" id="about">
    <div class="container-custom">
        <div class="about-grid">
            <div class="about-text">
                <div class="section-title" style="text-align:left; margin-bottom:20px;">
                    <span>About Allure Capelli</span>
                </div>
                <h3>Empowering Premium Beauty Commerce</h3>
                <p>Welcome to <strong>Allure Capelli</strong>, South Africa's premier peer-to-peer marketplace tailored exclusively for luxury wigs, hair bundles, frontals, and premium beauty accessories. We connect beauty enthusiasts with verified sellers and salons to deliver a secure, sophisticated shopping experience.</p>
                <p>Our mission is to empower hair entrepreneurs and salons to showcase their custom craft, while giving buyers direct access to top-tier human virgin hair products. Every transaction is backed by verified profile reviews and active shipment tracking.</p>
                <a href="/allure_capelli/listings.php" class="btn-small" style="background:linear-gradient(135deg,var(--purple-dark),var(--purple));">Start Shopping</a>
            </div>
            <div class="about-stats">
                <div class="about-stat-card">
                    <h4>R2.5M+</h4>
                    <p>Sales Generated</p>
                </div>
                <div class="about-stat-card">
                    <h4>100%</h4>
                    <p>Verified Sellers</p>
                </div>
                <div class="about-stat-card">
                    <h4>4.9 ★</h4>
                    <p>Average Rating</p>
                </div>
                <div class="about-stat-card">
                    <h4>24/7</h4>
                    <p>Customer Support</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- HOW TO ORDER GUIDE -->
<section class="section order-guide-section" id="how-to-order">
    <div class="container-custom">
        <div class="section-title">
            <span>Customer Tutorial</span>
            <h2>How to Place and Track Orders</h2>
            <p>Follow our simple walkthrough to safely purchase and review your luxury hair products.</p>
        </div>
        <div class="guide-steps">
            <div class="guide-card">
                <div class="guide-icon"><i class="bi bi-cart-plus-fill"></i></div>
                <h4>1. Browse & Cart</h4>
                <p>Explore verified seller listings, select your custom hair specifications, and add items to your shopping cart.</p>
            </div>
            <div class="guide-card">
                <div class="guide-icon"><i class="bi bi-credit-card-fill"></i></div>
                <h4>2. Secure Checkout</h4>
                <p>Proceed to checkout, enter your shipping details, input your card payment details, and submit payment.</p>
            </div>
            <div class="guide-card">
                <div class="guide-icon"><i class="bi bi-truck"></i></div>
                <h4>3. Ship & Deliver</h4>
                <p>The seller handles and dispatches the hair. Track active delivery details from your customized Buyer Dashboard.</p>
            </div>
            <div class="guide-card">
                <div class="guide-icon"><i class="bi bi-camera-fill"></i></div>
                <h4>4. Confirm & Review</h4>
                <p>Upon receiving your hair, click "Received", upload a photo of the product, and leave a rating for the seller.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <div class="container-custom">
        <h2>Ready To Start Selling?</h2>
        <p>Join thousands of beauty entrepreneurs using Allure Capelli to showcase and sell premium hair products online.</p>
        <a href="/allure_capelli/register.php" class="cta-btn">Create Free Account</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
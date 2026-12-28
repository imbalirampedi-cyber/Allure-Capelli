<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$page_title = "Welcome";

$username = isset($_SESSION['username'])
    ? htmlspecialchars($_SESSION['username'])
    : 'Beautiful';

include 'includes/header.php';
?>

<style>

/* =========================================================
   PAGE
========================================================= */

.ac-welcome-page{
    min-height:100vh;
    padding:80px 20px;

    background:
    linear-gradient(
        135deg,
        #4B1D66 0%,
        #6B2D8B 50%,
        #9C4DCC 100%
    ) !important;

    display:flex;
    justify-content:center;
    align-items:center;
}

/* =========================================================
   CARD
========================================================= */

.ac-welcome-card{
    width:100%;
    max-width:1200px;

    background:#fff !important;

    border-radius:30px;

    overflow:hidden;

    box-shadow:
    0 25px 60px rgba(0,0,0,.18);
}

/* =========================================================
   TOP
========================================================= */

.ac-welcome-top{
    padding:80px 50px;

    text-align:center;

    background:
    linear-gradient(
        135deg,
        #6B2D8B,
        #4B1D66
    ) !important;

    color:white;
}

.ac-small-text{
    font-size:13px;
    letter-spacing:3px;
    text-transform:uppercase;
    color:#E9D8FD;
    margin-bottom:20px;
}

.ac-welcome-top h1{
    font-size:72px;
    font-weight:800;
    margin-bottom:25px;
    color:white !important;
}

.ac-welcome-top h1 span{
    color:#F3D27A;
}

.ac-welcome-top p{
    max-width:700px;
    margin:auto;

    font-size:20px;
    line-height:1.8;

    color:rgba(255,255,255,.9);
}

/* =========================================================
   BUTTONS
========================================================= */

.ac-buttons{
    margin-top:40px;

    display:flex;
    justify-content:center;
    gap:20px;
    flex-wrap:wrap;
}

.ac-btn{
    padding:16px 34px;

    border-radius:14px;

    text-decoration:none !important;

    font-weight:700;

    transition:.3s;
}

.ac-btn-primary{
    background:white !important;
    color:#6B2D8B !important;
}

.ac-btn-primary:hover{
    background:#F3E8FF !important;
    color:#6B2D8B !important;
    transform:translateY(-3px);
}

.ac-btn-secondary{
    background:rgba(255,255,255,.1) !important;

    border:1px solid rgba(255,255,255,.25);

    color:white !important;
}

.ac-btn-secondary:hover{
    background:rgba(255,255,255,.2) !important;
    color:white !important;
    transform:translateY(-3px);
}

/* =========================================================
   FEATURES
========================================================= */

.ac-features{
    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(280px,1fr));

    gap:25px;

    padding:50px;

    background:#faf7ff;
}

.ac-feature{
    background:white;

    border-radius:24px;

    padding:35px;

    text-align:center;

    box-shadow:
    0 10px 25px rgba(0,0,0,.06);

    transition:.3s;
}

.ac-feature:hover{
    transform:translateY(-8px);
}

.ac-feature-icon{
    font-size:42px;
    margin-bottom:18px;
}

.ac-feature h3{
    font-size:28px;
    margin-bottom:15px;
    color:#4B1D66 !important;
}

.ac-feature p{
    color:#666;
    line-height:1.8;
}

/* =========================================================
   STATS
========================================================= */

.ac-stats{
    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(180px,1fr));

    background:#4B1D66;
}

.ac-stat{
    padding:35px 20px;
    text-align:center;
}

.ac-stat h2{
    font-size:42px;
    color:#F3D27A;
    margin-bottom:10px;
}

.ac-stat p{
    color:rgba(255,255,255,.7);

    text-transform:uppercase;

    font-size:12px;

    letter-spacing:2px;
}

/* =========================================================
   FOOTER
========================================================= */

.ac-footer{
    padding:25px;
    text-align:center;

    background:#fff;

    color:#777;

    font-size:14px;
}

/* =========================================================
   MOBILE
========================================================= */

@media(max-width:768px){

    .ac-welcome-top{
        padding:60px 25px;
    }

    .ac-welcome-top h1{
        font-size:48px;
    }

    .ac-welcome-top p{
        font-size:16px;
    }

    .ac-features{
        padding:25px;
    }

    .ac-buttons{
        flex-direction:column;
    }

    .ac-btn{
        width:100%;
    }
}

</style>

<div class="ac-welcome-page">

    <div class="ac-welcome-card">

        <!-- TOP -->

        <div class="ac-welcome-top">

            <div class="ac-small-text">
                Welcome To Allure Capelli
            </div>

            <h1>
                Hello,
                <span><?php echo $username; ?></span>
            </h1>

            <p>
                Your account has been created successfully.
                Explore luxury wigs, premium weaves,
                braiding hair and beauty essentials from
                trusted South African sellers.
            </p>

            <div class="ac-buttons">

                <a
                    href="listings.php"
                    class="ac-btn ac-btn-primary"
                >
                    Browse Marketplace
                </a>

                <a
                    href="create-listing.php"
                    class="ac-btn ac-btn-secondary"
                >
                    Start Selling
                </a>

            </div>

        </div>

        <!-- FEATURES -->

        <div class="ac-features">

            <div class="ac-feature">



                <h3>Premium Hair</h3>

                <p>
                    Shop luxury wigs, bundles,
                    frontals and accessories.
                </p>

            </div>

            <div class="ac-feature">



                <h3>Sell Products</h3>

                <p>
                    Upload listings and grow
                    your beauty business online.
                </p>

            </div>

            <div class="ac-feature">



                <h3>Grow Your Brand</h3>

                <p>
                    Reach more customers across
                    South Africa instantly.
                </p>

            </div>

        </div>

        <!-- STATS -->

        <div class="ac-stats">

            <div class="ac-stat">
                <h2>1K+</h2>
                <p>Listings</p>
            </div>

            <div class="ac-stat">
                <h2>500+</h2>
                <p>Sellers</p>
            </div>

            <div class="ac-stat">
                <h2>4.9★</h2>
                <p>Ratings</p>
            </div>

            <div class="ac-stat">
                <h2>9</h2>
                <p>Provinces</p>
            </div>

        </div>

        <!-- FOOTER -->

        <div class="ac-footer">

            © <?php echo date('Y'); ?>
            Allure Capelli — Luxury Hair Marketplace

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>
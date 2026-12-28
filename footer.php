<?php // includes/footer.php ?>

<style>
.ac-footer{
    background:linear-gradient(135deg,#2B0B3F,#4B1D66,#6B2D8B);
    color:white;
    padding:70px 0 30px;
    margin-top:80px;
}
.footer-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:40px;
    padding-bottom:40px;
    border-bottom:1px solid rgba(255,255,255,.12);
    margin-bottom:30px;
}
.footer-brand h2{ font-size:26px; font-weight:800; margin-bottom:12px; }
.footer-brand p{ color:rgba(255,255,255,.75); line-height:1.8; font-size:14px; }
.footer-title{ font-size:17px; font-weight:700; margin-bottom:20px; color:white; }
.footer-links{ list-style:none; padding:0; margin:0; }
.footer-links li{ margin-bottom:10px; }
.footer-links a{ color:rgba(255,255,255,.75); text-decoration:none; font-size:14px; transition:.2s; display:inline-block; }
.footer-links a:hover{ color:white; padding-left:4px; }
.social-icons{ display:flex; gap:10px; margin-top:18px; }
.social-icons a{
    width:40px; height:40px;
    display:flex; align-items:center; justify-content:center;
    border-radius:50%;
    background:rgba(255,255,255,.1);
    color:white; font-size:17px;
    text-decoration:none; transition:.2s;
}
.social-icons a:hover{ background:#C084FC; transform:translateY(-3px); }
.footer-bottom{
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:10px;
    color:rgba(255,255,255,.65);
    font-size:13px;
}
.mobile-bottom-nav{
    position:fixed;
    bottom:0; left:0;
    width:100%;
    background:#2B0B3F;
    display:none;
    justify-content:space-around;
    align-items:center;
    padding:10px 0;
    z-index:9999;
    box-shadow:0 -4px 15px rgba(0,0,0,.3);
}
.mobile-bottom-nav a{
    color:rgba(255,255,255,.7);
    text-decoration:none;
    text-align:center;
    font-size:11px;
    flex:1;
    transition:.2s;
}
.mobile-bottom-nav i{ font-size:20px; display:block; margin-bottom:2px; }
.mobile-bottom-nav a:hover{ color:#C084FC; }
@media(max-width:768px){
    .mobile-bottom-nav{ display:flex; }
    .ac-footer{ padding-bottom:90px; }
    .footer-bottom{ flex-direction:column; text-align:center; }
}
</style>

<footer class="ac-footer">
    <div class="container">
        <div class="footer-grid">

            <div class="footer-brand">
                <h2>Allure Capelli</h2>
                <p>South Africa's luxury marketplace for wigs, weaves, braiding hair and premium beauty accessories.</p>
                <div class="social-icons">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>

            <div>
                <h4 class="footer-title">Shop</h4>
                <ul class="footer-links">
                    <li><a href="/allure_capelli/listings.php">Wigs</a></li>
                    <li><a href="/allure_capelli/listings.php">Weaves</a></li>
                    <li><a href="/allure_capelli/listings.php">Braiding Hair</a></li>
                    <li><a href="/allure_capelli/listings.php">Accessories</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title">Account</h4>
                <ul class="footer-links">
                    <li><a href="/allure_capelli/register.php">Register</a></li>
                    <li><a href="/allure_capelli/login.php">Login</a></li>
                    <li><a href="/allure_capelli/dashboard.php">Dashboard</a></li>
                    <li><a href="/allure_capelli/create-listing.php">Sell Products</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title">Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="/allure_capelli/index.php">Home</a></li>
                    <li><a href="/allure_capelli/listings.php">Browse Listings</a></li>
                    <li><a href="/allure_capelli/reviews.php">Customer Reviews</a></li>
                    <li><a href="/allure_capelli/messages.php">Messages</a></li>
                    <li><a href="/allure_capelli/policies.php">Policies & Terms</a></li>
                </ul>
            </div>

        </div>

        <div class="footer-bottom">
            <p>© <?php echo date('Y'); ?> Allure Capelli. All Rights Reserved.</p>
            <p>Made with love in South Africa</p>
        </div>
    </div>
</footer>

<div class="mobile-bottom-nav">
    <a href="/allure_capelli/index.php"><i class="bi bi-house-fill"></i>Home</a>
    <a href="/allure_capelli/listings.php"><i class="bi bi-grid-fill"></i>Shop</a>
    <a href="/allure_capelli/create-listing.php"><i class="bi bi-plus-circle-fill"></i>Sell</a>
    <a href="/allure_capelli/dashboard.php"><i class="bi bi-person-fill"></i>Account</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
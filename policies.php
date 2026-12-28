<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Policies & Terms';
include 'includes/header.php';
?>

<style>
.policies-page {
    background: #faf7ff;
    min-height: 80vh;
    padding: 60px 0;
}
.policies-container {
    background: white;
    border-radius: 28px;
    box-shadow: 0 15px 40px rgba(107, 45, 139, 0.05);
    border: 1.5px solid #E9D8FD;
    overflow: hidden;
}
.policies-header {
    background: linear-gradient(135deg, #4B1D66, #6B2D8B);
    padding: 45px 40px;
    color: white;
    text-align: center;
}
.policies-header h1 {
    font-size: 38px;
    font-weight: 800;
    margin: 0 0 10px 0;
}
.policies-header p {
    color: rgba(255, 255, 255, 0.85);
    font-size: 16px;
    margin: 0;
}
.policies-body {
    padding: 40px;
}
.policy-nav-tabs {
    border-bottom: 2px solid #E9D8FD;
    margin-bottom: 35px;
    display: flex;
    gap: 10px;
}
.policy-nav-link {
    border: none !important;
    background: none !important;
    color: #777;
    font-weight: 600;
    font-size: 15px;
    padding: 12px 24px;
    border-bottom: 3px solid transparent !important;
    transition: .3s;
    text-decoration: none;
    cursor: pointer;
}
.policy-nav-link.active, .policy-nav-link:hover {
    color: #6B2D8B !important;
    border-bottom: 3px solid #6B2D8B !important;
}
.policy-content {
    line-height: 1.9;
    color: #444;
}
.policy-content h3 {
    color: #4B1D66;
    font-weight: 800;
    font-size: 24px;
    margin-bottom: 20px;
    border-left: 5px solid #D4AF37;
    padding-left: 15px;
}
.policy-content h4 {
    color: #6B2D8B;
    font-weight: 700;
    font-size: 18px;
    margin-top: 25px;
    margin-bottom: 12px;
}
.policy-content ul {
    padding-left: 20px;
    margin-bottom: 20px;
}
.policy-content li {
    margin-bottom: 8px;
}
.badge-gold {
    background: #FFFBEB;
    color: #B45309;
    border: 1px solid #FDE68A;
    padding: 8px 16px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 14px;
    display: inline-block;
    margin-bottom: 20px;
}
</style>

<div class="policies-page">
    <div class="container" style="max-width: 1000px;">
        <div class="policies-container">
            <div class="policies-header">
                <h1>Marketplace Policies & Terms</h1>
                <p>Ensuring a secure, luxury peer-to-peer commerce experience for everyone.</p>
            </div>
            <div class="policies-body">
                <!-- TABS NAVIGATION -->
                <ul class="nav policy-nav-tabs" id="policyTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="policy-nav-link active" id="terms-tab" data-bs-toggle="tab" data-bs-target="#terms" type="button" role="tab" aria-controls="terms" aria-selected="true">
                            Terms of Service
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="policy-nav-link" id="refunds-tab" data-bs-toggle="tab" data-bs-target="#refunds" type="button" role="tab" aria-controls="refunds" aria-selected="false">
                            Refunds & Returns
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="policy-nav-link" id="privacy-tab" data-bs-toggle="tab" data-bs-target="#privacy" type="button" role="tab" aria-controls="privacy" aria-selected="false">
                            Privacy Policy
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="policy-nav-link" id="protection-tab" data-bs-toggle="tab" data-bs-target="#protection" type="button" role="tab" aria-controls="protection" aria-selected="false">
                            Marketplace Protection
                        </button>
                    </li>
                </ul>

                <!-- TAB PANES -->
                <div class="tab-content policy-content" id="policyTabsContent">
                    <!-- TERMS OF SERVICE -->
                    <div class="tab-pane fade show active" id="terms" role="tabpanel" aria-labelledby="terms-tab">
                        <h3>Terms of Service</h3>
                        <p>Welcome to Allure Capelli. By accessing or using our platform, you agree to comply with and be bound by the following terms. These terms govern the relationship between buyers, sellers, and Allure Capelli.</p>
                        
                        <h4>1. Marketplace Platform</h4>
                        <p>Allure Capelli functions as a peer-to-peer (P2P) luxury marketplace. We provide a platform for independent sellers and salons to list products (including wigs, weaves, bundles, and accessories) and for buyers to purchase them. Allure Capelli does not own, manufacture, or ship the listed goods directly.</p>
                        
                        <h4>2. User Accounts</h4>
                        <ul>
                            <li>All users must provide accurate, current, and complete registration details.</li>
                            <li>You are solely responsible for keeping your password secure and managing active sessions.</li>
                            <li>Suspended or deactivated users are prohibited from creating secondary profiles.</li>
                        </ul>

                        <h4>3. Listing Regulations</h4>
                        <p>Sellers must ensure all descriptions, hair specifications (such as virgin human status, length, and hair type), and photographs represent the exact product. Selling counterfeit brands or misrepresenting synthetic blends as 100% human virgin hair is strictly prohibited and will result in permanent account suspension.</p>
                        
                        <h4>4. Fee Structure</h4>
                        <p>Creating an account and browsing products is completely free. Commission fees or listing promotion packages are calculated at checkout and will be detailed transparently on the seller dashboard.</p>
                    </div>

                    <!-- REFUNDS & RETURNS -->
                    <div class="tab-pane fade" id="refunds" role="tabpanel" aria-labelledby="refunds-tab">
                        <h3>Refund & Return Policy</h3>
                        <div class="badge-gold">
                            <i class="bi bi-shield-fill-exclamation me-1"></i> Hygiene Notice: Human Hair Regulations Apply
                        </div>
                        <p>Because wigs, frontals, and weaves are personal hygiene products, strict health regulations govern their return. Once lace has been cut, hair has been washed, styled, or modified in any manner, the product becomes non-returnable.</p>
                        
                        <h4>1. Return Criteria</h4>
                        <ul>
                            <li>The product must be in its original, brand-new packaging, with all security tags intact.</li>
                            <li>The lace on frontals or closures must be uncut, and hair must not have been styled, colored, or worn.</li>
                            <li>Return claims must be raised on the buyer dashboard within <strong>7 days</strong> of delivery.</li>
                        </ul>

                        <h4>2. Return Process</h4>
                        <p>To initiate a return, open a support ticket or contact the seller through direct messages. If a buyer marks an order as <strong>"Received"</strong> and accepts the delivery on their dashboard, the transaction is finalized, and funds are cleared for release to the seller. Refund claims will not be honored after this stage.</p>

                        <h4>3. Refund Execution</h4>
                        <p>Once a returned product has been delivered back to the seller and inspected for hygiene compliance, the refund is processed directly to the buyer's original payment method (minus standard transaction processing fees) within 5–7 business days.</p>
                    </div>

                    <!-- PRIVACY POLICY -->
                    <div class="tab-pane fade" id="privacy" role="tabpanel" aria-labelledby="privacy-tab">
                        <h3>Privacy Policy</h3>
                        <p>Allure Capelli values your privacy and is committed to protecting your personal information. This Privacy Policy details how we collect, store, and process your data.</p>
                        
                        <h4>1. Information We Collect</h4>
                        <ul>
                            <li><strong>Account Data:</strong> Name, username, email, phone number, and password hash.</li>
                            <li><strong>Shipping Information:</strong> Name, phone number, physical address, and postal code for delivery fulfillment.</li>
                            <li><strong>Billing Information:</strong> Payment details are processed through encrypted payment gateway gateways. Card numbers are never stored on our local database.</li>
                        </ul>

                        <h4>2. How We Use Data</h4>
                        <p>We use your information exclusively to process payments, coordinate deliveries between buyers and sellers, secure accounts, and generate dynamic profiles. We do not sell or lease user data to third-party advertisers.</p>
                        
                        <h4>3. Data Integrity & Security</h4>
                        <p>All passwords are encrypted using strong hashing techniques (bcrypt). Our database connections are run over secure channels (SSL), and regular audits are conducted to prevent unauthorized access.</p>
                    </div>

                    <!-- MARKETPLACE PROTECTION -->
                    <div class="tab-pane fade" id="protection" role="tabpanel" aria-labelledby="protection-tab">
                        <h3>Buyer & Seller Protection</h3>
                        <p>Allure Capelli is engineered to ensure a transparent, safe, and trustworthy shopping environment for both hair buyers and independent sellers.</p>
                        
                        <h4>1. Escrow-Style Payment System</h4>
                        <p>When a buyer checks out and pays for an order:</p>
                        <ul>
                            <li>The funds are safely held in a secure clearing account.</li>
                            <li>The seller is immediately notified to dispatch the package.</li>
                            <li>Once the buyer receives the hair and confirms the status by clicking <strong>"Received"</strong> on their dashboard, the funds are cleared and made available for withdrawal by the seller.</li>
                        </ul>

                        <h4>2. Seller Responsibilities</h4>
                        <p>Sellers are required to ship items using trusted local couriers with tracking numbers and insert the shipping verification info on their dashboard. Deliveries must correspond precisely to the buyer's shipping coordinates.</p>

                        <h4>3. Dispute Resolution</h4>
                        <p>If a package is lost in transit or is not as described, the buyer must hold off on marking the item as received and click the "Open Dispute" or contact support immediately. Our moderation team will investigate the delivery tracking, listing details, and correspondence to resolve the issue fairly.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

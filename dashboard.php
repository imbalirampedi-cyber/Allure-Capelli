<?php
// ================================================================
// FILE: dashboard.php
// MODERN USER DASHBOARD
// ================================================================

require_once 'includes/db.php';
require_once 'includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];

/* =========================================================
   USER STATS
========================================================= */

$total_listings_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE seller_id = ?
    AND status != 'rejected'
");
$total_listings_stmt->execute([$user_id]);
$total_listings = $total_listings_stmt->fetchColumn();

$active_listings_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE seller_id = ?
    AND status = 'active'
");
$active_listings_stmt->execute([$user_id]);
$active_listings = $active_listings_stmt->fetchColumn();

$total_sales_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM orders
    WHERE seller_id = ?
    AND status = 'completed'
");
$total_sales_stmt->execute([$user_id]);
$total_sales = $total_sales_stmt->fetchColumn();

$unread_msgs_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM messages
    WHERE receiver_id = ?
    AND is_read = 0
");
$unread_msgs_stmt->execute([$user_id]);
$unread_msgs = $unread_msgs_stmt->fetchColumn();

/* =========================================================
   USER LISTINGS
========================================================= */

$listings_stmt = $pdo->prepare("
    SELECT
        l.*,
        c.name AS category_name
    FROM listings l
    JOIN categories c
        ON l.category_id = c.category_id
    WHERE l.seller_id = ?
    ORDER BY l.created_at DESC
    LIMIT 10
");
$listings_stmt->execute([$user_id]);
$my_listings = $listings_stmt->fetchAll();

/* =========================================================
   ORDERS
========================================================= */

$orders_stmt = $pdo->prepare("
    SELECT
        o.*,
        l.title AS listing_title,
        u.username AS seller_name
    FROM orders o
    JOIN listings l
        ON o.listing_id = l.listing_id
    JOIN users u
        ON o.seller_id = u.user_id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
");
$orders_stmt->execute([$user_id]);
$my_orders = $orders_stmt->fetchAll();

// Handle status updates
$status_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = intval($_POST['order_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    
    if (in_array($new_status, ['paid', 'shipped', 'completed', 'cancelled'])) {
        $chk = $pdo->prepare("SELECT seller_id, buyer_id FROM orders WHERE order_id = ?");
        $chk->execute([$order_id]);
        $order_info = $chk->fetch();
        
        if ($order_info) {
            $is_seller = ($order_info['seller_id'] == $user_id);
            $is_buyer = ($order_info['buyer_id'] == $user_id);
            
            if ($is_seller || ($is_buyer && $new_status === 'completed')) {
                $upd = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
                $upd->execute([$new_status, $order_id]);
                $status_success = "Order status updated successfully!";
                
                // Refresh data
                $orders_stmt->execute([$user_id]);
                $my_orders = $orders_stmt->fetchAll();
            }
        }
    }
}

// Fetch sales (items sold by this user)
$sales_stmt = $pdo->prepare("
    SELECT
        o.*,
        l.title AS listing_title,
        l.image_path AS listing_image,
        u.username AS buyer_name
    FROM orders o
    JOIN listings l ON o.listing_id = l.listing_id
    JOIN users u ON o.buyer_id = u.user_id
    WHERE o.seller_id = ?
    ORDER BY o.created_at DESC
    LIMIT 10
");
$sales_stmt->execute([$user_id]);
$my_sales = $sales_stmt->fetchAll();

$page_title = "Dashboard";

include 'includes/header.php';
?>

<style>

/* =========================================================
   ROOT
========================================================= */

:root{
    --purple:#6B2D8B;
    --purple-dark:#4B1D66;
    --purple-light:#F6EDFF;
    --purple-mid:#9C4DCC;

    --text:#222;
    --muted:#777;
    --white:#fff;

    --border:#eee;

    --green:#22c55e;
    --orange:#f59e0b;
    --red:#ef4444;

    --shadow:
    0 15px 40px rgba(0,0,0,.08);
}

body{
    background:#f8f7fc;
}

/* =========================================================
   LAYOUT
========================================================= */

.dashboard-wrapper{
    padding:40px 0 70px;
}

.dashboard-grid{
    display:grid;

    grid-template-columns:
    280px 1fr;

    gap:30px;
}

@media(max-width:992px){

    .dashboard-grid{
        grid-template-columns:1fr;
    }
}

/* =========================================================
   SIDEBAR
========================================================= */

.dashboard-sidebar{

    background:white;

    border-radius:24px;

    padding:25px;

    box-shadow:var(--shadow);

    position:sticky;

    top:100px;
}

.sidebar-title{

    font-size:24px;

    font-weight:800;

    color:var(--purple-dark);

    margin-bottom:25px;
}

.dash-link{

    display:flex;

    align-items:center;

    gap:14px;

    padding:15px 18px;

    border-radius:16px;

    text-decoration:none;

    color:#444;

    font-weight:600;

    margin-bottom:12px;

    transition:.3s;
}

.dash-link i{
    font-size:18px;
}

.dash-link:hover{

    background:var(--purple-light);

    color:var(--purple-dark);

    transform:translateX(4px);
}

.dash-link.active{

    background:
    linear-gradient(
        135deg,
        var(--purple),
        var(--purple-mid)
    );

    color:white;
}

/* =========================================================
   HEADER
========================================================= */

.dashboard-header{

    background:
    linear-gradient(
        135deg,
        var(--purple-dark),
        var(--purple),
        var(--purple-mid)
    );

    border-radius:28px;

    padding:45px;

    color:white;

    margin-bottom:30px;

    box-shadow:
    0 18px 50px rgba(107,45,139,.22);
}

.dashboard-header h1{

    font-size:42px;

    font-weight:800;

    margin-bottom:12px;
}

.dashboard-header p{

    opacity:.92;

    font-size:17px;

    line-height:1.8;
}

/* =========================================================
   STATS
========================================================= */

.stats-grid{

    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(220px,1fr));

    gap:20px;

    margin-bottom:35px;
}

.stat-card{

    background:white;

    border-radius:22px;

    padding:30px;

    box-shadow:var(--shadow);

    transition:.3s;
}

.stat-card:hover{

    transform:translateY(-6px);
}

.stat-icon{

    width:60px;
    height:60px;

    border-radius:18px;

    display:flex;
    align-items:center;
    justify-content:center;

    margin-bottom:18px;

    font-size:26px;

    color:white;
}

.bg-purple{
    background:linear-gradient(135deg,#6B2D8B,#9C4DCC);
}

.bg-green{
    background:linear-gradient(135deg,#16a34a,#22c55e);
}

.bg-orange{
    background:linear-gradient(135deg,#ea580c,#f59e0b);
}

.bg-red{
    background:linear-gradient(135deg,#dc2626,#ef4444);
}

.stat-card h2{

    font-size:38px;

    font-weight:800;

    color:var(--purple-dark);

    margin-bottom:6px;
}

.stat-card p{

    color:var(--muted);

    font-weight:500;
}

/* =========================================================
   CARDS
========================================================= */

.dashboard-card{

    background:white;

    border-radius:24px;

    padding:30px;

    box-shadow:var(--shadow);

    margin-bottom:30px;
}

.card-top{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:25px;
}

.card-top h3{

    font-size:24px;

    font-weight:800;

    color:var(--purple-dark);
}

/* =========================================================
   BUTTONS
========================================================= */

.btn-purple{

    display:inline-block;

    background:
    linear-gradient(
        135deg,
        var(--purple),
        var(--purple-mid)
    );

    color:white;

    text-decoration:none;

    padding:12px 20px;

    border-radius:14px;

    font-weight:700;

    transition:.3s;
}

.btn-purple:hover{

    opacity:.92;

    transform:translateY(-3px);

    color:white;
}

/* =========================================================
   TABLE
========================================================= */

.table-responsive{
    overflow-x:auto;
}

.modern-table{

    width:100%;

    border-collapse:collapse;
}

.modern-table th{

    background:#faf7ff;

    color:var(--purple-dark);

    font-size:14px;

    padding:16px;

    text-align:left;
}

.modern-table td{

    padding:16px;

    border-bottom:1px solid #f1f1f1;

    color:#555;
}

.modern-table tr:hover{
    background:#fcfaff;
}

/* =========================================================
   STATUS
========================================================= */

.status{

    display:inline-block;

    padding:7px 14px;

    border-radius:30px;

    font-size:12px;

    font-weight:700;
}

.status-active{
    background:#dcfce7;
    color:#166534;
}

.status-pending{
    background:#fef3c7;
    color:#92400e;
}

.status-completed{
    background:#dcfce7;
    color:#166534;
}

.status-rejected{
    background:#fee2e2;
    color:#991b1b;
}

/* =========================================================
   EMPTY
========================================================= */

.empty-box{

    text-align:center;

    padding:40px 20px;

    color:var(--muted);
}

.empty-box i{

    font-size:55px;

    color:#d1b3f5;

    margin-bottom:15px;
}

.empty-box h4{
    margin-bottom:10px;
}

/* =========================================================
   MOBILE
========================================================= */

@media(max-width:768px){

    .dashboard-header{
        padding:35px 25px;
    }

    .dashboard-header h1{
        font-size:32px;
    }

    .dashboard-card{
        padding:22px;
    }

    .card-top{
        flex-direction:column;
        align-items:flex-start;
        gap:15px;
    }
}

</style>

<div class="container dashboard-wrapper">

    <div class="dashboard-grid">

        <!-- =====================================================
             SIDEBAR
        ====================================================== -->

        <div class="dashboard-sidebar">

            <h3 class="sidebar-title">
                My Account
            </h3>

            <a href="dashboard.php" class="dash-link active">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>

            <a href="create-listing.php" class="dash-link">
                <i class="bi bi-plus-circle"></i>
                Create Listing
            </a>

            <a href="messages.php" class="dash-link">
                <i class="bi bi-chat-dots"></i>
                Messages
            </a>

            <a href="listings.php" class="dash-link">
                <i class="bi bi-grid"></i>
                Browse Marketplace
            </a>

            <a href="logout.php" class="dash-link">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>

        </div>

        <!-- =====================================================
             MAIN CONTENT
        ====================================================== -->

        <div>

            <!-- HEADER -->

            <div class="dashboard-header">

                <h1>
                    Welcome back,
                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                </h1>

                <p>
                    Manage your listings, track sales,
                    monitor messages and grow your beauty
                    business with Allure Capelli.
                </p>

            </div>

            <?php if ($status_success): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between" role="alert" style="border-radius:16px; margin-bottom:30px; padding:15px 20px; font-weight:500; background:#d1fae5; color:#065f46; border:1px solid #a7f3d0;">
                    <div><i class="bi bi-check-circle-fill me-2"></i> <?php echo $status_success; ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="background:none; border:none; font-size:20px; color:#065f46; cursor:pointer;"><i class="bi bi-x"></i></button>
                </div>
            <?php endif; ?>

            <!-- STATS -->

            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-icon bg-purple">
                        <i class="bi bi-grid"></i>
                    </div>

                    <h2>
                        <?php echo $total_listings; ?>
                    </h2>

                    <p>Total Listings</p>

                </div>

                <div class="stat-card">

                    <div class="stat-icon bg-green">
                        <i class="bi bi-check-circle"></i>
                    </div>

                    <h2>
                        <?php echo $active_listings; ?>
                    </h2>

                    <p>Active Listings</p>

                </div>

                <div class="stat-card">

                    <div class="stat-icon bg-orange">
                        <i class="bi bi-bag-check"></i>
                    </div>

                    <h2>
                        <?php echo $total_sales; ?>
                    </h2>

                    <p>Completed Sales</p>

                </div>

                <div class="stat-card">

                    <div class="stat-icon bg-red">
                        <i class="bi bi-chat-dots"></i>
                    </div>

                    <h2>
                        <?php echo $unread_msgs; ?>
                    </h2>

                    <p>Unread Messages</p>

                </div>

            </div>

            <!-- MY LISTINGS -->

            <div class="dashboard-card">

                <div class="card-top">

                    <h3>My Listings</h3>

                    <a
                        href="create-listing.php"
                        class="btn-purple"
                    >
                        + Add Listing
                    </a>

                </div>

                <?php if(empty($my_listings)): ?>

                    <div class="empty-box">

                        <i class="bi bi-grid"></i>

                        <h4>No Listings Yet</h4>

                        <p>
                            Start selling your premium
                            hair products today.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="modern-table">

                            <thead>

                                <tr>

                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>View</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach($my_listings as $listing): ?>

                                    <tr>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $listing['title']
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $listing['category_name']
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            R<?php
                                            echo number_format(
                                                $listing['price'],
                                                2
                                            );
                                            ?>
                                        </td>

                                        <td>

                                            <span class="status status-<?php echo $listing['status']; ?>">

                                                <?php
                                                echo ucfirst(
                                                    $listing['status']
                                                );
                                                ?>

                                            </span>

                                        </td>

                                        <td>

                                            <a
                                                href="listing_details.php?id=<?php echo $listing['listing_id']; ?>"
                                                style="color:#6B2D8B;font-weight:700;text-decoration:none;"
                                            >
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

            <!-- ORDERS -->

            <div class="dashboard-card">

                <div class="card-top">

                    <h3>Recent Orders</h3>

                </div>

                <?php if(empty($my_orders)): ?>

                    <div class="empty-box">

                        <i class="bi bi-bag"></i>

                        <h4>No Orders Yet</h4>

                        <p>
                            Browse the marketplace and
                            place your first order.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="modern-table">

                            <thead>

                                <tr>
                                    <th>Reference</th>
                                    <th>Item</th>
                                    <th>Seller</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($my_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($order['ref_number']); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($order['listing_title']); ?>
                                        </td>
                                        <td>
                                            <a href="profile.php?id=<?php echo $order['seller_id']; ?>" style="color:#6B2D8B; text-decoration:none; font-weight:600;">
                                                @<?php echo htmlspecialchars($order['seller_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            R<?php echo number_format($order['amount'], 2); ?>
                                        </td>
                                        <td>
                                            <span class="status status-<?php echo $order['status']; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($order['status'] === 'paid' || $order['status'] === 'shipped'): ?>
                                                <form method="POST" style="display:inline-block;">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" name="update_order_status" class="btn btn-sm btn-success" style="border-radius:8px; font-weight:600; font-size:12px; padding:6px 12px;" onclick="return confirm('Confirm that you have received this product?')">
                                                        <i class="bi bi-check-circle me-1"></i> Received
                                                    </button>
                                                </form>
                                            <?php elseif ($order['status'] === 'completed'): ?>
                                                <a href="reviews.php" class="btn btn-sm btn-outline-purple" style="border-radius:8px; font-weight:600; font-size:12px; padding:5px 12px; border: 1.5px solid #6B2D8B; color: #6B2D8B; text-decoration:none; display:inline-block;">
                                                    Leave Review
                                                </a>
                                            <?php else: ?>
                                                <span style="color:#aaa;">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- MY SALES -->
            <div class="dashboard-card" style="margin-top: 30px;">
                <div class="card-top">
                    <h3>My Sales</h3>
                </div>
                <?php if(empty($my_sales)): ?>
                    <div class="empty-box">
                        <i class="bi bi-bag-dash"></i>
                        <h4>No Sales Yet</h4>
                        <p>When customers buy your listings, your sales details will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Item</th>
                                    <th>Buyer</th>
                                    <th>Amount</th>
                                    <th>Shipping Details</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($my_sales as $sale): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sale['ref_number']); ?></td>
                                        <td><?php echo htmlspecialchars($sale['listing_title']); ?></td>
                                        <td>
                                            <a href="profile.php?id=<?php echo $sale['buyer_id']; ?>" style="color:#6B2D8B; text-decoration:none; font-weight:600;">
                                                @<?php echo htmlspecialchars($sale['buyer_name']); ?>
                                            </a>
                                        </td>
                                        <td>R<?php echo number_format($sale['amount'], 2); ?></td>
                                        <td>
                                            <div style="font-size:12px; line-height:1.4; max-width:240px; word-wrap:break-word;">
                                                <strong><?php echo htmlspecialchars($sale['shipping_name'] ?? 'N/A'); ?></strong><br>
                                                <?php if($sale['shipping_phone']): ?>
                                                    Phone: <?php echo htmlspecialchars($sale['shipping_phone']); ?><br>
                                                <?php endif; ?>
                                                <?php if($sale['shipping_address']): ?>
                                                    Addr: <?php echo htmlspecialchars($sale['shipping_address']); ?>, <?php echo htmlspecialchars($sale['shipping_zip'] ?? ''); ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status status-<?php echo $sale['status']; ?>">
                                                <?php echo ucfirst($sale['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display:flex; flex-direction:column; gap:5px;">
                                                <?php if ($sale['status'] === 'paid'): ?>
                                                    <form method="POST" style="display:inline-block;">
                                                        <input type="hidden" name="order_id" value="<?php echo $sale['order_id']; ?>">
                                                        <input type="hidden" name="status" value="shipped">
                                                        <button type="submit" name="update_order_status" class="btn btn-sm btn-primary" style="font-size:11px; font-weight:700; border-radius:8px; padding:5px 10px; width:100%;">
                                                            Mark Shipped
                                                        </button>
                                                    </form>
                                                <?php elseif ($sale['status'] === 'shipped'): ?>
                                                    <form method="POST" style="display:inline-block;">
                                                        <input type="hidden" name="order_id" value="<?php echo $sale['order_id']; ?>">
                                                        <input type="hidden" name="status" value="completed">
                                                        <button type="submit" name="update_order_status" class="btn btn-sm btn-success" style="font-size:11px; font-weight:700; border-radius:8px; padding:5px 10px; width:100%;">
                                                            Mark Completed
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if ($sale['status'] === 'paid' || $sale['status'] === 'shipped'): ?>
                                                    <form method="POST" style="display:inline-block;">
                                                        <input type="hidden" name="order_id" value="<?php echo $sale['order_id']; ?>">
                                                        <input type="hidden" name="status" value="cancelled">
                                                        <button type="submit" name="update_order_status" class="btn btn-sm btn-outline-danger" style="font-size:11px; font-weight:700; border-radius:8px; padding:4px 9px; width:100%;" onclick="return confirm('Are you sure you want to cancel this sale?')">
                                                            Cancel Sale
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="color:#aaa; text-align:center;">-</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>
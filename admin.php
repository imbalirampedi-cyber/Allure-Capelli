<?php
require_once __DIR__ . '/../allure_capelli/includes/db.php';
require_once __DIR__ . '/../allure_capelli/includes/auth.php';

// Only admin (user_id=1 or role='admin') can access
if(!isset($_SESSION['user_id'])){
    header('Location: /allure_capelli/login.php');
    exit;
}

$me = $pdo->prepare("SELECT * FROM users WHERE user_id=?");
$me->execute([$_SESSION['user_id']]);
$admin = $me->fetch();

if(!$admin || ($admin['role'] ?? '') !== 'admin'){
    header('Location: /allure_capelli/index.php');
    exit;
}

$page_title = 'Admin Panel';

// ACTIONS
if(isset($_GET['delete_listing'])){
    $listing_id = intval($_GET['delete_listing']);
    
    // Check if listing has associated orders
    $check_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE listing_id = ?");
    $check_orders->execute([$listing_id]);
    $has_orders = $check_orders->fetchColumn() > 0;
    
    if ($has_orders) {
        // Soft delete: mark status as 'rejected'
        $pdo->prepare("UPDATE listings SET status='rejected' WHERE listing_id=?")->execute([$listing_id]);
    } else {
        // Hard delete
        $pdo->prepare("DELETE FROM listings WHERE listing_id=?")->execute([$listing_id]);
    }
    header('Location: admin.php?tab=listings&deleted=1');
    exit;
}
if(isset($_GET['approve_listing'])){
    $pdo->prepare("UPDATE listings SET status='active' WHERE listing_id=?")->execute([intval($_GET['approve_listing'])]);
    header('Location: admin.php?tab=listings');
    exit;
}
if(isset($_GET['delete_user'])){
    $user_id_del = intval($_GET['delete_user']);
    $my_id = intval($_SESSION['user_id']);
    
    if ($user_id_del !== $my_id) {
        // Check if user has associated orders (buys or sales)
        $check_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id = ? OR seller_id = ?");
        $check_orders->execute([$user_id_del, $user_id_del]);
        $has_orders = $check_orders->fetchColumn() > 0;
        
        if ($has_orders) {
            // Soft delete: deactivate account
            $pdo->prepare("UPDATE users SET is_active=0 WHERE user_id=?")->execute([$user_id_del]);
        } else {
            // Hard delete
            $pdo->prepare("DELETE FROM users WHERE user_id=?")->execute([$user_id_del]);
        }
    }
    header('Location: admin.php?tab=users&deleted=1');
    exit;
}

$tab = $_GET['tab'] ?? 'listings';

// Stats
$total_users    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_listings = $pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
$active_listings= $pdo->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn();
$total_reviews  = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

// Data for tabs
$all_listings = $pdo->query("
    SELECT l.*, u.username
    FROM listings l
    JOIN users u ON u.user_id = l.seller_id
    ORDER BY l.created_at DESC
")->fetchAll();

$all_users = $pdo->query("
    SELECT u.*, COUNT(l.listing_id) AS listing_count
    FROM users u
    LEFT JOIN listings l ON l.seller_id = u.user_id
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
")->fetchAll();

include __DIR__ . '/../allure_capelli/includes/header.php';
?>

<style>
.admin-page{ background:#faf7ff; min-height:100vh; padding:40px 0; }
.admin-head{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    border-radius:24px;
    padding:35px 40px;
    color:white;
    margin-bottom:35px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:15px;
    box-shadow: 0 15px 35px rgba(75, 29, 102, 0.15);
}
.admin-head h1{ font-size:32px; font-weight:800; margin:0; }
.stat-cards{ display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:25px; margin-bottom:35px; }
.stat-card {
    background: white;
    border-radius: 20px;
    padding: 28px;
    box-shadow: 0 10px 30px rgba(107,45,139,.05);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(107,45,139,.12);
}
.stat-card .icon-wrap {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: #F3E8FF;
    color: #6B2D8B;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-bottom: 15px;
}
.stat-card .num{ font-size:42px; font-weight:800; color:#6B2D8B; line-height: 1; }
.stat-card .lbl{ color:#777; font-size:15px; margin-top:8px; font-weight: 500; }
.admin-tabs{ display:flex; gap:12px; margin-bottom:30px; flex-wrap:wrap; }
.admin-tab{
    padding:12px 28px;
    border-radius:14px;
    text-decoration:none;
    font-weight:600;
    font-size:15px;
    transition:.3s;
    color:#6B2D8B;
    background:white;
    border:1.5px solid #E9D8FD;
}
.admin-tab.active, .admin-tab:hover{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    border-color:transparent;
    box-shadow: 0 8px 20px rgba(107, 45, 139, 0.15);
}
.admin-table{ background:white; border-radius:24px; box-shadow:0 10px 35px rgba(107,45,139,.05); overflow:hidden; border: 1px solid #E9D8FD; }
.admin-table table{ width:100%; border-collapse:collapse; }
.admin-table th{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    padding:18px 20px;
    text-align:left;
    font-size:14px;
    font-weight:600;
}
.admin-table td{ padding:18px 20px; border-bottom:1px solid #f3e8ff; font-size:14px; vertical-align:middle; }
.admin-table tr:last-child td{ border-bottom:none; }
.admin-table tr:hover td{ background:#faf7ff; }
.badge-active{ background:#d1fae5; color:#065f46; border-radius:8px; padding:6px 14px; font-size:12px; font-weight:600; display: inline-block; }
.badge-inactive{ background:#fee2e2; color:#991b1b; border-radius:8px; padding:6px 14px; font-size:12px; font-weight:600; display: inline-block; }
.btn-del{ background:#fee2e2; color:#c0392b; border:none; border-radius:10px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:.3s; text-decoration: none; display: inline-block; }
.btn-del:hover{ background:#c0392b; color:white; }
.btn-approve{ background:#d1fae5; color:#065f46; border:none; border-radius:10px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:.3s; text-decoration: none; display: inline-block; }
.btn-approve:hover{ background:#065f46; color:white; }
.thumb{ width:58px; height:58px; object-fit:cover; border-radius:12px; border: 1.5px solid #E9D8FD; }
</style>

<div class="admin-page">
<div class="container">

    <!-- HEADER -->
    <div class="admin-head">
        <h1><i class="bi bi-shield-check me-2"></i>Admin Panel</h1>
        <span>Logged in as <strong><?php echo htmlspecialchars($admin['username']); ?></strong></span>
    </div>

    <?php if(isset($_GET['deleted'])): ?>
        <div class="alert alert-success mb-3" style="border-radius:12px;">Item deleted successfully.</div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stat-cards">
        <div class="stat-card">
            <div class="icon-wrap"><i class="bi bi-people-fill"></i></div>
            <div class="num"><?php echo $total_users; ?></div>
            <div class="lbl">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="icon-wrap"><i class="bi bi-grid-fill"></i></div>
            <div class="num"><?php echo $total_listings; ?></div>
            <div class="lbl">Total Listings</div>
        </div>
        <div class="stat-card">
            <div class="icon-wrap"><i class="bi bi-check-circle-fill"></i></div>
            <div class="num"><?php echo $active_listings; ?></div>
            <div class="lbl">Active Listings</div>
        </div>
        <div class="stat-card">
            <div class="icon-wrap"><i class="bi bi-star-fill"></i></div>
            <div class="num"><?php echo $total_reviews; ?></div>
            <div class="lbl">Reviews</div>
        </div>
    </div>

    <!-- TABS -->
    <div class="admin-tabs">
        <a href="?tab=listings" class="admin-tab <?php echo $tab==='listings'?'active':''; ?>">
            <i class="bi bi-grid me-1"></i> Listings
        </a>
        <a href="?tab=users" class="admin-tab <?php echo $tab==='users'?'active':''; ?>">
            <i class="bi bi-people me-1"></i> Users
        </a>
    </div>

    <!-- LISTINGS TAB -->
    <?php if($tab === 'listings'): ?>
    <div class="admin-table">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Seller</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($all_listings as $l): ?>
                <tr>
                    <td>
                        <img src="/allure_capelli/uploads/<?php echo htmlspecialchars($l['image_path']); ?>"
                             onerror="this.src='/allure_capelli/images/default-product.jpg'"
                             class="thumb">
                    </td>
                    <td><strong><?php echo htmlspecialchars($l['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($l['username']); ?></td>
                    <td>R<?php echo number_format($l['price'],2); ?></td>
                    <td>
                        <?php if($l['status']==='active'): ?>
                            <span class="badge-active">Active</span>
                        <?php else: ?>
                            <span class="badge-inactive"><?php echo ucfirst($l['status']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d M Y', strtotime($l['created_at'])); ?></td>
                    <td style="display:flex;gap:8px;flex-wrap:wrap;">
                        <?php if($l['status'] !== 'active'): ?>
                        <a href="?tab=listings&approve_listing=<?php echo $l['listing_id']; ?>"
                           class="btn-approve">Approve</a>
                        <?php endif; ?>
                        <a href="?tab=listings&delete_listing=<?php echo $l['listing_id']; ?>"
                           class="btn-del"
                           onclick="return confirm('Delete this listing?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- USERS TAB -->
    <?php elseif($tab === 'users'): ?>
    <div class="admin-table">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Listings</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($all_users as $u): ?>
                <tr>
                    <td><?php echo $u['user_id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                        <?php if (intval($u['is_active'] ?? 1) === 0): ?>
                            <span class="badge bg-danger ms-1" style="font-size:10px; padding:3px 8px; border-radius:10px;">Banned/Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <?php if(($u['role']??'') === 'admin'): ?>
                            <span class="badge-active">Admin</span>
                        <?php else: ?>
                            <span style="color:#777;">User</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $u['listing_count']; ?></td>
                    <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <?php if($u['user_id'] != $_SESSION['user_id']): ?>
                        <a href="?tab=users&delete_user=<?php echo $u['user_id']; ?>"
                           class="btn-del"
                           onclick="return confirm('Delete user <?php echo htmlspecialchars($u['username']); ?>?')">
                           Delete
                        </a>
                        <?php else: ?>
                            <span style="color:#aaa;font-size:13px;">You</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</div>
</div>

<?php include __DIR__ . '/../allure_capelli/includes/footer.php'; ?>
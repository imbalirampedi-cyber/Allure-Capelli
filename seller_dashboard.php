<?php

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

/*
|--------------------------------------------------------------------------
| SELLER ACCESS
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if(
    $_SESSION['role'] != 'seller' &&
    $_SESSION['role'] != 'admin'
){
    die("Seller Access Only");
}

$page_title = 'Seller Dashboard';

/*
|--------------------------------------------------------------------------
| DELETE LISTING
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $listing_id = (int)$_GET['delete'];

    // Check if listing has associated orders
    $check_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE listing_id = ?");
    $check_orders->execute([$listing_id]);
    $has_orders = $check_orders->fetchColumn() > 0;

    if ($has_orders) {
        // Soft delete: set status to 'rejected' to hide it from shop
        $soft_delete = $pdo->prepare("
            UPDATE listings 
            SET status = 'rejected' 
            WHERE listing_id = ? AND seller_id = ?
        ");
        $soft_delete->execute([$listing_id, $user_id]);
    } else {
        // Safe to hard delete
        $delete = $pdo->prepare("
            DELETE FROM listings
            WHERE listing_id = ? AND seller_id = ?
        ");
        $delete->execute([$listing_id, $user_id]);
    }

    header('Location: seller_dashboard.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| STATS
|--------------------------------------------------------------------------
*/

$totalListings = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE seller_id = ?
");

$totalListings->execute([$user_id]);
$totalListings = $totalListings->fetchColumn();

$activeListings = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE seller_id = ?
    AND status = 'active'
");

$activeListings->execute([$user_id]);
$activeListings = $activeListings->fetchColumn();

$pendingListings = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE seller_id = ?
    AND status != 'active'
");

$pendingListings->execute([$user_id]);
$pendingListings = $pendingListings->fetchColumn();

/*
|--------------------------------------------------------------------------
| SELLER LISTINGS
|--------------------------------------------------------------------------
*/

$listings = $pdo->prepare("
    SELECT *
    FROM listings
    WHERE seller_id = ?
    ORDER BY created_at DESC
");

$listings->execute([$user_id]);

$listings = $listings->fetchAll();

include 'includes/header.php';

?>

<style>

.dashboard-wrap{
    background:#faf7ff;
    min-height:100vh;
    padding:40px 0;
}

.dashboard-header{
    background:linear-gradient(
        135deg,
        #4B1D66,
        #6B2D8B
    );

    color:white;

    padding:30px;

    border-radius:20px;

    margin-bottom:30px;
}

.dashboard-header h1{
    margin:0;
    font-weight:800;
}

.stats{
    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(220px,1fr));

    gap:20px;

    margin-bottom:30px;
}

.stat-card{
    background:white;

    border-radius:18px;

    padding:25px;

    text-align:center;

    box-shadow:
    0 6px 20px rgba(0,0,0,.06);
}

.stat-card h2{
    color:#6B2D8B;
    font-size:42px;
    font-weight:800;
}

.stat-card p{
    margin:0;
    color:#777;
}

.top-actions{
    margin-bottom:25px;
}

.btn-purple{
    background:#6B2D8B;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
}

.btn-purple:hover{
    color:white;
    background:#4B1D66;
}

.table-card{
    background:white;

    border-radius:20px;

    overflow:hidden;

    box-shadow:
    0 6px 20px rgba(0,0,0,.06);
}

.thumb{
    width:70px;
    height:70px;
    object-fit:cover;
    border-radius:10px;
}

.badge-active{
    background:#d1fae5;
    color:#065f46;
    padding:6px 12px;
    border-radius:8px;
}

.badge-pending{
    background:#fee2e2;
    color:#991b1b;
    padding:6px 12px;
    border-radius:8px;
}

</style>

<div class="dashboard-wrap">

<div class="container">


<div class="dashboard-header">

    <h1>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['username']); ?>
    </h1>

    <p>
        Manage your products and grow your store.
    </p>

</div>

<div class="stats">

    <div class="stat-card">
        <h2><?php echo $totalListings; ?></h2>
        <p>Total Listings</p>
    </div>

    <div class="stat-card">
        <h2><?php echo $activeListings; ?></h2>
        <p>Active Listings</p>
    </div>

    <div class="stat-card">
        <h2><?php echo $pendingListings; ?></h2>
        <p>Pending Listings</p>
    </div>

</div>

<div class="top-actions">

    <a
        href="create-listing.php"
        class="btn-purple"
    >
        + Add New Product
    </a>

</div>

<div class="table-card">

    <table class="table mb-0">

        <thead class="table-dark">

            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Price</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>

        </thead>

        <tbody>

        <?php foreach($listings as $listing): ?>

            <tr>

                <td>

                    <img
                        src="uploads/<?php echo htmlspecialchars($listing['image_path']); ?>"
                        class="thumb"
                        onerror="this.src='images/default-product.jpg'"
                    >

                </td>

                <td>
                    <?php echo htmlspecialchars($listing['title']); ?>
                </td>

                <td>
                    R<?php echo number_format($listing['price'],2); ?>
                </td>

                <td>

                <?php if($listing['status']=='active'): ?>

                    <span class="badge-active">
                        Active
                    </span>

                <?php else: ?>

                    <span class="badge-pending">
                        <?php echo ucfirst($listing['status']); ?>
                    </span>

                <?php endif; ?>

                </td>

                <td>
                    <?php echo date(
                        'd M Y',
                        strtotime($listing['created_at'])
                    ); ?>
                </td>

                <td>

                    <a
                        href="edit_listing.php?id=<?php echo $listing['listing_id']; ?>"
                        class="btn btn-sm btn-primary"
                    >
                        Edit
                    </a>

                    <a
                        href="?delete=<?php echo $listing['listing_id']; ?>"
                        class="btn btn-sm btn-danger"
                        onclick="return confirm('Delete this listing?')"
                    >
                        Delete
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>


</div>

</div>

<?php include 'includes/footer.php'; ?>

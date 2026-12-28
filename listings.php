<?php
include 'includes/config.php';

$sql = "SELECT * FROM listings WHERE status='active'";
$result = mysqli_query($conn, $sql);
?>

<h1>Hair Listings</h1>

<div class="products">

<?php while($row = mysqli_fetch_assoc($result)){ ?>

<div class="card">

    <h3><?php echo $row['title']; ?></h3>

    <p>R<?php echo $row['price']; ?></p>

    <a href="listing_details.php?id=<?php echo $row['listing_id']; ?>">
        View Details
    </a>

</div>

<?php } ?>

</div>
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if(!isset($_SESSION['user_id'])){
    header('Location: /allure_capelli/login.php');
    exit;
}

$page_title = 'Create Listing';
$errors = [];
$success = '';

$cats = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $condition   = trim($_POST['condition'] ?? '');
    $whatsapp    = trim($_POST['whatsapp'] ?? '');

    if(!$title)       $errors[] = 'Title is required.';
    if(!$description) $errors[] = 'Description is required.';
    if(!$price || !is_numeric($price) || $price <= 0) $errors[] = 'Valid price is required.';
    if(!$category_id) $errors[] = 'Please select a category.';
    if(!$condition)   $errors[] = 'Please select a condition.';

    $image_path = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] === 0){
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        if(!in_array($_FILES['image']['type'], $allowed)){
            $errors[] = 'Only JPG, PNG, WEBP or GIF images allowed.';
        } else {
            $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('listing_') . '.' . $ext;
            $dest     = __DIR__ . '/uploads/' . $filename;
            if(move_uploaded_file($_FILES['image']['tmp_name'], $dest)){
                $image_path = $filename;
            } else {
                $errors[] = 'Image upload failed. Check uploads folder permissions.';
            }
        }
    } else {
        $errors[] = 'Please upload an image.';
    }

    if(empty($errors)){
        $stmt = $pdo->prepare("
            INSERT INTO listings
                (seller_id, category_id, title, description, price, `condition`, whatsapp, image_path, status, created_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $category_id,
            $title,
            $description,
            $price,
            $condition,
            $whatsapp,
            $image_path
        ]);
        header('Location: /allure_capelli/dashboard.php?created=1');
        exit;
    }
}

include 'includes/header.php';
?>

<style>
.create-page{ background:#faf7ff; min-height:100vh; padding:60px 0; }
.create-card{
    background:white;
    border-radius:28px;
    box-shadow:0 10px 40px rgba(107,45,139,.1);
    padding:50px;
    max-width:780px;
    margin:auto;
}
.create-card h2{
    font-size:36px;
    font-weight:800;
    color:#4B1D66;
    margin-bottom:8px;
}
.create-card p.sub{
    color:#777;
    margin-bottom:35px;
}
.form-label{ font-weight:600; color:#4B1D66; margin-bottom:6px; }
.form-control, .form-select{
    border-radius:12px !important;
    border:1.5px solid #E9D8FD !important;
    padding:13px 16px !important;
    font-size:15px;
    transition:.3s;
}
.form-control:focus, .form-select:focus{
    border-color:#6B2D8B !important;
    box-shadow:0 0 0 3px rgba(107,45,139,.1) !important;
}
.image-drop{
    border:2px dashed #C084FC;
    border-radius:16px;
    padding:40px;
    text-align:center;
    cursor:pointer;
    transition:.3s;
    background:#faf7ff;
}
.image-drop:hover{ border-color:#6B2D8B; background:#f3e8ff; }
.image-drop i{ font-size:48px; color:#C084FC; display:block; margin-bottom:12px; }
#image-preview{
    width:100%;
    max-height:280px;
    object-fit:cover;
    border-radius:14px;
    margin-top:18px;
}
.btn-submit{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B,#A855F7);
    color:white;
    border:none;
    border-radius:14px;
    padding:16px 40px;
    font-size:17px;
    font-weight:700;
    width:100%;
    transition:.3s;
    cursor:pointer;
}
.btn-submit:hover{ opacity:.92; transform:translateY(-2px); }
.alert-error{
    background:#fff0f0;
    border:1px solid #ffcccc;
    border-radius:12px;
    padding:16px 20px;
    margin-bottom:25px;
    color:#c0392b;
}
.section-divider{
    border:none;
    border-top:1.5px solid #E9D8FD;
    margin:30px 0;
}
</style>

<div class="create-page">
<div class="container">
<div class="create-card">

    <h2>Create a Listing</h2>
    <p class="sub">Fill in the details below to list your product on Allure Capelli.</p>

    <?php if($errors): ?>
        <div class="alert-error">
            <?php foreach($errors as $e): ?>
                <div>• <?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <!-- TITLE -->
        <div class="mb-4">
            <label class="form-label">Product Title *</label>
            <input type="text" name="title" class="form-control"
                placeholder="e.g. 30 inch Body Wave Wig"
                value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                maxlength="150">
        </div>

        <!-- CATEGORY + CONDITION -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select">
                    <option value="">Select category...</option>
                    <?php foreach($cats as $c): ?>
                        <option value="<?php echo $c['category_id']; ?>"
                            <?php echo (($_POST['category_id'] ?? '') == $c['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Condition *</label>
                <select name="condition" class="form-select">
                    <option value="">Select condition...</option>
                    <option value="New" <?php echo (($_POST['condition'] ?? '') === 'New') ? 'selected' : ''; ?>>New</option>
                    <option value="Like New" <?php echo (($_POST['condition'] ?? '') === 'Like New') ? 'selected' : ''; ?>>Like New</option>
                    <option value="Good" <?php echo (($_POST['condition'] ?? '') === 'Good') ? 'selected' : ''; ?>>Good</option>
                    <option value="Fair" <?php echo (($_POST['condition'] ?? '') === 'Fair') ? 'selected' : ''; ?>>Fair</option>
                </select>
            </div>
        </div>

        <!-- DESCRIPTION -->
        <div class="mb-4">
            <label class="form-label">Description *</label>
            <textarea name="description" class="form-control" rows="5"
                placeholder="Describe your product — length, texture, colour, brand, etc."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
        </div>

        <!-- PRICE + WHATSAPP -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Price (R) *</label>
                <input type="number" name="price" class="form-control"
                    placeholder="e.g. 850"
                    value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                    min="1" step="0.01">
            </div>
            <div class="col-md-6">
                <label class="form-label">WhatsApp Number</label>
                <input type="text" name="whatsapp" class="form-control"
                    placeholder="e.g. 0821234567"
                    value="<?php echo htmlspecialchars($_POST['whatsapp'] ?? ''); ?>">
            </div>
        </div>

        <hr class="section-divider">

        <!-- IMAGE -->
        <div class="mb-4">
            <label class="form-label">Product Image *</label>
            <div class="image-drop" onclick="document.getElementById('listing-image-input').click()">
                <i class="bi bi-cloud-arrow-up"></i>
                <strong>Click to upload image</strong>
                <p style="color:#999;font-size:14px;margin-top:6px;">JPG, PNG, WEBP or GIF — max 5MB</p>
            </div>
            <input type="file" name="image" id="listing-image-input" accept="image/*" class="d-none">
            <img id="image-preview" class="d-none">
        </div>

        <button type="submit" class="btn-submit">
            <i class="bi bi-plus-circle me-2"></i>
            Publish Listing
        </button>

    </form>

</div>
</div>
</div>

<?php include 'includes/footer.php'; ?>
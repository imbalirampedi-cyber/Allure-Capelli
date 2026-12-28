<?php
// ================================================================
// FILE: reset_password.php
// PURPOSE: Reset Password Page (Token-validated)
// ================================================================

require_once 'includes/db.php';

$error = '';
$success = false;
$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    $error = "Invalid reset token. No token provided.";
} else {
    // Check if token exists and is not expired
    $stmt = $pdo->prepare("
        SELECT user_id, username 
        FROM users 
        WHERE reset_token = ? AND reset_expires > NOW() 
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = "This password reset token is invalid, expired, or has already been used.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit']) && !$error && $user) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in all password fields.";
    } elseif (strlen($password) < 6) {
        $error = "Your new password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "The passwords do not match. Please re-enter them.";
    } else {
        // Hash the new password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Update the password and clear the reset token fields
        $update_stmt = $pdo->prepare("
            UPDATE users 
            SET password_hash = ?, reset_token = NULL, reset_expires = NULL 
            WHERE user_id = ?
        ");
        $update_stmt->execute([$password_hash, $user['user_id']]);

        // Redirect to login page with success notification
        header("Location: login.php?reset=success");
        exit();
    }
}

$page_title = 'Reset Password';
include 'includes/header.php';
?>

<style>
.auth-page {
    background: radial-gradient(circle at 10% 20%, #F5E6FF 0%, #FAFAFA 90%) !important;
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px 20px;
}
.auth-card {
    background: white;
    border-radius: 28px;
    box-shadow: 0 10px 40px rgba(107, 45, 139, 0.1);
    border: 1.5px solid rgba(107, 45, 139, 0.08);
    padding: 45px;
    max-width: 500px;
    width: 100%;
}
.auth-card h2 {
    font-size: 32px;
    font-weight: 800;
    color: #4B1D66;
    margin-bottom: 15px;
    text-align: center;
}
.auth-card p.subtitle {
    color: #666;
    font-size: 15px;
    text-align: center;
    margin-bottom: 30px;
    line-height: 1.6;
}
.form-label {
    font-weight: 600;
    color: #4B1D66;
    margin-bottom: 8px;
    font-size: 14px;
}
.form-control {
    border-radius: 12px !important;
    border: 1.5px solid #E9D8FD !important;
    padding: 12px 16px !important;
    font-size: 15px;
}
.form-control:focus {
    border-color: #6B2D8B !important;
    box-shadow: 0 0 0 4px rgba(107, 45, 139, 0.1) !important;
}
.btn-auth {
    background: linear-gradient(135deg, #4B1D66, #6B2D8B) !important;
    color: white !important;
    border: none !important;
    padding: 14px;
    border-radius: 12px !important;
    font-weight: 700 !important;
    width: 100%;
    font-size: 16px;
    transition: 0.3s;
    margin-top: 10px;
}
.btn-auth:hover {
    opacity: 0.95;
    transform: translateY(-2px);
}
.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 14px;
}
.back-link {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #6B2D8B;
    text-decoration: none;
    font-weight: 600;
}
.back-link:hover {
    text-decoration: underline;
}
</style>

<div class="auth-page">
    <div class="auth-card">
        <h2>Reset Password</h2>
        
        <?php if (!empty($error) && !$user): ?>
            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <p class="subtitle">
                Please request another password reset link to update your credentials.
            </p>
            <a href="forgot_password.php" class="btn-auth text-center d-block text-decoration-none">
                Request Reset Link
            </a>
        <?php else: ?>
            <p class="subtitle">
                Hello, <strong>@<?php echo htmlspecialchars($user['username']); ?></strong>. Please enter your new secure password below.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                </div>
                <button type="submit" name="submit" class="btn-auth">
                    Update Password
                </button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="back-link">
            <i class="bi bi-arrow-left me-1"></i> Back to Login
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

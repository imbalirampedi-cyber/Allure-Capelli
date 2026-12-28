<?php
// ================================================================
// FILE: forgot_password.php
// PURPOSE: Request Password Reset Page
// ================================================================

require_once 'includes/db.php';

$error = '';
$success_message = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if the user exists
        $stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Generate a secure token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store in database
            $update_stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE user_id = ?");
            $update_stmt->execute([$token, $expires, $user['user_id']]);

            // Construct reset link
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $domainName = $_SERVER['HTTP_HOST'];
            $reset_link = $protocol . $domainName . '/allure_capelli/reset_password.php?token=' . $token;

            $success_message = "A password reset request has been processed successfully.";
        } else {
            // For security, do not explicitly reveal if email is not found, or show a clear diagnostic message since we are in debug/testing mode
            $error = "No user found with that email address.";
        }
    }
}

$page_title = 'Forgot Password';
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
.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 14px;
}
.alert-success {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 14px;
}
.debug-box {
    background: #FFF9E6;
    border: 1.5px dashed #D4AF37;
    border-radius: 16px;
    padding: 20px;
    margin-top: 25px;
}
.debug-box h4 {
    color: #AA7C11;
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.debug-link {
    word-break: break-all;
    font-family: monospace;
    font-size: 13px;
    background: white;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #FFE082;
    display: block;
    margin-top: 8px;
    color: #6B2D8B;
    text-decoration: none;
    font-weight: 600;
}
.debug-link:hover {
    background: #FFF3CD;
}
</style>

<div class="auth-page">
    <div class="auth-card">
        <h2>Forgot Password</h2>
        <p class="subtitle">
            Enter your registered email address below and we will help you reset your password.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
            
            <?php if (!empty($reset_link)): ?>
                <div class="debug-box">
                    <h4><i class="bi bi-bug-fill"></i> Sandbox Debug Mode</h4>
                    <p style="font-size: 13px; color: #666; margin-bottom: 10px; line-height: 1.5;">
                        Since email transmission can be blocked or delayed in shared environments, the system has printed the password reset link directly below for ease of testing:
                    </p>
                    <a href="<?php echo htmlspecialchars($reset_link); ?>" class="debug-link" target="_blank">
                        <?php echo htmlspecialchars($reset_link); ?>
                    </a>
                    <p style="font-size: 11px; color: #888; margin-top: 10px; margin-bottom: 0;">
                        Click the link above to proceed directly to the password reset page.
                    </p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="e.g. stacy@gmail.com" required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <button type="submit" name="submit" class="btn-auth">
                    Generate Reset Link
                </button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="back-link">
            <i class="bi bi-arrow-left me-1"></i> Back to Login
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

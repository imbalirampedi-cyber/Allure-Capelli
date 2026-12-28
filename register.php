<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
if(isset($_SESSION['user_id'])){ header('Location: /allure_capelli/dashboard.php'); exit; }
$page_title = 'Register';
$errors = [];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $username = trim($_POST['username']??'');
    $email    = trim($_POST['email']??'');
    $password = $_POST['password']??'';
    $confirm  = $_POST['confirm']??'';
    if(!$username)                             $errors[]='Username is required.';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Valid email required.';
    if(strlen($password)<6)                    $errors[]='Password must be at least 6 characters.';
    if($password!==$confirm)                   $errors[]='Passwords do not match.';
    if(empty($errors)){
        $chk=$pdo->prepare("SELECT user_id FROM users WHERE email=? OR username=?");
        $chk->execute([$email,$username]);
        if($chk->fetch()){ $errors[]='Email or username already taken.'; }
        else {
            $ins=$pdo->prepare("INSERT INTO users (username,email,password_hash,role,created_at) VALUES (?,?,?,'user',NOW())");
            $ins->execute([$username,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $uid=$pdo->lastInsertId();
            $_SESSION['user_id']=$uid;
            $_SESSION['username']=$username;
            $_SESSION['role']='user';
            header('Location: /allure_capelli/welcome.php'); exit;
        }
    }
}
include 'includes/header.php';
?>
<style>
.auth-wrap{min-height:90vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;background:linear-gradient(135deg,#1a0830 0%,#4B1D66 100%);}
.auth-card{background:#fff;border-radius:28px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.25);width:100%;max-width:520px;}
.auth-top{background:linear-gradient(135deg,#4B1D66,#9C4DCC);padding:40px 40px 32px;text-align:center;color:#fff;}
.auth-top .logo{font-size:22px;font-weight:800;display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:16px;opacity:.9;}
.auth-top .logo-icon{width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;}
.auth-top h2{font-size:26px;font-weight:800;margin-bottom:6px;}
.auth-top p{opacity:.75;font-size:14px;margin:0;}
.auth-body{padding:36px 40px;}
.form-label{font-weight:600;color:#4B1D66;font-size:14px;margin-bottom:7px;}
.form-control{border:2px solid #E9D8FD;border-radius:12px;padding:12px 16px 12px 44px;font-size:15px;font-family:'Poppins',sans-serif;transition:.3s;width:100%;}
.form-control:focus{border-color:#6B2D8B;box-shadow:0 0 0 4px rgba(107,45,139,.08);outline:none;}
.input-icon-wrap{position:relative;}
.input-icon{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#9C4DCC;font-size:17px;pointer-events:none;}
.btn-auth{width:100%;background:linear-gradient(135deg,#4B1D66,#9C4DCC);color:#fff;border:none;padding:15px;border-radius:14px;font-weight:700;font-size:16px;cursor:pointer;transition:.3s;font-family:'Poppins',sans-serif;}
.btn-auth:hover{opacity:.92;transform:translateY(-2px);}
.auth-footer{text-align:center;margin-top:20px;font-size:14px;color:#888;}
.auth-footer a{color:#6B2D8B;font-weight:700;}
.perk{display:flex;align-items:center;gap:10px;font-size:13px;color:rgba(255,255,255,.8);margin-bottom:8px;}
.perk i{color:#C084FC;}
.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #9C4DCC;
    z-index: 10;
    font-size: 18px;
    transition: color 0.2s;
}
.password-toggle:hover {
    color: #4B1D66;
}
.password-input {
    padding-right: 44px;
}
.strength-wrapper {
    margin-top: 10px;
    display: none;
}
.strength-bar-container {
    height: 6px;
    background-color: #E9D8FD;
    border-radius: 50px;
    overflow: hidden;
    margin-bottom: 6px;
}
.strength-bar {
    height: 100%;
    width: 0%;
    border-radius: 50px;
    transition: width 0.3s ease, background-color 0.3s ease;
}
.strength-text {
    font-size: 13px;
    font-weight: 600;
}
.strength-text.weak { color: #EF4444; }
.strength-text.medium { color: #F59E0B; }
.strength-text.strong { color: #10B981; }
</style>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-top">
      <div class="logo"><div class="logo-icon"><i class="bi bi-scissors"></i></div>Allure Capelli</div>
      <h2>Create Free Account</h2>
      <p>Join thousands of beauty entrepreneurs today</p>
      <div class="mt-3 text-start">
        <div class="perk"><i class="bi bi-check-circle-fill"></i>Free to join — no monthly fees</div>
        <div class="perk"><i class="bi bi-check-circle-fill"></i>List unlimited products</div>
        <div class="perk"><i class="bi bi-check-circle-fill"></i>Connect with buyers nationwide</div>
      </div>
    </div>
    <div class="auth-body">
      <?php if($errors): ?>
        <div class="alert rounded-3 mb-4" style="background:#fef2f2;border:1px solid #fecaca;color:#dc2626;font-size:14px;padding:13px 16px;">
          <?php foreach($errors as $e): ?><div><i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($e);?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Username</label>
          <div class="input-icon-wrap">
            <i class="input-icon bi bi-person"></i>
            <input type="text" name="username" class="form-control" placeholder="Choose a username" value="<?php echo htmlspecialchars($_POST['username']??'');?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <div class="input-icon-wrap">
            <i class="input-icon bi bi-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email']??'');?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap">
            <i class="input-icon bi bi-lock"></i>
            <input type="password" id="register-password" name="password" class="form-control password-input" placeholder="Minimum 6 characters">
            <i class="bi bi-eye-slash password-toggle" onclick="togglePasswordVisibility('register-password', this)"></i>
          </div>
          <!-- Strength Indicator -->
          <div class="strength-wrapper" id="strength-wrapper">
            <div class="strength-bar-container">
              <div class="strength-bar" id="strength-bar"></div>
            </div>
            <span class="strength-text" id="strength-text">Strength: Too short</span>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm Password</label>
          <div class="input-icon-wrap">
            <i class="input-icon bi bi-lock-fill"></i>
            <input type="password" id="register-confirm" name="confirm" class="form-control password-input" placeholder="Repeat your password">
            <i class="bi bi-eye-slash password-toggle" onclick="togglePasswordVisibility('register-confirm', this)"></i>
          </div>
        </div>
        <button type="submit" class="btn-auth"><i class="bi bi-person-plus me-2"></i>Create My Account</button>
      </form>
      <div class="auth-footer">Already have an account? <a href="login.php">Sign in</a></div>

<script>
function togglePasswordVisibility(inputId, toggleIcon) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        toggleIcon.classList.remove('bi-eye-slash');
        toggleIcon.classList.add('bi-eye');
    } else {
        input.type = 'password';
        toggleIcon.classList.remove('bi-eye');
        toggleIcon.classList.add('bi-eye-slash');
    }
}

document.getElementById('register-password').addEventListener('input', function() {
    const val = this.value;
    const wrapper = document.getElementById('strength-wrapper');
    const bar = document.getElementById('strength-bar');
    const text = document.getElementById('strength-text');

    if (val.length === 0) {
        wrapper.style.display = 'none';
        return;
    }

    wrapper.style.display = 'block';

    let score = 0;
    
    // Length check
    if (val.length >= 6) score += 1;
    if (val.length >= 10) score += 1;

    // Complexity checks
    if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score += 1; // Mixed case
    if (/\d/.test(val)) score += 1; // Numbers
    if (/[^a-zA-Z\d]/.test(val)) score += 1; // Special chars

    // Determine strength
    if (val.length < 6) {
        bar.style.width = '20%';
        bar.style.backgroundColor = '#EF4444'; // Red
        text.innerText = 'Strength: Too short (min 6 chars)';
        text.className = 'strength-text weak';
    } else if (score <= 2) {
        bar.style.width = '40%';
        bar.style.backgroundColor = '#EF4444'; // Red
        text.innerText = 'Strength: Weak';
        text.className = 'strength-text weak';
    } else if (score === 3 || score === 4) {
        bar.style.width = '70%';
        bar.style.backgroundColor = '#F59E0B'; // Orange
        text.innerText = 'Strength: Medium';
        text.className = 'strength-text medium';
    } else {
        bar.style.width = '100%';
        bar.style.backgroundColor = '#10B981'; // Green
        text.innerText = 'Strength: Strong';
        text.className = 'strength-text strong';
    }
});
</script>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
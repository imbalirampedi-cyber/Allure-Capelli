<?php
// ================================================================
// FILE: login.php
// PURPOSE: Modern User Login Page
// ================================================================

session_start();

require_once 'includes/config.php';

$error = '';

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)){

        $error = "Please enter email and password.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM users WHERE email = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($result) > 0){

            $user = mysqli_fetch_assoc($result);

            if(password_verify($password, $user['password_hash'])){

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header("Location: dashboard.php");
                exit();

            } else {

                $error = "Incorrect password.";

            }

        } else {

            $error = "No account found with that email.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Allure Capelli</title>

<style>

/* =====================================================
   ROOT
===================================================== */

:root{
    --purple:#6B2D8B;
    --purple-dark:#4B1D66;
    --purple-light:#F3E8FF;
    --text:#222;
    --muted:#777;
}

/* =====================================================
   RESET
===================================================== */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    min-height:100vh;

    display:flex;
    justify-content:center;
    align-items:center;

    background:
    linear-gradient(
        135deg,
        rgba(75,29,102,.92),
        rgba(107,45,139,.88)
    ),
    url('images/login-bg.jpg');

    background-size:cover;
    background-position:center;
}

/* =====================================================
   LOGIN CARD
===================================================== */

.login-card{

    width:100%;
    max-width:420px;

    background:rgba(255,255,255,.12);

    backdrop-filter:blur(12px);

    padding:40px;

    border-radius:24px;

    border:1px solid rgba(255,255,255,.2);

    box-shadow:
    0 15px 40px rgba(0,0,0,.25);

    color:white;
}

/* =====================================================
   TITLE
===================================================== */

.logo{
    text-align:center;
    margin-bottom:10px;
    font-size:42px;
}

.login-card h2{
    text-align:center;
    font-size:32px;
    margin-bottom:10px;
}

.subtitle{
    text-align:center;
    color:#eee;
    margin-bottom:30px;
    line-height:1.6;
}

/* =====================================================
   FORM
===================================================== */

.form-group{
    margin-bottom:20px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    font-size:14px;
    color:#eee;
}

.form-control{

    width:100%;

    padding:14px 16px;

    border:none;

    border-radius:12px;

    background:rgba(255,255,255,.15);

    color:white;

    font-size:15px;

    outline:none;
}

.form-control::placeholder{
    color:#ddd;
}

/* =====================================================
   BUTTON
===================================================== */

.btn-login{

    width:100%;

    padding:15px;

    border:none;

    border-radius:12px;

    background:white;

    color:var(--purple);

    font-size:16px;

    font-weight:700;

    cursor:pointer;

    transition:.3s;
}

.btn-login:hover{

    background:var(--purple-light);

    transform:translateY(-2px);
}

/* =====================================================
   ERROR
===================================================== */

.alert-danger{
    background:#ffdddd;
    color:#b30000;
    padding:14px;
    border-radius:10px;
    margin-bottom:20px;
    font-size:14px;
}

.alert-success {
    background: #dcfce7;
    color: #15803d;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
    border: 1px solid #bbf7d0;
}

/* =====================================================
   FOOTER TEXT
===================================================== */

.bottom-text{

    text-align:center;

    margin-top:25px;

    color:#eee;
}

.bottom-text a{

    color:white;

    font-weight:700;

    text-decoration:none;
}

.bottom-text a:hover{
    text-decoration:underline;
}

/* =====================================================
   MOBILE
===================================================== */

@media(max-width:500px){

    .login-card{
        margin:20px;
        padding:30px 25px;
    }

    .login-card h2{
        font-size:28px;
    }
}

</style>

</head>
<body>

<div class="login-card">



    <h2>Welcome Back</h2>

    <p class="subtitle">
        Login to your Allure Capelli account
        and continue shopping beautiful hair.
    </p>

    <?php if(isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
        <div class="alert-success">
            Password updated successfully! Please log in with your new password.
        </div>
    <?php endif; ?>

    <?php if(!empty($error)): ?>
        <div class="alert-danger">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="Enter your email"
                required
            >

        </div>

        <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <label style="margin-bottom: 0; display: inline-block;">Password</label>
                <a href="forgot_password.php" style="color: #eee; font-size: 13px; text-decoration: none; font-weight: 600;">Forgot Password?</a>
            </div>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                required
            >
        </div>

        <button
            type="submit"
            name="login"
            class="btn-login"
        >
            Log In
        </button>

    </form>

    <div class="bottom-text">

        Don't have an account?

        <a href="register.php">
            Register
        </a>

    </div>

</div>

</body>
</html>

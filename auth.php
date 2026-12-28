<?php
// ================================================================
// FILE: includes/auth.php
// PURPOSE: Session handling + Authentication + RBAC
// SAVE TO: C:\xampp\htdocs\allure_capelli\includes\auth.php
// ================================================================

// ------------------------------------------------
// START SESSION SAFELY
// ------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ------------------------------------------------
// CHECK IF USER IS LOGGED IN
// RETURNS: true / false
// ------------------------------------------------
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// ------------------------------------------------
// GET CURRENT USER ID
// RETURNS: user_id or null
// ------------------------------------------------
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// ------------------------------------------------
// GET CURRENT USER ROLE
// RETURNS:
// admin
// seller
// buyer
// moderator
// guest
// ------------------------------------------------
function current_role() {
    return $_SESSION['role'] ?? 'guest';
}

// ------------------------------------------------
// CHECK IF CURRENT USER IS ADMIN
// RETURNS: true / false
// ------------------------------------------------
function is_admin() {
    return current_role() === 'admin';
}

// ------------------------------------------------
// FORCE USER LOGIN
// Redirects to login page if not logged in
// ------------------------------------------------
function require_login() {

    if (!is_logged_in()) {

        header('Location: /allure_capelli/login.php');
        exit();

    }
}

// ------------------------------------------------
// ROLE-BASED ACCESS CONTROL (RBAC)
// Example:
// require_role('admin');
// require_role(['admin', 'moderator']);
// ------------------------------------------------
function require_role($allowed_roles) {

    require_login();

    $allowed_roles = (array) $allowed_roles;

    if (!in_array(current_role(), $allowed_roles)) {

        http_response_code(403);

        die("
        <div style='
            font-family:Arial;
            padding:40px;
            text-align:center;
        '>

            <h1 style='color:#6B2D8B'>
                Access Denied
            </h1>

            <p>
                You do not have permission to access this page.
            </p>

            <a href='/allure_capelli/index.php'
               style='
                    background:#6B2D8B;
                    color:white;
                    padding:12px 20px;
                    text-decoration:none;
                    border-radius:5px;
               '>
               Go Back Home
            </a>

        </div>
        ");

    }
}

// ------------------------------------------------
// OPTIONAL: LOGOUT USER
// ------------------------------------------------
function logout_user() {

    session_unset();
    session_destroy();

    header('Location: /allure_capelli/login.php');
    exit();

}
?>
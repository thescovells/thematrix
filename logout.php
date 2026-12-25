<?php
// ====================================================================
// The Matrix - Logout Handler
// ====================================================================

require_once 'config.php';

unset($_SESSION['thematrix_user_id']);
unset($_SESSION['thematrix_email']);
unset($_SESSION['thematrix_name']);

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}

@session_destroy();

header('Location: login.php');
exit;

<?php
// ====================================================================
// The Matrix - Authentication API
// Handles magic links, session checks, and logout
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$action = clean_str($_GET['action'] ?? $_POST['action'] ?? '');
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

try {
    if ($action === 'request_magic_link') {
        // Forward directly to request_magic_link logic
        require 'request_magic_link.php';
        exit;

    } elseif ($action === 'login' || $action === 'register') {
        json_response([
            'error' => 'Please sign in using your email to receive a secure magic link.'
        ], 400);

    } elseif ($action === 'logout') {
        unset($_SESSION['thematrix_user_id']);
        unset($_SESSION['thematrix_email']);
        unset($_SESSION['thematrix_name']);
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        @session_destroy();
        json_response(['success' => true]);

    } elseif ($action === 'check') {
        if (!empty($_SESSION['thematrix_user_id'])) {
            json_response([
                'authenticated' => true,
                'user' => [
                    'id' => $_SESSION['thematrix_user_id'],
                    'email' => $_SESSION['thematrix_email'] ?? '',
                    'name' => $_SESSION['thematrix_name'] ?? ''
                ]
            ]);
        } else {
            json_response(['authenticated' => false]);
        }
    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (Exception $e) {
    error_log("Auth error: " . $e->getMessage());
    json_response(['error' => 'A system error occurred during authentication.'], 500);
}

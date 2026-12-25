<?php
// ====================================================================
// Plot Twist - Configuration & Global Infrastructure
// ====================================================================

// Error reporting (friendly logging)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Application Timezone
date_default_timezone_set('Pacific/Auckland');

// Strict Cross-App Session Isolation for 'plot-twist'
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('plot_twist_session');

    $cookieParams = [
        'path' => '/plot-twist/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443),
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    session_set_cookie_params($cookieParams);
    session_start();
}

if (PHP_SAPI !== 'cli' && empty($_SESSION['plot_twist_csrf'])) {
    $_SESSION['plot_twist_csrf'] = bin2hex(random_bytes(32));
}

// Load shared scovell.xyz DB credentials when available
$sharedDbConfig = dirname(__DIR__) . '/api/db-config.php';
if (is_file($sharedDbConfig)) {
    require_once $sharedDbConfig;
}

// Optional local/standalone override (gitignored)
$localDbConfig = __DIR__ . '/config.local.php';
if (is_file($localDbConfig)) {
    require_once $localDbConfig;
}

$servername = defined('DB_HOST') ? DB_HOST : 'localhost';
$username   = defined('DB_USER') ? DB_USER : '';
$password   = defined('DB_PASS') ? DB_PASS : '';
$dbname     = defined('DB_NAME') ? DB_NAME : 'scovell';

// Establish secure PDO connection
$pdo = null;
try {
    $pdo = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
} catch (PDOException $e) {
    error_log("Database Connection Failed in Plot Twist App: " . $e->getMessage());
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed. Please ensure MySQL credentials and tables are configured.']);
        exit;
    }
}

// Uploads directory path
define('THEMATRIX_UPLOAD_DIR', __DIR__ . '/uploads/');
define('THEMATRIX_UPLOAD_URL', 'uploads/');

if (!file_exists(THEMATRIX_UPLOAD_DIR)) {
    @mkdir(THEMATRIX_UPLOAD_DIR, 0755, true);
}

// Helper: UUID v4 generator
function get_uuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// Helper: JSON response
function json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Helper: Get Base URL
function get_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'scovell.xyz';
    return $protocol . $host . '/plot-twist';
}

// Helper: Require Authentication
function require_auth() {
    if (empty($_SESSION['thematrix_user_id'])) {
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
            json_response(['error' => 'Unauthorized. Please sign in.'], 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
    return $_SESSION['thematrix_user_id'];
}

// Helper: Check if authenticated
function is_authenticated() {
    return !empty($_SESSION['thematrix_user_id']);
}

// Helper: Sanitize string input
function clean_str($val, $default = '') {
    if (!isset($val) || $val === null) return $default;
    return trim(strip_tags((string)$val));
}

// Helper: CSRF token management
function csrf_token() {
    if (empty($_SESSION['plot_twist_csrf'])) {
        $_SESSION['plot_twist_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['plot_twist_csrf'];
}

function verify_csrf() {
    $expected = (string)($_SESSION['plot_twist_csrf'] ?? '');
    $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
            json_response(['error' => 'Invalid or missing CSRF token. Please refresh the page.'], 403);
        }
        http_response_code(403);
        die('Invalid or missing CSRF token. Please go back, refresh, and try again.');
    }
}

function csrf_head_snippet() {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<meta name="csrf-token" content="' . $token . '">' . "\n"
        . '<script>(function(){var t="' . $token . '",f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||"GET").toUpperCase();if(m!=="GET"&&m!=="HEAD"&&m!=="OPTIONS"){var h=new Headers(o.headers||{});if(!h.has("X-CSRF-Token"))h.set("X-CSRF-Token",t);o.headers=h;}return f.call(this,u,o);};})();</script>';
}

// Automatically enforce CSRF on state-changing API requests
if (PHP_SAPI !== 'cli'
    && in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['POST', 'PUT', 'DELETE', 'PATCH'], true)
    && strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false
) {
    verify_csrf();
}

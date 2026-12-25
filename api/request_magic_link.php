<?php
// ====================================================================
// The Matrix - Magic Link & OTP Authentication API
// Generates link + 6-digit code, verifies codes & optional passwords
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = clean_str($input['action'] ?? $_GET['action'] ?? 'send_link');
$rawEmail = trim((string)($input['email'] ?? ''));
$email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);

if (!$email) {
    json_response(['success' => false, 'error' => 'Please provide a valid email address.'], 400);
}

$email = strtolower($email);

try {
    // -------------------------------------------------------------
    // ACTION 1: VERIFY 6-DIGIT OTP CODE
    // -------------------------------------------------------------
    if ($action === 'verify_otp') {
        $code = trim((string)($input['code'] ?? ''));
        $code = str_replace([' ', '-'], '', $code);

        if (empty($code) || strlen($code) !== 6) {
            json_response(['success' => false, 'error' => 'Please enter the 6-digit code from your email.'], 400);
        }

        $stmt = $pdo->prepare("SELECT id, name, email, magic_link_hash, token_expires_at FROM thematrix_users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || empty($user['magic_link_hash']) || empty($user['token_expires_at'])) {
            json_response(['success' => false, 'error' => 'No active sign-in request found. Please request a new link or code.'], 400);
        }

        if (time() > strtotime($user['token_expires_at'])) {
            json_response(['success' => false, 'error' => 'This code has expired. Please request a new one.'], 400);
        }

        $hashes = explode(':', $user['magic_link_hash']);
        $expectedOtpHash = $hashes[1] ?? '';

        if (empty($expectedOtpHash) || !hash_equals($expectedOtpHash, hash('sha256', $code))) {
            json_response(['success' => false, 'error' => 'Invalid verification code. Please check your email and try again.'], 400);
        }

        // Consume token to prevent replay
        $stmtClear = $pdo->prepare("UPDATE thematrix_users SET magic_link_hash = NULL, token_expires_at = NULL WHERE id = ?");
        $stmtClear->execute([$user['id']]);

        // Establish session
        $_SESSION['thematrix_user_id'] = $user['id'];
        $_SESSION['thematrix_email'] = $user['email'];
        $_SESSION['thematrix_name'] = $user['name'];

        json_response([
            'success' => true,
            'redirect' => 'dashboard.php'
        ]);

    // -------------------------------------------------------------
    // ACTION 2: PASSWORD SIGN-IN (OPT-IN ALTERNATIVE)
    // -------------------------------------------------------------
    } elseif ($action === 'password_login') {
        $password = (string)($input['password'] ?? '');
        if (empty($password)) {
            json_response(['success' => false, 'error' => 'Password is required.'], 400);
        }

        $stmt = $pdo->prepare("SELECT id, name, email, password_hash FROM thematrix_users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            json_response(['success' => false, 'error' => 'Invalid email or password. You can also sign in via magic link.'], 401);
        }

        $_SESSION['thematrix_user_id'] = $user['id'];
        $_SESSION['thematrix_email'] = $user['email'];
        $_SESSION['thematrix_name'] = $user['name'];

        json_response([
            'success' => true,
            'redirect' => 'dashboard.php'
        ]);

    // -------------------------------------------------------------
    // ACTION 3: SEND MAGIC LINK & 6-DIGIT OTP
    // -------------------------------------------------------------
    } else {
        // Check if user exists or auto-provision
        $stmt = $pdo->prepare("SELECT id, name FROM thematrix_users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $userId = get_uuid();
            $emailPrefix = explode('@', $email)[0];
            $formattedName = ucwords(str_replace(['.', '_', '-'], ' ', $emailPrefix));

            $stmtIns = $pdo->prepare("INSERT INTO thematrix_users (id, email, name, company) VALUES (?, ?, ?, NULL)");
            $stmtIns->execute([$userId, $email, $formattedName]);
        } else {
            $userId = $user['id'];
        }

        // Generate 32-byte URL token AND a 6-digit numeric OTP code
        $rawToken = bin2hex(random_bytes(32));
        $otpCode = sprintf('%06d', random_int(100000, 999999));

        $tokenHash = hash('sha256', $rawToken);
        $otpHash = hash('sha256', $otpCode);
        $combinedHash = $tokenHash . ':' . $otpHash;

        // Set 15-minute expiration
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Store hash in DB
        $stmtUpd = $pdo->prepare("UPDATE thematrix_users SET magic_link_hash = ?, token_expires_at = ? WHERE id = ?");
        $stmtUpd->execute([$combinedHash, $expires, $userId]);

        // Build URL
        $magicLinkUrl = get_base_url() . "/authenticate.php?email=" . urlencode($email) . "&token=" . $rawToken;

        // Compose email with BOTH the link and the 6-digit code
        $subject = "Your Sign-In Link & Code - The Matrix";
        $message = "Hello,\n\n"
                 . "You requested to sign in to The Matrix on scovell.xyz.\n\n"
                 . "Option 1: Click the link below to confirm your sign-in:\n"
                 . $magicLinkUrl . "\n\n"
                 . "Option 2: Or enter this 6-digit verification code on the sign-in screen:\n"
                 . "    " . substr($otpCode, 0, 3) . " " . substr($otpCode, 3, 3) . "\n\n"
                 . "(Valid for 15 minutes. If corporate security links pre-fetch links in your email, entering the 6-digit code directly ensures instant access without link scanner issues.)\n\n"
                 . "The Matrix Team";

        $domain = $_SERVER['HTTP_HOST'] ?? 'scovell.xyz';
        $headers = "From: The Matrix <noreply@" . $domain . ">\r\n"
                 . "Reply-To: noreply@" . $domain . "\r\n"
                 . "X-Mailer: PHP/" . phpversion();

        $mailSent = @mail($email, $subject, $message, $headers);

        error_log("[The Matrix Magic Link] Sent to $email: Code=$otpCode, URL=$magicLinkUrl");

        $response = [
            'success' => true,
            'message' => 'Magic link and 6-digit code sent! Check your inbox to complete sign-in.'
        ];

        if (!$mailSent) {
            $response['note'] = 'Notice: Local mail server not configured. Link and code logged to server error log.';
            if (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false || empty($_SERVER['HTTP_HOST'])) {
                $response['dev_magic_link'] = $magicLinkUrl;
                $response['dev_otp_code'] = $otpCode;
            }
        }

        json_response($response);
    }

} catch (PDOException $e) {
    error_log("Magic link error: " . $e->getMessage());
    json_response(['success' => false, 'error' => 'A database error occurred while processing your request.'], 500);
}

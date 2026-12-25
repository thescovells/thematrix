<?php
// ====================================================================
// Plot Twist - Magic Link Authentication Handler
// Protects against corporate email scanners by requiring an opt-in confirmation click
// ====================================================================

require_once 'config.php';

$rawEmail = trim((string)($_REQUEST['email'] ?? ''));
$email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
$token = clean_str($_REQUEST['token'] ?? '');

if (!$email || empty($token)) {
    renderErrorPage("Invalid Link Parameters", "Please request a fresh sign-in link from the login page.");
}

$email = strtolower($email);

try {
    // Lookup user by email
    $stmt = $pdo->prepare("SELECT id, name, email, magic_link_hash, token_expires_at FROM thematrix_users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || empty($user['magic_link_hash']) || empty($user['token_expires_at'])) {
        renderErrorPage("Sign-In Link Expired or Already Used", "This sign-in link has already been used or has expired. Please request a fresh magic link.");
    }

    // Check expiration (15 mins)
    $expiresAt = strtotime($user['token_expires_at']);
    if (time() > $expiresAt) {
        renderErrorPage("Sign-In Link Expired", "Magic links expire after 15 minutes for your security. Please request a new link.");
    }

    // Extract token hash from magic_link_hash (stored as tokenHash:otpHash)
    $hashes = explode(':', $user['magic_link_hash']);
    $expectedTokenHash = $hashes[0] ?? '';

    // Verify token hash
    $actualHash = hash('sha256', $token);
    if (empty($expectedTokenHash) || !hash_equals($expectedTokenHash, $actualHash)) {
        renderErrorPage("Invalid Security Token", "The security token in this link is invalid or has been modified. Please request a new link.");
    }

    // -------------------------------------------------------------
    // POST REQUEST: The actual human user clicked "Confirm & Sign In"
    // -------------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        // Consume token to prevent replay
        $stmtClear = $pdo->prepare("UPDATE thematrix_users SET magic_link_hash = NULL, token_expires_at = NULL WHERE id = ?");
        $stmtClear->execute([$user['id']]);

        // Establish authenticated session
        $_SESSION['thematrix_user_id'] = $user['id'];
        $_SESSION['thematrix_email'] = $user['email'];
        $_SESSION['thematrix_name'] = $user['name'];

        // Redirect to dashboard
        header("Location: dashboard.php");
        exit;
    }

    // -------------------------------------------------------------
    // GET REQUEST: Corporate email scanner OR real user loading page
    // Render confirmation screen so scanners DO NOT consume the token!
    // -------------------------------------------------------------
    renderConfirmationPage($email, $user['name'], $token);

} catch (PDOException $e) {
    error_log("Authentication error: " . $e->getMessage());
    renderErrorPage("System Error", "A database error occurred during authentication. Please try again.");
}

// -------------------------------------------------------------
// UI Render Helpers
// -------------------------------------------------------------
function renderConfirmationPage($email, $name, $token) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Confirm Sign-In - Plot Twist</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>body { font-family: 'Inter', sans-serif; }</style>
    </head>
    <body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center items-center px-4 relative overflow-hidden">
        
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-indigo-600 rounded-full filter blur-[128px] opacity-25 pointer-events-none"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-emerald-600 rounded-full filter blur-[128px] opacity-20 pointer-events-none"></div>

        <div class="max-w-md w-full z-10">
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-400 text-white shadow-lg shadow-indigo-500/30 mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h1 class="text-2xl font-black text-white">Confirm Your Sign-In</h1>
                <p class="text-xs text-slate-400 mt-1">One click to safely enter your workspace</p>
            </div>

            <div class="bg-slate-900/90 backdrop-blur-xl border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl space-y-5">
                
                <div class="p-4 bg-slate-950 rounded-xl border border-slate-800/80 text-center">
                    <div class="text-xs text-slate-400 font-medium">Signing in as</div>
                    <div class="text-sm font-bold text-indigo-300 mt-0.5"><?php echo htmlspecialchars($email); ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Verified Magic Link Account</div>
                </div>

                <form method="POST" action="authenticate.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <button type="submit" autofocus class="w-full bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition-all text-sm flex items-center justify-center gap-2 transform active:scale-95">
                        <span>Continue to Plot Twist</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </form>

                <p class="text-[11px] text-slate-500 text-center leading-relaxed">
                    This step confirms you're human and prevents automated email scanners from using your one-time link.
                </p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

function renderErrorPage($title, $message) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title); ?> - Plot Twist</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>body { font-family: 'Inter', sans-serif; }</style>
    </head>
    <body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center items-center px-4">
        <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-950 text-rose-400 flex items-center justify-center mx-auto border border-rose-800">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h2 class="text-lg font-bold text-white"><?php echo htmlspecialchars($title); ?></h2>
            <p class="text-xs text-slate-400 leading-relaxed"><?php echo htmlspecialchars($message); ?></p>
            <div class="pt-2">
                <a href="login.php" class="inline-block bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-5 py-2.5 rounded-xl shadow transition">
                    &larr; Return to Sign In
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

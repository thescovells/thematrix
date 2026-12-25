<?php
require_once 'config.php';

if (is_authenticated()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Plot Twist</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col relative overflow-x-hidden">
    <?php $app_slug = 'plot-twist'; require_once __DIR__ . '/../components/brand-bar.php'; ?>
    <div class="flex-grow flex flex-col justify-center items-center px-4 sm:px-6 py-10 relative">

    <!-- Ambient background glows -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-indigo-600 rounded-full filter blur-[128px] opacity-30 pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-emerald-600 rounded-full filter blur-[128px] opacity-25 pointer-events-none"></div>

    <div class="max-w-md w-full z-10">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-400 text-white shadow-lg shadow-indigo-500/30 mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                </svg>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-white">PLOT TWIST</h1>
            <p class="text-slate-400 text-sm mt-1">Interactive 2D & 3D Spatial Idea & Consensus Mapping</p>
        </div>

        <!-- Auth Card -->
        <div class="bg-slate-900/90 backdrop-blur-xl border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl">
            
            <!-- Error Banner -->
            <div id="errorBox" class="hidden mb-4 p-3 bg-rose-950/60 border border-rose-800/80 rounded-xl text-rose-300 text-xs text-center font-medium"></div>

            <!-- VIEW 1: REQUEST MAGIC LINK / OTP (Default) -->
            <div id="viewRequestLink">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-white mb-1">Sign In to Your Workspace</h2>
                    <p class="text-xs text-slate-400 leading-relaxed">Enter your email address. We'll send a one-click sign-in link and a 6-digit passcode.</p>
                </div>

                <form onsubmit="handleSendLink(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                            Email Address
                        </label>
                        <div class="relative">
                            <input type="email" id="inputEmail" required 
                                   placeholder="you@example.com" 
                                   class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                        </div>
                    </div>

                    <button type="submit" id="btnSendLink" class="w-full bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-semibold py-2.5 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition-all text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Send Sign-In Link &amp; Code</span>
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-800/80 mt-5 text-center">
                    <button onclick="togglePasswordMode(true)" class="text-xs text-slate-400 hover:text-indigo-400 font-semibold transition">
                        Have a password set? Sign in with password &rarr;
                    </button>
                </div>
            </div>

            <!-- VIEW 2: ENTER 6-DIGIT CODE OR CLICK LINK (Post-send state) -->
            <div id="viewEnterCode" class="hidden space-y-5">
                <div class="p-4 bg-slate-950 rounded-xl border border-slate-800/80 text-center space-y-1">
                    <div class="w-8 h-8 rounded-full bg-emerald-950 text-emerald-300 flex items-center justify-center mx-auto mb-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <div class="text-xs font-bold text-white">We've sent a link &amp; 6-digit code</div>
                    <div class="text-[11px] text-indigo-300 font-semibold truncate" id="dispTargetEmail">you@example.com</div>
                </div>

                <div class="text-xs text-slate-300 leading-relaxed text-center">
                    Click the link in your email to confirm sign-in, <strong>or</strong> type the 6-digit code below to enter immediately:
                </div>

                <!-- 6-digit OTP Code Form -->
                <form onsubmit="handleVerifyOtp(event)" class="space-y-4">
                    <div>
                        <label class="block text-center text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                            Enter 6-Digit Code
                        </label>
                        <input type="text" id="inputOtpCode" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" required 
                               placeholder="123456" 
                               class="w-full bg-slate-950 border-2 border-slate-700 focus:border-indigo-500 rounded-xl py-3 text-center text-2xl tracking-[0.4em] font-mono font-bold text-white placeholder-slate-700 outline-none transition">
                    </div>

                    <button type="submit" id="btnVerifyCode" class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-600/30 transition-all text-sm flex items-center justify-center gap-2">
                        <span>Verify Code &amp; Enter &rarr;</span>
                    </button>
                </form>

                <!-- Dev Fallback Link -->
                <div id="devLinkBox" class="hidden p-3 bg-indigo-950/40 border border-indigo-900 rounded-xl text-[11px] text-indigo-300 text-center">
                    <span>Dev mode link: </span>
                    <a id="devLinkEl" href="#" class="underline font-mono">Click to authenticate</a>
                </div>

                <div class="text-center pt-2">
                    <button onclick="backToEmailInput()" class="text-xs text-slate-400 hover:text-slate-200 transition">
                        &larr; Re-enter email address
                    </button>
                </div>
            </div>

            <!-- VIEW 3: PASSWORD LOGIN (Opt-in alternative) -->
            <div id="viewPassword" class="hidden space-y-4">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-white mb-1">Sign In with Password</h2>
                    <p class="text-xs text-slate-400 leading-relaxed">For accounts with a pre-set password.</p>
                </div>

                <form onsubmit="handlePasswordLogin(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Email Address</label>
                        <input type="email" id="passEmail" required placeholder="you@example.com" class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Password</label>
                        <input type="password" id="passInput" required placeholder="••••••••" class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                    </div>

                    <button type="submit" id="btnPassSubmit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-2.5 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition-all text-sm">
                        Sign In with Password
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-800/80 mt-5 text-center">
                    <button onclick="togglePasswordMode(false)" class="text-xs text-slate-400 hover:text-indigo-400 font-semibold transition">
                        &larr; Switch back to Magic Link &amp; Code
                    </button>
                </div>
            </div>

        </div>

        <div class="text-center mt-6 text-xs text-slate-400 space-y-2">
            <div>
                <a href="/plot-twist/about.php" class="text-indigo-400 hover:underline">About</a> &bull;
                <a href="/plot-twist/manual.php" class="text-indigo-400 hover:underline">Manual</a> &bull;
                <a href="/plot-twist/api.php" class="text-indigo-400 hover:underline">API Docs</a> &bull;
                <a href="/tools-database/" class="text-slate-400 hover:underline">All Tools</a> &bull;
                <a href="/help.php?app=plot-twist" class="text-slate-400 hover:underline">Get Help</a>
            </div>
            <div class="text-[11px] text-slate-500">
                Built with joyful friction by <a href="/" class="text-slate-300 hover:underline">TheScovells</a> &bull;
                <a href="https://github.com/thescovells/plot-twist" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:underline">GitHub (GPL 3.0)</a> &bull;
                <a href="/privacy.php" class="text-slate-400 hover:underline">Privacy</a>
            </div>
        </div>
    </div>
    </div>

    <script>
        let currentEmail = '';

        function showError(msg) {
            const eb = document.getElementById('errorBox');
            eb.innerText = msg;
            eb.classList.remove('hidden');
        }

        function hideError() {
            document.getElementById('errorBox').classList.add('hidden');
        }

        function togglePasswordMode(showPassword) {
            hideError();
            document.getElementById('viewRequestLink').classList.toggle('hidden', showPassword);
            document.getElementById('viewEnterCode').classList.add('hidden');
            document.getElementById('viewPassword').classList.toggle('hidden', !showPassword);

            if (showPassword && currentEmail) {
                document.getElementById('passEmail').value = currentEmail;
            }
        }

        function backToEmailInput() {
            hideError();
            document.getElementById('viewRequestLink').classList.remove('hidden');
            document.getElementById('viewEnterCode').classList.add('hidden');
            document.getElementById('viewPassword').classList.add('hidden');
        }

        async function handleSendLink(e) {
            e.preventDefault();
            hideError();

            const emailInput = document.getElementById('inputEmail');
            const email = emailInput.value.trim().toLowerCase();

            if (!email || !email.includes('@')) {
                showError('Please enter a valid email address.');
                emailInput.focus();
                return;
            }

            currentEmail = email;
            const btn = document.getElementById('btnSendLink');
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span>Sending link &amp; code...</span>';

            try {
                const res = await fetch('api/request_magic_link.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'send_link', email })
                });
                const data = await res.json();

                if (data.success) {
                    document.getElementById('dispTargetEmail').innerText = email;
                    document.getElementById('viewRequestLink').classList.add('hidden');
                    document.getElementById('viewEnterCode').classList.remove('hidden');
                    document.getElementById('inputOtpCode').focus();

                    if (data.dev_magic_link) {
                        const dl = document.getElementById('devLinkEl');
                        dl.href = data.dev_magic_link;
                        document.getElementById('devLinkBox').classList.remove('hidden');
                    }
                    if (data.dev_otp_code) {
                        document.getElementById('inputOtpCode').value = data.dev_otp_code;
                    }
                } else {
                    showError(data.error || 'Failed to send sign-in link.');
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }
            } catch (err) {
                showError('Network error communicating with authentication server.');
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        }

        async function handleVerifyOtp(e) {
            e.preventDefault();
            hideError();

            const code = document.getElementById('inputOtpCode').value.trim();
            const btn = document.getElementById('btnVerifyCode');
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span>Verifying code...</span>';

            try {
                const res = await fetch('api/request_magic_link.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'verify_otp',
                        email: currentEmail,
                        code: code
                    })
                });
                const data = await res.json();

                if (data.success) {
                    window.location.href = data.redirect || 'dashboard.php';
                } else {
                    showError(data.error || 'Invalid code. Please try again.');
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }
            } catch (err) {
                showError('Error verifying code.');
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        }

        async function handlePasswordLogin(e) {
            e.preventDefault();
            hideError();

            const email = document.getElementById('passEmail').value.trim().toLowerCase();
            const password = document.getElementById('passInput').value;

            if (!email || !email.includes('@')) {
                showError('Please enter a valid email address.');
                return;
            }

            const btn = document.getElementById('btnPassSubmit');
            btn.disabled = true;
            btn.innerText = 'Signing in...';

            try {
                const res = await fetch('api/request_magic_link.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'password_login',
                        email: email,
                        password: password
                    })
                });
                const data = await res.json();

                if (data.success) {
                    window.location.href = data.redirect || 'dashboard.php';
                } else {
                    showError(data.error || 'Invalid email or password.');
                    btn.disabled = false;
                    btn.innerText = 'Sign In with Password';
                }
            } catch (err) {
                showError('Network error signing in.');
                btn.disabled = false;
                btn.innerText = 'Sign In with Password';
            }
        }
    </script>
</body>
</html>

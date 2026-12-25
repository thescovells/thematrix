<?php
$app_slug = 'plot-twist';
$page_title = 'API Documentation - Plot Twist';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">JSON API &amp; Agent Reference</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                API Documentation
            </h2>
            <p class="text-lg text-gray-700 font-medium max-w-3xl">
                Plot Twist exposes modular JSON endpoints under <code class="bg-gray-200 px-2 py-0.5 text-sm">/plot-twist/api/*.php</code> for managing projects, cards, dimensions, presets, survey submissions, and consensus statistics.
            </p>
        </div>

        <div class="bg-brand-dark text-brand-light p-6 md:p-8 messy-border space-y-3">
            <h3 class="font-display font-black text-xl uppercase text-brand-orange">Session, CSRF &amp; Isolation</h3>
            <ul class="space-y-2 text-sm text-gray-300 list-disc list-inside">
                <li><strong>Session Cookie:</strong> Scoped strictly to <code class="text-white">/plot-twist/</code> under <code class="text-white">plot_twist_session</code> (HttpOnly, SameSite=Lax).</li>
                <li><strong>CSRF Protection:</strong> All state-changing <code class="text-white">POST</code> requests require a valid <code class="text-white">X-CSRF-Token</code> header matching the active session.</li>
                <li><strong>Public Endpoints:</strong> <code class="text-white">api/request_magic_link.php</code>, <code class="text-white">api/submit_survey.php</code>, and <code class="text-white">api/matrix_data.php?token=...</code> (when project public view is enabled).</li>
                <li><strong>Authenticated Endpoints:</strong> Require an active session established via Magic Link / 6-digit OTP.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Auth &amp; Magic Links</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /plot-twist/api/request_magic_link.php</code>
                <code class="block text-xs bg-gray-100 p-2">GET /plot-twist/api/auth.php?action=check|logout</code>
                <p class="text-xs text-gray-600">Send magic link + 6-digit OTP, verify OTP, check session status, or sign out.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Projects &amp; Demo Seeding</h4>
                <code class="block text-xs bg-gray-100 p-2">GET|POST /plot-twist/api/projects.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /plot-twist/api/seed_demo.php</code>
                <p class="text-xs text-gray-600">List, create, update, toggle public share links, delete projects, or seed a demo project.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Cards, Dimensions &amp; Presets</h4>
                <code class="block text-xs bg-gray-100 p-2">/plot-twist/api/cards.php</code>
                <code class="block text-xs bg-gray-100 p-2">/plot-twist/api/dimensions.php &amp; presets.php</code>
                <p class="text-xs text-gray-600">CRUD for evaluation cards (including image uploads), custom axes, and saved 2D/3D quadrant cuts.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Surveys, Rating &amp; Matrix Data</h4>
                <code class="block text-xs bg-gray-100 p-2">/plot-twist/api/surveys.php &amp; submit_survey.php</code>
                <code class="block text-xs bg-gray-100 p-2">/plot-twist/api/rate_direct.php &amp; matrix_data.php</code>
                <p class="text-xs text-gray-600">Manage survey waves, submit respondent scores, direct-rate cards, and fetch aggregated means, standard deviations, and Delphi consensus scores.</p>
            </div>
        </div>

        <div class="bg-white p-6 messy-border-alt space-y-3">
            <h3 class="font-display font-black text-xl uppercase">Quick Example (cURL)</h3>
            <pre class="bg-brand-dark text-green-300 text-xs p-4 overflow-x-auto"><code>curl -s https://scovell.xyz/plot-twist/api/auth.php?action=check</code></pre>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>

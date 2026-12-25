<?php
$app_slug = 'plot-twist';
$page_title = 'Facilitator Manual - Plot Twist';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-dark text-brand-orange text-xs font-black uppercase tracking-widest px-3 py-1">Facilitator Playbook</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Facilitator Manual
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                How to set up a scoring project, collect independent team ratings, and run a high-signal consensus review in 2D and 3D.
            </p>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">01</span>
                <h3 class="font-display font-black text-2xl uppercase">Sign In &amp; Start a Project</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Passwordless Magic Link + 6-Digit Code:</strong> Enter any email on <a href="/plot-twist/login.php" class="text-brand-orange underline font-semibold">/plot-twist/login.php</a>. Click the confirmation link or enter the 6-digit code from your email (built to survive corporate email link scanners).</li>
                <li><strong>Try the 1-Click Demo:</strong> Click <em>Load Demo Agency Project</em> on the Dashboard to generate 8 sample cards, 4 dimensions, 3 presets, and 6 simulated respondent evaluations immediately.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border-alt space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-dark text-brand-orange font-display font-black text-xl px-3 py-1">02</span>
                <h3 class="font-display font-black text-2xl uppercase">Build Your Deck &amp; Dimensions</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Add Cards:</strong> Create the concepts, initiatives, or features you want to evaluate with a title, description, optional link, color tag, and thumbnail image.</li>
                <li><strong>Define Dimensions:</strong> Add 2 to 6 scoring axes (Bipolar semantic differential, Numeric 1&ndash;5 / 1&ndash;10, or Likert). Every axis normalizes automatically to [-100, +100].</li>
                <li><strong>Save Matrix Presets:</strong> Pair any X, Y (and optional Z) dimensions and label all four quadrants (e.g., <em>Quick Wins</em>, <em>Big Bets</em>, <em>Fill-Ins</em>, <em>Money Pits</em>).</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">03</span>
                <h3 class="font-display font-black text-2xl uppercase">Run a Survey Wave</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Create a Shareable Survey:</strong> Open the Surveys tab, generate a link (<code class="bg-gray-100 px-1.5 py-0.5 text-xs">/plot-twist/survey.php?slug=...</code>), and send it to stakeholders before or during your workshop.</li>
                <li><strong>Capture Certainty &amp; Notes:</strong> Respondents score card-by-card without needing an account, choosing their confidence level (Gut Feel / Moderate / High Confidence) and leaving qualitative notes.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border-alt space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-dark text-brand-orange font-display font-black text-xl px-3 py-1">04</span>
                <h3 class="font-display font-black text-2xl uppercase">Facilitate Consensus in 2D, 3D &amp; Print</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Inspect Divergence:</strong> Hover or click any card to reveal individual respondent dots and the Convex Hull cloud. Cards with low Delphi Consensus (%) are where the richest strategic debate lives.</li>
                <li><strong>Toggle 3D Mode:</strong> Switch to the Three.js 3D cube whenever a third dimension (like Effort, Risk, or Brand Fit) changes the priority order.</li>
                <li><strong>Share &amp; Export:</strong> Enable the public read-only link (<code class="bg-gray-100 px-1.5 py-0.5 text-xs">shared_matrix.php?token=...</code>) or open <code class="bg-gray-100 px-1.5 py-0.5 text-xs">print_matrix.php</code> for high-res PNG and PDF printouts.</li>
            </ul>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/plot-twist/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Open Plot Twist &rarr;
            </a>
            <a href="/plot-twist/api.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                API &amp; Agent Docs
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>

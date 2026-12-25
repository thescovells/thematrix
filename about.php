<?php
$app_slug = 'plot-twist';
$page_title = 'About Plot Twist';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-16">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">Cognitive Jamming &middot; Spatial Consensus</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Averages hide the <span class="text-brand-orange">real debate.</span>
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                Plot Twist is an interactive 2D and 3D spatial scoring studio that lets teams evaluate ideas across bespoke dimensions, collect independent survey scores, and visualize exact consensus clouds—not just sterile averages.
            </p>
        </div>

        <!-- The Unscrapable Insight -->
        <div class="bg-brand-dark text-brand-light p-8 md:p-10 messy-border space-y-4">
            <h3 class="text-xs font-black uppercase tracking-[0.2em] text-brand-orange">The Unscrapable Insight</h3>
            <p class="text-2xl md:text-3xl font-display font-bold leading-snug">
                &ldquo;Two ideas can land on the exact same spot on a 2x2 matrix for completely opposite reasons: everyone agreed on one, while half the room loved and half hated the other. Plotting the convex hull of disagreement turns silent compromises into honest strategic conversations.&rdquo;
            </p>
        </div>

        <!-- Core Capabilities -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">01</div>
                <h4 class="font-display font-bold text-xl uppercase">Bespoke Dimensions &amp; Presets</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Define Bipolar, Numeric, or Likert axes with your own language. All scales automatically normalize onto a unified [-100, +100] plane so you can swap axes on the fly and watch cards glide smoothly into new quadrants.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">02</div>
                <h4 class="font-display font-bold text-xl uppercase">Interactive 2D Canvas + 3D Cube</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Explore ideas on a zoomable, pannable 2D canvas with custom quadrant names, or flip into an interactive Three.js 3D spatial cube to plot X, Y, and Z simultaneously with drop-lines and 360&deg; orbit controls.
                </p>
            </div>

            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">03</div>
                <h4 class="font-display font-bold text-xl uppercase">Collaborative Survey Waves</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Share a clean no-login survey link so teammates, executives, or clients can rate cards independently—complete with certainty sliders (Gut Feel / Moderate / High Confidence) and qualitative comments.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">04</div>
                <h4 class="font-display font-bold text-xl uppercase">Consensus Hulls &amp; Print Export</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Hover or click any card to reveal the respondent swarm, Convex Hull boundary cloud, Delphi Consensus Score (0&ndash;100%), and epistemic weighted mean. Export clean print/PNG reports or share a read-only link.
                </p>
            </div>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/plot-twist/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Launch Plot Twist &rarr;
            </a>
            <a href="/plot-twist/manual.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                Read Facilitator Manual
            </a>
            <a href="https://github.com/thescovells/plot-twist" target="_blank" rel="noopener noreferrer" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest border-2 border-brand-dark hover:bg-brand-dark hover:text-white transition-colors">
                View Source on GitHub
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>

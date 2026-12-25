<?php
require_once 'config.php';

$slug = clean_str($_GET['slug'] ?? '');
if (empty($slug)) {
    die("Invalid or missing survey link.");
}

// Fetch survey & project
$stmtSurvey = $pdo->prepare("
    SELECT s.*, p.name as project_name, p.description as project_description 
    FROM thematrix_surveys s 
    JOIN thematrix_projects p ON s.project_id = p.id 
    WHERE s.slug = ?
");
$stmtSurvey->execute([$slug]);
$survey = $stmtSurvey->fetch();

if (!$survey) {
    die("Survey not found or link has expired.");
}

$isClosed = ($survey['status'] === 'closed');
$isCompleted = isset($_COOKIE['thematrix_survey_' . $slug . '_completed']);

// Fetch Cards
$stmtCards = $pdo->prepare("SELECT * FROM thematrix_cards WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
$stmtCards->execute([$survey['project_id']]);
$cards = $stmtCards->fetchAll();

// Fetch Dimensions
$stmtDims = $pdo->prepare("SELECT * FROM thematrix_dimensions WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
$stmtDims->execute([$survey['project_id']]);
$dimensions = $stmtDims->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($survey['title']); ?> - Plot Twist Survey</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between antialiased">

    <!-- Header -->
    <header class="bg-slate-900 border-b border-slate-800 py-4 px-4 sm:px-6">
        <div class="max-w-3xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-600 to-emerald-400 flex items-center justify-center text-white shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                </div>
                <div>
                    <h1 class="text-sm font-bold text-white"><?php echo htmlspecialchars($survey['title']); ?></h1>
                    <p class="text-[11px] text-slate-400"><?php echo htmlspecialchars($survey['project_name']); ?></p>
                </div>
            </div>

            <?php if (!$isCompleted && !$isClosed): ?>
            <div class="text-right">
                <span class="text-xs font-bold text-indigo-400" id="cardProgressText">Card 1 of <?php echo count($cards); ?></span>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Body Container -->
    <main class="flex-grow max-w-3xl w-full mx-auto px-4 sm:px-6 py-8 flex flex-col justify-center">

        <?php if ($isClosed): ?>
            <!-- Survey Closed State -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center shadow-xl">
                <div class="w-12 h-12 rounded-2xl bg-amber-950 text-amber-400 flex items-center justify-center mx-auto mb-4 border border-amber-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-3.5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h2 class="text-xl font-bold text-white mb-2">Survey Closed</h2>
                <p class="text-sm text-slate-400">This evaluation session has ended and is no longer accepting submissions. Thank you for your interest.</p>
            </div>

        <?php elseif ($isCompleted): ?>
            <!-- Already Completed State -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center shadow-xl">
                <div class="w-14 h-14 rounded-2xl bg-emerald-950 text-emerald-400 flex items-center justify-center mx-auto mb-4 border border-emerald-800">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h2 class="text-2xl font-bold text-white mb-2">Thank You!</h2>
                <p class="text-sm text-slate-300 mb-2">Your ratings and perspective have been recorded into the matrix.</p>
                <p class="text-xs text-slate-500">Your feedback is helping the agency visualize consensus and make informed strategic decisions.</p>
            </div>

        <?php else: ?>
            <!-- Interactive Survey Flow -->

            <!-- Step 0: Welcome & Identity Screen -->
            <div id="stepWelcome" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl space-y-6">
                <div>
                    <span class="text-[11px] font-bold text-indigo-400 uppercase tracking-wider">Stakeholder Evaluation</span>
                    <h2 class="text-2xl font-black text-white mt-1 mb-2"><?php echo htmlspecialchars($survey['title']); ?></h2>
                    <p class="text-sm text-slate-300 leading-relaxed"><?php echo htmlspecialchars($survey['description'] ?: 'Please score each item on the bespoke evaluation dimensions.'); ?></p>
                </div>

                <div class="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Your Information (Optional)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Your Name</label>
                            <input type="text" id="respName" placeholder="e.g. Alex Morgan" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Role / Department</label>
                            <input type="text" id="respRole" placeholder="e.g. Strategy / Creative / Client" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <div class="text-xs text-slate-500"><?php echo count($cards); ?> cards to evaluate &bull; ~3 mins</div>
                    <button onclick="startSurvey()" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition transform active:scale-95">
                        Begin Evaluation &rarr;
                    </button>
                </div>
            </div>

            <!-- Step 1: Card Rating Step (Dynamic) -->
            <div id="stepCardRating" class="hidden space-y-6">
                
                <!-- Progress Bar -->
                <div class="w-full bg-slate-900 h-1.5 rounded-full overflow-hidden">
                    <div id="surveyProgressBar" class="bg-indigo-500 h-full transition-all duration-300" style="width: 10%;"></div>
                </div>

                <!-- Active Card Container -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-2xl">
                    
                    <!-- Card Media / Banner -->
                    <div id="cardMediaContainer" class="h-44 sm:h-52 w-full bg-slate-950 relative overflow-hidden flex items-center justify-center">
                        <img id="cardImageEl" src="" class="w-full h-full object-cover hidden">
                        <div id="cardAvatarEl" class="w-16 h-16 rounded-2xl bg-slate-800 flex items-center justify-center text-2xl font-black text-indigo-400"></div>
                        <span id="cardColorPill" class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-slate-900"></span>
                    </div>

                    <!-- Card Header Info -->
                    <div class="p-6 pb-2 border-b border-slate-800/80">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="cardTitleEl" class="text-xl font-black text-white">Card Title</h2>
                                <p id="cardDescEl" class="text-xs text-slate-300 mt-1 leading-relaxed">Description</p>
                            </div>
                            <a id="cardUrlEl" href="#" target="_blank" class="hidden text-xs font-semibold text-indigo-400 hover:text-indigo-300 shrink-0 bg-slate-950 px-3 py-1.5 rounded-lg border border-slate-800">
                                View Link ↗
                            </a>
                        </div>
                    </div>

                    <!-- Dimension Scoring Form for this Card -->
                    <div class="p-6 space-y-6" id="dimensionsRatingForm">
                        <!-- Populated dynamically per dimension -->
                    </div>

                    <!-- Qualitative Notes (Optional) -->
                    <?php if (!empty($survey['allow_comments'])): ?>
                    <div class="px-6 pb-6 pt-0">
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Feedback Note / Rationale (Optional)</label>
                        <input type="text" id="cardCommentInput" placeholder="Add any thoughts or caveats about this concept..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                    </div>
                    <?php endif; ?>

                    <!-- Navigation Footer -->
                    <div class="p-4 sm:p-6 bg-slate-950/80 border-t border-slate-800 flex justify-between items-center">
                        <button onclick="prevCard()" id="btnPrevCard" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-900 border border-slate-800 transition disabled:opacity-30 disabled:pointer-events-none">
                            &larr; Previous
                        </button>
                        <button onclick="nextCard()" id="btnNextCard" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/30 transition">
                            Next Card &rarr;
                        </button>
                    </div>

                </div>

            </div>

            <!-- Step 2: Submission Success State -->
            <div id="stepSuccess" class="hidden bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center shadow-2xl">
                <div class="w-16 h-16 rounded-2xl bg-emerald-950 text-emerald-400 flex items-center justify-center mx-auto mb-4 border border-emerald-800 shadow-lg shadow-emerald-900/40">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h2 class="text-2xl font-black text-white mb-2">Submission Complete!</h2>
                <p class="text-sm text-slate-300 max-w-md mx-auto mb-4 leading-relaxed">Thank you for rating these concepts. Your evaluations have been integrated into the team's visual consensus matrix.</p>
                <div class="text-xs text-slate-500">You may now close this browser tab.</div>
            </div>

        <?php endif; ?>

    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 py-3 text-center text-[11px] text-slate-400">
        Powered by Plot Twist &bull; Interactive Spatial Consensus Platform &bull; <a href="/" class="text-indigo-400 hover:underline">TheScovells</a> &bull; <a href="/tools-database/" class="text-slate-400 hover:underline">All Tools</a>
    </footer>

    <script>
        const cardsData = <?php echo json_encode($cards); ?>;
        const dimsData = <?php echo json_encode($dimensions); ?>;
        const surveySlug = '<?php echo $slug; ?>';
        const includeCertainty = <?php echo !empty($survey['include_certainty']) ? 'true' : 'false'; ?>;

        let currentCardIndex = 0;
        const collectedScores = {}; // card_id -> { dim_id: { score, certainty }, comment: '' }

        // Initialize state
        cardsData.forEach(c => {
            collectedScores[c.id] = { dims: {}, comment: '' };
            dimsData.forEach(d => {
                const minV = !isNaN(parseFloat(d.min_value)) ? parseFloat(d.min_value) : -2;
                const maxV = !isNaN(parseFloat(d.max_value)) ? parseFloat(d.max_value) : 2;
                const defScore = Math.round(((minV + maxV) / 2) * 10) / 10;
                collectedScores[c.id].dims[d.id] = {
                    score: defScore,
                    certainty: 2
                };
            });
        });

        function startSurvey() {
            document.getElementById('stepWelcome').classList.add('hidden');
            document.getElementById('stepCardRating').classList.remove('hidden');
            showCard(0);
        }

        function showCard(index) {
            currentCardIndex = index;
            const card = cardsData[index];
            const total = cardsData.length;

            // Progress text and bar
            document.getElementById('cardProgressText').innerText = `Card ${index + 1} of ${total}`;
            document.getElementById('surveyProgressBar').style.width = `${((index + 1) / total) * 100}%`;

            // Card Media
            const imgEl = document.getElementById('cardImageEl');
            const avatarEl = document.getElementById('cardAvatarEl');
            if (card.image_url) {
                imgEl.src = card.image_url;
                imgEl.classList.remove('hidden');
                avatarEl.classList.add('hidden');
            } else {
                imgEl.classList.add('hidden');
                avatarEl.classList.remove('hidden');
                avatarEl.innerText = card.title ? card.title.charAt(0).toUpperCase() : 'C';
                avatarEl.style.color = card.color || '#3b82f6';
            }
            document.getElementById('cardColorPill').style.backgroundColor = card.color || '#3b82f6';

            // Card Text
            document.getElementById('cardTitleEl').innerText = card.title || 'Untitled';
            document.getElementById('cardDescEl').innerText = card.description || '';

            const urlEl = document.getElementById('cardUrlEl');
            if (card.url) {
                urlEl.href = card.url;
                urlEl.classList.remove('hidden');
            } else {
                urlEl.classList.add('hidden');
            }

            // Dimension Sliders
            renderDimensionSliders(card.id);

            // Previous note if any
            const commInput = document.getElementById('cardCommentInput');
            if (commInput) {
                commInput.value = collectedScores[card.id].comment || '';
            }

            // Buttons state
            document.getElementById('btnPrevCard').disabled = (index === 0);
            const nextBtn = document.getElementById('btnNextCard');
            if (index === total - 1) {
                nextBtn.innerText = 'Submit Evaluation ✔';
                nextBtn.className = 'px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-lg shadow-emerald-600/30 transition';
            } else {
                nextBtn.innerText = 'Next Card →';
                nextBtn.className = 'px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/30 transition';
            }
        }

        function renderDimensionSliders(cardId) {
            const form = document.getElementById('dimensionsRatingForm');
            form.innerHTML = '';

            dimsData.forEach(d => {
                const currentVal = collectedScores[cardId].dims[d.id].score;
                const currentCert = collectedScores[cardId].dims[d.id].certainty;

                const wrap = document.createElement('div');
                wrap.className = 'p-4 bg-slate-950 rounded-xl border border-slate-800/80 space-y-2';

                wrap.innerHTML = `
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-bold text-slate-200">${escapeHtml(d.name)}</span>
                        <span class="text-sm font-black text-indigo-400" id="val_disp_${d.id}">${currentVal}</span>
                    </div>

                    <div class="flex justify-between text-[10px] text-slate-400 font-bold">
                        <span>◂ ${escapeHtml(d.min_label)}</span>
                        <span>${escapeHtml(d.max_label)} ▸</span>
                    </div>

                    <input type="range" min="${d.min_value}" max="${d.max_value}" step="${d.step || 1}" value="${currentVal}"
                           oninput="onSliderChange('${cardId}', '${d.id}', this.value)"
                           class="w-full accent-indigo-500 cursor-pointer h-2 bg-slate-800 rounded-lg">

                    ${includeCertainty ? `
                        <div class="flex items-center justify-between pt-2 text-[11px] border-t border-slate-900">
                            <span class="text-slate-400">Certainty:</span>
                            <div class="flex items-center gap-2">
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" name="cert_${d.id}" value="1" ${currentCert === 1 ? 'checked' : ''} onchange="onCertChange('${cardId}', '${d.id}', 1)" class="text-indigo-600">
                                    <span class="text-[10px] text-slate-400">Gut Feel</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" name="cert_${d.id}" value="2" ${currentCert === 2 ? 'checked' : ''} onchange="onCertChange('${cardId}', '${d.id}', 2)" class="text-indigo-600">
                                    <span class="text-[10px] text-slate-400">Moderate</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" name="cert_${d.id}" value="3" ${currentCert === 3 ? 'checked' : ''} onchange="onCertChange('${cardId}', '${d.id}', 3)" class="text-indigo-600">
                                    <span class="text-[10px] text-slate-400">Confident</span>
                                </label>
                            </div>
                        </div>
                    ` : ''}
                `;
                form.appendChild(wrap);
            });
        }

        function onSliderChange(cardId, dimId, val) {
            collectedScores[cardId].dims[dimId].score = parseFloat(val);
            const disp = document.getElementById(`val_disp_${dimId}`);
            if (disp) disp.innerText = val;
        }

        function onCertChange(cardId, dimId, certVal) {
            collectedScores[cardId].dims[dimId].certainty = parseInt(certVal);
        }

        function saveCurrentCardComment() {
            const commInput = document.getElementById('cardCommentInput');
            if (commInput && cardsData[currentCardIndex]) {
                collectedScores[cardsData[currentCardIndex].id].comment = commInput.value.trim();
            }
        }

        function prevCard() {
            saveCurrentCardComment();
            if (currentCardIndex > 0) {
                showCard(currentCardIndex - 1);
            }
        }

        function nextCard() {
            saveCurrentCardComment();
            if (currentCardIndex < cardsData.length - 1) {
                showCard(currentCardIndex + 1);
            } else {
                submitSurvey();
            }
        }

        async function submitSurvey() {
            const btn = document.getElementById('btnNextCard');
            btn.disabled = true;
            btn.innerText = 'Submitting...';

            const formattedRatings = [];
            for (let cardId in collectedScores) {
                const cardObj = collectedScores[cardId];
                for (let dimId in cardObj.dims) {
                    formattedRatings.push({
                        card_id: cardId,
                        dimension_id: dimId,
                        score_value: cardObj.dims[dimId].score,
                        certainty_weight: cardObj.dims[dimId].certainty,
                        comment: cardObj.comment
                    });
                }
            }

            const payload = {
                slug: surveySlug,
                respondent_name: document.getElementById('respName') ? document.getElementById('respName').value : 'Anonymous',
                respondent_role: document.getElementById('respRole') ? document.getElementById('respRole').value : '',
                ratings: formattedRatings
            };

            try {
                const res = await fetch('api/submit_survey.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (data.success) {
                    document.getElementById('stepCardRating').classList.add('hidden');
                    document.getElementById('stepSuccess').classList.remove('hidden');
                } else {
                    alert(data.error || 'Failed to submit ratings.');
                    btn.disabled = false;
                    btn.innerText = 'Submit Evaluation ✔';
                }
            } catch (err) {
                alert('Error submitting survey: ' + err.message);
                btn.disabled = false;
                btn.innerText = 'Submit Evaluation ✔';
            }
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    </script>
</body>
</html>

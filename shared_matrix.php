<?php
require_once 'config.php';

$token = clean_str($_GET['token'] ?? '');
if (empty($token)) {
    die("Invalid or missing matrix share link.");
}

// Find project by share token
$stmt = $pdo->prepare("SELECT * FROM thematrix_projects WHERE share_token = ?");
$stmt->execute([$token]);
$project = $stmt->fetch();

if (!$project || !$project['allow_public_view']) {
    die("This matrix is not available for public view, or sharing is disabled by the owner.");
}

$projectId = $project['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - Visual Interactive Matrix</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Three.js for 3D Matrix -->
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
    <script src="assets/js/hull.js"></script>
    <script src="assets/js/matrix_2d.js?v=<?php echo filemtime('assets/js/matrix_2d.js'); ?>"></script>
    <script src="assets/js/matrix_3d.js?v=<?php echo filemtime('assets/js/matrix_3d.js'); ?>"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #0f172a; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased">

    <!-- Top Bar -->
    <header class="bg-slate-900 border-b border-slate-800 py-4 px-4 sm:px-6 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-indigo-600 to-emerald-400 flex items-center justify-center text-white shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                </div>
                <div>
                    <h1 class="text-sm font-bold text-white"><?php echo htmlspecialchars($project['name']); ?></h1>
                    <p class="text-[11px] text-slate-400">Interactive Spatial Consensus Matrix (Viewer Mode)</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button onclick="openPrintMatrixView()" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center gap-1.5" title="Printable Plain Background View">
                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print View</span>
                </button>
                <span class="px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider bg-indigo-950/80 text-indigo-300 border border-indigo-800 rounded-full">Client View</span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-4">
        
        <!-- Controls Bar -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl flex flex-wrap items-center justify-between gap-4">
            
            <div class="flex flex-wrap items-center gap-3">
                <div class="bg-slate-950 p-1 rounded-xl border border-slate-800 flex items-center">
                    <button onclick="setMatrixMode('2d')" id="btnMode2D" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 shadow transition">
                        2D Matrix
                    </button>
                    <button onclick="setMatrixMode('3d')" id="btnMode3D" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition">
                        3D Cube
                    </button>
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto max-w-md custom-scrollbar py-1" id="presetsChips"></div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">X:</label>
                    <select id="selXDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none"></select>
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Y:</label>
                    <select id="selYDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none"></select>
                </div>

                <div id="wrapZDim" class="hidden items-center gap-2">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Z:</label>
                    <select id="selZDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none"></select>
                </div>

                <!-- Bounds Toggle -->
                <button onclick="toggleConsensusHulls()" id="btnHullToggle" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs border border-slate-700 transition font-medium" title="Toggle Consensus Bounds">
                    Bounds: Hover Only
                </button>

                <!-- Reset View -->
                <button onclick="resetMatrixView()" class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs border border-slate-700 transition" title="Reset View">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </button>

                <!-- Print View -->
                <button onclick="openPrintMatrixView()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-xs border border-slate-700 transition flex items-center gap-1.5" title="Printable Plain Background View">
                    <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print View</span>
                </button>
            </div>

        </div>

        <!-- Canvas & Inspector -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            
            <div class="lg:col-span-3 bg-white rounded-2xl shadow-2xl border border-slate-800 overflow-hidden relative" style="height: 640px;">
                <div id="container2D" class="w-full h-full relative">
                    <canvas id="matrix2dCanvas" class="w-full h-full block cursor-grab"></canvas>
                </div>
                <div id="container3D" class="w-full h-full hidden relative bg-slate-900"></div>
            </div>

            <div class="lg:col-span-1 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl flex flex-col justify-between overflow-y-auto custom-scrollbar" style="max-height: 640px;" id="cardInspector">
                <div id="inspectorPlaceholder" class="text-center py-16 text-slate-500">
                    <div class="w-12 h-12 rounded-xl bg-slate-800/80 flex items-center justify-center mx-auto mb-3 text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                    </div>
                    <h4 class="text-sm font-semibold text-slate-300">Inspect a Card</h4>
                    <p class="text-xs mt-1">Hover or click any card on the matrix to view consensus distribution.</p>
                </div>

                <div id="inspectorContent" class="hidden space-y-4">
                    <div id="inspImageWrap" class="w-full h-32 rounded-xl overflow-hidden bg-slate-950 border border-slate-800 relative hidden">
                        <img id="inspImage" src="" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span id="inspColorDot" class="w-3 h-3 rounded-full bg-blue-500"></span>
                            <h3 id="inspTitle" class="text-base font-bold text-white leading-snug">Card Title</h3>
                        </div>
                        <p id="inspDesc" class="text-xs text-slate-400 leading-relaxed">Description</p>
                        <a id="inspUrl" href="#" target="_blank" class="inline-flex items-center gap-1 text-[11px] text-indigo-400 hover:text-indigo-300 font-semibold mt-2">
                            <span>Open Link ↗</span>
                        </a>
                    </div>

                    <div class="bg-slate-950 p-3.5 rounded-xl border border-slate-800 space-y-2.5">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Consensus Score</span>
                            <span id="inspConsensusBadge" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-950 text-emerald-300 border border-emerald-800">100%</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-800/80 text-center">
                            <div>
                                <div id="inspXVal" class="text-sm font-black text-indigo-400">+1.2</div>
                                <div id="inspXName" class="text-[10px] text-slate-400 uppercase font-bold truncate">X Axis</div>
                            </div>
                            <div>
                                <div id="inspYVal" class="text-sm font-black text-emerald-400">+0.8</div>
                                <div id="inspYName" class="text-[10px] text-slate-400 uppercase font-bold truncate">Y Axis</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Participant Ratings (<span id="inspRespCount">0</span>)</h4>
                        <div id="inspRespList" class="space-y-1.5 max-h-40 overflow-y-auto custom-scrollbar pr-1"></div>
                    </div>

                    <div id="inspCommentsSection" class="hidden">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Feedback Notes</h4>
                        <div id="inspCommentsList" class="space-y-2 max-h-36 overflow-y-auto custom-scrollbar text-xs text-slate-300 pr-1"></div>
                    </div>
                </div>

            </div>

        </div>

    </main>

    <script>
        const projectId = '<?php echo $projectId; ?>';
        const shareToken = '<?php echo $token; ?>';

        let matrix2D = null;
        let matrix3D = null;
        let projectData = null;
        let currentMode = '2d';
        let currentPresetId = null;

        window.addEventListener('DOMContentLoaded', async () => {
            matrix2D = new InteractiveMatrix2D('matrix2dCanvas', {
                onCardClick: (card, stats) => showCardInInspector(card, stats),
                onCardHover: (card, stats) => { if (card) showCardInInspector(card, stats); }
            });
            await loadSharedData();
        });

        async function loadSharedData() {
            try {
                const res = await fetch(`api/matrix_data.php?project_id=${projectId}&share_token=${shareToken}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);

                projectData = data;
                populateDimensionSelectors(data.dimensions);
                renderPresetChips(data.presets);

                if (data.presets && data.presets.length > 0) {
                    currentPresetId = data.presets[0].id;
                }

                matrix2D.setData(data.cards, data.dimensions, data.stats, data.presets[0] || null);
            } catch (err) {
                console.error("Shared matrix error:", err);
            }
        }

        function populateDimensionSelectors(dimensions) {
            const selX = document.getElementById('selXDim');
            const selY = document.getElementById('selYDim');
            const selZ = document.getElementById('selZDim');
            selX.innerHTML = '';
            selY.innerHTML = '';
            selZ.innerHTML = '';

            dimensions.forEach((dim, idx) => {
                const opt = `<option value="${dim.id}">${escapeHtml(dim.name)}</option>`;
                selX.innerHTML += opt;
                selY.innerHTML += opt;
                selZ.innerHTML += opt;
            });

            if (dimensions.length >= 2) selY.selectedIndex = 1;
            if (dimensions.length >= 3) selZ.selectedIndex = 2;
        }

        function renderPresetChips(presets) {
            const wrap = document.getElementById('presetsChips');
            wrap.innerHTML = '';

            presets.forEach((p, idx) => {
                const chip = document.createElement('button');
                chip.className = `px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap border transition ${idx === 0 ? 'bg-indigo-900/60 border-indigo-600 text-indigo-200' : 'bg-slate-950/80 border-slate-800 text-slate-300 hover:text-white'}`;
                chip.innerText = p.name;
                chip.onclick = () => activatePreset(p, chip);
                wrap.appendChild(chip);
            });
        }

        function activatePreset(preset, btnEl) {
            currentPresetId = preset ? preset.id : null;

            document.querySelectorAll('#presetsChips button').forEach(b => {
                b.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap border bg-slate-950/80 border-slate-800 text-slate-300 hover:text-white transition';
            });
            if (btnEl) btnEl.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap border bg-indigo-900/60 border-indigo-600 text-indigo-200 transition';

            document.getElementById('selXDim').value = preset.x_dimension_id;
            document.getElementById('selYDim').value = preset.y_dimension_id;
            if (preset.z_dimension_id) document.getElementById('selZDim').value = preset.z_dimension_id;

            if (currentMode === '2d' && matrix2D) {
                matrix2D.setPreset(preset);
            } else if (currentMode === '3d' && matrix3D) {
                matrix3D.setDimensions(preset.x_dimension_id, preset.y_dimension_id, preset.z_dimension_id);
            }
        }

        function onDimensionChange() {
            const xId = document.getElementById('selXDim').value;
            const yId = document.getElementById('selYDim').value;
            const zId = document.getElementById('selZDim').value;

            // Check if matches an existing preset
            if (projectData && projectData.presets) {
                const matched = projectData.presets.find(p => p.x_dimension_id === xId && p.y_dimension_id === yId);
                currentPresetId = matched ? matched.id : null;
            } else {
                currentPresetId = null;
            }

            if (currentMode === '2d' && matrix2D) {
                matrix2D.setDimensions(xId, yId);
            } else if (currentMode === '3d' && matrix3D) {
                matrix3D.setDimensions(xId, yId, zId);
            }
        }

        function openPrintMatrixView() {
            const pId = currentPresetId || '';
            const xDim = document.getElementById('selXDim') ? document.getElementById('selXDim').value : '';
            const yDim = document.getElementById('selYDim') ? document.getElementById('selYDim').value : '';
            const url = `print_matrix.php?project_id=${projectId}&share_token=${encodeURIComponent(shareToken)}&preset_id=${encodeURIComponent(pId)}&x_dim=${encodeURIComponent(xDim)}&y_dim=${encodeURIComponent(yDim)}`;
            window.open(url, '_blank');
        }

        function setMatrixMode(mode) {
            currentMode = mode;
            const is2D = mode === '2d';

            document.getElementById('btnMode2D').className = is2D ? 'px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 shadow transition' : 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition';
            document.getElementById('btnMode3D').className = !is2D ? 'px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 shadow transition' : 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition';

            document.getElementById('container2D').classList.toggle('hidden', !is2D);
            document.getElementById('container3D').classList.toggle('hidden', is2D);
            document.getElementById('wrapZDim').classList.toggle('hidden', is2D);
            document.getElementById('wrapZDim').classList.toggle('flex', !is2D);

            if (!is2D) {
                if (!matrix3D) {
                    matrix3D = new InteractiveMatrix3D('container3D', {
                        onCardClick: (card, stats) => showCardInInspector(card, stats),
                        onCardHover: (card, stats) => { if (card) showCardInInspector(card, stats); }
                    });
                }
                const xId = document.getElementById('selXDim').value;
                const yId = document.getElementById('selYDim').value;
                const zId = document.getElementById('selZDim').value;
                matrix3D.setData(projectData.cards, projectData.dimensions, projectData.stats);
                matrix3D.setDimensions(xId, yId, zId);
            } else {
                matrix2D.resize();
            }
        }

        function resetMatrixView() {
            if (currentMode === '2d' && matrix2D) {
                matrix2D.resetView();
            } else if (currentMode === '3d' && matrix3D && matrix3D.controls) {
                matrix3D.camera.position.set(220, 180, 240);
                matrix3D.controls.target.set(0, 0, 0);
            }
        }

        function toggleConsensusHulls() {
            if (matrix2D) {
                matrix2D.options.showAllRespondentHulls = !matrix2D.options.showAllRespondentHulls;
                const btn = document.getElementById('btnHullToggle');
                btn.innerText = `Consensus Bounds: ${matrix2D.options.showAllRespondentHulls ? 'All' : 'Hover Only'}`;
                matrix2D.requestRender();
            }
        }

        function showCardInInspector(card, stats) {
            const p = document.getElementById('inspectorPlaceholder');
            const c = document.getElementById('inspectorContent');
            if (!card) {
                p.classList.remove('hidden');
                c.classList.add('hidden');
                return;
            }

            p.classList.add('hidden');
            c.classList.remove('hidden');

            document.getElementById('inspTitle').innerText = card.title || 'Untitled';
            document.getElementById('inspDesc').innerText = card.description || '';
            document.getElementById('inspColorDot').style.backgroundColor = card.color || '#3b82f6';

            if (card.image_url) {
                document.getElementById('inspImage').src = card.image_url;
                document.getElementById('inspImageWrap').classList.remove('hidden');
            } else {
                document.getElementById('inspImageWrap').classList.add('hidden');
            }

            const urlBtn = document.getElementById('inspUrl');
            if (card.url) {
                urlBtn.href = card.url;
                urlBtn.classList.remove('hidden');
            } else {
                urlBtn.classList.add('hidden');
            }

            const xId = document.getElementById('selXDim').value;
            const yId = document.getElementById('selYDim').value;
            const xDim = projectData.dimensions.find(d => d.id === xId);
            const yDim = projectData.dimensions.find(d => d.id === yId);

            document.getElementById('inspXName').innerText = xDim ? xDim.name : 'X Axis';
            document.getElementById('inspYName').innerText = yDim ? yDim.name : 'Y Axis';

            const xStat = (stats && stats[xId]) ? stats[xId] : null;
            const yStat = (stats && stats[yId]) ? stats[yId] : null;

            document.getElementById('inspXVal').innerText = xStat ? (xStat.weighted_mean >= 0 ? '+' : '') + xStat.weighted_mean : '—';
            document.getElementById('inspYVal').innerText = yStat ? (yStat.weighted_mean >= 0 ? '+' : '') + yStat.weighted_mean : '—';

            const avgConsensus = (xStat && yStat) ? Math.round((xStat.consensus_score + yStat.consensus_score) / 2) : 100;
            const badge = document.getElementById('inspConsensusBadge');
            badge.innerText = `${avgConsensus}% Consensus`;

            const respList = document.getElementById('inspRespList');
            respList.innerHTML = '';
            const pts = (xStat && xStat.respondents_points) ? xStat.respondents_points : [];
            document.getElementById('inspRespCount').innerText = pts.length;

            pts.forEach(pt => {
                const item = document.createElement('div');
                item.className = 'p-2 rounded-lg bg-slate-950/70 border border-slate-800/80 flex items-center justify-between text-[11px]';
                item.innerHTML = `
                    <div class="truncate max-w-[120px]">
                        <div class="font-bold text-slate-200 truncate">${escapeHtml(pt.resp_name)}</div>
                        <div class="text-[10px] text-slate-500 truncate">${escapeHtml(pt.resp_role || 'Participant')}</div>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-indigo-400">${pt.raw_score >= 0 ? '+' : ''}${pt.raw_score}</span>
                        <span class="text-[10px] text-slate-500 ml-1">cert: ${pt.certainty}/3</span>
                    </div>
                `;
                respList.appendChild(item);
            });

            const comments = (xStat && xStat.comments) ? xStat.comments : [];
            const commSec = document.getElementById('inspCommentsSection');
            const commList = document.getElementById('inspCommentsList');
            commList.innerHTML = '';

            if (comments.length > 0) {
                commSec.classList.remove('hidden');
                comments.forEach(cItem => {
                    commList.innerHTML += `
                        <div class="p-2 rounded-lg bg-slate-950/80 border border-slate-800">
                            <p class="italic text-slate-300">"${escapeHtml(cItem.comment)}"</p>
                            <span class="text-[10px] text-slate-500 font-semibold block mt-1">— ${escapeHtml(cItem.resp_name)}</span>
                        </div>
                    `;
                });
            } else {
                commSec.classList.add('hidden');
            }
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    </script>
</body>
</html>

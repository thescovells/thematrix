<?php
require_once 'config.php';

$userId = require_auth();
$projectId = clean_str($_GET['id'] ?? '');

if (empty($projectId)) {
    header('Location: dashboard.php');
    exit;
}

// Verify project exists and user has access
$stmt = $pdo->prepare("SELECT * FROM thematrix_projects WHERE id = ? AND user_id = ?");
$stmt->execute([$projectId, $userId]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: dashboard.php');
    exit;
}

$shareUrl = get_base_url() . '/shared_matrix.php?token=' . $project['share_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - Plot Twist</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Three.js for 3D Matrix -->
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
    <!-- Local Hull.js and Matrix Engines -->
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

    <!-- Top Navigation Bar -->
    <nav class="bg-slate-900 border-b border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="dashboard.php" class="text-xs font-semibold text-slate-400 hover:text-white flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Dashboard</span>
                </a>
                <span class="text-slate-700">/</span>
                <h1 class="text-base font-bold text-white truncate max-w-xs sm:max-w-md" title="<?php echo htmlspecialchars($project['name']); ?>">
                    <?php echo htmlspecialchars($project['name']); ?>
                </h1>
            </div>

            <div class="flex items-center space-x-3">
                <button onclick="copyShareLink()" class="flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-700 transition" title="Copy Client/Viewer Link">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                    <span id="shareBtnText">Share View</span>
                </button>

                <a href="logout.php" class="text-xs text-slate-400 hover:text-white px-2 py-1 transition">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Project Tabs Header -->
    <div class="bg-slate-900/60 border-b border-slate-800 sticky top-16 z-30 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between overflow-x-auto custom-scrollbar">
            <div class="flex space-x-1 sm:space-x-2 py-2">
                <button onclick="switchTab('matrix')" id="tab-matrix" class="tab-btn px-4 py-2 text-xs font-bold rounded-lg text-indigo-400 bg-indigo-950/60 border border-indigo-700/50 transition">
                    📊 Interactive Matrix
                </button>
                <button onclick="switchTab('cards')" id="tab-cards" class="tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition">
                    🃏 Cards (<span id="countCards">0</span>)
                </button>
                <button onclick="switchTab('dimensions')" id="tab-dimensions" class="tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition">
                    📏 Dimensions (<span id="countDims">0</span>)
                </button>
                <button onclick="switchTab('presets')" id="tab-presets" class="tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition">
                    📐 Matrix Presets (<span id="countPresets">0</span>)
                </button>
                <button onclick="switchTab('direct_rate')" id="tab-direct_rate" class="tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition">
                    ✍️ Direct Rating
                </button>
                <button onclick="switchTab('surveys')" id="tab-surveys" class="tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition">
                    📣 Surveys &amp; Feedback (<span id="countSurveys">0</span>)
                </button>
            </div>
        </div>
    </div>

    <!-- Main Tab Content Area -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">

        <!-- ============================================================= -->
        <!-- TAB 1: INTERACTIVE MATRIX (2D / 3D)                           -->
        <!-- ============================================================= -->
        <div id="view-matrix" class="tab-content space-y-4">
            
            <!-- Controls Bar -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl flex flex-wrap items-center justify-between gap-4">
                
                <!-- Left: View Mode Toggle & Presets Bar -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- 2D / 3D Mode Selector -->
                    <div class="bg-slate-950 p-1 rounded-xl border border-slate-800 flex items-center">
                        <button onclick="setMatrixMode('2d')" id="btnMode2D" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 shadow transition">
                            2D Matrix
                        </button>
                        <button onclick="setMatrixMode('3d')" id="btnMode3D" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition">
                            3D Cube
                        </button>
                    </div>

                    <!-- Presets Chips -->
                    <div class="flex items-center gap-1.5 overflow-x-auto max-w-md custom-scrollbar py-1" id="presetsChips">
                        <!-- Populated dynamically -->
                    </div>

                    <button onclick="openNewPresetModal()" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold px-2.5 py-1.5 rounded-lg hover:bg-slate-800 border border-indigo-900/40 transition">
                        + Save Preset
                    </button>
                </div>

                <!-- Right: Dimension Selectors -->
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">X:</label>
                        <select id="selXDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none focus:border-indigo-500"></select>
                    </div>

                    <div class="flex items-center gap-2">
                        <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Y:</label>
                        <select id="selYDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none focus:border-indigo-500"></select>
                    </div>

                    <div id="wrapZDim" class="hidden items-center gap-2">
                        <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Z:</label>
                        <select id="selZDim" onchange="onDimensionChange()" class="bg-slate-950 border border-slate-700 text-xs text-white rounded-lg px-2.5 py-1.5 outline-none focus:border-indigo-500"></select>
                    </div>

                    <!-- Bounds Toggle -->
                    <button onclick="toggleConsensusHulls()" id="btnHullToggle" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs border border-slate-700 transition font-medium" title="Toggle Consensus Bounds">
                        Bounds: Hover Only
                    </button>

                    <!-- Reset View -->
                    <button onclick="resetMatrixView()" class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs border border-slate-700 transition" title="Reset Camera View">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>

                    <!-- Print View -->
                    <button onclick="openPrintMatrixView()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-xs border border-slate-700 transition flex items-center gap-1.5" title="Printable Plain Background View">
                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print View</span>
                    </button>
                </div>

            </div>

            <!-- Canvas & Inspector Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                
                <!-- Main Canvas (Col 1-3) -->
                <div class="lg:col-span-3 bg-white rounded-2xl shadow-2xl border border-slate-800 overflow-hidden relative" style="height: 640px;">
                    
                    <!-- 2D Canvas -->
                    <div id="container2D" class="w-full h-full relative">
                        <canvas id="matrix2dCanvas" class="w-full h-full block cursor-grab"></canvas>
                    </div>

                    <!-- 3D Three.js Container -->
                    <div id="container3D" class="w-full h-full hidden relative bg-slate-900"></div>

                </div>

                <!-- Card Inspector & Details Drawer (Col 4) -->
                <div class="lg:col-span-1 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl flex flex-col justify-between overflow-y-auto custom-scrollbar" style="max-height: 640px;" id="cardInspector">
                    
                    <div id="inspectorPlaceholder" class="text-center py-16 text-slate-500">
                        <div class="w-12 h-12 rounded-xl bg-slate-800/80 flex items-center justify-center mx-auto mb-3 text-slate-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                        </div>
                        <h4 class="text-sm font-semibold text-slate-300">Inspect a Card</h4>
                        <p class="text-xs mt-1">Hover or click any card on the matrix to view its consensus score, individual respondent swarm, and comments.</p>
                    </div>

                    <div id="inspectorContent" class="hidden space-y-4">
                        <!-- Image Banner -->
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
                                <span>Open Prototype / URL</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </div>

                        <!-- Consensus & Metric Score Cards -->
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

                        <!-- Respondent Swarm Details -->
                        <div>
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Respondent Ratings (<span id="inspRespCount">0</span>)</h4>
                            <div id="inspRespList" class="space-y-1.5 max-h-40 overflow-y-auto custom-scrollbar pr-1"></div>
                        </div>

                        <!-- Qualitative Comments -->
                        <div id="inspCommentsSection" class="hidden">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Feedback Notes</h4>
                            <div id="inspCommentsList" class="space-y-2 max-h-36 overflow-y-auto custom-scrollbar text-xs text-slate-300 pr-1"></div>
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <!-- ============================================================= -->
        <!-- TAB 2: CARDS MANAGEMENT                                       -->
        <!-- ============================================================= -->
        <div id="view-cards" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-white">Cards Deck</h2>
                    <p class="text-xs text-slate-400">Manage the items being plotted and rated across dimensions.</p>
                </div>
                <button onclick="openCardModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shadow">
                    + Add New Card
                </button>
            </div>

            <div id="cardsListGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5"></div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 3: DIMENSIONS CONFIGURATION                              -->
        <!-- ============================================================= -->
        <div id="view-dimensions" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-white">Bespoke Dimensions</h2>
                    <p class="text-xs text-slate-400">Define evaluation axes with custom scales and semantic differential labels.</p>
                </div>
                <button onclick="openDimensionModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shadow">
                    + Add Dimension
                </button>
            </div>

            <div id="dimensionsList" class="space-y-4"></div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 4: MATRIX PRESETS & QUADRANTS                             -->
        <!-- ============================================================= -->
        <div id="view-presets" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-white">Matrix Presets &amp; Quadrant Naming</h2>
                    <p class="text-xs text-slate-400">Save custom 2D &amp; 3D cuts of your cards and name the 4 quadrants for each pair.</p>
                </div>
                <button onclick="openNewPresetModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shadow">
                    + Add Matrix Preset
                </button>
            </div>

            <div id="presetsListGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 5: DIRECT RATING (ADMIN / INTERNAL)                       -->
        <!-- ============================================================= -->
        <div id="view-direct_rate" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-white">Direct Card Rating</h2>
                    <p class="text-xs text-slate-400">Score cards directly across dimensions for internal evaluation.</p>
                </div>
                <button onclick="saveDirectRatings()" id="btnSaveDirectRatings" class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition shadow-lg shadow-emerald-600/30">
                    💾 Save Direct Ratings
                </button>
            </div>

            <div id="directRatingCardsContainer" class="space-y-6"></div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 6: SURVEYS & COLLABORATION                                -->
        <!-- ============================================================= -->
        <div id="view-surveys" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-white">Survey Campaigns &amp; Collaborators</h2>
                    <p class="text-xs text-slate-400">Generate shareable survey links for clients, teammates, and stakeholders to rate the cards.</p>
                </div>
                <button onclick="openNewSurveyModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shadow">
                    + Launch New Survey Wave
                </button>
            </div>

            <div id="surveysListGrid" class="space-y-4"></div>
        </div>

    </main>

    <!-- ============================================================= -->
    <!-- MODALS                                                        -->
    <!-- ============================================================= -->

    <!-- Card Modal (Add / Edit) -->
    <div id="modalCard" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-5">
                <h3 id="cardModalTitle" class="text-lg font-bold text-white">Add Card</h3>
                <button onclick="closeCardModal()" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>

            <form id="formCard" onsubmit="handleSaveCard(event)" class="space-y-4">
                <input type="hidden" id="cardId">

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Title *</label>
                    <input type="text" id="cardTitleInput" required placeholder="e.g. AI-Powered Creative Assistant" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Description</label>
                    <textarea id="cardDescInput" rows="3" placeholder="Brief summary of the concept, idea, or initiative..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Link / Prototype URL</label>
                    <input type="url" id="cardUrlInput" placeholder="https://..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Accent Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="cardColorInput" value="#3b82f6" class="w-9 h-9 rounded-lg bg-slate-950 border border-slate-700 cursor-pointer p-0.5">
                            <span class="text-xs text-slate-400" id="cardColorHex">#3b82f6</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Image Upload</label>
                        <input type="file" id="cardFileInput" accept="image/*" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Or Image URL</label>
                    <input type="url" id="cardImageUrlInput" placeholder="https://images.unsplash.com/..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                    <button type="button" onclick="closeCardModal()" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                    <button type="submit" id="btnSubmitCard" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white shadow">Save Card</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Dimension Modal (Add / Edit) -->
    <div id="modalDimension" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
            <div class="flex justify-between items-center mb-5">
                <h3 id="dimModalTitle" class="text-lg font-bold text-white">Add Dimension</h3>
                <button onclick="closeDimensionModal()" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>

            <form id="formDimension" onsubmit="handleSaveDimension(event)" class="space-y-4">
                <input type="hidden" id="dimId">

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Dimension Name *</label>
                    <input type="text" id="dimNameInput" required placeholder="e.g. Market Differentiation" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Scale Type</label>
                        <select id="dimScaleTypeInput" onchange="updateScalePreview()" class="w-full bg-slate-950 border border-slate-700 text-xs text-white rounded-xl px-3 py-2 outline-none">
                            <option value="bipolar">Bipolar / Semantic Differential (-2 to +2)</option>
                            <option value="numeric">Numeric (1 to 5)</option>
                            <option value="numeric_10">Numeric (1 to 10)</option>
                            <option value="likert">Likert Scale (1 to 5)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Center / Midpoint Label</label>
                        <input type="text" id="dimMidLabelInput" placeholder="Moderate" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Left / Min Label *</label>
                        <input type="text" id="dimMinLabelInput" required placeholder="Commodity / Undifferentiated" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Right / Max Label *</label>
                        <input type="text" id="dimMaxLabelInput" required placeholder="Radical / Unique" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500">
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                    <button type="button" onclick="closeDimensionModal()" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                    <button type="submit" id="btnSubmitDim" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white shadow">Save Dimension</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Preset Modal (Add / Edit) -->
    <div id="modalPreset" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-lg font-bold text-white">Save Matrix Preset &amp; Quadrants</h3>
                <button onclick="closePresetModal()" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>

            <form id="formPreset" onsubmit="handleSavePreset(event)" class="space-y-4">
                <input type="hidden" id="presetId">

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Preset Title *</label>
                    <input type="text" id="presetNameInput" required placeholder="e.g. Value vs Feasibility Matrix" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">X Dimension *</label>
                        <select id="presetXDimInput" required class="w-full bg-slate-950 border border-slate-700 text-xs text-white rounded-xl px-3 py-2 outline-none"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Y Dimension *</label>
                        <select id="presetYDimInput" required class="w-full bg-slate-950 border border-slate-700 text-xs text-white rounded-xl px-3 py-2 outline-none"></select>
                    </div>
                </div>

                <!-- Quadrants Definition -->
                <div class="p-3.5 bg-slate-950 rounded-xl border border-slate-800 space-y-3">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Quadrant Names</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-400 mb-0.5">Top-Left Quadrant</label>
                            <input type="text" id="quadTLInput" value="Big Bets" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-indigo-400 mb-0.5">Top-Right Quadrant (Prime)</label>
                            <input type="text" id="quadTRInput" value="Quick Wins" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-400 mb-0.5">Bottom-Left Quadrant</label>
                            <input type="text" id="quadBLInput" value="Low Priority" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-400 mb-0.5">Bottom-Right Quadrant</label>
                            <input type="text" id="quadBRInput" value="Time Traps" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                    <button type="button" onclick="closePresetModal()" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white shadow">Save Preset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Survey Modal (Launch New Survey Campaign) -->
    <div id="modalSurvey" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-lg font-bold text-white">Launch Survey Wave</h3>
                <button onclick="closeSurveyModal()" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>

            <form id="formSurvey" onsubmit="handleCreateSurvey(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Survey Title *</label>
                    <input type="text" id="surveyTitleInput" required placeholder="e.g. Stakeholder Feedback Round 1" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Participant Instructions</label>
                    <textarea id="surveyDescInput" rows="3" placeholder="Please evaluate the concepts below on our strategic dimensions..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500"></textarea>
                </div>

                <div class="space-y-2 pt-2">
                    <label class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" id="surveyCertaintyInput" checked class="w-4 h-4 rounded text-indigo-600 bg-slate-950 border-slate-700">
                        <span>Include Certainty weighting (1: Gut feel, 2: Moderate, 3: High confidence)</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" id="surveyCommentsInput" checked class="w-4 h-4 rounded text-indigo-600 bg-slate-950 border-slate-700">
                        <span>Allow participants to write optional qualitative notes per card</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                    <button type="button" onclick="closeSurveyModal()" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow">Create &amp; Get Link</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script: Main Hub Logic -->
    <script>
        const projectId = '<?php echo $projectId; ?>';
        const shareUrl = '<?php echo $shareUrl; ?>';

        let matrix2D = null;
        let matrix3D = null;
        let projectData = null;
        let currentMode = '2d';
        let directScoresCache = {};
        let currentPresetId = null;

        // Initialize Hub
        window.addEventListener('DOMContentLoaded', async () => {
            init2DMatrix();
            await loadDirectScores();
            await refreshProjectData();
        });

        function init2DMatrix() {
            matrix2D = new InteractiveMatrix2D('matrix2dCanvas', {
                onCardClick: (card, stats) => showCardInInspector(card, stats),
                onCardHover: (card, stats) => {
                    if (card) showCardInInspector(card, stats);
                }
            });
        }

        function init3DMatrix() {
            if (!matrix3D) {
                matrix3D = new InteractiveMatrix3D('container3D', {
                    onCardClick: (card, stats) => showCardInInspector(card, stats),
                    onCardHover: (card, stats) => {
                        if (card) showCardInInspector(card, stats);
                    }
                });
            }
        }

        async function refreshProjectData() {
            try {
                const res = await fetch(`api/matrix_data.php?project_id=${projectId}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);

                projectData = data;
                updateHeaderCounts(data);
                populateDimensionSelectors(data.dimensions);
                renderPresetChips(data.presets);

                if (data.presets && data.presets.length > 0) {
                    currentPresetId = data.presets[0].id;
                }

                // Update 2D
                if (matrix2D) {
                    matrix2D.setData(data.cards, data.dimensions, data.stats, data.presets[0] || null);
                }
                // Update 3D if active
                if (matrix3D) {
                    matrix3D.setData(data.cards, data.dimensions, data.stats);
                }

                // Render other tabs
                renderCardsTab(data.cards);
                renderDimensionsTab(data.dimensions);
                renderPresetsTab(data.presets, data.dimensions);
                renderSurveysTab(data.surveys);
                renderDirectRatingTab(data.cards, data.dimensions);

            } catch (err) {
                console.error("Failed to load project data:", err);
            }
        }

        function updateHeaderCounts(d) {
            document.getElementById('countCards').innerText = d.cards.length;
            document.getElementById('countDims').innerText = d.dimensions.length;
            document.getElementById('countPresets').innerText = d.presets.length;
            document.getElementById('countSurveys').innerText = d.surveys.length;
        }

        function populateDimensionSelectors(dimensions) {
            const selX = document.getElementById('selXDim');
            const selY = document.getElementById('selYDim');
            const selZ = document.getElementById('selZDim');
            const pX = document.getElementById('presetXDimInput');
            const pY = document.getElementById('presetYDimInput');

            selX.innerHTML = '';
            selY.innerHTML = '';
            selZ.innerHTML = '';
            pX.innerHTML = '';
            pY.innerHTML = '';

            dimensions.forEach((dim, idx) => {
                const opt = `<option value="${dim.id}">${escapeHtml(dim.name)}</option>`;
                selX.innerHTML += opt;
                selY.innerHTML += opt;
                selZ.innerHTML += opt;
                pX.innerHTML += opt;
                pY.innerHTML += opt;
            });

            if (dimensions.length >= 2) {
                selY.selectedIndex = 1;
            }
            if (dimensions.length >= 3) {
                selZ.selectedIndex = 2;
            }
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
            if (btnEl) {
                btnEl.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap border bg-indigo-900/60 border-indigo-600 text-indigo-200 transition';
            }

            document.getElementById('selXDim').value = preset.x_dimension_id;
            document.getElementById('selYDim').value = preset.y_dimension_id;
            if (preset.z_dimension_id) {
                document.getElementById('selZDim').value = preset.z_dimension_id;
            }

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
            const url = `print_matrix.php?project_id=${projectId}&preset_id=${encodeURIComponent(pId)}&x_dim=${encodeURIComponent(xDim)}&y_dim=${encodeURIComponent(yDim)}`;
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
                init3DMatrix();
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

            // Stats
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

            // Average consensus score
            const avgConsensus = (xStat && yStat) ? Math.round((xStat.consensus_score + yStat.consensus_score) / 2) : 100;
            const badge = document.getElementById('inspConsensusBadge');
            badge.innerText = `${avgConsensus}% Consensus`;
            if (avgConsensus >= 75) {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-950 text-emerald-300 border border-emerald-800';
            } else if (avgConsensus >= 50) {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-yellow-950 text-yellow-300 border border-yellow-800';
            } else {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-950 text-rose-300 border border-rose-800';
            }

            // Respondent ratings swarm list
            const respList = document.getElementById('inspRespList');
            respList.innerHTML = '';
            const pts = (xStat && xStat.respondents_points) ? xStat.respondents_points : [];
            document.getElementById('inspRespCount').innerText = pts.length;

            pts.forEach(p => {
                const item = document.createElement('div');
                item.className = 'p-2 rounded-lg bg-slate-950/70 border border-slate-800/80 flex items-center justify-between text-[11px]';
                item.innerHTML = `
                    <div class="truncate max-w-[120px]">
                        <div class="font-bold text-slate-200 truncate">${escapeHtml(p.resp_name)}</div>
                        <div class="text-[10px] text-slate-500 truncate">${escapeHtml(p.resp_role || 'Participant')}</div>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-indigo-400">${p.raw_score >= 0 ? '+' : ''}${p.raw_score}</span>
                        <span class="text-[10px] text-slate-500 ml-1">cert: ${p.certainty}/3</span>
                    </div>
                `;
                respList.appendChild(item);
            });

            // Comments
            const comments = (xStat && xStat.comments) ? xStat.comments : [];
            const commSec = document.getElementById('inspCommentsSection');
            const commList = document.getElementById('inspCommentsList');
            commList.innerHTML = '';

            if (comments.length > 0) {
                commSec.classList.remove('hidden');
                comments.forEach(c => {
                    commList.innerHTML += `
                        <div class="p-2 rounded-lg bg-slate-950/80 border border-slate-800">
                            <p class="italic text-slate-300">"${escapeHtml(c.comment)}"</p>
                            <span class="text-[10px] text-slate-500 font-semibold block mt-1">— ${escapeHtml(c.resp_name)}</span>
                        </div>
                    `;
                });
            } else {
                commSec.classList.add('hidden');
            }
        }

        // =============================================================
        // TAB SWITCHER
        // =============================================================
        function switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.className = 'tab-btn px-4 py-2 text-xs font-semibold rounded-lg text-slate-400 hover:text-slate-200 transition';
            });
            document.querySelectorAll('.tab-content').forEach(view => {
                view.classList.add('hidden');
            });

            const activeBtn = document.getElementById('tab-' + tabName);
            const activeView = document.getElementById('view-' + tabName);
            if (activeBtn) activeBtn.className = 'tab-btn px-4 py-2 text-xs font-bold rounded-lg text-indigo-400 bg-indigo-950/60 border border-indigo-700/50 transition';
            if (activeView) activeView.classList.remove('hidden');

            if (tabName === 'matrix') {
                if (currentMode === '2d' && matrix2D) matrix2D.resize();
            }
        }

        // =============================================================
        // CARDS TAB LOGIC
        // =============================================================
        function renderCardsTab(cards) {
            const grid = document.getElementById('cardsListGrid');
            grid.innerHTML = '';

            cards.forEach(c => {
                const item = document.createElement('div');
                item.className = 'bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-lg flex flex-col justify-between group hover:border-slate-700 transition';
                item.innerHTML = `
                    <div>
                        <div class="h-32 bg-slate-950 relative overflow-hidden flex items-center justify-center">
                            ${c.image_url ? `<img src="${c.image_url}" class="w-full h-full object-cover">` : `<div class="w-12 h-12 rounded-xl bg-slate-800 flex items-center justify-center text-lg font-bold text-slate-400" style="color: ${c.color}">${escapeHtml(c.title.charAt(0))}</div>`}
                            <span class="absolute top-2.5 right-2.5 w-3.5 h-3.5 rounded-full border-2 border-slate-900" style="background-color: ${c.color}"></span>
                        </div>
                        <div class="p-4">
                            <h4 class="text-sm font-bold text-white line-clamp-1 mb-1">${escapeHtml(c.title)}</h4>
                            <p class="text-xs text-slate-400 line-clamp-2">${escapeHtml(c.description || 'No description')}</p>
                        </div>
                    </div>
                    <div class="p-4 pt-0 flex justify-between items-center text-xs">
                        ${c.url ? `<a href="${c.url}" target="_blank" class="text-indigo-400 hover:text-indigo-300 font-semibold text-[11px]">Prototype &rarr;</a>` : '<span></span>'}
                        <div class="space-x-2">
                            <button onclick="editCard('${c.id}')" class="text-slate-400 hover:text-white">Edit</button>
                            <button onclick="deleteCard('${c.id}', '${escapeHtml(c.title)}')" class="text-rose-400 hover:text-rose-300">Delete</button>
                        </div>
                    </div>
                `;
                grid.appendChild(item);
            });
        }

        function openCardModal(cardId = null) {
            document.getElementById('cardId').value = cardId || '';
            document.getElementById('cardModalTitle').innerText = cardId ? 'Edit Card' : 'Add Card';
            document.getElementById('modalCard').classList.remove('hidden');

            if (cardId && projectData) {
                const c = projectData.cards.find(item => item.id === cardId);
                if (c) {
                    document.getElementById('cardTitleInput').value = c.title || '';
                    document.getElementById('cardDescInput').value = c.description || '';
                    document.getElementById('cardUrlInput').value = c.url || '';
                    document.getElementById('cardColorInput').value = c.color || '#3b82f6';
                    document.getElementById('cardColorHex').innerText = c.color || '#3b82f6';
                    document.getElementById('cardImageUrlInput').value = c.image_url || '';
                }
            } else {
                document.getElementById('formCard').reset();
                document.getElementById('cardColorInput').value = '#3b82f6';
                document.getElementById('cardColorHex').innerText = '#3b82f6';
            }
        }

        function closeCardModal() {
            document.getElementById('modalCard').classList.add('hidden');
        }

        async function handleSaveCard(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitCard');
            btn.disabled = true;
            btn.innerText = 'Saving...';

            const cardId = document.getElementById('cardId').value;
            const action = cardId ? 'update' : 'create';

            const formData = new FormData();
            formData.append('project_id', projectId);
            if (cardId) formData.append('card_id', cardId);
            formData.append('title', document.getElementById('cardTitleInput').value);
            formData.append('description', document.getElementById('cardDescInput').value);
            formData.append('url', document.getElementById('cardUrlInput').value);
            formData.append('color', document.getElementById('cardColorInput').value);
            formData.append('image_url', document.getElementById('cardImageUrlInput').value);

            const fileInput = document.getElementById('cardFileInput');
            if (fileInput.files.length > 0) {
                formData.append('image_file', fileInput.files[0]);
            }

            try {
                const res = await fetch(`api/cards.php?action=${action}`, { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    closeCardModal();
                    refreshProjectData();
                } else {
                    alert(data.error || 'Failed to save card');
                }
            } catch (err) {
                alert('Error saving card: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerText = 'Save Card';
            }
        }

        async function editCard(cardId) {
            openCardModal(cardId);
        }

        async function deleteCard(cardId, name) {
            if (!confirm(`Delete card "${name}"?`)) return;
            try {
                const res = await fetch('api/cards.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, card_id: cardId })
                });
                const data = await res.json();
                if (data.success) refreshProjectData();
            } catch (err) {
                alert('Failed to delete card.');
            }
        }

        // =============================================================
        // DIMENSIONS TAB LOGIC
        // =============================================================
        function renderDimensionsTab(dimensions) {
            const list = document.getElementById('dimensionsList');
            list.innerHTML = '';

            dimensions.forEach(d => {
                const item = document.createElement('div');
                item.className = 'p-5 bg-slate-900 border border-slate-800 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-4';
                item.innerHTML = `
                    <div class="space-y-1 max-w-lg">
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-bold text-white">${escapeHtml(d.name)}</h4>
                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-slate-800 text-slate-300">${d.scale_type}</span>
                        </div>
                        <p class="text-xs text-slate-400">${escapeHtml(d.description || 'No description')}</p>
                        <div class="flex items-center gap-4 text-xs font-semibold text-slate-300 pt-1">
                            <span class="text-rose-400">◂ ${escapeHtml(d.min_label)}</span>
                            <span class="text-slate-600">&bull;</span>
                            <span class="text-slate-400">${escapeHtml(d.mid_label || 'Neutral')}</span>
                            <span class="text-slate-600">&bull;</span>
                            <span class="text-emerald-400">${escapeHtml(d.max_label)} ▸</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <button onclick="editDimension('${d.id}')" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Edit</button>
                        <button onclick="deleteDimension('${d.id}', '${escapeHtml(d.name)}')" class="px-3 py-1.5 rounded-lg bg-rose-950/40 hover:bg-rose-900/60 text-rose-300 text-xs font-semibold">Delete</button>
                    </div>
                `;
                list.appendChild(item);
            });
        }

        function openDimensionModal(dimId = null) {
            document.getElementById('dimId').value = dimId || '';
            document.getElementById('dimModalTitle').innerText = dimId ? 'Edit Dimension' : 'Add Dimension';
            document.getElementById('modalDimension').classList.remove('hidden');

            if (dimId && projectData) {
                const d = projectData.dimensions.find(item => item.id === dimId);
                if (d) {
                    document.getElementById('dimNameInput').value = d.name || '';
                    document.getElementById('dimScaleTypeInput').value = d.scale_type || 'bipolar';
                    document.getElementById('dimMinLabelInput').value = d.min_label || '';
                    document.getElementById('dimMaxLabelInput').value = d.max_label || '';
                    document.getElementById('dimMidLabelInput').value = d.mid_label || '';
                }
            } else {
                document.getElementById('formDimension').reset();
            }
        }

        function closeDimensionModal() {
            document.getElementById('modalDimension').classList.add('hidden');
        }

        function updateScalePreview() {
            const type = document.getElementById('dimScaleTypeInput').value;
            if (type === 'likert') {
                document.getElementById('dimMinLabelInput').value = 'Strongly Disagree';
                document.getElementById('dimMidLabelInput').value = 'Neutral';
                document.getElementById('dimMaxLabelInput').value = 'Strongly Agree';
            } else if (type === 'numeric') {
                document.getElementById('dimMinLabelInput').value = '1 (Lowest)';
                document.getElementById('dimMidLabelInput').value = '3 (Medium)';
                document.getElementById('dimMaxLabelInput').value = '5 (Highest)';
            }
        }

        async function handleSaveDimension(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitDim');
            btn.disabled = true;

            const dimId = document.getElementById('dimId').value;
            const action = dimId ? 'update' : 'create';
            const type = document.getElementById('dimScaleTypeInput').value;

            let minVal = -2, maxVal = 2, step = 1;
            if (type === 'numeric') { minVal = 1; maxVal = 5; }
            if (type === 'numeric_10') { minVal = 1; maxVal = 10; }
            if (type === 'likert') { minVal = 1; maxVal = 5; }

            const payload = {
                project_id: projectId,
                dimension_id: dimId,
                name: document.getElementById('dimNameInput').value,
                scale_type: type === 'numeric_10' ? 'numeric' : type,
                min_value: minVal,
                max_value: maxVal,
                step: step,
                min_label: document.getElementById('dimMinLabelInput').value,
                max_label: document.getElementById('dimMaxLabelInput').value,
                mid_label: document.getElementById('dimMidLabelInput').value
            };

            try {
                const res = await fetch(`api/dimensions.php?action=${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closeDimensionModal();
                    refreshProjectData();
                } else {
                    alert(data.error || 'Failed to save dimension.');
                }
            } catch (err) {
                alert('Error saving dimension.');
            } finally {
                btn.disabled = false;
            }
        }

        function editDimension(dimId) {
            openDimensionModal(dimId);
        }

        async function deleteDimension(dimId, name) {
            if (!confirm(`Delete dimension "${name}"?`)) return;
            try {
                const res = await fetch('api/dimensions.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, dimension_id: dimId })
                });
                const data = await res.json();
                if (data.success) refreshProjectData();
            } catch (err) {
                alert('Failed to delete dimension.');
            }
        }

        // =============================================================
        // PRESETS TAB LOGIC
        // =============================================================
        function renderPresetsTab(presets, dimensions) {
            const grid = document.getElementById('presetsListGrid');
            grid.innerHTML = '';

            presets.forEach(p => {
                const xDim = dimensions.find(d => d.id === p.x_dimension_id);
                const yDim = dimensions.find(d => d.id === p.y_dimension_id);

                const item = document.createElement('div');
                item.className = 'bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg flex flex-col justify-between space-y-4';
                item.innerHTML = `
                    <div>
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="text-sm font-bold text-white">${escapeHtml(p.name)}</h4>
                            <button onclick="deletePreset('${p.id}', '${escapeHtml(p.name)}')" class="text-slate-500 hover:text-rose-400">&times;</button>
                        </div>
                        <div class="text-[11px] text-slate-400 space-y-0.5 mb-3">
                            <div><strong class="text-slate-300">X:</strong> ${xDim ? escapeHtml(xDim.name) : '—'}</div>
                            <div><strong class="text-slate-300">Y:</strong> ${yDim ? escapeHtml(yDim.name) : '—'}</div>
                        </div>

                        <!-- 4 Quadrants Box -->
                        <div class="grid grid-cols-2 gap-1.5 p-2 bg-slate-950 rounded-xl border border-slate-800/80 text-[10px] font-bold">
                            <div class="p-1.5 bg-slate-900/60 rounded text-slate-400">TL: ${escapeHtml(p.quad_tl_name)}</div>
                            <div class="p-1.5 bg-indigo-950/60 rounded text-indigo-300">TR: ${escapeHtml(p.quad_tr_name)}</div>
                            <div class="p-1.5 bg-slate-900/60 rounded text-slate-400">BL: ${escapeHtml(p.quad_bl_name)}</div>
                            <div class="p-1.5 bg-slate-900/60 rounded text-slate-400">BR: ${escapeHtml(p.quad_br_name)}</div>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button onclick="switchTab('matrix'); activatePreset(projectData.presets.find(item => item.id === '${p.id}'))" class="flex-1 py-2 rounded-xl bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white text-xs font-semibold border border-indigo-500/30 transition text-center">
                            Interactive &rarr;
                        </button>
                        <a href="print_matrix.php?project_id=${projectId}&preset_id=${p.id}" target="_blank" class="py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 transition flex items-center gap-1.5" title="Printable HTML Matrix View">
                            <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Print</span>
                        </a>
                    </div>
                `;
                grid.appendChild(item);
            });
        }

        function openNewPresetModal() {
            document.getElementById('presetId').value = '';
            document.getElementById('presetXDimInput').value = document.getElementById('selXDim').value;
            document.getElementById('presetYDimInput').value = document.getElementById('selYDim').value;
            document.getElementById('modalPreset').classList.remove('hidden');
        }

        function closePresetModal() {
            document.getElementById('modalPreset').classList.add('hidden');
        }

        async function handleSavePreset(e) {
            e.preventDefault();
            const payload = {
                project_id: projectId,
                name: document.getElementById('presetNameInput').value,
                x_dimension_id: document.getElementById('presetXDimInput').value,
                y_dimension_id: document.getElementById('presetYDimInput').value,
                quad_tl_name: document.getElementById('quadTLInput').value,
                quad_tr_name: document.getElementById('quadTRInput').value,
                quad_bl_name: document.getElementById('quadBLInput').value,
                quad_br_name: document.getElementById('quadBRInput').value
            };

            try {
                const res = await fetch('api/presets.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closePresetModal();
                    refreshProjectData();
                } else {
                    alert(data.error || 'Failed to save preset.');
                }
            } catch (err) {
                alert('Error saving preset.');
            }
        }

        async function deletePreset(presetId, name) {
            if (!confirm(`Delete preset "${name}"?`)) return;
            try {
                const res = await fetch('api/presets.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, preset_id: presetId })
                });
                const data = await res.json();
                if (data.success) refreshProjectData();
            } catch (err) {
                alert('Failed to delete preset.');
            }
        }

        // =============================================================
        // DIRECT RATING TAB LOGIC
        // =============================================================
        async function loadDirectScores() {
            try {
                const res = await fetch(`api/rate_direct.php?action=get&project_id=${projectId}`);
                const data = await res.json();
                if (data.scores) {
                    directScoresCache = {};
                    data.scores.forEach(s => {
                        directScoresCache[`${s.card_id}_${s.dimension_id}`] = parseFloat(s.score_value);
                    });
                    if (projectData && projectData.cards && projectData.dimensions) {
                        renderDirectRatingTab(projectData.cards, projectData.dimensions);
                    }
                }
            } catch (err) {
                console.error("Direct scores error:", err);
            }
        }

        function renderDirectRatingTab(cards, dimensions) {
            const container = document.getElementById('directRatingCardsContainer');
            container.innerHTML = '';

            cards.forEach(c => {
                const cardBox = document.createElement('div');
                cardBox.className = 'bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4';

                let dimsHtml = '';
                dimensions.forEach(d => {
                    const key = `${c.id}_${d.id}`;
                    const minV = !isNaN(parseFloat(d.min_value)) ? parseFloat(d.min_value) : -2;
                    const maxV = !isNaN(parseFloat(d.max_value)) ? parseFloat(d.max_value) : 2;
                    const defaultVal = Math.round(((minV + maxV) / 2) * 10) / 10;
                    const hasCache = directScoresCache[key] !== undefined && directScoresCache[key] !== null && !isNaN(parseFloat(directScoresCache[key]));
                    const currentVal = hasCache ? parseFloat(directScoresCache[key]) : defaultVal;
                    const stepVal = parseFloat(d.step) || 1;

                    dimsHtml += `
                        <div class="space-y-1 pt-2 border-t border-slate-800/80">
                            <div class="flex justify-between items-center text-xs font-semibold text-slate-300">
                                <span>${escapeHtml(d.name)}</span>
                                <span class="text-indigo-400 font-black text-sm score-display" id="disp_${c.id}_${d.id}">${currentVal}</span>
                            </div>
                            <div class="flex justify-between text-[10px] text-slate-500 font-bold">
                                <span>${escapeHtml(d.min_label)}</span>
                                <span>${escapeHtml(d.max_label)}</span>
                            </div>
                            <input type="range" min="${minV}" max="${maxV}" step="${stepVal}" value="${currentVal}"
                                   data-card-id="${c.id}" data-dim-id="${d.id}"
                                   oninput="document.getElementById('disp_${c.id}_${d.id}').innerText = this.value"
                                   class="direct-slider w-full accent-indigo-500 cursor-pointer">
                        </div>
                    `;
                });

                cardBox.innerHTML = `
                    <div class="flex items-center gap-3">
                        <span class="w-3.5 h-3.5 rounded-full" style="background-color: ${c.color}"></span>
                        <h3 class="text-base font-bold text-white">${escapeHtml(c.title)}</h3>
                    </div>
                    <p class="text-xs text-slate-400">${escapeHtml(c.description || '')}</p>
                    <div class="space-y-3 pt-2">
                        ${dimsHtml}
                    </div>
                `;
                container.appendChild(cardBox);
            });
        }

        async function saveDirectRatings() {
            const btn = document.getElementById('btnSaveDirectRatings');
            btn.disabled = true;
            btn.innerText = 'Saving...';

            const ratings = [];
            document.querySelectorAll('.direct-slider').forEach(slider => {
                ratings.push({
                    card_id: slider.dataset.cardId,
                    dimension_id: slider.dataset.dimId,
                    score_value: parseFloat(slider.value),
                    certainty_weight: 3
                });
            });

            try {
                const res = await fetch('api/rate_direct.php?action=save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, ratings })
                });
                const data = await res.json();
                if (data.success) {
                    alert('Direct ratings saved! Matrix has been updated with your scores.');
                    refreshProjectData();
                } else {
                    alert(data.error || 'Failed to save ratings.');
                }
            } catch (err) {
                alert('Error saving ratings.');
            } finally {
                btn.disabled = false;
                btn.innerText = '💾 Save Direct Ratings';
            }
        }

        // =============================================================
        // SURVEYS TAB LOGIC
        // =============================================================
        function renderSurveysTab(surveys) {
            const list = document.getElementById('surveysListGrid');
            list.innerHTML = '';

            if (surveys.length === 0) {
                list.innerHTML = `
                    <div class="text-center py-12 bg-slate-900/60 rounded-2xl border border-slate-800 p-6">
                        <p class="text-xs text-slate-400 mb-3">No survey links created yet. Launch a survey wave to invite feedback!</p>
                        <button onclick="openNewSurveyModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-xl">
                            + Launch First Survey Wave
                        </button>
                    </div>
                `;
                return;
            }

            surveys.forEach(s => {
                const fullUrl = `<?php echo get_base_url(); ?>/survey.php?slug=${s.slug}`;
                const isActive = s.status === 'active';

                const card = document.createElement('div');
                card.className = 'p-5 bg-slate-900 border border-slate-800 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-lg';
                card.innerHTML = `
                    <div class="space-y-1 max-w-lg">
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-bold text-white">${escapeHtml(s.title)}</h4>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded ${isActive ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-slate-800 text-slate-400'}">${isActive ? 'Active' : 'Closed'}</span>
                        </div>
                        <p class="text-xs text-slate-400">${escapeHtml(s.description || 'No instructions specified')}</p>
                        <div class="pt-2 flex items-center gap-2">
                            <input type="text" readonly value="${fullUrl}" class="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1 text-xs text-indigo-300 w-72 select-all">
                            <button onclick="navigator.clipboard.writeText('${fullUrl}'); alert('Survey link copied!')" class="text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-white px-3 py-1 rounded-lg border border-slate-700 transition">
                                Copy Link
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <button onclick="toggleSurveyStatus('${s.id}', '${isActive ? 'closed' : 'active'}')" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">
                            ${isActive ? 'Close Survey' : 'Reopen Survey'}
                        </button>
                        <button onclick="deleteSurvey('${s.id}')" class="px-3 py-1.5 rounded-lg bg-rose-950/40 hover:bg-rose-900/60 text-rose-300 text-xs font-semibold">
                            Delete
                        </button>
                    </div>
                `;
                list.appendChild(card);
            });
        }

        function openNewSurveyModal() {
            document.getElementById('modalSurvey').classList.remove('hidden');
        }

        function closeSurveyModal() {
            document.getElementById('modalSurvey').classList.add('hidden');
        }

        async function handleCreateSurvey(e) {
            e.preventDefault();
            const payload = {
                project_id: projectId,
                title: document.getElementById('surveyTitleInput').value,
                description: document.getElementById('surveyDescInput').value,
                include_certainty: document.getElementById('surveyCertaintyInput').checked ? 1 : 0,
                allow_comments: document.getElementById('surveyCommentsInput').checked ? 1 : 0
            };

            try {
                const res = await fetch('api/surveys.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                let data = null;
                try {
                    data = await res.json();
                } catch (jsonErr) {
                    const rawText = await res.text();
                    throw new Error(rawText || `Server returned error (${res.status})`);
                }
                if (data && data.success) {
                    closeSurveyModal();
                    refreshProjectData();
                    alert('Survey campaign created! Share the link with participants.');
                } else {
                    alert((data && data.error) ? data.error : 'Failed to create survey.');
                }
            } catch (err) {
                alert('Error creating survey: ' + (err.message || err));
            }
        }

        async function toggleSurveyStatus(surveyId, newStatus) {
            try {
                const res = await fetch('api/surveys.php?action=toggle_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, survey_id: surveyId, status: newStatus })
                });
                const data = await res.json();
                if (data && data.success) {
                    refreshProjectData();
                } else {
                    alert((data && data.error) ? data.error : 'Failed to update survey status.');
                }
            } catch (err) {
                alert('Failed to update survey status: ' + (err.message || err));
            }
        }

        async function deleteSurvey(surveyId) {
            if (!confirm('Delete this survey wave and all its recorded responses?')) return;
            try {
                const res = await fetch('api/surveys.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId, survey_id: surveyId })
                });
                const data = await res.json();
                if (data && data.success) {
                    refreshProjectData();
                } else {
                    alert((data && data.error) ? data.error : 'Failed to delete survey.');
                }
            } catch (err) {
                alert('Failed to delete survey: ' + (err.message || err));
            }
        }

        function copyShareLink() {
            navigator.clipboard.writeText(shareUrl);
            const t = document.getElementById('shareBtnText');
            t.innerText = 'Copied!';
            setTimeout(() => t.innerText = 'Share View', 2000);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    </script>
</body>
</html>

<?php
// ====================================================================
// The Matrix - Printable Static HTML Matrix View
// Single static matrix on a plain background optimized for print & PDF
// ====================================================================

require_once 'config.php';

$projectId    = clean_str($_GET['project_id'] ?? $_GET['id'] ?? '');
$shareToken   = clean_str($_GET['share_token'] ?? $_GET['token'] ?? '');
$presetId     = clean_str($_GET['preset_id'] ?? '');
$xDimParam    = clean_str($_GET['x_dim'] ?? '');
$yDimParam    = clean_str($_GET['y_dim'] ?? '');
$surveyFilter = clean_str($_GET['survey_id'] ?? '');
$roleFilter   = clean_str($_GET['role'] ?? '');
$autoPrint    = !empty($_GET['autoprint']);

// If project ID is missing but share token is provided, lookup project
if (empty($projectId) && !empty($shareToken)) {
    $stmt = $pdo->prepare("SELECT id FROM thematrix_projects WHERE share_token = ?");
    $stmt->execute([$shareToken]);
    $projRow = $stmt->fetch();
    if ($projRow) {
        $projectId = $projRow['id'];
    }
}

if (empty($projectId)) {
    die("Error: Missing project identifier.");
}

// Check authorization
$userId = $_SESSION['thematrix_user_id'] ?? null;
$stmtProj = $pdo->prepare("SELECT * FROM thematrix_projects WHERE id = ?");
$stmtProj->execute([$projectId]);
$project = $stmtProj->fetch();

if (!$project) {
    die("Error: Project not found.");
}

$hasAccess = false;
$isOwner = false;
if ($userId && $project['user_id'] === $userId) {
    $hasAccess = true;
    $isOwner = true;
} elseif ($project['allow_public_view'] == 1) {
    $hasAccess = true;
} elseif (!empty($shareToken) && $project['share_token'] === $shareToken) {
    $hasAccess = true;
}

if (!$hasAccess) {
    header("Location: login.php");
    exit;
}

// Determine back URL
$backUrl = $isOwner ? "project.php?id=" . urlencode($projectId) : (!empty($shareToken) ? "shared_matrix.php?token=" . urlencode($shareToken) : "index.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - Printable Matrix View</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #ffffff;
            color: #0f172a;
        }

        /* Print Specific Styles */
        @media print {
            @page {
                size: landscape;
                margin: 10mm 12mm;
            }

            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 11pt;
            }

            .no-print {
                display: none !important;
            }

            .print-page-break {
                page-break-before: always;
                break-before: page;
            }

            .avoid-break {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            thead {
                display: table-header-group;
            }

            .shadow-sm, .shadow-md, .shadow-lg, .shadow-xl {
                box-shadow: none !important;
            }

            .border-slate-200 {
                border-color: #cbd5e1 !important;
            }
        }

        /* Screen Presentation */
        @media screen {
            body {
                background-color: #f8fafc;
            }
            .print-sheet {
                background-color: #ffffff;
                box-shadow: 0 4px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">

    <!-- Top Screen Toolbar (Hidden on Print) -->
    <header class="no-print bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-30 px-4 sm:px-6 py-3 shadow-md">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            
            <!-- Left: Back & View Title -->
            <div class="flex items-center gap-3">
                <a href="<?php echo htmlspecialchars($backUrl); ?>" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition flex items-center gap-1.5 text-xs font-semibold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back</span>
                </a>
                <div>
                    <h1 class="text-sm font-bold text-white leading-tight"><?php echo htmlspecialchars($project['name']); ?></h1>
                    <p class="text-[11px] text-slate-400">Static Printable Matrix View</p>
                </div>
            </div>

            <!-- Middle: Preset & Axis Selectors -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                
                <!-- Preset Dropdown -->
                <div class="flex items-center gap-1.5 bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-700">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Preset:</span>
                    <select id="selPreset" onchange="onPresetSelect()" class="bg-transparent text-white font-medium outline-none cursor-pointer text-xs pr-1">
                        <option value="">Loading presets...</option>
                    </select>
                </div>

                <!-- Custom Dimensions Dropdowns (Shown if custom or no preset) -->
                <div id="wrapCustomDims" class="hidden items-center gap-1.5 bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-700">
                    <span class="text-[10px] font-bold text-slate-400">X:</span>
                    <select id="selXDim" onchange="onDimensionSelect()" class="bg-transparent text-white font-medium outline-none cursor-pointer text-xs"></select>
                    <span class="text-[10px] font-bold text-slate-400 ml-1">Y:</span>
                    <select id="selYDim" onchange="onDimensionSelect()" class="bg-transparent text-white font-medium outline-none cursor-pointer text-xs"></select>
                </div>

                <!-- Cohort / Survey Filter (if surveys exist) -->
                <div id="wrapSurveyFilter" class="hidden items-center gap-1.5 bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-700">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Cohort:</span>
                    <select id="selSurvey" onchange="onFilterChange()" class="bg-transparent text-white font-medium outline-none cursor-pointer text-xs">
                        <option value="">All Respondents</option>
                    </select>
                </div>

            </div>

            <!-- Right: Display Toggles & Print Buttons -->
            <div class="flex items-center gap-2 text-xs">
                
                <!-- Options Dropdown / Toggle group -->
                <div class="hidden lg:flex items-center gap-3 bg-slate-950/80 px-3 py-1.5 rounded-lg border border-slate-800 text-[11px] text-slate-300">
                    <label class="flex items-center gap-1.5 cursor-pointer select-none">
                        <input type="checkbox" id="chkLabels" checked onchange="renderStaticMatrix()" class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                        <span>Card Titles</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer select-none">
                        <input type="checkbox" id="chkConfidence" onchange="renderStaticMatrix()" class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                        <span>Confidence Rings</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer select-none">
                        <input type="checkbox" id="chkTable" checked onchange="toggleCardTable()" class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                        <span>Summary Table</span>
                    </label>
                </div>

                <!-- Export Vector SVG -->
                <button onclick="downloadMatrixSvg()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 transition flex items-center gap-1.5 font-medium" title="Download pure vector SVG for slides">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>SVG</span>
                </button>

                <!-- Export PNG Image -->
                <button onclick="downloadMatrixPng()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 transition flex items-center gap-1.5 font-medium" title="Download high-resolution PNG">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>PNG</span>
                </button>

                <!-- Primary Print / Save PDF Button -->
                <button onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold transition flex items-center gap-1.5 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print / Save PDF</span>
                </button>

            </div>

        </div>
    </header>

    <!-- Main Printable Canvas Document Wrapper -->
    <main class="max-w-6xl mx-auto my-0 sm:my-6 p-4 sm:p-8 print:p-0 print:m-0 print:max-w-none">
        
        <!-- The Printable White Sheet -->
        <div class="print-sheet rounded-2xl sm:border border-slate-200 p-6 sm:p-10 bg-white">
            
            <!-- Document Header -->
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 pb-6 mb-6 border-b border-slate-200">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Strategic Matrix Report</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight" id="docProjectTitle">
                        <?php echo htmlspecialchars($project['name']); ?>
                    </h2>
                    <p class="text-base font-semibold text-slate-700 mt-1" id="docPresetTitle">
                        Loading Matrix View...
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5" id="docAxisDescription"></p>
                </div>

                <!-- Header Metadata Box -->
                <div class="text-right text-xs text-slate-500 space-y-1">
                    <div><strong>Generated:</strong> <span id="docDate"><?php echo date('F j, Y'); ?></span></div>
                    <div><strong>Evaluated Cards:</strong> <span id="docCardsCount">0</span> items</div>
                    <div><strong>Respondents:</strong> <span id="docRespCount">0</span> participants</div>
                    <div id="docCohortLabel" class="text-indigo-600 font-medium"></div>
                </div>
            </div>

            <!-- Single Static Matrix Container (Vector SVG) -->
            <div class="matrix-container avoid-break flex flex-col items-center justify-center my-2">
                <div id="svgContainer" class="w-full max-w-[780px] mx-auto relative bg-white">
                    <!-- Dynamic Crisp SVG injected here -->
                    <div id="loadingPlaceholder" class="py-24 text-center text-slate-400">
                        <div class="inline-block w-8 h-8 border-3 border-indigo-600 border-t-transparent rounded-full animate-spin mb-3"></div>
                        <p class="text-sm font-medium">Generating static matrix...</p>
                    </div>
                </div>
            </div>

            <!-- Page Break for Printing (Matrix on Page 1, Details on Page 2+) -->
            <div class="print-page-break h-8"></div>

            <!-- Card Index & Summary Breakdown Table -->
            <div id="cardTableSection" class="mt-8 pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Plotted Cards Breakdown</h3>
                        <p class="text-xs text-slate-500">Summary coordinates, quadrant placements, and consensus metrics for this view.</p>
                    </div>
                    <div class="no-print flex items-center gap-2 text-xs">
                        <span class="text-slate-500">Sort by:</span>
                        <select id="selTableSort" onchange="renderCardTable()" class="bg-slate-100 border border-slate-300 rounded-lg px-2 py-1 text-slate-700 text-xs outline-none">
                            <option value="number">Pin Number (#1..N)</option>
                            <option value="quadrant">Quadrant Placement</option>
                            <option value="consensus">Highest Consensus</option>
                            <option value="name">Card Name (A-Z)</option>
                        </select>
                    </div>
                </div>

                <!-- Cards Table -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-700 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                                <th class="py-3 px-3 w-12 text-center">#</th>
                                <th class="py-3 px-4">Card Title &amp; Description</th>
                                <th class="py-3 px-4">Quadrant</th>
                                <th class="py-3 px-3 text-right" id="thXDim">X Axis</th>
                                <th class="py-3 px-3 text-right" id="thYDim">Y Axis</th>
                                <th class="py-3 px-3 text-center">Consensus</th>
                                <th class="py-3 px-3 text-center">Responses</th>
                            </tr>
                        </thead>
                        <tbody id="cardTableBody" class="divide-y divide-slate-200 bg-white">
                            <!-- Populated via JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Footer Notes for Print -->
                <div class="mt-6 pt-4 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Generated by <strong>Plot Twist</strong> (scovell.xyz/plot-twist)</span>
                    <span>Delphi Consensus Agreement: Scale 0–100% (based on standard deviation)</span>
                </div>
            </div>

        </div>

    </main>

    <!-- Hidden Offscreen Canvas for PNG Generation -->
    <canvas id="exportCanvas" class="hidden"></canvas>

    <!-- JavaScript Data & Static Matrix Renderer -->
    <script>
        const projectId    = '<?php echo $projectId; ?>';
        const shareToken   = '<?php echo $shareToken; ?>';
        let initialPresetId = '<?php echo $presetId; ?>';
        let initialXDim     = '<?php echo $xDimParam; ?>';
        let initialYDim     = '<?php echo $yDimParam; ?>';
        const autoPrint     = <?php echo $autoPrint ? 'true' : 'false'; ?>;

        let projectData     = null;
        let activePreset    = null;
        let activeXDimId    = null;
        let activeYDimId    = null;

        // Initialize on page load
        window.addEventListener('DOMContentLoaded', async () => {
            await loadMatrixData();
            if (autoPrint) {
                setTimeout(() => window.print(), 800);
            }
        });

        // Fetch Project Data from API
        async function loadMatrixData() {
            try {
                const surveyId = document.getElementById('selSurvey').value || '<?php echo $surveyFilter; ?>';
                const role = '<?php echo $roleFilter; ?>';
                let url = `api/matrix_data.php?project_id=${encodeURIComponent(projectId)}`;
                if (shareToken) url += `&share_token=${encodeURIComponent(shareToken)}`;
                if (surveyId)   url += `&survey_id=${encodeURIComponent(surveyId)}`;
                if (role)       url += `&role=${encodeURIComponent(role)}`;

                const res = await fetch(url);
                const data = await res.json();
                if (data.error) throw new Error(data.error);

                projectData = data;
                initSelectors();
                applyInitialView();
            } catch (err) {
                console.error("Failed to load matrix data:", err);
                document.getElementById('loadingPlaceholder').innerHTML = `
                    <div class="p-6 bg-rose-50 text-rose-700 rounded-xl border border-rose-200 max-w-md mx-auto">
                        <h4 class="font-bold mb-1">Failed to load matrix</h4>
                        <p class="text-xs">${escapeHtml(err.message || 'An error occurred while loading.')}</p>
                    </div>
                `;
            }
        }

        // Initialize Header and Selector Dropdowns
        function initSelectors() {
            const selPreset = document.getElementById('selPreset');
            const selX = document.getElementById('selXDim');
            const selY = document.getElementById('selYDim');
            const selSurvey = document.getElementById('selSurvey');
            const wrapSurvey = document.getElementById('wrapSurveyFilter');

            // 1. Presets Dropdown
            selPreset.innerHTML = '';
            if (projectData.presets && projectData.presets.length > 0) {
                projectData.presets.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.id;
                    opt.textContent = p.name;
                    selPreset.appendChild(opt);
                });
                // Add custom option
                const optCustom = document.createElement('option');
                optCustom.value = 'custom';
                optCustom.textContent = 'Custom Dimension Cut...';
                selPreset.appendChild(optCustom);
            } else {
                const optNone = document.createElement('option');
                optNone.value = 'custom';
                optNone.textContent = 'Custom Dimension Cut...';
                selPreset.appendChild(optNone);
            }

            // 2. Dimension Selectors
            selX.innerHTML = '';
            selY.innerHTML = '';
            projectData.dimensions.forEach((d, idx) => {
                const optX = document.createElement('option');
                optX.value = d.id;
                optX.textContent = d.name;
                selX.appendChild(optX);

                const optY = document.createElement('option');
                optY.value = d.id;
                optY.textContent = d.name;
                selY.appendChild(optY);
            });

            if (projectData.dimensions.length >= 2) {
                selY.selectedIndex = 1;
            }

            // 3. Surveys / Cohorts
            if (projectData.surveys && projectData.surveys.length > 0) {
                wrapSurvey.classList.remove('hidden');
                wrapSurvey.classList.add('flex');
                selSurvey.innerHTML = '<option value="">All Respondents</option>';
                projectData.surveys.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.title;
                    selSurvey.appendChild(opt);
                });
            }

            // Update Header Counts
            document.getElementById('docCardsCount').innerText = projectData.cards.length;
            document.getElementById('docRespCount').innerText = projectData.respondent_count || '0';
        }

        // Apply View from URL or First Preset
        function applyInitialView() {
            const selPreset = document.getElementById('selPreset');

            if (initialPresetId && projectData.presets.some(p => p.id === initialPresetId)) {
                selPreset.value = initialPresetId;
                onPresetSelect();
            } else if (initialXDim && initialYDim) {
                selPreset.value = 'custom';
                document.getElementById('selXDim').value = initialXDim;
                document.getElementById('selYDim').value = initialYDim;
                onPresetSelect();
            } else if (projectData.presets && projectData.presets.length > 0) {
                selPreset.selectedIndex = 0;
                onPresetSelect();
            } else {
                selPreset.value = 'custom';
                onPresetSelect();
            }
        }

        // Handle Preset Dropdown Change
        function onPresetSelect() {
            const selPreset = document.getElementById('selPreset');
            const wrapCustom = document.getElementById('wrapCustomDims');
            const val = selPreset.value;

            if (val === 'custom' || !val) {
                wrapCustom.classList.remove('hidden');
                wrapCustom.classList.add('flex');
                activePreset = null;
                activeXDimId = document.getElementById('selXDim').value;
                activeYDimId = document.getElementById('selYDim').value;
            } else {
                wrapCustom.classList.add('hidden');
                wrapCustom.classList.remove('flex');
                activePreset = projectData.presets.find(p => p.id === val) || null;
                if (activePreset) {
                    activeXDimId = activePreset.x_dimension_id;
                    activeYDimId = activePreset.y_dimension_id;
                    document.getElementById('selXDim').value = activeXDimId;
                    document.getElementById('selYDim').value = activeYDimId;
                }
            }

            updateViewPresentation();
        }

        // Handle Custom Dimension Change
        function onDimensionSelect() {
            activeXDimId = document.getElementById('selXDim').value;
            activeYDimId = document.getElementById('selYDim').value;
            updateViewPresentation();
        }

        // Handle Survey / Cohort Change
        async function onFilterChange() {
            await loadMatrixData();
        }

        // Update Text Headers, Re-render SVG, and Re-render Table
        function updateViewPresentation() {
            const xDim = projectData.dimensions.find(d => d.id === activeXDimId) || { name: 'Horizontal Dimension', min_label: 'Min', max_label: 'Max' };
            const yDim = projectData.dimensions.find(d => d.id === activeYDimId) || { name: 'Vertical Dimension', min_label: 'Min', max_label: 'Max' };

            // Update Document Title
            const titleEl = document.getElementById('docPresetTitle');
            const descEl = document.getElementById('docAxisDescription');
            
            if (activePreset) {
                titleEl.innerText = activePreset.name;
                descEl.innerText = `X: ${xDim.name} (${xDim.min_label || 'Min'} → ${xDim.max_label || 'Max'})  •  Y: ${yDim.name} (${yDim.min_label || 'Min'} → ${yDim.max_label || 'Max'})`;
            } else {
                titleEl.innerText = `${xDim.name} vs. ${yDim.name}`;
                descEl.innerText = `Horizontal: ${xDim.name}  •  Vertical: ${yDim.name}`;
            }

            // Update Table Headers
            document.getElementById('thXDim').innerText = `X: ${xDim.name}`;
            document.getElementById('thYDim').innerText = `Y: ${yDim.name}`;

            // Render SVG Matrix and Table
            renderStaticMatrix();
            renderCardTable();
        }

        // Renders the Crisp, High-DPI Vector SVG Matrix
        function renderStaticMatrix() {
            const xDim = projectData.dimensions.find(d => d.id === activeXDimId) || { name: 'X Axis', min_label: 'Min', max_label: 'Max' };
            const yDim = projectData.dimensions.find(d => d.id === activeYDimId) || { name: 'Y Axis', min_label: 'Min', max_label: 'Max' };

            const qTL = activePreset ? activePreset.quad_tl_name : 'Top Left';
            const qTR = activePreset ? activePreset.quad_tr_name : 'Top Right';
            const qBL = activePreset ? activePreset.quad_bl_name : 'Bottom Left';
            const qBR = activePreset ? activePreset.quad_br_name : 'Bottom Right';

            const showLabels = document.getElementById('chkLabels').checked;
            const showConfidence = document.getElementById('chkConfidence').checked;

            // Coordinate System Configuration
            // SVG ViewBox: 820 x 820
            // Plot Area: x from 70 to 750 (width 680), y from 70 to 750 (height 680)
            // Center (0, 0) at (410, 410)
            const centerX = 410;
            const centerY = 410;
            const plotHalfSize = 340; // 680 / 2
            const plotRadius = 310;   // Inward plotting bound so pins have 30px margin from outer edge

            let svg = `
            <svg id="staticMatrixSvg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 820 820" class="w-full h-auto block select-none">
                <defs>
                    <!-- Marker for subtle axis arrows -->
                    <marker id="arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                        <path d="M 0 1.5 L 8 5 L 0 8.5 z" fill="#64748b"/>
                    </marker>
                    <!-- Shadow for cards -->
                    <filter id="pinShadow" x="-20%" y="-20%" width="140%" height="140%">
                        <feDropShadow dx="0" dy="1.5" stdDeviation="2" flood-color="#0f172a" flood-opacity="0.25"/>
                    </filter>
                </defs>

                <!-- 1. Quadrant Background Tints -->
                <!-- Top-Left Quadrant -->
                <rect x="70" y="70" width="${plotHalfSize}" height="${plotHalfSize}" fill="#f8fafc" />
                <!-- Top-Right Quadrant (Prime Quadrant - faint emerald/indigo tint) -->
                <rect x="${centerX}" y="70" width="${plotHalfSize}" height="${plotHalfSize}" fill="#eef2ff" />
                <!-- Bottom-Left Quadrant -->
                <rect x="70" y="${centerY}" width="${plotHalfSize}" height="${plotHalfSize}" fill="#f8fafc" />
                <!-- Bottom-Right Quadrant (Faint warm tint) -->
                <rect x="${centerX}" y="${centerY}" width="${plotHalfSize}" height="${plotHalfSize}" fill="#fffbeb" />

                <!-- 2. Outer Border -->
                <rect x="70" y="70" width="680" height="680" fill="none" stroke="#cbd5e1" stroke-width="1.5" rx="6" />

                <!-- 3. Subtle Inner Grid Guidelines (-50%, +50%) -->
                <line x1="${centerX - (plotRadius * 0.5)}" y1="70" x2="${centerX - (plotRadius * 0.5)}" y2="750" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4,4" />
                <line x1="${centerX + (plotRadius * 0.5)}" y1="70" x2="${centerX + (plotRadius * 0.5)}" y2="750" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4,4" />
                <line x1="70" y1="${centerY - (plotRadius * 0.5)}" x2="750" y2="${centerY - (plotRadius * 0.5)}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4,4" />
                <line x1="70" y1="${centerY + (plotRadius * 0.5)}" x2="750" y2="${centerY + (plotRadius * 0.5)}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4,4" />

                <!-- 4. Center Crosshairs Axes -->
                <line x1="70" y1="${centerY}" x2="750" y2="${centerY}" stroke="#64748b" stroke-width="2" />
                <line x1="${centerX}" y1="70" x2="${centerX}" y2="750" stroke="#64748b" stroke-width="2" />
                <circle cx="${centerX}" cy="${centerY}" r="3.5" fill="#64748b" />

                <!-- 5. Quadrant Name Banners in Corners -->
                <!-- Top-Left -->
                <text x="86" y="96" font-size="12" font-weight="700" fill="#475569" letter-spacing="0.5">${escapeXml(qTL.length > 34 ? qTL.substring(0, 32).toUpperCase() + '…' : qTL.toUpperCase())}</text>
                <!-- Top-Right -->
                <text x="734" y="96" text-anchor="end" font-size="12" font-weight="800" fill="#4338ca" letter-spacing="0.5">${escapeXml(qTR.length > 34 ? qTR.substring(0, 32).toUpperCase() + '…' : qTR.toUpperCase())}</text>
                <!-- Bottom-Left -->
                <text x="86" y="734" font-size="12" font-weight="700" fill="#64748b" letter-spacing="0.5">${escapeXml(qBL.length > 34 ? qBL.substring(0, 32).toUpperCase() + '…' : qBL.toUpperCase())}</text>
                <!-- Bottom-Right -->
                <text x="734" y="734" text-anchor="end" font-size="12" font-weight="700" fill="#64748b" letter-spacing="0.5">${escapeXml(qBR.length > 34 ? qBR.substring(0, 32).toUpperCase() + '…' : qBR.toUpperCase())}</text>

                <!-- 6. Axis Labels & Polarity Markers -->
                <!-- Horizontal Axis (Bottom Banner) -->
                <text x="70" y="785" text-anchor="start" font-size="11" font-weight="600" fill="#64748b">← ${escapeXml(xDim.min_label || 'Low')}</text>
                <text x="${centerX}" y="785" text-anchor="middle" font-size="13" font-weight="700" fill="#0f172a">${escapeXml(xDim.name)}</text>
                <text x="750" y="785" text-anchor="end" font-size="11" font-weight="600" fill="#64748b">${escapeXml(xDim.max_label || 'High')} →</text>

                <!-- Vertical Axis (Centered above/below axis line & Rotated Name on Left) -->
                <text x="${centerX}" y="52" text-anchor="middle" font-size="11" font-weight="700" fill="#0f172a">↑ ${escapeXml(yDim.max_label || 'High')}</text>
                <text x="-${centerY}" y="42" transform="rotate(-90)" text-anchor="middle" font-size="13" font-weight="700" fill="#0f172a">${escapeXml(yDim.name)}</text>
                <text x="${centerX}" y="768" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b">↓ ${escapeXml(yDim.min_label || 'Low')}</text>
            `;

            // 7. Gather Card Nodes & Apply Cluster Separation
            const pinItems = projectData.cards.map((card, index) => {
                const cardStats = projectData.stats[card.id] || {};
                const statX = cardStats[activeXDimId] || { normalized_weighted_mean: 0, standard_deviation: 0 };
                const statY = cardStats[activeYDimId] || { normalized_weighted_mean: 0, standard_deviation: 0 };

                const normX = statX.normalized_weighted_mean || 0;
                const normY = statY.normalized_weighted_mean || 0;

                const origX = centerX + (normX / 100.0) * plotRadius;
                const origY = centerY - (normY / 100.0) * plotRadius;

                return {
                    card,
                    index,
                    pinNumber: index + 1,
                    statX,
                    statY,
                    normX,
                    normY,
                    origX,
                    origY,
                    x: origX,
                    y: origY,
                    color: card.color || '#3b82f6',
                    labelX: 0,
                    labelY: 0,
                    textAnchor: 'start'
                };
            });

            // Gentle pin relaxation for coincident/overlapping coordinates
            const minSvgDist = 26;
            for (let iter = 0; iter < 5; iter++) {
                for (let i = 0; i < pinItems.length; i++) {
                    for (let j = i + 1; j < pinItems.length; j++) {
                        const a = pinItems[i];
                        const b = pinItems[j];
                        let dx = b.x - a.x;
                        let dy = b.y - a.y;
                        let dist = Math.hypot(dx, dy);

                        if (dist < minSvgDist) {
                            if (dist < 0.5) {
                                const angle = (a.index * 1.618) * Math.PI * 2;
                                dx = Math.cos(angle);
                                dy = Math.sin(angle);
                                dist = 1;
                            }
                            const overlap = minSvgDist - dist;
                            const nx = dx / dist;
                            const ny = dy / dist;
                            a.x -= nx * overlap * 0.4;
                            a.y -= ny * overlap * 0.4;
                            b.x += nx * overlap * 0.4;
                            b.y += ny * overlap * 0.4;
                        }
                    }
                }
            }

            // Calculate label coordinates and apply vertical anti-collision relaxation
            pinItems.forEach(item => {
                let lx = item.x + 18;
                let anchor = 'start';
                if (item.normX > 40) {
                    lx = item.x - 18;
                    anchor = 'end';
                }

                let ly = item.y + 4;
                if (item.normY > 80) {
                    ly = item.y + 22;
                } else if (item.normY < -80) {
                    ly = item.y - 14;
                }

                item.labelX = lx;
                item.labelY = ly;
                item.textAnchor = anchor;
            });

            // Stagger overlapping labels on same anchor side
            for (let iter = 0; iter < 4; iter++) {
                for (let i = 0; i < pinItems.length; i++) {
                    for (let j = i + 1; j < pinItems.length; j++) {
                        const a = pinItems[i];
                        const b = pinItems[j];
                        if (a.textAnchor === b.textAnchor && Math.abs(a.labelX - b.labelX) < 140) {
                            const diffY = b.labelY - a.labelY;
                            if (Math.abs(diffY) < 14) {
                                const nudge = (14 - Math.abs(diffY)) / 2 + 1;
                                if (diffY >= 0) {
                                    a.labelY -= nudge;
                                    b.labelY += nudge;
                                } else {
                                    a.labelY += nudge;
                                    b.labelY -= nudge;
                                }
                            }
                        }
                    }
                }
            }

            // Render elements
            pinItems.forEach(item => {
                const { card, pinNumber, statX, statY, origX, origY, x, y, color, labelX, labelY, textAnchor } = item;

                // Subtle leader line if displaced from true coordinate
                if (Math.hypot(x - origX, y - origY) > 4) {
                    svg += `
                        <line x1="${origX.toFixed(1)}" y1="${origY.toFixed(1)}" x2="${x.toFixed(1)}" y2="${y.toFixed(1)}" 
                              stroke="${color}" stroke-opacity="0.4" stroke-width="1" stroke-dasharray="2,2" />
                        <circle cx="${origX.toFixed(1)}" cy="${origY.toFixed(1)}" r="2" fill="${color}" />
                    `;
                }

                // Optional Confidence Ring
                if (showConfidence) {
                    const sdX = statX.standard_deviation || 0;
                    const sdY = statY.standard_deviation || 0;
                    const avgSd = Math.max(0.2, (sdX + sdY) / 2.0);
                    const spreadRadius = Math.min(50, Math.max(16, avgSd * 18));

                    svg += `
                        <circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${spreadRadius.toFixed(1)}" 
                                fill="${color}" fill-opacity="0.10" stroke="${color}" stroke-opacity="0.4" stroke-dasharray="3,3" />
                    `;
                }

                // Card Circular Pin
                svg += `
                    <g class="card-pin" id="pin-${card.id}">
                        <circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="13" 
                                fill="${color}" stroke="#ffffff" stroke-width="2.5" filter="url(#pinShadow)" />
                        <text x="${x.toFixed(1)}" y="${y.toFixed(1)}" text-anchor="middle" dy=".35em" 
                              fill="#ffffff" font-size="11" font-weight="800" font-family="sans-serif">${pinNumber}</text>
                `;

                // Card Title Text Label (with crisp white halo for 100% legibility)
                if (showLabels) {
                    svg += `
                        <text x="${labelX.toFixed(1)}" y="${labelY.toFixed(1)}" text-anchor="${textAnchor}" 
                              font-size="11" font-weight="600" fill="#0f172a" font-family="sans-serif"
                              style="paint-order: stroke fill; stroke: #ffffff; stroke-width: 4px; stroke-linejoin: round;">
                            ${escapeXml(card.title)}
                        </text>
                    `;
                }

                svg += `</g>`;
            });

            svg += `</svg>`;

            // Inject SVG into container
            document.getElementById('svgContainer').innerHTML = svg;
        }

        // Renders the Summary Breakdown Table
        function renderCardTable() {
            const tbody = document.getElementById('cardTableBody');
            tbody.innerHTML = '';

            const sortMode = document.getElementById('selTableSort').value;
            const xDim = projectData.dimensions.find(d => d.id === activeXDimId);
            const yDim = projectData.dimensions.find(d => d.id === activeYDimId);

            const qTL = activePreset ? activePreset.quad_tl_name : 'Top Left';
            const qTR = activePreset ? activePreset.quad_tr_name : 'Top Right';
            const qBL = activePreset ? activePreset.quad_bl_name : 'Bottom Left';
            const qBR = activePreset ? activePreset.quad_br_name : 'Bottom Right';

            // Prepare list of card items with calculated coordinates
            const items = projectData.cards.map((card, idx) => {
                const stats = projectData.stats[card.id] || {};
                const stX = stats[activeXDimId] || { mean: 0, weighted_mean: 0, normalized_weighted_mean: 0, consensus_score: 100, n: 0 };
                const stY = stats[activeYDimId] || { mean: 0, weighted_mean: 0, normalized_weighted_mean: 0, consensus_score: 100, n: 0 };

                const normX = stX.normalized_weighted_mean || 0;
                const normY = stY.normalized_weighted_mean || 0;

                // Determine quadrant
                let quadName = qBL;
                let quadColorClass = 'bg-slate-100 text-slate-700';
                if (normX >= 0 && normY >= 0) {
                    quadName = qTR;
                    quadColorClass = 'bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold';
                } else if (normX < 0 && normY >= 0) {
                    quadName = qTL;
                    quadColorClass = 'bg-blue-50 text-blue-700 border border-blue-200';
                } else if (normX >= 0 && normY < 0) {
                    quadName = qBR;
                    quadColorClass = 'bg-amber-50 text-amber-700 border border-amber-200';
                } else {
                    quadName = qBL;
                    quadColorClass = 'bg-slate-100 text-slate-600 border border-slate-200';
                }

                const avgConsensus = Math.round(((stX.consensus_score || 100) + (stY.consensus_score || 100)) / 2.0);
                const totalN = Math.max(stX.n || 0, stY.n || 0);

                return {
                    pin: idx + 1,
                    card,
                    normX,
                    normY,
                    stX,
                    stY,
                    quadName,
                    quadColorClass,
                    avgConsensus,
                    totalN
                };
            });

            // Sort based on user selection
            if (sortMode === 'quadrant') {
                items.sort((a, b) => a.quadName.localeCompare(b.quadName));
            } else if (sortMode === 'consensus') {
                items.sort((a, b) => b.avgConsensus - a.avgConsensus);
            } else if (sortMode === 'name') {
                items.sort((a, b) => a.card.title.localeCompare(b.card.title));
            } else {
                items.sort((a, b) => a.pin - b.pin);
            }

            // Populate rows
            items.forEach(item => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50/80 transition';

                // Consensus Badge style
                let consensusBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">${item.avgConsensus}% High</span>`;
                if (item.avgConsensus < 65) {
                    consensusBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">${item.avgConsensus}% Divergent</span>`;
                } else if (item.avgConsensus < 85) {
                    consensusBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">${item.avgConsensus}% Moderate</span>`;
                }

                const rawX = item.stX.weighted_mean !== undefined ? item.stX.weighted_mean.toFixed(1) : '—';
                const rawY = item.stY.weighted_mean !== undefined ? item.stY.weighted_mean.toFixed(1) : '—';

                tr.innerHTML = `
                    <td class="py-3 px-3 text-center">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-white font-extrabold text-[11px] shadow-sm" style="background-color: ${item.card.color || '#3b82f6'};">
                            ${item.pin}
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <div class="font-bold text-slate-900 text-sm leading-snug">${escapeHtml(item.card.title)}</div>
                        ${item.card.description ? `<p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2 leading-relaxed">${escapeHtml(item.card.description)}</p>` : ''}
                        ${item.card.url ? `<a href="${escapeHtml(item.card.url)}" target="_blank" class="text-[10px] text-indigo-600 hover:underline inline-block mt-0.5">${escapeHtml(item.card.url)}</a>` : ''}
                    </td>
                    <td class="py-3 px-4">
                        <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold ${item.quadColorClass}">
                            ${escapeHtml(item.quadName)}
                        </span>
                    </td>
                    <td class="py-3 px-3 text-right">
                        <span class="font-bold text-slate-800">${rawX}</span>
                        <span class="text-[10px] text-slate-400 block">${item.normX > 0 ? '+' : ''}${Math.round(item.normX)}%</span>
                    </td>
                    <td class="py-3 px-3 text-right">
                        <span class="font-bold text-slate-800">${rawY}</span>
                        <span class="text-[10px] text-slate-400 block">${item.normY > 0 ? '+' : ''}${Math.round(item.normY)}%</span>
                    </td>
                    <td class="py-3 px-3 text-center">
                        ${consensusBadge}
                    </td>
                    <td class="py-3 px-3 text-center text-slate-500 font-semibold">
                        ${item.totalN > 0 ? `n = ${item.totalN}` : '—'}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        // Toggle Table Visibility
        function toggleCardTable() {
            const chk = document.getElementById('chkTable');
            const sec = document.getElementById('cardTableSection');
            if (chk.checked) {
                sec.classList.remove('hidden');
            } else {
                sec.classList.add('hidden');
            }
        }

        // Download Pure Vector SVG
        function downloadMatrixSvg() {
            const svgEl = document.getElementById('staticMatrixSvg');
            if (!svgEl) return;
            const serializer = new XMLSerializer();
            let source = serializer.serializeToString(svgEl);

            if (!source.match(/^<svg[^>]+xmlns="http\:\/\/www\.w3\.org\/2000\/svg"/)) {
                source = source.replace(/^<svg/, '<svg xmlns="http://www.w3.org/2000/svg"');
            }

            const blob = new Blob([source], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `Matrix_${(activePreset ? activePreset.name : 'view').replace(/[^a-z0-9]/gi, '_')}.svg`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        // Download High-Resolution PNG (300 DPI scale)
        function downloadMatrixPng() {
            const svgEl = document.getElementById('staticMatrixSvg');
            if (!svgEl) return;

            const serializer = new XMLSerializer();
            const svgStr = serializer.serializeToString(svgEl);
            const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);

            const img = new Image();
            img.onload = () => {
                const canvas = document.getElementById('exportCanvas');
                const scale = 3; // High resolution 3x scale (2460 x 2460)
                canvas.width = 820 * scale;
                canvas.height = 820 * scale;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                URL.revokeObjectURL(url);
                canvas.toBlob((pngBlob) => {
                    const pngUrl = URL.createObjectURL(pngBlob);
                    const a = document.createElement('a');
                    a.href = pngUrl;
                    a.download = `Matrix_${(activePreset ? activePreset.name : 'view').replace(/[^a-z0-9]/gi, '_')}.png`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(pngUrl);
                }, 'image/png');
            };
            img.src = url;
        }

        // Utility: XML / HTML Escaping
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function escapeXml(str) {
            return escapeHtml(str);
        }
    </script>
</body>
</html>

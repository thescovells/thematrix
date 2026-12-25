<?php
require_once 'config.php';

$userId = require_auth();
$userName = $_SESSION['thematrix_name'] ?? 'Agency User';
$userEmail = $_SESSION['thematrix_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plot Twist - Projects Dashboard</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col">

    <?php $app_slug = 'plot-twist'; require_once __DIR__ . '/../components/brand-bar.php'; ?>

    <!-- Navbar -->
    <nav class="bg-slate-900 border-b border-slate-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-emerald-400 flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                    </svg>
                </div>
                <span class="text-xl font-black tracking-tight text-white">PLOT TWIST</span>
                <span class="hidden sm:inline-block px-2.5 py-0.5 text-[10px] font-bold bg-indigo-950 border border-indigo-700/60 text-indigo-300 rounded-full uppercase tracking-wider">Open Source</span>
                <div class="hidden md:flex items-center space-x-4 ml-4 pl-4 border-l border-slate-800 text-xs font-semibold text-slate-400">
                    <a href="/plot-twist/manual.php" class="hover:text-white transition">Manual</a>
                    <a href="/plot-twist/about.php" class="hover:text-white transition">About</a>
                    <a href="/plot-twist/api.php" class="hover:text-white transition">API</a>
                </div>
            </div>

            <div class="flex items-center space-x-4">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-semibold text-slate-200"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="text-[11px] text-slate-400 truncate max-w-xs"><?php echo htmlspecialchars($userEmail); ?></div>
                </div>
                <a href="logout.php" class="text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white px-3 py-1.5 rounded-lg border border-slate-700 transition">
                    Sign Out
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header & Action Row -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Your Matrix Projects</h1>
                <p class="text-sm text-slate-400 mt-1">Design bespoke dimensions, score cards, and analyze consensus distributions in 2D & 3D.</p>
            </div>

            <div class="flex items-center gap-3">
                <button onclick="seedDemoProject()" id="btnSeedDemo" class="flex items-center gap-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-semibold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-emerald-700/20 transition transform active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Load Demo Agency Project</span>
                </button>

                <button onclick="openNewProjectModal()" class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition transform active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Create Project</span>
                </button>
            </div>
        </div>

        <!-- Notification Banner -->
        <div id="toastMessage" class="hidden mb-6 p-4 rounded-xl border text-sm flex items-center justify-between"></div>

        <!-- Projects Grid / Loading -->
        <div id="loadingProjects" class="text-center py-16">
            <div class="inline-block w-8 h-8 border-4 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            <p class="text-slate-400 text-xs mt-3">Loading projects...</p>
        </div>

        <div id="projectsGrid" class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>

        <!-- Empty State -->
        <div id="emptyState" class="hidden text-center py-16 bg-slate-900/50 border border-slate-800 rounded-3xl p-8 max-w-xl mx-auto">
            <div class="w-16 h-16 rounded-2xl bg-indigo-950/80 border border-indigo-800 flex items-center justify-center text-indigo-400 mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-white mb-2">No projects yet</h3>
            <p class="text-sm text-slate-400 mb-6">Create your first matrix project to plot ideas, or load our pre-configured agency demo with 8 cards, bespoke dimensions, and real consensus data.</p>
            
            <div class="flex flex-col sm:flex-row justify-center gap-3">
                <button onclick="seedDemoProject()" class="bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-semibold text-xs px-5 py-3 rounded-xl shadow-lg shadow-emerald-700/20 transition">
                    ⚡ Load Demo Agency Project
                </button>
                <button onclick="openNewProjectModal()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-5 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition">
                    + Build from Scratch
                </button>
            </div>
        </div>

    </main>

    <!-- Create Project Modal -->
    <div id="modalCreateProject" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-lg font-bold text-white">Create New Matrix Project</h3>
                <button onclick="closeNewProjectModal()" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
            </div>

            <form onsubmit="handleCreateProject(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Project Name</label>
                    <input type="text" id="newProjName" required placeholder="e.g. Q4 Business Opportunities Matrix" class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Description (Optional)</label>
                    <textarea id="newProjDesc" rows="3" placeholder="Explain what items and dimensions this matrix explores..." class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition"></textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" id="newProjPublic" class="w-4 h-4 rounded text-indigo-600 bg-slate-950 border-slate-700 focus:ring-indigo-500">
                    <label for="newProjPublic" class="text-xs text-slate-300 cursor-pointer">Allow clients/viewers to view the matrix without logging in (via unique link)</label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                    <button type="button" onclick="closeNewProjectModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white transition">Cancel</button>
                    <button type="submit" id="btnSubmitCreateProj" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white shadow-lg shadow-indigo-600/30 transition">Create Project</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 py-5 px-6 mt-auto text-xs text-slate-400">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-3">
            <div>Built with joyful friction by <a href="/" class="text-white font-semibold hover:text-indigo-400">TheScovells</a> &bull; Code: GPL 3.0 &middot; Content: CC BY-SA 4.0</div>
            <div class="flex flex-wrap gap-4 uppercase tracking-wider text-[11px] font-semibold">
                <a href="/tools-database/" class="hover:text-white">All Tools</a>
                <a href="/about.php" class="hover:text-white">About</a>
                <a href="/help.php?app=plot-twist" class="hover:text-white">Get Help</a>
                <a href="/privacy.php" class="hover:text-white">Privacy</a>
                <a href="https://github.com/thescovells/plot-twist" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:text-white">GitHub</a>
            </div>
        </div>
    </footer>

    <script>
        async function loadProjects() {
            document.getElementById('loadingProjects').classList.remove('hidden');
            document.getElementById('projectsGrid').classList.add('hidden');
            document.getElementById('emptyState').classList.add('hidden');

            try {
                const res = await fetch('api/projects.php?action=list');
                const data = await res.json();

                document.getElementById('loadingProjects').classList.add('hidden');

                if (data.projects && data.projects.length > 0) {
                    renderProjects(data.projects);
                    document.getElementById('projectsGrid').classList.remove('hidden');
                } else {
                    document.getElementById('emptyState').classList.remove('hidden');
                }
            } catch (err) {
                document.getElementById('loadingProjects').classList.add('hidden');
                showToast('Failed to load projects: ' + err.message, 'error');
            }
        }

        function renderProjects(projects) {
            const grid = document.getElementById('projectsGrid');
            grid.innerHTML = '';

            projects.forEach(p => {
                const dateStr = new Date(p.created_at).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
                const card = document.createElement('div');
                card.className = 'group relative bg-slate-900/90 border border-slate-800 hover:border-indigo-500/50 rounded-2xl p-6 shadow-xl hover:shadow-indigo-500/10 transition-all flex flex-col justify-between';

                card.innerHTML = `
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <h2 class="text-lg font-bold text-white group-hover:text-indigo-300 transition-colors line-clamp-1" title="${escapeHtml(p.name)}">
                                ${escapeHtml(p.name)}
                            </h2>
                            <button onclick="event.stopPropagation(); deleteProject('${p.id}', '${escapeHtml(p.name)}')" class="text-slate-500 hover:text-rose-400 p-1 rounded transition opacity-0 group-hover:opacity-100" title="Delete Project">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                        <p class="text-xs text-slate-400 line-clamp-2 mb-4 leading-relaxed">${escapeHtml(p.description || 'No description provided.')}</p>
                    </div>

                    <div>
                        <!-- Metric Badges -->
                        <div class="grid grid-cols-3 gap-2 bg-slate-950/60 p-3 rounded-xl border border-slate-800/80 mb-5 text-center">
                            <div>
                                <div class="text-base font-extrabold text-indigo-400">${p.card_count || 0}</div>
                                <div class="text-[10px] uppercase font-bold text-slate-400">Cards</div>
                            </div>
                            <div>
                                <div class="text-base font-extrabold text-emerald-400">${p.dimension_count || 0}</div>
                                <div class="text-[10px] uppercase font-bold text-slate-400">Dimensions</div>
                            </div>
                            <div>
                                <div class="text-base font-extrabold text-purple-400">${p.respondent_count || 0}</div>
                                <div class="text-[10px] uppercase font-bold text-slate-400">Feedback</div>
                            </div>
                        </div>

                        <!-- Open Project Button -->
                        <a href="project.php?id=${p.id}" class="w-full flex items-center justify-center gap-2 bg-indigo-600/20 hover:bg-indigo-600 border border-indigo-500/30 text-indigo-300 hover:text-white text-xs font-semibold py-2.5 rounded-xl transition shadow-sm">
                            <span>Open Matrix Hub</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function openNewProjectModal() {
            document.getElementById('modalCreateProject').classList.remove('hidden');
            document.getElementById('newProjName').focus();
        }

        function closeNewProjectModal() {
            document.getElementById('modalCreateProject').classList.add('hidden');
        }

        async function handleCreateProject(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitCreateProj');
            btn.disabled = true;
            btn.innerText = 'Creating...';

            const payload = {
                name: document.getElementById('newProjName').value,
                description: document.getElementById('newProjDesc').value,
                allow_public_view: document.getElementById('newProjPublic').checked ? 1 : 0
            };

            try {
                const res = await fetch('api/projects.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (data.success && data.project) {
                    closeNewProjectModal();
                    window.location.href = 'project.php?id=' + data.project.id;
                } else {
                    showToast(data.error || 'Failed to create project.', 'error');
                    btn.disabled = false;
                    btn.innerText = 'Create Project';
                }
            } catch (err) {
                showToast('Network error creating project.', 'error');
                btn.disabled = false;
                btn.innerText = 'Create Project';
            }
        }

        async function seedDemoProject() {
            const btn = document.getElementById('btnSeedDemo');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span>⚡ Seeding Agency Demo...</span>';

            try {
                const res = await fetch('api/seed_demo.php', { method: 'POST' });
                const data = await res.json();

                if (data.success && data.project_id) {
                    window.location.href = 'project.php?id=' + data.project_id;
                } else {
                    showToast(data.error || 'Failed to generate demo project.', 'error');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (err) {
                showToast('Error seeding demo project: ' + err.message, 'error');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        async function deleteProject(projectId, name) {
            if (!confirm(`Are you sure you want to permanently delete "${name}"? This will delete all cards, dimensions, presets, and survey responses.`)) {
                return;
            }

            try {
                const res = await fetch('api/projects.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId })
                });
                const data = await res.json();

                if (data.success) {
                    showToast('Project deleted successfully.', 'success');
                    loadProjects();
                } else {
                    showToast(data.error || 'Failed to delete project.', 'error');
                }
            } catch (err) {
                showToast('Error deleting project.', 'error');
            }
        }

        function showToast(msg, type = 'info') {
            const t = document.getElementById('toastMessage');
            t.innerText = msg;
            if (type === 'error') {
                t.className = 'mb-6 p-4 rounded-xl border bg-rose-950/60 border-rose-800 text-rose-300 text-xs font-semibold flex items-center justify-between';
            } else {
                t.className = 'mb-6 p-4 rounded-xl border bg-emerald-950/60 border-emerald-800 text-emerald-300 text-xs font-semibold flex items-center justify-between';
            }
            t.classList.remove('hidden');
            setTimeout(() => t.classList.add('hidden'), 5000);
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        loadProjects();
    </script>
</body>
</html>

/**
 * The Matrix - 2D Interactive Canvas Engine
 * High-performance, Retina-aware canvas renderer with smooth tweening,
 * quadrant styling, smart anti-collision card markers, respondent scatter clouds,
 * and convex hull consensus bounds.
 */

class InteractiveMatrix2D {
    constructor(canvasId, options = {}) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) throw new Error("Canvas element not found: " + canvasId);
        this.ctx = this.canvas.getContext('2d');

        this.options = Object.assign({
            onCardClick: null,
            onCardHover: null,
            showAllRespondentHulls: false,
            showAllSwarmDots: false,
            animationDuration: 600, // ms
        }, options);

        // Core data
        this.cards = [];            // [{id, title, description, url, image_url, color, ...}]
        this.dimensions = [];       // [{id, name, min_label, max_label, min_value, max_value, ...}]
        this.stats = {};            // card_id -> { dim_id -> { mean, weighted_mean, sd, consensus_score, points: [{x, y, resp_name, certainty}] } }
        this.currentPreset = null;  // { name, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name }
        
        // Active Dimension IDs
        this.xDimId = null;
        this.yDimId = null;

        // Animated Card States
        this.cardNodes = new Map(); // card_id -> { currentX, currentY, targetX, targetY, startX, startY, startTime, radius, alpha, imgElement }

        // Hover & Selection state
        this.hoveredCardId = null;
        this.selectedCardId = null;
        this.mousePos = { x: -1000, y: -1000 };

        // Plot configuration
        this.renderedCards = [];    // Frame cache for responsive hit testing [{card, pinX, pinY, radius, labelRect}]
        this.staticObstacles = [];  // Quadrant badges & axis badges that labels must never occlude

        // Viewport / Camera (Pan & Zoom)
        this.zoom = 1.0;
        this.panX = 0;
        this.panY = 0;
        this.isDragging = false;
        this.dragStart = { x: 0, y: 0 };
        this.dragStartPan = { x: 0, y: 0 };

        // Images cache
        this.imageCache = new Map();

        // Animation handle
        this.animating = false;

        this.initEvents();
        this.resize();
        window.addEventListener('resize', () => this.resize());
    }

    initEvents() {
        const c = this.canvas;

        c.addEventListener('mousedown', (e) => {
            const rect = c.getBoundingClientRect();
            const mouseX = e.clientX - rect.left;
            const mouseY = e.clientY - rect.top;

            // Check if clicking a card node or label
            const clickedCard = this.hitTest(mouseX, mouseY);
            if (clickedCard) {
                this.selectedCardId = clickedCard.id;
                if (typeof this.options.onCardClick === 'function') {
                    this.options.onCardClick(clickedCard, this.stats[clickedCard.id]);
                }
                this.requestRender();
                return;
            }

            // Otherwise pan
            this.isDragging = true;
            this.dragStart = { x: mouseX, y: mouseY };
            this.dragStartPan = { x: this.panX, y: this.panY };
            c.style.cursor = 'grabbing';
        });

        window.addEventListener('mousemove', (e) => {
            const rect = c.getBoundingClientRect();
            const mouseX = e.clientX - rect.left;
            const mouseY = e.clientY - rect.top;
            this.mousePos = { x: mouseX, y: mouseY };

            if (this.isDragging) {
                this.panX = this.dragStartPan.x + (mouseX - this.dragStart.x);
                this.panY = this.dragStartPan.y + (mouseY - this.dragStart.y);
                this.requestRender();
                return;
            }

            // Hover hit test
            const prevHover = this.hoveredCardId;
            const hovered = this.hitTest(mouseX, mouseY);
            this.hoveredCardId = hovered ? hovered.id : null;

            if (this.hoveredCardId !== prevHover) {
                c.style.cursor = hovered ? 'pointer' : 'default';
                if (typeof this.options.onCardHover === 'function') {
                    this.options.onCardHover(hovered, hovered ? this.stats[hovered.id] : null, { clientX: e.clientX, clientY: e.clientY });
                }
                this.requestRender();
            }
        });

        window.addEventListener('mouseup', () => {
            if (this.isDragging) {
                this.isDragging = false;
                c.style.cursor = 'default';
            }
        });

        c.addEventListener('wheel', (e) => {
            e.preventDefault();
            const zoomFactor = e.deltaY < 0 ? 1.1 : 0.9;
            const rect = c.getBoundingClientRect();
            const mouseX = e.clientX - rect.left;
            const mouseY = e.clientY - rect.top;

            // Zoom centered on mouse
            const newZoom = Math.min(Math.max(0.4, this.zoom * zoomFactor), 3.5);
            const scaleChange = newZoom / this.zoom;
            this.panX = mouseX - (mouseX - this.panX) * scaleChange;
            this.panY = mouseY - (mouseY - this.panY) * scaleChange;
            this.zoom = newZoom;
            this.requestRender();
        }, { passive: false });
    }

    resize() {
        const rect = this.canvas.parentElement.getBoundingClientRect();
        this.width = rect.width || 800;
        this.height = Math.max(rect.height || 640, 580);

        this.dpr = window.devicePixelRatio || 1;
        this.canvas.width = this.width * this.dpr;
        this.canvas.height = this.height * this.dpr;
        this.canvas.style.width = this.width + 'px';
        this.canvas.style.height = this.height + 'px';

        this.ctx.scale(this.dpr, this.dpr);
        this.requestRender();
    }

    resetView() {
        this.zoom = 1.0;
        this.panX = 0;
        this.panY = 0;
        this.requestRender();
    }

    setData(cards, dimensions, stats, preset = null) {
        this.cards = cards || [];
        this.dimensions = dimensions || [];
        this.stats = stats || {};
        this.currentPreset = preset;

        // Preload images for cards
        this.cards.forEach(card => {
            if (card.image_url && !this.imageCache.has(card.image_url)) {
                const img = new Image();
                img.src = card.image_url;
                img.onload = () => this.requestRender();
                this.imageCache.set(card.image_url, img);
            }
        });

        // If dimensions not yet selected, pick first two
        if (!this.xDimId && this.dimensions.length >= 1) this.xDimId = this.dimensions[0].id;
        if (!this.yDimId && this.dimensions.length >= 2) this.yDimId = this.dimensions[1].id;
        if (!this.yDimId && this.dimensions.length === 1) this.yDimId = this.dimensions[0].id;

        this.updateTargets(false);
    }

    setDimensions(xId, yId) {
        if (this.xDimId === xId && this.yDimId === yId) return;
        this.xDimId = xId;
        this.yDimId = yId;
        this.updateTargets(true);
    }

    setPreset(preset) {
        this.currentPreset = preset;
        if (preset) {
            this.setDimensions(preset.x_dimension_id, preset.y_dimension_id);
        }
    }

    // Calculates normalized (-100 to +100) target coordinates for each card
    updateTargets(animate = true) {
        const now = performance.now();

        this.cards.forEach(card => {
            const cardStats = this.stats[card.id] || {};
            const xStat = cardStats[this.xDimId];
            const yStat = cardStats[this.yDimId];

            // Normalize coordinate to [-100, 100]
            // Default to center (0, 0) if no data
            const normX = xStat ? xStat.normalized_weighted_mean : 0;
            const normY = yStat ? yStat.normalized_weighted_mean : 0;

            let node = this.cardNodes.get(card.id);
            if (!node) {
                node = {
                    currentX: normX,
                    currentY: normY,
                    targetX: normX,
                    targetY: normY,
                    startX: normX,
                    startY: normY,
                    startTime: now
                };
                this.cardNodes.set(card.id, node);
            } else {
                node.startX = node.currentX;
                node.startY = node.currentY;
                node.targetX = normX;
                node.targetY = normY;
                node.startTime = now;
            }
        });

        if (animate) {
            this.startAnimation();
        } else {
            this.cardNodes.forEach(n => {
                n.currentX = n.targetX;
                n.currentY = n.targetY;
            });
            this.requestRender();
        }
    }

    startAnimation() {
        if (this.animating) return;
        this.animating = true;
        const duration = this.options.animationDuration;

        const step = (timestamp) => {
            let stillMoving = false;

            this.cardNodes.forEach(node => {
                const elapsed = timestamp - node.startTime;
                if (elapsed < duration) {
                    stillMoving = true;
                    // Ease out cubic: 1 - Math.pow(1 - progress, 3)
                    const progress = Math.min(1, elapsed / duration);
                    const ease = 1 - Math.pow(1 - progress, 3);
                    node.currentX = node.startX + (node.targetX - node.startX) * ease;
                    node.currentY = node.startY + (node.targetY - node.startY) * ease;
                } else {
                    node.currentX = node.targetX;
                    node.currentY = node.targetY;
                }
            });

            this.render();

            if (stillMoving) {
                requestAnimationFrame(step);
            } else {
                this.animating = false;
            }
        };

        requestAnimationFrame(step);
    }

    requestRender() {
        if (!this.animating) {
            requestAnimationFrame(() => this.render());
        }
    }

    // Returns the outer plot rectangle and center point taking pan/zoom into account
    // Top margin is 60px (for top badge), Bottom margin is 72px (for bottom badge and X-axis bar)
    getPlotBounds() {
        const marginX = 65;
        const marginTop = 60;
        const marginBottom = 72;
        const plotWidth = this.width - marginX * 2;
        const plotHeight = this.height - marginTop - marginBottom;
        const centerX = this.width / 2 + this.panX;
        const centerY = (marginTop + plotHeight / 2) + this.panY;
        const pTL = { x: centerX - (plotWidth / 2) * this.zoom, y: centerY - (plotHeight / 2) * this.zoom };
        const pBR = { x: centerX + (plotWidth / 2) * this.zoom, y: centerY + (plotHeight / 2) * this.zoom };
        return { pTL, pBR, center: { x: centerX, y: centerY }, plotWidth, plotHeight };
    }

    // World coordinate [-100, 100] to Canvas Screen coordinate
    // Provides a dedicated 42px inner safe margin so card nodes (and their labels)
    // stay completely inside the plot walls, without occluding corner tags or axis badges.
    toScreen(normX, normY) {
        const { center, plotWidth, plotHeight } = this.getPlotBounds();
        const safeRadiusX = Math.max(80, (plotWidth / 2) - 42);
        const safeRadiusY = Math.max(80, (plotHeight / 2) - 42);

        // Invert Y because canvas origin is top-left
        const screenX = center.x + (normX / 100) * safeRadiusX * this.zoom;
        const screenY = center.y - (normY / 100) * safeRadiusY * this.zoom;

        return { x: screenX, y: screenY };
    }

    // Screen coordinate to World coordinate [-100, 100]
    toWorld(screenX, screenY) {
        const { center, plotWidth, plotHeight } = this.getPlotBounds();
        const safeRadiusX = Math.max(80, (plotWidth / 2) - 42);
        const safeRadiusY = Math.max(80, (plotHeight / 2) - 42);

        const normX = ((screenX - center.x) / (safeRadiusX * this.zoom)) * 100;
        const normY = -((screenY - center.y) / (safeRadiusY * this.zoom)) * 100;

        return { x: normX, y: normY };
    }

    hitTest(screenX, screenY) {
        const hitRadius = 22;
        
        // 1. Check renderedCards frame cache (tests both pin circle and label pill)
        if (this.renderedCards && this.renderedCards.length > 0) {
            for (let i = this.renderedCards.length - 1; i >= 0; i--) {
                const rc = this.renderedCards[i];
                // Check distance to pin
                const dist = Math.hypot(screenX - rc.pinX, screenY - rc.pinY);
                if (dist <= Math.max(hitRadius, rc.radius + 4)) {
                    return rc.card;
                }
                // Check if inside label rectangle (with 3px padding)
                if (rc.labelRect) {
                    const lr = rc.labelRect;
                    if (screenX >= lr.x - 3 && screenX <= lr.x + lr.w + 3 &&
                        screenY >= lr.y - 3 && screenY <= lr.y + lr.h + 3) {
                        return rc.card;
                    }
                }
            }
        }

        // 2. Fallback to animated nodes if cache is empty
        for (let i = this.cards.length - 1; i >= 0; i--) {
            const card = this.cards[i];
            const node = this.cardNodes.get(card.id);
            if (!node) continue;
            const pt = this.toScreen(node.currentX, node.currentY);
            const dist = Math.hypot(screenX - pt.x, screenY - pt.y);
            if (dist <= hitRadius) {
                return card;
            }
        }
        return null;
    }

    render() {
        const ctx = this.ctx;
        ctx.clearRect(0, 0, this.width, this.height);

        // Dimensions definition
        const xDim = this.dimensions.find(d => d.id === this.xDimId) || { name: 'X Axis', min_label: 'Min', max_label: 'Max' };
        const yDim = this.dimensions.find(d => d.id === this.yDimId) || { name: 'Y Axis', min_label: 'Min', max_label: 'Max' };

        // 1. Draw Quadrants Backgrounds & Register Quadrant Obstacles
        this.drawQuadrants(ctx, xDim, yDim);

        // 2. Draw Center Crosshairs, Complete Horizontal & Vertical Axis Systems
        this.drawAxes(ctx, xDim, yDim);

        // 3. Draw Respondent Scatter Clouds & Convex Hulls
        this.drawRespondentClouds(ctx);

        // 4. Draw Cards Nodes with Anti-Collision Layout (respecting static obstacles)
        this.drawCards(ctx);

        // 5. Draw Hover Highlight Ring
        if (this.hoveredCardId) {
            this.drawCardHighlight(ctx, this.hoveredCardId);
        }
    }

    drawQuadrants(ctx, xDim, yDim) {
        const { pTL, pBR, center } = this.getPlotBounds();

        // Quadrant Subtle Background Tints
        // Top-Left
        ctx.fillStyle = 'rgba(243, 244, 246, 0.45)';
        ctx.fillRect(pTL.x, pTL.y, center.x - pTL.x, center.y - pTL.y);

        // Top-Right (Prime quadrant - subtle indigo glow)
        ctx.fillStyle = 'rgba(238, 242, 255, 0.55)';
        ctx.fillRect(center.x, pTL.y, pBR.x - center.x, center.y - pTL.y);

        // Bottom-Left
        ctx.fillStyle = 'rgba(249, 250, 251, 0.45)';
        ctx.fillRect(pTL.x, center.y, center.x - pTL.x, pBR.y - center.y);

        // Bottom-Right
        ctx.fillStyle = 'rgba(254, 242, 242, 0.35)';
        ctx.fillRect(center.x, center.y, pBR.x - center.x, pBR.y - center.y);

        // Quadrant Names
        const p = this.currentPreset;
        const qTL = p ? p.quad_tl_name : 'Top Left';
        const qTR = p ? p.quad_tr_name : 'Top Right';
        const qBL = p ? p.quad_bl_name : 'Bottom Left';
        const qBR = p ? p.quad_br_name : 'Bottom Right';

        const maxQuadWidth = Math.max(120, (center.x - pTL.x) - 40);

        // Render clean, distinct quadrant header tags in each corner
        const obTL = this.drawQuadrantBadge(ctx, qTL.toUpperCase(), pTL.x + 12, pTL.y + 10, 'left', '#475569', 'rgba(248, 250, 252, 0.95)', '#cbd5e1', maxQuadWidth);
        const obTR = this.drawQuadrantBadge(ctx, qTR.toUpperCase(), pBR.x - 12, pTL.y + 10, 'right', '#4338ca', 'rgba(238, 242, 255, 0.95)', '#c7d2fe', maxQuadWidth);
        const obBL = this.drawQuadrantBadge(ctx, qBL.toUpperCase(), pTL.x + 12, pBR.y - 30, 'left', '#64748b', 'rgba(248, 250, 252, 0.95)', '#e2e8f0', maxQuadWidth);
        const obBR = this.drawQuadrantBadge(ctx, qBR.toUpperCase(), pBR.x - 12, pBR.y - 30, 'right', '#92400e', 'rgba(254, 243, 199, 0.95)', '#fde68a', maxQuadWidth);

        this.quadrantObstacles = [obTL, obTR, obBL, obBR];
    }

    drawAxes(ctx, xDim, yDim) {
        const { pTL, pBR, center } = this.getPlotBounds();

        // Outer border
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(pTL.x, pTL.y, pBR.x - pTL.x, pBR.y - pTL.y);

        // Subtle grid ticks (-50, 50)
        ctx.strokeStyle = '#f1f5f9';
        ctx.lineWidth = 1;
        const tickValX = (pBR.x - pTL.x) / 4;
        const tickValY = (pBR.y - pTL.y) / 4;

        [center.x - tickValX, center.x + tickValX].forEach(x => {
            ctx.beginPath();
            ctx.moveTo(x, pTL.y);
            ctx.lineTo(x, pBR.y);
            ctx.stroke();
        });

        [center.y - tickValY, center.y + tickValY].forEach(y => {
            ctx.beginPath();
            ctx.moveTo(pTL.x, y);
            ctx.lineTo(pBR.x, y);
            ctx.stroke();
        });

        // Center crosshair axes
        ctx.strokeStyle = '#94a3b8';
        ctx.lineWidth = 1.75;

        // X Axis line
        ctx.beginPath();
        ctx.moveTo(pTL.x, center.y);
        ctx.lineTo(pBR.x, center.y);
        ctx.stroke();

        // Y Axis line
        ctx.beginPath();
        ctx.moveTo(center.x, pTL.y);
        ctx.lineTo(center.x, pBR.y);
        ctx.stroke();

        // Center origin dot (center 0,0 is completely clear of text)
        ctx.fillStyle = '#64748b';
        ctx.beginPath();
        ctx.arc(center.x, center.y, 3.5, 0, Math.PI * 2);
        ctx.fill();

        // ====================================================================
        // A. VERTICAL AXIS (Y AXIS)
        // ====================================================================
        // 1. Vertical Dimension Main Name (Cleanly placed along the left margin, rotated)
        ctx.save();
        ctx.translate(pTL.x - 38, center.y);
        ctx.rotate(-Math.PI / 2);
        ctx.font = '700 12px Inter, sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(yDim.name.toUpperCase(), 0, 0);
        ctx.restore();

        // 2. Vertical Axis Polarities (Clean floating badges at top & bottom of vertical crosshair)
        const obTopAxis = this.drawAxisBadge(ctx, '▲ ' + (yDim.max_label || 'High'), center.x, pTL.y - 16, 'center', '#1e293b', '#cbd5e1', '#ffffff');
        const obBottomAxis = this.drawAxisBadge(ctx, '▼ ' + (yDim.min_label || 'Low'), center.x, pBR.y + 15, 'center', '#64748b', '#e2e8f0', '#ffffff');

        // ====================================================================
        // B. HORIZONTAL AXIS (X AXIS) - UNIFIED BOTTOM BANNER
        // ====================================================================
        // All 3 elements of the Horizontal Axis (Left Label, Center Title, Right Label)
        // are aligned together along the bottom margin bar below the plot!
        const bottomAxisY = pBR.y + 44;

        // 1. Left Polarity Badge of Horizontal Axis
        const obLeftAxis = this.drawAxisBadge(ctx, '◂ ' + (xDim.min_label || 'Low'), pTL.x, bottomAxisY, 'left', '#475569', '#cbd5e1', '#f8fafc');

        // 2. Right Polarity Badge of Horizontal Axis
        const obRightAxis = this.drawAxisBadge(ctx, (xDim.max_label || 'High') + ' ▸', pBR.x, bottomAxisY, 'right', '#1e293b', '#cbd5e1', '#f8fafc');

        // 3. Center Title of Horizontal Axis
        ctx.save();
        ctx.font = '800 12px Inter, sans-serif';
        ctx.fillStyle = '#0f172a';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        // Check available width between left and right badges to prevent any text squeeze
        const titleMaxWidth = Math.max(100, (obRightAxis.x - (obLeftAxis.x + obLeftAxis.w)) - 24);
        let displayXName = xDim.name.toUpperCase();
        if (ctx.measureText(displayXName).width > titleMaxWidth) {
            while (displayXName.length > 5 && ctx.measureText(displayXName + '…').width > titleMaxWidth) {
                displayXName = displayXName.slice(0, -1);
            }
            displayXName += '…';
        }
        ctx.fillText(displayXName, center.x, bottomAxisY);
        ctx.restore();

        // Register static obstacles so card label layout engine strictly avoids covering them
        this.staticObstacles = [
            ...(this.quadrantObstacles || []),
            obTopAxis,
            obBottomAxis,
            obLeftAxis,
            obRightAxis
        ];
    }

    drawRespondentClouds(ctx) {
        // Draw consensus range convex hulls & scatter points for hovered/selected card (or all if toggled)
        const targetCards = this.hoveredCardId ? [this.cards.find(c => c.id === this.hoveredCardId)] : (this.options.showAllRespondentHulls ? this.cards : []);

        targetCards.filter(Boolean).forEach(card => {
            const cStats = this.stats[card.id] || {};
            const xStat = cStats[this.xDimId];
            const yStat = cStats[this.yDimId];
            if (!xStat || !yStat || !xStat.respondents_points) return;

            // Pair respondent points by respondent_id
            const respMap = {};
            xStat.respondents_points.forEach(p => {
                respMap[p.resp_id] = respMap[p.resp_id] || { name: p.resp_name, role: p.resp_role };
                respMap[p.resp_id].normX = p.norm_score;
                respMap[p.resp_id].certainty = p.certainty;
            });
            yStat.respondents_points.forEach(p => {
                if (respMap[p.resp_id]) {
                    respMap[p.resp_id].normY = p.norm_score;
                }
            });

            const points = [];
            for (let rId in respMap) {
                const r = respMap[rId];
                if (r.normX !== undefined && r.normY !== undefined) {
                    const screenPt = this.toScreen(r.normX, r.normY);
                    points.push({ x: screenPt.x, y: screenPt.y, name: r.name, role: r.role, certainty: r.certainty });
                }
            }

            if (points.length >= 3 && typeof hull === 'function') {
                // Compute convex hull
                const hullPts = points.map(p => [p.x, p.y]);
                const boundary = hull(hullPts);

                // Draw Convex Hull Boundary Area
                ctx.save();
                ctx.beginPath();
                ctx.moveTo(boundary[0][0], boundary[0][1]);
                for (let i = 1; i < boundary.length; i++) {
                    ctx.lineTo(boundary[i][0], boundary[i][1]);
                }
                ctx.closePath();

                ctx.fillStyle = card.color ? card.color + '18' : 'rgba(59, 130, 246, 0.12)';
                ctx.fill();

                ctx.strokeStyle = card.color || '#3b82f6';
                ctx.lineWidth = 1.5;
                ctx.setLineDash([4, 4]);
                ctx.stroke();
                ctx.restore();
            }

            // Draw individual respondent dots
            points.forEach(p => {
                ctx.save();
                ctx.beginPath();
                const radius = p.certainty === 3 ? 4.5 : (p.certainty === 2 ? 3.5 : 2.5);
                ctx.arc(p.x, p.y, radius, 0, Math.PI * 2);
                ctx.fillStyle = card.color || '#3b82f6';
                ctx.globalAlpha = 0.7;
                ctx.fill();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 1.2;
                ctx.stroke();
                ctx.restore();
            });
        });
    }

    drawCards(ctx) {
        if (!this.cards || this.cards.length === 0) {
            this.renderedCards = [];
            return;
        }

        // 1. Gather all card nodes and base screen coordinates
        const items = [];
        this.cards.forEach((card, idx) => {
            const node = this.cardNodes.get(card.id);
            if (!node) return;

            const isHovered = (this.hoveredCardId === card.id);
            const isSelected = (this.selectedCardId === card.id);
            const pt = this.toScreen(node.currentX, node.currentY);
            const radius = isHovered ? 17 : 14;

            items.push({
                card,
                node,
                idx,
                pinNumber: idx + 1,
                origX: pt.x,
                origY: pt.y,
                x: pt.x,
                y: pt.y,
                radius,
                isHovered,
                isSelected,
                color: card.color || '#3b82f6',
                labelRect: null
            });
        });

        if (items.length === 0) {
            this.renderedCards = [];
            return;
        }

        // 2. Cluster Pin Separation: gently separate coincident / near-coincident pins
        // and nudge them away from any static obstacles (corner tags / axis badges)
        const minPinDist = 28;
        for (let iter = 0; iter < 6; iter++) {
            for (let i = 0; i < items.length; i++) {
                for (let j = i + 1; j < items.length; j++) {
                    const a = items[i];
                    const b = items[j];
                    let dx = b.x - a.x;
                    let dy = b.y - a.y;
                    let dist = Math.hypot(dx, dy);

                    if (dist < minPinDist) {
                        if (dist < 0.5) {
                            // Completely identical coordinate: displace along deterministic golden-ratio angle
                            const angle = (a.idx * 1.618) * Math.PI * 2;
                            dx = Math.cos(angle);
                            dy = Math.sin(angle);
                            dist = 1;
                        }
                        const overlap = minPinDist - dist;
                        const nx = dx / dist;
                        const ny = dy / dist;
                        a.x -= nx * overlap * 0.4;
                        a.y -= ny * overlap * 0.4;
                        b.x += nx * overlap * 0.4;
                        b.y += ny * overlap * 0.4;
                    }
                }

                // Also gently push pin away from static obstacles (quadrant tags & axis badges)
                for (let obs of (this.staticObstacles || [])) {
                    if (this.boxIntersectsCircle(obs, items[i].x, items[i].y, items[i].radius + 4)) {
                        const obsCenterX = obs.x + obs.w / 2;
                        const obsCenterY = obs.y + obs.h / 2;
                        const pushX = items[i].x >= obsCenterX ? 1 : -1;
                        const pushY = items[i].y >= obsCenterY ? 1 : -1;
                        items[i].x += pushX * 3;
                        items[i].y += pushY * 3;
                    }
                }
            }
        }

        // 3. Draw fine leader lines for displaced pins (dist > 5px from exact score)
        items.forEach(item => {
            const disp = Math.hypot(item.x - item.origX, item.y - item.origY);
            if (disp > 5) {
                ctx.save();
                ctx.beginPath();
                ctx.moveTo(item.origX, item.origY);
                ctx.lineTo(item.x, item.y);
                ctx.strokeStyle = item.color + '55';
                ctx.lineWidth = 1;
                ctx.setLineDash([2, 2]);
                ctx.stroke();

                // Origin dot
                ctx.beginPath();
                ctx.arc(item.origX, item.origY, 2.5, 0, Math.PI * 2);
                ctx.fillStyle = item.color;
                ctx.fill();
                ctx.restore();
            }
        });

        // 4. Multi-Directional Anti-Collision Label Layout Engine
        const placedLabels = [];
        const { center } = this.getPlotBounds();

        items.forEach(item => {
            const title = item.card.title || 'Untitled';
            const shortTitle = title.length > 20 ? title.substring(0, 18) + '…' : title;
            const displayTitle = item.isHovered ? title : shortTitle;

            ctx.font = '600 11px Inter, sans-serif';
            const textWidth = ctx.measureText(displayTitle).width;
            const pillW = textWidth + 14;
            const pillH = 18;

            // Generate candidate placement boxes around this pin
            const candidates = [
                // 1. Bottom (default)
                { x: item.x - pillW / 2, y: item.y + item.radius + 5, w: pillW, h: pillH, dir: 'bottom', pref: 0 },
                // 2. Top
                { x: item.x - pillW / 2, y: item.y - item.radius - 5 - pillH, w: pillW, h: pillH, dir: 'top', pref: 15 },
                // 3. Right
                { x: item.x + item.radius + 6, y: item.y - pillH / 2, w: pillW, h: pillH, dir: 'right', pref: 25 },
                // 4. Left
                { x: item.x - item.radius - 6 - pillW, y: item.y - pillH / 2, w: pillW, h: pillH, dir: 'left', pref: 30 },
                // 5. Bottom-Right
                { x: item.x + 8, y: item.y + item.radius + 4, w: pillW, h: pillH, dir: 'br', pref: 40 },
                // 6. Top-Right
                { x: item.x + 8, y: item.y - item.radius - pillH - 4, w: pillW, h: pillH, dir: 'tr', pref: 45 },
                // 7. Bottom-Left
                { x: item.x - 8 - pillW, y: item.y + item.radius + 4, w: pillW, h: pillH, dir: 'bl', pref: 50 },
                // 8. Top-Left
                { x: item.x - 8 - pillW, y: item.y - item.radius - pillH - 4, w: pillW, h: pillH, dir: 'tl', pref: 55 }
            ];

            // Evaluate penalty for each candidate
            let bestCand = candidates[0];
            let minPenalty = Infinity;

            candidates.forEach(cand => {
                let penalty = cand.pref;

                // A. Avoid overlapping ANY card pin
                for (let other of items) {
                    if (this.boxIntersectsCircle(cand, other.x, other.y, other.radius + 4)) {
                        penalty += 2000;
                    }
                }

                // B. Avoid overlapping ANY static obstacle (quadrant headers & axis badges)
                for (let obs of (this.staticObstacles || [])) {
                    if (this.boxIntersectsBox(cand, obs)) {
                        penalty += 3500; // Strictly avoid obscuring quadrant headers or axis labels!
                    }
                }

                // C. Avoid overlapping already placed neighbor labels
                for (let pl of placedLabels) {
                    if (this.boxIntersectsBox(cand, pl)) {
                        const area = this.overlapArea(cand, pl);
                        penalty += 1200 + area * 4;
                    }
                }

                // D. Boundary penalty (keep inside canvas margin)
                if (cand.x < 12) penalty += 800;
                if (cand.x + cand.w > this.width - 12) penalty += 800;
                if (cand.y < 12) penalty += 800;
                if (cand.y + cand.h > this.height - 12) penalty += 800;

                // E. Quadrant directional bias: prefer outward directions
                if (item.x > center.x && item.y < center.y) {
                    // Top-right quadrant
                    if (cand.dir === 'bottom' || cand.dir === 'left' || cand.dir === 'bl') penalty -= 12;
                } else if (item.x < center.x && item.y < center.y) {
                    // Top-left quadrant
                    if (cand.dir === 'bottom' || cand.dir === 'right' || cand.dir === 'br') penalty -= 12;
                }

                if (penalty < minPenalty) {
                    minPenalty = penalty;
                    bestCand = cand;
                }
            });

            // Clamp label rectangle within canvas
            let finalX = Math.max(8, Math.min(this.width - pillW - 8, bestCand.x));
            let finalY = Math.max(8, Math.min(this.height - pillH - 8, bestCand.y));

            item.labelRect = {
                x: finalX,
                y: finalY,
                w: bestCand.w,
                h: bestCand.h,
                displayTitle: displayTitle,
                dir: bestCand.dir
            };

            placedLabels.push(item.labelRect);
        });

        // 5. Relaxation pass on placed labels to resolve any residual overlaps
        for (let iter = 0; iter < 4; iter++) {
            for (let i = 0; i < placedLabels.length; i++) {
                for (let j = i + 1; j < placedLabels.length; j++) {
                    const a = placedLabels[i];
                    const b = placedLabels[j];
                    if (this.boxIntersectsBox(a, b)) {
                        const overlapY = Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y);
                        if (overlapY > 0) {
                            const nudge = (overlapY / 2) + 2;
                            if (a.y < b.y) {
                                a.y -= nudge;
                                b.y += nudge;
                            } else {
                                a.y += nudge;
                                b.y -= nudge;
                            }
                        }
                    }
                }
            }
        }

        // 6. Draw Cards (Non-hovered first, hovered last)
        const sortedItems = [...items].sort((a, b) => {
            if (a.isHovered) return 1;
            if (b.isHovered) return -1;
            if (a.isSelected) return 1;
            if (b.isSelected) return -1;
            return a.idx - b.idx;
        });

        sortedItems.forEach(item => {
            this.renderSingleCard(ctx, item);
        });

        // 7. Store in frame cache for hitTest
        this.renderedCards = items.map(it => ({
            card: it.card,
            pinX: it.x,
            pinY: it.y,
            origX: it.origX,
            origY: it.origY,
            radius: it.radius,
            labelRect: it.labelRect
        }));
    }

    renderSingleCard(ctx, item) {
        const { card, x, y, radius, isHovered, isSelected, color, labelRect, pinNumber } = item;

        ctx.save();

        // 1. Subtle connecting line from label to pin if placed to the side or top
        if (labelRect && (labelRect.dir === 'top' || labelRect.dir === 'right' || labelRect.dir === 'left')) {
            ctx.beginPath();
            ctx.moveTo(x, y);
            const labelCenterX = labelRect.x + labelRect.w / 2;
            const labelCenterY = labelRect.y + labelRect.h / 2;
            ctx.lineTo(labelCenterX, labelCenterY);
            ctx.strokeStyle = isHovered ? color : 'rgba(203, 213, 225, 0.7)';
            ctx.lineWidth = 1;
            ctx.stroke();
        }

        // 2. Draw Circular Pin Marker
        ctx.save();
        ctx.translate(x, y);

        // Shadow / Glow
        if (isHovered || isSelected) {
            ctx.shadowColor = color;
            ctx.shadowBlur = 14;
        } else {
            ctx.shadowColor = 'rgba(15, 23, 42, 0.16)';
            ctx.shadowBlur = 4;
            ctx.shadowOffsetY = 1.5;
        }

        // Filled Base Circle
        ctx.beginPath();
        ctx.arc(0, 0, radius, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();

        // Crisp White Border
        ctx.lineWidth = isHovered ? 3 : 2;
        ctx.strokeStyle = '#ffffff';
        ctx.stroke();

        ctx.shadowBlur = 0;
        ctx.shadowOffsetY = 0;

        // Pin Image or Sequential Number
        const img = this.imageCache.get(card.image_url);
        if (img && img.complete && img.naturalWidth > 0) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(0, 0, radius - 2, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(img, -radius + 2, -radius + 2, (radius - 2) * 2, (radius - 2) * 2);
            ctx.restore();
        } else {
            // Draw sequential number (1, 2, 3...)
            ctx.font = `800 ${isHovered ? 11 : 10}px Inter, sans-serif`;
            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(pinNumber, 0, 0.5);
        }
        ctx.restore();

        // 3. Draw Card Title Pill Label
        if (labelRect) {
            ctx.save();
            const { x: lx, y: ly, w: lw, h: lh, displayTitle } = labelRect;

            // Pill shadow
            if (isHovered) {
                ctx.shadowColor = 'rgba(15, 23, 42, 0.35)';
                ctx.shadowBlur = 10;
                ctx.shadowOffsetY = 2;
            } else {
                ctx.shadowColor = 'rgba(15, 23, 42, 0.08)';
                ctx.shadowBlur = 3;
                ctx.shadowOffsetY = 1;
            }

            // Pill background
            ctx.fillStyle = isHovered ? '#0f172a' : 'rgba(255, 255, 255, 0.95)';
            ctx.strokeStyle = isHovered ? '#000000' : '#e2e8f0';
            ctx.lineWidth = 1;
            this.roundRect(ctx, lx, ly, lw, lh, 4, true, true);

            ctx.shadowBlur = 0;
            ctx.shadowOffsetY = 0;

            // Pill text
            ctx.font = '600 11px Inter, sans-serif';
            ctx.fillStyle = isHovered ? '#ffffff' : '#1e293b';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(displayTitle, lx + lw / 2, ly + lh / 2 + 0.5);
            ctx.restore();
        }

        ctx.restore();
    }

    drawCardHighlight(ctx, cardId) {
        const rc = this.renderedCards ? this.renderedCards.find(r => r.card.id === cardId) : null;
        if (!rc) return;

        // Pulsing ring centered on computed pin position
        ctx.save();
        ctx.beginPath();
        ctx.arc(rc.pinX, rc.pinY, rc.radius + 9, 0, Math.PI * 2);
        ctx.strokeStyle = rc.card.color || '#3b82f6';
        ctx.lineWidth = 2;
        ctx.globalAlpha = 0.55;
        ctx.stroke();
        ctx.restore();
    }

    drawAxisBadge(ctx, text, x, y, align = 'center', textColor = '#1e293b', strokeColor = '#e2e8f0', bgColor = '#ffffff') {
        ctx.save();
        ctx.font = 'bold 11px Inter, sans-serif';

        // Constrain text if extremely long
        let displayText = text;
        const maxTextW = 200;
        if (ctx.measureText(displayText).width > maxTextW) {
            while (displayText.length > 5 && ctx.measureText(displayText + '…').width > maxTextW) {
                displayText = displayText.slice(0, -1);
            }
            displayText += '…';
        }

        const textWidth = ctx.measureText(displayText).width;
        const padX = 10;
        const badgeW = textWidth + padX * 2;
        const badgeH = 22;

        let badgeX;
        if (align === 'left') {
            badgeX = x;
        } else if (align === 'right') {
            badgeX = x - badgeW;
        } else {
            badgeX = x - badgeW / 2;
        }
        const badgeY = y - badgeH / 2;

        // Shadow
        ctx.shadowColor = 'rgba(0, 0, 0, 0.06)';
        ctx.shadowBlur = 4;
        ctx.shadowOffsetY = 1;

        // Background
        ctx.fillStyle = bgColor;
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = 1;
        this.roundRect(ctx, badgeX, badgeY, badgeW, badgeH, 11, true, true);

        // Text
        ctx.shadowBlur = 0;
        ctx.shadowOffsetY = 0;
        ctx.fillStyle = textColor;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(displayText, badgeX + padX, y + 0.5);
        ctx.restore();

        return { x: badgeX, y: badgeY, w: badgeW, h: badgeH };
    }

    drawQuadrantBadge(ctx, text, x, y, align = 'left', color = '#475569', bgColor = '#f8fafc', borderColor = '#e2e8f0', maxWidth = 200) {
        ctx.save();
        ctx.font = '700 11px Inter, sans-serif';

        // Check if text exceeds maxWidth
        let displayText = text;
        if (ctx.measureText(displayText).width > maxWidth - 16) {
            while (displayText.length > 3 && ctx.measureText(displayText + '…').width > maxWidth - 16) {
                displayText = displayText.slice(0, -1);
            }
            displayText += '…';
        }

        const textWidth = ctx.measureText(displayText).width;
        const padX = 8;
        const badgeW = textWidth + padX * 2;
        const badgeH = 20;

        let badgeX;
        if (align === 'right') {
            badgeX = x - badgeW;
        } else {
            badgeX = x;
        }
        const badgeY = y;

        // Background
        ctx.fillStyle = bgColor;
        ctx.strokeStyle = borderColor;
        ctx.lineWidth = 1;
        this.roundRect(ctx, badgeX, badgeY, badgeW, badgeH, 4, true, true);

        // Text
        ctx.fillStyle = color;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(displayText, badgeX + padX, badgeY + badgeH / 2 + 0.5);
        ctx.restore();

        return { x: badgeX, y: badgeY, w: badgeW, h: badgeH };
    }

    boxIntersectsBox(r1, r2) {
        return !(r2.x >= r1.x + r1.w || 
                 r2.x + r2.w <= r1.x || 
                 r2.y >= r1.y + r1.h || 
                 r2.y + r2.h <= r1.y);
    }

    overlapArea(r1, r2) {
        const xOverlap = Math.max(0, Math.min(r1.x + r1.w, r2.x + r2.w) - Math.max(r1.x, r2.x));
        const yOverlap = Math.max(0, Math.min(r1.y + r1.h, r2.y + r2.h) - Math.max(r1.y, r2.y));
        return xOverlap * yOverlap;
    }

    boxIntersectsCircle(box, cx, cy, radius) {
        const closestX = Math.max(box.x, Math.min(cx, box.x + box.w));
        const closestY = Math.max(box.y, Math.min(cy, box.y + box.h));
        const dx = cx - closestX;
        const dy = cy - closestY;
        return (dx * dx + dy * dy) < (radius * radius);
    }

    roundRect(ctx, x, y, width, height, radius = 5, fill = true, stroke = true) {
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.lineTo(x + width - radius, y);
        ctx.quadraticCurveTo(x + width, y, x + width, y + radius);
        ctx.lineTo(x + width, y + height - radius);
        ctx.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
        ctx.lineTo(x + radius, y + height);
        ctx.quadraticCurveTo(x, y + height, x, y + height - radius);
        ctx.lineTo(x, y + radius);
        ctx.quadraticCurveTo(x, y, x + radius, y);
        ctx.closePath();
        if (fill) ctx.fill();
        if (stroke) ctx.stroke();
    }
}

window.InteractiveMatrix2D = InteractiveMatrix2D;

/**
 * The Matrix - 3D Interactive WebGL Matrix Engine (Three.js)
 * Implements 3D spatial mapping of cards across 3 selectable dimensions (X, Y, Z),
 * with rotatable orbit camera, depth drop-lines, 3D respondent swarms, and raycasting.
 */

class InteractiveMatrix3D {
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        if (!this.container) throw new Error("3D Container element not found: " + containerId);

        this.options = Object.assign({
            onCardClick: null,
            onCardHover: null,
        }, options);

        this.cards = [];
        this.dimensions = [];
        this.stats = {};

        this.xDimId = null;
        this.yDimId = null;
        this.zDimId = null;

        this.cardMeshes = new Map(); // card_id -> { mesh, dropLine, sprite, targetPos, currentPos }
        this.respondentMeshes = [];
        this.axisSprites = [];

        this.hoveredCardId = null;
        this.selectedCardId = null;

        this.initThree();
        this.initEvents();
    }

    initThree() {
        if (typeof THREE === 'undefined') {
            console.error("Three.js not loaded. Please include three.min.js and OrbitControls.js");
            return;
        }

        const width = this.container.clientWidth || 800;
        const height = this.container.clientHeight || 600;

        // Scene
        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0xf8fafc);

        // Camera
        this.camera = new THREE.PerspectiveCamera(45, width / height, 1, 3000);
        this.camera.position.set(220, 180, 240);

        // Renderer
        this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        this.renderer.setSize(width, height);
        this.renderer.setPixelRatio(window.devicePixelRatio || 1);
        this.renderer.shadowMap.enabled = true;
        this.container.innerHTML = '';
        this.container.appendChild(this.renderer.domElement);

        // Controls
        if (typeof THREE.OrbitControls !== 'undefined') {
            this.controls = new THREE.OrbitControls(this.camera, this.renderer.domElement);
            this.controls.enableDamping = true;
            this.controls.dampingFactor = 0.05;
            this.controls.maxDistance = 1200;
            this.controls.minDistance = 80;
            this.controls.target.set(0, 0, 0);
        }

        // Lighting
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
        this.scene.add(ambientLight);

        const dirLight = new THREE.DirectionalLight(0xffffff, 0.6);
        dirLight.position.set(200, 300, 200);
        this.scene.add(dirLight);

        // Build 3D Axes Cube & Grids
        this.buildAxes();

        // Raycaster for mouse interaction
        this.raycaster = new THREE.Raycaster();
        this.mouse = new THREE.Vector2(-1000, -1000);

        // Animation loop
        this.animate = this.animate.bind(this);
        requestAnimationFrame(this.animate);
    }

    initEvents() {
        const dom = this.renderer.domElement;

        dom.addEventListener('mousemove', (e) => {
            const rect = dom.getBoundingClientRect();
            this.mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
            this.mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        });

        dom.addEventListener('click', (e) => {
            const rect = dom.getBoundingClientRect();
            const clickMouse = new THREE.Vector2(
                ((e.clientX - rect.left) / rect.width) * 2 - 1,
                -((e.clientY - rect.top) / rect.height) * 2 + 1
            );
            this.raycaster.setFromCamera(clickMouse, this.camera);
            const cardMeshList = Array.from(this.cardMeshes.values()).map(item => item.mesh);
            const intersects = this.raycaster.intersectObjects(cardMeshList);

            if (intersects.length > 0) {
                const clickedMesh = intersects[0].object;
                const cardId = clickedMesh.userData.cardId;
                const card = this.cards.find(c => c.id === cardId);
                if (card && typeof this.options.onCardClick === 'function') {
                    this.options.onCardClick(card, this.stats[card.id]);
                }
            }
        });

        window.addEventListener('resize', () => {
            if (!this.container || !this.renderer || !this.camera) return;
            const w = this.container.clientWidth;
            const h = this.container.clientHeight;
            this.camera.aspect = w / h;
            this.camera.updateProjectionMatrix();
            this.renderer.setSize(w, h);
        });
    }

    buildAxes() {
        const size = 160; // [-80, 80] range

        // Floor Grid (XZ Plane at Y = -80)
        const gridFloor = new THREE.GridHelper(size, 8, 0x94a3b8, 0xe2e8f0);
        gridFloor.position.y = -size / 2;
        this.scene.add(gridFloor);

        // Center Origin Crosshair lines
        const originMat = new THREE.LineBasicMaterial({ color: 0x64748b, linewidth: 2 });
        const originGeom = new THREE.BufferGeometry();
        originGeom.setFromPoints([
            new THREE.Vector3(-size/2, 0, 0), new THREE.Vector3(size/2, 0, 0),
            new THREE.Vector3(0, -size/2, 0), new THREE.Vector3(0, size/2, 0),
            new THREE.Vector3(0, 0, -size/2), new THREE.Vector3(0, 0, size/2)
        ]);
        const originLines = new THREE.LineSegments(originGeom, originMat);
        this.scene.add(originLines);

        // Bounding Box outline
        const boxGeom = new THREE.BoxGeometry(size, size, size);
        const boxEdges = new THREE.EdgesGeometry(boxGeom);
        const boxLine = new THREE.LineSegments(boxEdges, new THREE.LineBasicMaterial({ color: 0xcbd5e1, transparent: true, opacity: 0.6 }));
        this.scene.add(boxLine);
    }

    createTextSprite(text, color = '#1e293b', fontSize = 28) {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 64;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
        ctx.roundRect(4, 4, 248, 56, 8);
        ctx.fill();
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 2;
        ctx.stroke();

        ctx.font = `bold ${fontSize}px Inter, sans-serif`;
        ctx.fillStyle = color;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, 128, 34);

        const texture = new THREE.CanvasTexture(canvas);
        const material = new THREE.SpriteMaterial({ map: texture, transparent: true });
        const sprite = new THREE.Sprite(material);
        sprite.scale.set(40, 10, 1);
        return sprite;
    }

    updateAxisLabels() {
        // Remove old sprites
        this.axisSprites.forEach(s => this.scene.remove(s));
        this.axisSprites = [];

        const xDim = this.dimensions.find(d => d.id === this.xDimId) || { name: 'X Axis', min_label: 'X Min', max_label: 'X Max' };
        const yDim = this.dimensions.find(d => d.id === this.yDimId) || { name: 'Y Axis', min_label: 'Y Min', max_label: 'Y Max' };
        const zDim = this.dimensions.find(d => d.id === this.zDimId) || { name: 'Z Axis', min_label: 'Z Min', max_label: 'Z Max' };

        // X Axis labels (+80 and -80)
        const sXMax = this.createTextSprite(xDim.max_label, '#3b82f6');
        sXMax.position.set(95, 0, 0);
        this.scene.add(sXMax);
        this.axisSprites.push(sXMax);

        const sXMin = this.createTextSprite(xDim.min_label, '#64748b');
        sXMin.position.set(-95, 0, 0);
        this.scene.add(sXMin);
        this.axisSprites.push(sXMin);

        // Y Axis labels
        const sYMax = this.createTextSprite(yDim.max_label, '#10b981');
        sYMax.position.set(0, 95, 0);
        this.scene.add(sYMax);
        this.axisSprites.push(sYMax);

        const sYMin = this.createTextSprite(yDim.min_label, '#64748b');
        sYMin.position.set(0, -95, 0);
        this.scene.add(sYMin);
        this.axisSprites.push(sYMin);

        // Z Axis labels
        const sZMax = this.createTextSprite(zDim.max_label, '#8b5cf6');
        sZMax.position.set(0, 0, 95);
        this.scene.add(sZMax);
        this.axisSprites.push(sZMax);

        const sZMin = this.createTextSprite(zDim.min_label, '#64748b');
        sZMin.position.set(0, 0, -95);
        this.scene.add(sZMin);
        this.axisSprites.push(sZMin);
    }

    setData(cards, dimensions, stats) {
        this.cards = cards || [];
        this.dimensions = dimensions || [];
        this.stats = stats || {};

        if (!this.xDimId && this.dimensions.length >= 1) this.xDimId = this.dimensions[0].id;
        if (!this.yDimId && this.dimensions.length >= 2) this.yDimId = this.dimensions[1].id;
        if (!this.zDimId && this.dimensions.length >= 3) this.zDimId = this.dimensions[2].id;
        if (!this.zDimId && this.dimensions.length >= 1) this.zDimId = this.dimensions[0].id;

        this.updateAxisLabels();
        this.rebuildCards();
    }

    setDimensions(xId, yId, zId) {
        this.xDimId = xId;
        this.yDimId = yId;
        this.zDimId = zId;
        this.updateAxisLabels();
        this.updateCardPositions();
    }

    rebuildCards() {
        // Clear old card meshes
        this.cardMeshes.forEach(item => {
            this.scene.remove(item.mesh);
            this.scene.remove(item.dropLine);
            this.scene.remove(item.sprite);
        });
        this.cardMeshes.clear();

        // Clear respondents
        this.respondentMeshes.forEach(m => this.scene.remove(m));
        this.respondentMeshes = [];

        this.cards.forEach(card => {
            const hexColor = parseInt((card.color || '#3b82f6').replace('#', ''), 16);
            
            // Sphere Node
            const geom = new THREE.SphereGeometry(5.5, 32, 32);
            const mat = new THREE.MeshStandardMaterial({
                color: hexColor,
                roughness: 0.3,
                metalness: 0.2
            });
            const mesh = new THREE.Mesh(geom, mat);
            mesh.userData = { cardId: card.id };

            // Drop-line down to floor
            const lineMat = new THREE.LineDashedMaterial({ color: hexColor, dashSize: 3, gapSize: 2, transparent: true, opacity: 0.4 });
            const lineGeom = new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(0, 0, 0), new THREE.Vector3(0, -80, 0)]);
            const dropLine = new THREE.Line(lineGeom, lineMat);
            dropLine.computeLineDistances();

            // Label Sprite
            const sprite = this.createTextSprite(card.title || 'Untitled', '#1e293b', 22);
            sprite.scale.set(30, 8, 1);

            this.scene.add(mesh);
            this.scene.add(dropLine);
            this.scene.add(sprite);

            this.cardMeshes.set(card.id, {
                mesh,
                dropLine,
                sprite,
                currentPos: new THREE.Vector3(0, 0, 0),
                targetPos: new THREE.Vector3(0, 0, 0)
            });
        });

        this.updateCardPositions();
    }

    updateCardPositions() {
        const scale = 0.8; // maps [-100, 100] to [-80, 80] in 3D scene

        this.cards.forEach(card => {
            const cardStats = this.stats[card.id] || {};
            const xStat = cardStats[this.xDimId];
            const yStat = cardStats[this.yDimId];
            const zStat = cardStats[this.zDimId];

            const targetX = (xStat ? xStat.normalized_weighted_mean : 0) * scale;
            const targetY = (yStat ? yStat.normalized_weighted_mean : 0) * scale;
            const targetZ = (zStat ? zStat.normalized_weighted_mean : 0) * scale;

            const item = this.cardMeshes.get(card.id);
            if (item) {
                item.targetPos.set(targetX, targetY, targetZ);
            }
        });
    }

    animate() {
        requestAnimationFrame(this.animate);

        if (this.controls) this.controls.update();

        // Smooth position interpolation for card meshes
        this.cardMeshes.forEach(item => {
            item.currentPos.lerp(item.targetPos, 0.08);
            item.mesh.position.copy(item.currentPos);

            // Update drop-line
            const pts = [
                item.currentPos.clone(),
                new THREE.Vector3(item.currentPos.x, -80, item.currentPos.z)
            ];
            item.dropLine.geometry.setFromPoints(pts);
            item.dropLine.computeLineDistances();

            // Position label sprite slightly above card
            item.sprite.position.set(item.currentPos.x, item.currentPos.y + 10, item.currentPos.z);
        });

        // Raycasting for hover interaction
        this.raycaster.setFromCamera(this.mouse, this.camera);
        const cardMeshList = Array.from(this.cardMeshes.values()).map(item => item.mesh);
        const intersects = this.raycaster.intersectObjects(cardMeshList);

        if (intersects.length > 0) {
            const cardId = intersects[0].object.userData.cardId;
            if (this.hoveredCardId !== cardId) {
                this.hoveredCardId = cardId;
                this.container.style.cursor = 'pointer';
                const card = this.cards.find(c => c.id === cardId);
                if (card && typeof this.options.onCardHover === 'function') {
                    this.options.onCardHover(card, this.stats[card.id]);
                }
            }
        } else {
            if (this.hoveredCardId !== null) {
                this.hoveredCardId = null;
                this.container.style.cursor = 'default';
                if (typeof this.options.onCardHover === 'function') {
                    this.options.onCardHover(null, null);
                }
            }
        }

        this.renderer.render(this.scene, this.camera);
    }
}

window.InteractiveMatrix3D = InteractiveMatrix3D;

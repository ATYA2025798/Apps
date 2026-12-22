/**
 * The network as a small night-time model: each power source, the streets it feeds, and houses whose windows
 * are lit only while that source is scheduled to run. One house stands for about ten subscribers.
 *
 * Host element:  <div data-mw-scene> … </div>
 * State element: <script type="application/json" data-mw-scene-state> inside or next to the host's parent.
 *   { sources: [{ id, type: 'diesel'|'solar'|'hybrid', on: bool, lines: [{ id, on?: bool, houses: int }] }] }
 *
 * Build: see docs/DESIGN.md (rolldown bundles this file with three.js into public/mw/network-scene.js).
 */
import {
    ACESFilmicToneMapping, AdditiveBlending, BoxGeometry, CanvasTexture, CatmullRomCurve3, Color, CylinderGeometry, DirectionalLight, Fog,
    Group, HemisphereLight, InstancedMesh, MathUtils, Mesh, MeshBasicMaterial, MeshStandardMaterial, Object3D, PCFSoftShadowMap,
    PerspectiveCamera, PlaneGeometry, PMREMGenerator, PointLight, RepeatWrapping, Scene, SphereGeometry, Sprite, SpriteMaterial, SRGBColorSpace,
    TubeGeometry, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';

const NIGHT = 0x0b1533;
const LIVE = 0xfacc15;
const WARM = 0xffc75a;
const STREET = 4.3;

/** Deterministic random, so the town does not rearrange itself on every visit. */
function seeded(seed) {
    let s = seed >>> 0;

    return () => {
        s = (s * 1664525 + 1013904223) >>> 0;

        return s / 4294967296;
    };
}

/** Collects unit boxes / cylinders per material and turns them into a few instanced draws. */
class Kit {
    constructor(parent) {
        this.parent = parent;
        this.items = new Map();
        this.dummy = new Object3D();
    }

    add(shape, material, [x, y, z], [w, h, d], rotation = [0, 0, 0]) {
        const key = shape + material.uuid;
        if (!this.items.has(key)) {
            this.items.set(key, { shape, material, matrices: [] });
        }
        this.dummy.position.set(x, y, z);
        this.dummy.scale.set(w, h, d);
        this.dummy.rotation.set(...rotation);
        this.dummy.updateMatrix();
        this.items.get(key).matrices.push(this.dummy.matrix.clone());
    }

    box(material, at, size, rotation) {
        this.add('box', material, at, size, rotation);
    }

    tube(material, at, size, rotation) {
        this.add('tube', material, at, size, rotation);
    }

    build(shadows = true) {
        const shapes = { box: new BoxGeometry(1, 1, 1), tube: new CylinderGeometry(0.5, 0.5, 1, 20) };
        for (const { shape, material, matrices } of this.items.values()) {
            const mesh = new InstancedMesh(shapes[shape], material, matrices.length);
            matrices.forEach((m, i) => mesh.setMatrixAt(i, m));
            mesh.castShadow = shadows && !material.userData.light;
            mesh.receiveShadow = !material.userData.light;
            this.parent.add(mesh);
        }
    }
}

function glowTexture() {
    const c = document.createElement('canvas');
    c.width = c.height = 64;
    const g = c.getContext('2d');
    const r = g.createRadialGradient(32, 32, 0, 32, 32, 32);
    r.addColorStop(0, 'rgba(255,255,255,1)');
    r.addColorStop(0.3, 'rgba(255,255,255,.35)');
    r.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = r;
    g.fillRect(0, 0, 64, 64);

    return new CanvasTexture(c);
}

function panelTexture() {
    const c = document.createElement('canvas');
    c.width = 96;
    c.height = 160;
    const g = c.getContext('2d');
    g.fillStyle = '#12265e';
    g.fillRect(0, 0, 96, 160);
    g.strokeStyle = '#8ea6dd';
    g.lineWidth = 1.5;
    for (let x = 0; x <= 96; x += 16) {
        g.beginPath(); g.moveTo(x, 0); g.lineTo(x, 160); g.stroke();
    }
    for (let y = 0; y <= 160; y += 16) {
        g.beginPath(); g.moveTo(0, y); g.lineTo(96, y); g.stroke();
    }
    g.lineWidth = 6;
    g.strokeStyle = '#c9d2e6';
    g.strokeRect(0, 0, 96, 160);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    t.wrapS = t.wrapT = RepeatWrapping;

    return t;
}

const std = (color, roughness = 0.8, metalness = 0, extra = {}) => new MeshStandardMaterial({ color, roughness, metalness, ...extra });

function buildGenset(at, mats) {
    const g = new Group();
    g.position.copy(at);
    const kit = new Kit(g);
    // Pad, skid and the acoustic canopy.
    kit.box(mats.concrete, [0, 0.06, 0], [5.6, 0.12, 2.9]);
    kit.box(mats.steelDark, [-0.5, 0.26, 0], [3.7, 0.26, 1.5]);
    const canopy = new Mesh(new RoundedBoxGeometry(3.6, 1.55, 1.45, 4, 0.09), mats.canopy);
    canopy.position.set(-0.5, 1.17, 0);
    canopy.castShadow = canopy.receiveShadow = true;
    g.add(canopy);
    // Service doors: seams, hinges and handles on the long side.
    for (const x of [-1.62, -0.62, 0.38]) {
        kit.box(mats.seam, [x - 0.47, 1.14, 0.728], [0.018, 1.2, 0.012]);
        kit.box(mats.steelDark, [x + 0.36, 1.1, 0.75], [0.05, 0.2, 0.05]);
    }
    kit.box(mats.seam, [0.85, 1.14, 0.728], [0.018, 1.2, 0.012]);
    // Air intake louvres.
    for (const x of [-1.62, -0.62]) {
        for (let i = 0; i < 6; i++) {
            kit.box(mats.steelDark, [x, 0.72 + i * 0.075, 0.735], [0.56, 0.032, 0.03], [0.5, 0, 0]);
        }
    }
    // Radiator end.
    for (let i = 0; i < 13; i++) {
        kit.box(mats.steelDark, [-2.31, 0.62 + i * 0.088, 0], [0.03, 0.04, 1.12]);
    }
    // Control panel.
    kit.box(mats.steelDark, [0.98, 1.25, 0.74], [0.46, 0.56, 0.05]);
    kit.box(mats.screen, [0.98, 1.36, 0.77], [0.32, 0.18, 0.02]);
    kit.box(mats.brandStripe, [-0.5, 1.74, 0.731], [3.42, 0.09, 0.012]);
    // Exhaust: silencer on the roof, then the stack.
    kit.tube(mats.steel, [-0.3, 2.13, -0.25], [0.36, 1.5, 0.36], [0, 0, Math.PI / 2]);
    kit.tube(mats.steelDark, [-0.78, 1.99, -0.25], [0.06, 0.14, 0.44]);
    kit.tube(mats.steelDark, [0.2, 1.99, -0.25], [0.06, 0.14, 0.44]);
    kit.tube(mats.steel, [0.6, 2.5, -0.25], [0.15, 0.95, 0.15]);
    for (const [x, z] of [[-2, 0.5], [-2, -0.5], [1, 0.5], [1, -0.5]]) {
        kit.box(mats.steelDark, [x, 1.99, z], [0.12, 0.1, 0.05]);
    }
    // Day tank on saddles with its feed line.
    kit.tube(mats.tank, [2.05, 0.83, 0], [0.92, 1.75, 0.92], [Math.PI / 2, 0, 0]);
    for (const z of [-0.5, 0.5]) {
        kit.box(mats.steelDark, [2.05, 0.28, z], [0.75, 0.36, 0.12]);
    }
    kit.tube(mats.steel, [2.05, 1.35, 0.35], [0.12, 0.18, 0.12]);
    kit.tube(mats.steel, [1.5, 0.42, 0.3], [0.05, 0.75, 0.05], [0, 0, Math.PI / 2]);
    kit.build();
    g.userData = { body: canopy, exhaust: new Vector3(0.6, 3.05, -0.25), feed: new Vector3(-0.5, 1.5, -0.9), lamp: new Vector3(0.98, 1.62, 0.8) };

    return g;
}

function buildSolarRoof(at, mats) {
    const g = new Group();
    g.position.copy(at);
    const kit = new Kit(g);
    kit.box(mats.concrete, [0, 0.05, 0], [5, 0.1, 3.3]);
    kit.box(mats.wallLight, [0, 0.92, 0], [4.5, 1.7, 2.7]);
    kit.box(mats.wall, [0, 1.83, 0], [4.66, 0.13, 2.86]);
    // School façade: a deep gallery with pillars.
    kit.box(mats.steelDark, [0, 0.95, 1.352], [4.1, 1.02, 0.02]);
    for (let i = 0; i < 7; i++) {
        kit.box(mats.wallLight, [-2.05 + i * 0.683, 0.95, 1.38], [0.14, 1.06, 0.09]);
    }
    // Two rows of tilted panels on rails.
    const tilt = 0.42;
    for (const z of [-0.62, 0.62]) {
        for (let i = 0; i < 5; i++) {
            const p = new Mesh(new BoxGeometry(0.78, 0.045, 1.12), mats.panel);
            p.position.set(-1.68 + i * 0.84, 2.33, z);
            p.rotation.x = tilt;
            p.castShadow = p.receiveShadow = true;
            g.add(p);
        }
        for (const x of [-1.9, -0.63, 0.63, 1.9]) {
            kit.box(mats.steel, [x, 2.18, z - 0.4], [0.05, 0.62, 0.05]);
            kit.box(mats.steel, [x, 1.98, z + 0.4], [0.05, 0.22, 0.05]);
        }
    }
    kit.box(mats.steel, [2.4, 0.95, 0.5], [0.16, 0.62, 0.5]);
    kit.build();
    g.userData = { feed: new Vector3(1.6, 2.1, -1.3), lamp: new Vector3(2.5, 1.12, 0.5) };

    return g;
}

function buildStreet(root, x, line, rnd, mats, windowMat) {
    const kit = new Kit(root);
    const count = MathUtils.clamp(line.houses, 1, 12);
    const rows = Math.ceil(count / 2);
    for (let i = 0; i < count; i++) {
        const side = i % 2 ? 1 : -1;
        const row = Math.floor(i / 2);
        const w = 1.25 + rnd() * 0.25;
        const d = 1.2 + rnd() * 0.3;
        const floors = 1 + Math.floor(rnd() * 3);
        const h = 0.35 + floors * 0.66;
        const cx = x + side * 1.26;
        const cz = 2.1 - row * 1.95 + (rnd() - 0.5) * 0.16;
        const wall = rnd() > 0.5 ? mats.wall : mats.wallLight;
        kit.box(wall, [cx, h / 2, cz], [w, h, d]);
        // Flat roof with a parapet and water tanks.
        for (const [ox, oz, sx, sz] of [[0, d / 2, w + 0.06, 0.07], [0, -d / 2, w + 0.06, 0.07], [w / 2, 0, 0.07, d], [-w / 2, 0, 0.07, d]]) {
            kit.box(mats.wall, [cx + ox, h + 0.06, cz + oz], [sx, 0.14, sz]);
        }
        const tanks = 1 + Math.floor(rnd() * 2);
        for (let t = 0; t < tanks; t++) {
            kit.tube(rnd() > 0.45 ? mats.waterTank : mats.waterTankDark, [cx - 0.3 + t * 0.42, h + 0.24, cz - 0.24], [0.32, 0.4, 0.32]);
        }
        // Windows facing the viewer and the street.
        for (let f = 0; f < floors; f++) {
            const y = 0.52 + f * 0.66;
            for (const ox of [-0.32, 0.32]) {
                if (rnd() > 0.14) {
                    kit.box(windowMat, [cx + ox, y, cz + d / 2 + 0.006], [0.25, 0.32, 0.014]);
                }
            }
            if (rnd() > 0.35) {
                kit.box(windowMat, [cx - side * (w / 2 + 0.006), y, cz], [0.014, 0.32, 0.3]);
            }
        }
    }
    // Poles down the middle of the street.
    const poles = [];
    for (let i = 0; i <= rows; i++) {
        const z = 3.2 - i * 1.95;
        kit.tube(mats.pole, [x, 1.35, z], [0.075, 2.7, 0.075]);
        kit.box(mats.pole, [x, 2.55, z], [0.72, 0.05, 0.05]);
        poles.push(new Vector3(x, 2.6, z));
    }
    kit.build();

    return poles;
}

/** A cable through the given supports, sagging between each pair. */
function cablePath(supports, sag = 0.26) {
    const pts = [];
    for (let i = 0; i < supports.length - 1; i++) {
        const [a, b] = [supports[i], supports[i + 1]];
        for (let s = 0; s < 8; s++) {
            const t = s / 8;
            const p = a.clone().lerp(b, t);
            p.y -= Math.sin(Math.PI * t) * sag * Math.min(1.6, a.distanceTo(b) / 2.4);
            pts.push(p);
        }
    }
    pts.push(supports.at(-1).clone());

    return new CatmullRomCurve3(pts, false, 'centripetal');
}

export function mount(host, state) {
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let renderer;
    try {
        renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch {
        host.dataset.fallback = '';

        return null;
    }
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFSoftShadowMap;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.3;
    renderer.domElement.setAttribute('aria-hidden', 'true');
    host.appendChild(renderer.domElement);

    const scene = new Scene();
    scene.fog = new Fog(NIGHT, 38, 84);
    const pmrem = new PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.26;
    scene.add(new HemisphereLight(0x8facf5, 0x111b45, 0.62));
    const moon = new DirectionalLight(0xbccfff, 1.75);
    moon.position.set(-13, 20, 11);
    moon.castShadow = true;
    moon.shadow.mapSize.set(2048, 2048);
    moon.shadow.radius = 5;
    moon.shadow.bias = -0.0004;
    moon.shadow.normalBias = 0.03;
    Object.assign(moon.shadow.camera, { left: -20, right: 20, top: 18, bottom: -18, near: 1, far: 60 });
    scene.add(moon);

    const mats = {
        ground: std(0x111b3c, 0.97),
        road: std(0x0b1430, 0.98),
        concrete: std(0x7f8cb0, 0.95),
        wall: std(0x8593b8, 0.94),
        wallLight: std(0xaab5d1, 0.94),
        canopy: std(0xeef1f8, 0.38, 0.12),
        seam: std(0x6f7a96, 0.8),
        steel: std(0xa9b4cc, 0.32, 0.85),
        steelDark: std(0x242e4d, 0.6, 0.4),
        tank: std(0x2f55c4, 0.42, 0.2),
        brandStripe: std(0x1e3a8a, 0.5),
        pole: std(0x5b678a, 0.8),
        waterTank: std(0xdfe5f2, 0.6),
        waterTankDark: std(0x2b3557, 0.6),
        panel: std(0xffffff, 0.18, 0.35, { map: panelTexture() }),
        screen: std(0x0a1230, 0.4, 0, { emissive: 0x7fb4ff, emissiveIntensity: 0.5 }),
    };
    mats.screen.userData.light = true;

    const sources = state.sources.filter((s) => s.lines.length);
    const lines = sources.flatMap((s) => s.lines.map((l) => ({ ...l, source: s.id })));
    const half = ((lines.length - 1) / 2) * STREET;
    const glow = glowTexture();
    const rnd = seeded(41);

    const ground = new Mesh(new PlaneGeometry(140, 110), mats.ground);
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);
    const roads = new Kit(scene);
    roads.box(mats.road, [0, 0.006, 4.75], [half * 2 + 12, 0.012, 1.5]);

    const feeds = [];
    const live = new Map(sources.map((s) => [s.id, { on: s.on, level: s.on && still ? 1 : 0, delay: 0 }]));
    const centres = new Map();

    sources.forEach((s) => {
        const xs = lines.map((l, i) => [l, i]).filter(([l]) => l.source === s.id).map(([, i]) => (i * STREET) - half);
        const x = xs.reduce((a, b) => a + b, 0) / xs.length;
        const units = [];
        if (s.type !== 'solar') {
            units.push(buildGenset(new Vector3(x + (s.type === 'hybrid' ? -2.9 : 0), 0, 7.6), mats));
        }
        if (s.type !== 'diesel') {
            units.push(buildSolarRoof(new Vector3(x + (s.type === 'hybrid' ? 2.9 : 0), 0, 7.6), mats));
        }
        units.forEach((u) => scene.add(u));
        centres.set(s.id, new Vector3(x, 1.2, 5.6));
        const lampMat = new SpriteMaterial({ map: glow, color: LIVE, transparent: true, opacity: 0, blending: AdditiveBlending, depthWrite: false });
        const lamp = new Sprite(lampMat);
        lamp.scale.setScalar(0.85);
        lamp.position.copy(units[0].position).add(units[0].userData.lamp);
        scene.add(lamp);
        const warm = new PointLight(WARM, 0, 7, 1.7);
        warm.position.set(x, 2.9, 9.6);
        scene.add(warm);
        const puffs = [];
        if (units[0].userData.exhaust && !still) {
            for (let i = 0; i < 5; i++) {
                const p = new Sprite(new SpriteMaterial({ map: glow, color: 0x9fb0d8, transparent: true, opacity: 0, depthWrite: false }));
                p.userData.phase = i / 5;
                scene.add(p);
                puffs.push(p);
            }
        }
        feeds.push({ id: s.id, units, lampMat, warm, puffs });
    });

    const streets = lines.map((line, i) => {
        const x = i * STREET - half;
        roads.box(mats.road, [x, 0.008, -1.6], [0.95, 0.012, 11.4]);
        const windowMat = std(0x18244b, 0.35, 0, { emissive: WARM, emissiveIntensity: 0 });
        windowMat.userData.light = true;
        const poles = buildStreet(scene, x, line, rnd, mats, windowMat);
        const feed = feeds.find((f) => f.id === line.source);
        const start = feed.units[0].position.clone().add(feed.units[0].userData.feed);
        const curve = cablePath([start, new Vector3(x, 2.9, 4.75), ...poles]);
        const cableMat = std(0x3b4a7a, 0.6, 0, { emissive: LIVE, emissiveIntensity: 0 });
        scene.add(new Mesh(new TubeGeometry(curve, 150, 0.026, 5), cableMat));
        const junction = new Kit(scene);
        junction.tube(mats.pole, [x, 1.5, 4.75], [0.1, 3, 0.1]);
        junction.box(mats.steel, [x, 1.5, 4.86], [0.34, 0.46, 0.18]);
        junction.build();
        const pulses = [0, 0.5].map((phase) => {
            const s = new Sprite(new SpriteMaterial({ map: glow, color: LIVE, transparent: true, opacity: 0, blending: AdditiveBlending, depthWrite: false }));
            s.scale.setScalar(0.8);
            s.userData.phase = phase + i * 0.13;
            scene.add(s);

            return s;
        });
        const pool = new PointLight(WARM, 0, 9, 1.5);
        pool.position.set(x, 1.5, 0.6);
        scene.add(pool);

        return { id: line.id, source: line.source, order: i, windowMat, cableMat, curve, pulses, pool, level: live.get(line.source).level };
    });
    roads.build(false);

    // Camera: a long lens looking down the streets, leaving room for the list that sits on the inline-start side.
    const camera = new PerspectiveCamera(24, 1, 1, 200);
    const span = half * 2 + 4.6;
    const aim = new Vector3(0, 0.6, 2.2);
    const target = aim.clone();
    const pointer = { x: 0, y: 0, cx: 0, cy: 0 };
    let focus = null;
    let distance = 34;

    function resize() {
        const { clientWidth: w, clientHeight: h } = host;
        if (!w || !h) {
            return;
        }
        renderer.setSize(w, h, false);
        // Stacked layout (phones): the text sits below the scene, so nothing is reserved for it.
        const stacked = getComputedStyle(host).position === 'relative';
        const inset = stacked ? 0 : Math.min(Number(host.dataset.inset || 0), w * 0.45);
        const free = (w - inset) / w;
        camera.aspect = w / h;
        const visible = Math.tan(MathUtils.degToRad(camera.fov / 2)) * 2 * camera.aspect * free;
        distance = MathUtils.clamp(span / visible, 24, 95);
        scene.fog.near = distance + 1;
        scene.fog.far = distance + 42;
        const rtl = getComputedStyle(host).direction === 'rtl';
        camera.setViewOffset(w, h, (rtl ? 1 : -1) * (inset / 2), 0, w, h);
        camera.updateProjectionMatrix();
        draw(0);
    }

    const cut = new Set(lines.filter((l) => l.on === false).map((l) => l.id)); // lines in an announced outage
    const began = performance.now();
    function draw(dt, now = performance.now()) {
        const t = (now - began) / 1000;
        streets.forEach((s) => {
            const src = live.get(s.source);
            // Streets light up one after another, the way a feeder is switched in.
            const on = src.on && !cut.has(s.id);
            const goal = on && t > 0.35 + s.order * 0.16 ? 1 : 0;
            s.level = still ? (on ? 1 : 0) : MathUtils.damp(s.level, goal, 5, dt);
            const dim = focus && focus !== s.source ? 0.3 : 1;
            s.windowMat.emissiveIntensity = s.level * 4.2 * dim;
            s.cableMat.emissiveIntensity = s.level * 0.9 * dim;
            s.pool.intensity = s.level * 38 * dim;
            s.pulses.forEach((p) => {
                const u = still ? p.userData.phase % 1 : (t * 0.09 + p.userData.phase) % 1;
                p.position.copy(s.curve.getPointAt(u));
                p.material.opacity = s.level * dim * Math.min(1, Math.min(u, 1 - u) * 10);
            });
        });
        feeds.forEach((f) => {
            const src = live.get(f.id);
            src.level = still ? (src.on ? 1 : 0) : MathUtils.damp(src.level, src.on ? 1 : 0, 6, dt);
            f.lampMat.opacity = src.level;
            f.warm.intensity = src.level * 22;
            const u = f.units[0];
            if (u.userData.body && !still) {
                u.userData.body.position.y = 1.17 + Math.sin(t * 46) * 0.0035 * src.level;
            }
            f.puffs.forEach((p) => {
                const k = (t * 0.32 + p.userData.phase) % 1;
                p.position.copy(u.position).add(u.userData.exhaust);
                p.position.x += k * 0.9;
                p.position.y += k * 1.7;
                p.scale.setScalar(0.25 + k * 1.1);
                p.material.opacity = src.level * 0.2 * (1 - k) * Math.min(1, k * 8);
            });
        });
        pointer.cx = MathUtils.damp(pointer.cx, pointer.x, 3, dt);
        pointer.cy = MathUtils.damp(pointer.cy, pointer.y, 3, dt);
        const c = focus && centres.get(focus);
        const want = c ? aim.clone().lerp(c, 0.55) : aim;
        target.x = still ? want.x : MathUtils.damp(target.x, want.x, 3.2, dt);
        target.z = still ? want.z : MathUtils.damp(target.z, want.z, 3.2, dt);
        const yaw = 0.24 + pointer.cx * 0.07;
        const pitch = 0.66 - pointer.cy * 0.03;
        const zoom = distance;
        camera.position.set(target.x + Math.sin(yaw) * Math.cos(pitch) * zoom, target.y + Math.sin(pitch) * zoom, target.z + Math.cos(yaw) * Math.cos(pitch) * zoom);
        camera.lookAt(target);
        renderer.render(scene, camera);
    }

    let last = performance.now();
    let frame = 0;
    let visible = false;
    function loop(now) {
        frame = requestAnimationFrame(loop);
        if (now - last < 30) {
            return; // ~30 fps is plenty for slow motion and keeps laptops cool.
        }
        const dt = Math.min(0.1, (now - last) / 1000);
        last = now;
        draw(dt, now);
    }
    function sync() {
        cancelAnimationFrame(frame);
        if (visible && !document.hidden && !still) {
            last = performance.now();
            frame = requestAnimationFrame(loop);
        }
    }
    const io = new IntersectionObserver(([e]) => {
        visible = e.isIntersecting;
        sync();
    });
    io.observe(host);
    document.addEventListener('visibilitychange', sync);
    const ro = new ResizeObserver(resize);
    ro.observe(host);
    host.parentElement.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') {
            return;
        }
        const r = host.getBoundingClientRect();
        pointer.x = ((e.clientX - r.left) / r.width) * 2 - 1;
        pointer.y = ((e.clientY - r.top) / r.height) * 2 - 1;
    });
    resize();
    host.dataset.ready = '';

    return {
        update(next) {
            next.sources.forEach((source) => {
                const s = live.get(source.id);
                if (s) {
                    s.on = source.on;
                }
                source.lines.forEach((l) => cut[l.on === false ? 'add' : 'delete'](l.id));
            });
            if (still) {
                draw(0);
            }
        },
        focus(id) {
            focus = live.has(id) ? id : null;
            if (still) {
                draw(0);
            }
        },
    };
}

function boot() {
    document.querySelectorAll('[data-mw-scene]:not([data-booted])').forEach((host) => {
        const root = host.parentElement;
        const read = () => JSON.parse(root.querySelector('[data-mw-scene-state]').textContent);
        host.dataset.booted = '';
        const view = mount(host, read());
        if (!view) {
            return;
        }
        root.querySelectorAll('[data-mw-source]').forEach((row) => {
            const id = Number(row.dataset.mwSource);
            row.addEventListener('pointerenter', () => view.focus(id));
            row.addEventListener('pointerleave', () => view.focus(null));
            row.addEventListener('focusin', () => view.focus(id));
            row.addEventListener('focusout', () => view.focus(null));
        });
        // Livewire refreshes the state element while the canvas itself is left alone.
        new MutationObserver(() => view.update(read()))
            .observe(root.querySelector('[data-mw-scene-state]'), { childList: true, characterData: true, subtree: true });
    });
}

boot();
document.addEventListener('livewire:navigated', boot);

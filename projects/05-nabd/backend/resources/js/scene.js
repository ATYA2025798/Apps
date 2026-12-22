/**
 * The rail. Blood bags hang from a steel tube in the cold room.
 *
 * What stands for what:
 *   a bag         blood is needed (a whole group on the dashboard, one unit on a request's page)
 *   level of red  how much of it has been given
 *   bare hook     nothing is needed
 *   amber plate   a request of this group is critical
 */
import {
    BufferAttribute, BufferGeometry, CylinderGeometry, DoubleSide, Group, Mesh, MeshBasicMaterial, MeshPhysicalMaterial, PerspectiveCamera, PlaneGeometry,
    TorusGeometry, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { paint, run, std } from './scene-kit.js';

const W = 0.74; // half width of a bag
const H = 2.05;
const HANG = 0.46; // rail to the top of the bag
const STEP = 2.15;
const ROW = 3.9;
const RING = 36;
const TIERS = 26;
const AMBER = '#ffc233';
const FONT = 'Cairo, system-ui, sans-serif';

/** The filled pillow: square with soft corners, heavier towards the bottom. u runs from the bottom (0) to the top (1). */
const half = (u) => W * (1 - Math.abs(2 * u - 1) ** 7) ** (1 / 5);
const deep = (u, fat) => fat * (0.12 + Math.sin(Math.PI * Math.min(1, u * 0.86 + 0.07)) ** 0.55) * (1.12 - 0.42 * u);
const front = (x, u, fat) => deep(u, fat) * Math.sqrt(Math.max(0, 1 - (x / half(u)) ** 2)) ** 0.9;

function skin() {
    const g = new BufferGeometry();
    const index = [];
    for (let j = 0; j < TIERS; j++) {
        for (let i = 0; i < RING; i++) {
            const a = j * RING + i;
            const b = j * RING + ((i + 1) % RING);
            index.push(a, a + RING, b, b, a + RING, b + RING);
        }
    }
    const top = (TIERS + 1) * RING;
    for (let i = 0; i < RING; i++) {
        index.push(TIERS * RING + i, top, TIERS * RING + ((i + 1) % RING));
    }
    g.setIndex(index);
    g.setAttribute('position', new BufferAttribute(new Float32Array((top + 1) * 3), 3));

    return g;
}

/** Blood keeps its surface flat while the bag swings: `lean` tilts the top tiers the other way. */
function pour(g, fat, level, inset, lean) {
    const p = g.attributes.position;
    const from = 0.012;
    const to = from + (0.985 - from) * level;
    let k = 0;
    for (let j = 0; j <= TIERS; j++) {
        const s = j / TIERS;
        const u = from + (to - from) * (s < 0.5 ? 2 * s * s : 1 - 2 * (1 - s) ** 2);
        const w = half(u) * inset;
        const d = deep(u, fat) * inset;
        for (let i = 0; i < RING; i++) {
            const a = -(i / RING) * Math.PI * 2;
            const x = Math.cos(a) * w;
            const z = Math.sign(Math.sin(a)) * Math.abs(Math.sin(a)) ** 0.9 * d;
            p.setXYZ(k++, x, (u - 1) * H + lean * x * s ** 5, z);
        }
    }
    p.setXYZ(k, 0, (to - 1) * H, 0);
    p.needsUpdate = true;
    g.computeVertexNormals();
}

/** The paper label lies on the curve of the bag. */
function stick(g, fat) {
    const p = g.attributes.position;
    const { uv } = g.attributes;
    for (let i = 0; i < p.count; i++) {
        const x = (uv.getX(i) - 0.5) * W * 1.36;
        const u = 0.33 + uv.getY(i) * 0.44;
        p.setXYZ(i, x, (u - 1) * H, front(x, u, fat) + 0.022);
    }
    p.needsUpdate = true;
    g.computeVertexNormals();
}

const labelArt = (text) => paint(320, 288, (g, w, h) => {
    g.fillStyle = '#f4f3ee';
    g.fillRect(0, 0, w, h);
    g.fillStyle = '#1b1d20';
    g.font = `700 ${text.length > 2 ? 124 : 150}px ${FONT}`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText(text, w / 2, 106);
    g.fillRect(28, 196, w - 56, 3);
    // Barcode: fixed pattern, decoration only.
    let x = 30;
    for (const [i, b] of [...'3121421132412312143121'].entries()) {
        if (i % 2 === 0) {
            g.fillRect(x, 216, b * 4.4, 50);
        }
        x += b * 5.6;
    }
});

const plateArt = (text, ink, ground) => paint(256, 128, (g, w, h) => {
    g.fillStyle = ground;
    g.fillRect(0, 0, w, h);
    g.fillStyle = ink;
    g.font = `700 84px ${FONT}`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText(text, w / 2, h / 2 + 5);
});

function build({ scene, still, pointer }, first) {
    const steel = std(0xc9d0d6, 0.24, 0.92);
    const dark = std(0x596470, 0.4, 0.75);
    const port = std(0xdfe4e8, 0.45);
    const blood = new MeshPhysicalMaterial({ color: 0x5c040b, roughness: 0.34, clearcoat: 0.7, clearcoatRoughness: 0.22, side: DoubleSide });
    const film = new MeshPhysicalMaterial({ color: 0xe9f1f6, roughness: 0.16, clearcoat: 1, clearcoatRoughness: 0.1, transparent: true, opacity: 0.2, depthWrite: false });
    const seam = std(0xdde6ec, 0.35, 0, { transparent: true, opacity: 0.62 });

    const wall = new Mesh(new PlaneGeometry(120, 60), std(0x2b323a, 0.7, 0.1));
    wall.position.z = -1.05;
    wall.receiveShadow = true;
    scene.add(wall);
    const joint = std(0x1b2026, 0.9);
    for (let i = -14; i <= 14; i++) {
        const m = new Mesh(new PlaneGeometry(0.035, 60), joint);
        m.position.set((i + 0.5) * STEP * 2, 0, -1.04);
        scene.add(m);
    }

    const rails = [0, 1].map((r) => {
        const g = new Group();
        g.position.y = -r * ROW;
        const tube = new Mesh(new CylinderGeometry(0.075, 0.075, 90, 20), steel);
        tube.rotation.z = Math.PI / 2;
        tube.castShadow = true;
        g.add(tube);
        for (let i = -8; i <= 8; i++) {
            const arm = new Mesh(new CylinderGeometry(0.05, 0.05, 1.05, 14), dark);
            arm.rotation.x = Math.PI / 2;
            arm.position.set(i * STEP * 2 + STEP, 0, -0.52);
            arm.castShadow = true;
            const foot = new Mesh(new CylinderGeometry(0.17, 0.17, 0.05, 24), dark);
            foot.rotation.x = Math.PI / 2;
            foot.position.set(i * STEP * 2 + STEP, 0, -1.01);
            g.add(arm, foot);
        }
        scene.add(g);

        return g;
    });

    const camera = new PerspectiveCamera(20, 1, 0.1, 120);
    const aim = new Vector3();
    const home = new Vector3();
    let hooks = [];
    let shown = '';
    let size = [1, 1];
    let rtl = true;
    let focused = null;
    let state = first;

    function makeHook() {
        const g = new Group();
        const swing = new Group();
        g.add(swing);
        const loop = new Mesh(new TorusGeometry(0.1, 0.022, 10, 26, Math.PI * 1.35), steel);
        loop.rotation.z = -Math.PI * 0.18;
        const stem = new Mesh(new CylinderGeometry(0.022, 0.022, 0.2, 10), steel);
        stem.position.y = -0.19;
        const eye = new Mesh(new TorusGeometry(0.08, 0.022, 10, 26, Math.PI * 1.35), steel);
        eye.position.y = -0.35;
        eye.rotation.z = Math.PI * 0.86;
        swing.add(loop, stem, eye);

        const bag = new Group();
        bag.position.y = -HANG;
        swing.add(bag);
        const tab = new Mesh(new RoundedBoxGeometry(0.62, 0.24, 0.03, 2, 0.012), seam);
        tab.position.y = 0.04;
        bag.add(tab);
        for (const [x, l] of [[-0.24, 0.26], [0, 0.4], [0.24, 0.26]]) {
            const p = new Mesh(new CylinderGeometry(0.052, 0.052, l, 14), port);
            p.position.set(x, -H - l / 2 + 0.05, 0);
            p.castShadow = true;
            const cap = new Mesh(new CylinderGeometry(0.07, 0.06, 0.09, 14), port);
            cap.position.set(x, -H - l + 0.05, 0);
            bag.add(p, cap);
        }
        const fill = new Mesh(skin(), blood);
        fill.castShadow = true;
        const shell = new Mesh(skin(), film);
        shell.renderOrder = 2;
        const paper = new Mesh(new PlaneGeometry(1, 1, 14, 8), std(0xffffff, 0.7));
        paper.castShadow = true;
        bag.add(fill, shell, paper);

        const plate = new Group();
        plate.position.set(0, 0.36, 0.05);
        const board = new Mesh(new RoundedBoxGeometry(0.98, 0.48, 0.05, 2, 0.02), dark);
        board.castShadow = true;
        const face = new Mesh(new PlaneGeometry(0.9, 0.4), new MeshBasicMaterial({ toneMapped: false }));
        face.position.z = 0.028;
        plate.add(board, face);
        g.add(plate);

        return { g, swing, bag, fill, shell, paper, plate, face, level: 0, goal: null, size: 0, push: 0, wet: -1, label: undefined };
    }

    function dress(hook, b, instant) {
        const key = `${b.label}|${b.level === null}|${b.critical}|${b.plate}`;
        if (hook.label !== key) {
            hook.label = key;
            hook.plate.visible = b.plate !== false;
            hook.face.material.map?.dispose();
            hook.face.material.map = b.critical ? plateArt(b.label, '#2b1d00', AMBER) : plateArt(b.label, b.level === null ? '#8b96a2' : '#f4f6f8', '#23282e');
            hook.face.material.needsUpdate = true;
            hook.paper.material.map?.dispose();
            hook.paper.material.map = labelArt(b.label);
            hook.paper.material.needsUpdate = true;
        }
        if (hook.goal !== b.level && !instant) {
            hook.push = 0.11; // somebody just touched this bag
        }
        hook.goal = b.level;
        if (instant) {
            hook.size = b.level === null ? 0 : 1;
            hook.level = still ? (b.level ?? 0) : 0;
        }
    }

    function place() {
        const n = hooks.length;
        const [w, h] = size;
        const aspect = w / h;
        const rows = n > 5 && aspect < 1.9 ? 2 : 1;
        const per = Math.ceil(n / rows);
        const dir = rtl ? -1 : 1;
        rails[1].visible = rows > 1;
        hooks.forEach((hook, i) => {
            const r = Math.floor(i / per);
            const inRow = Math.min(per, n - r * per);
            hook.g.position.set(dir * ((i % per) - (inRow - 1) / 2) * STEP, -r * ROW, 0);
        });
        const tall = (rows - 1) * ROW + 3.35 + (hooks.some((k) => k.plate.visible) ? 1.35 : 0.5);
        const wide = Math.max(per * STEP + 0.35, tall * aspect);
        const high = wide / aspect;
        const d = high / (2 * Math.tan((camera.fov * Math.PI) / 360));
        // Spare height goes above the rail, where the title is.
        aim.set(0, -((rows - 1) * ROW) - 3.05 + high / 2 - Math.max(0, high - tall) * 0.3, 0);
        home.set(0, aim.y + d * 0.04, d);
        camera.aspect = aspect;
        camera.updateProjectionMatrix();
    }

    function update(next) {
        state = next;
        const key = next.bags.map((b) => b.id).join();
        const fresh = key !== shown;
        if (fresh) {
            shown = key;
            hooks.forEach((k) => scene.remove(k.g));
            hooks = next.bags.map(makeHook);
            hooks.forEach((k) => scene.add(k.g));
        }
        hooks.forEach((k, i) => dress(k, next.bags[i], fresh || still));
        if (fresh) {
            place();
        }
    }

    update(first);
    // Letters are drawn on canvas: redraw once the page's own font has arrived.
    document.fonts?.load(`700 40px Cairo`).then(() => hooks.forEach((k, i) => {
        k.label = undefined;
        dress(k, { ...state.bags[i], level: k.goal }, false);
    })).catch(() => {});

    const ease = (from, to, dt, speed) => (still ? to : from + (to - from) * Math.min(1, dt * speed));

    return {
        camera,
        update,
        focus(id) {
            focused = id;
            hooks.forEach((k, i) => {
                if (String(state.bags[i].id) === id) {
                    k.push = 0.08;
                }
            });
        },
        resize(w, h, right) {
            size = [w, h];
            rtl = right;
            place();
        },
        frame(dt, t) {
            hooks.forEach((k, i) => {
                k.level = ease(k.level, k.goal ?? 0, dt, 1.7);
                k.size = ease(k.size, k.goal === null ? 0 : 1, dt, 5);
                k.push *= Math.exp(-dt * 0.9);
                const lean = still ? 0 : Math.sin(t * 2.3 + i * 1.7) * (0.007 + k.push);
                k.swing.rotation.z = lean;
                k.swing.rotation.y = still ? 0.1 : 0.1 + Math.sin(t * 0.5 + i * 2.1) * 0.05;
                k.bag.visible = k.size > 0.02;
                k.bag.scale.setScalar(Math.max(0.01, k.size) * (String(state.bags[i].id) === focused ? 1.04 : 1));
                const wet = k.level * 1000 + lean * 90;
                if (k.bag.visible && Math.abs(wet - k.wet) > 0.12) {
                    k.wet = wet;
                    const fat = 0.17 + 0.19 * k.level;
                    pour(k.fill.geometry, fat, Math.max(0.02, k.level * 0.9), 0.965, -lean * 1.4);
                    pour(k.shell.geometry, fat, 1, 1, 0);
                    stick(k.paper.geometry, fat);
                    k.fill.visible = k.level > 0.02;
                }
            });
            camera.position.set(home.x + (still ? 0 : pointer.x * 1.1), home.y - (still ? 0 : pointer.y * 0.45), home.z);
            camera.lookAt(aim);
        },
    };
}

run(build, { sky: 0xeef4f8, floor: 0x3a424b, fill: 1, key: 0xffffff, power: 2.3, from: [-7, 9, 12], reach: 14, exposure: 1.05, environment: 0.75 });
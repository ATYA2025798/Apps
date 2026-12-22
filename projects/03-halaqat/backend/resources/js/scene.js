/**
 * The rab'a: a wooden case holding the mushaf in thirty volumes. A volume stands out of the case by the share of its pages
 * that is memorised; the gold band at its head is the part whose review day has come.
 *
 * State: { juz: [[memorised 0..1, due 0..1] × 30], notes: ["…" × 30] (optional text shown on hover) }.
 * Build: see docs/DESIGN.md.
 */
import { BoxGeometry, CylinderGeometry, Group, MathUtils, Mesh, MeshBasicMaterial, PerspectiveCamera, PlaneGeometry, Raycaster, ShadowMaterial, Vector2, Vector3 } from 'three';
import { paint, run, seeded, std } from './scene-kit.js';

const WIDE = 0.46; // one volume
const STEP = 0.51;
const DEEP = 1.35;
const TALL = 2.5;
const RISE = 1.95; // how far a fully memorised volume stands out
const CASE = 0.62;

function build({ scene, still, host }, state) {
    const rtl = getComputedStyle(host).direction === 'rtl';
    const rnd = seeded(11);
    const root = new Group();
    scene.add(root);

    const floor = new Mesh(new PlaneGeometry(120, 80), new ShadowMaterial({ opacity: 0.42 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    // Volumes stand deeper than the case is high: this plane writes depth only, so nothing shows below the desk.
    const under = new Mesh(new PlaneGeometry(120, 80), new MeshBasicMaterial({ colorWrite: false }));
    under.rotation.x = -Math.PI / 2;
    under.position.y = -0.01;
    under.renderOrder = -1;
    scene.add(under);

    const wood = std(0x4a2a19, 0.5, 0.05);
    const inner = std(0x24140b, 0.8);
    const inlay = std(0xd8c39c, 0.5, 0.1);
    const paper = std(0xf1e7cf, 0.9);
    const gold = std(0xe3a92a, 0.34, 0.65, { emissive: 0x6b4300, emissiveIntensity: 0.45 });
    const solid = (shape, material, parent, x = 0, y = 0, z = 0) => {
        const m = new Mesh(shape, material);
        m.position.set(x, y, z);
        m.castShadow = m.receiveShadow = true;
        parent.add(m);

        return m;
    };

    const spine = new CylinderGeometry(WIDE / 2, WIDE / 2, TALL, 18, 1, false, -Math.PI / 2, Math.PI);
    const band = new CylinderGeometry(WIDE / 2 + 0.012, WIDE / 2 + 0.012, 1, 18, 1, false, -Math.PI / 2, Math.PI);
    const board = new BoxGeometry(0.05, TALL, DEEP);
    const leaves = new BoxGeometry(WIDE - 0.1, TALL - 0.09, DEEP - 0.06);
    const volumes = Array.from({ length: 30 }, (_, i) => {
        const g = new Group();
        const leather = std(0x12492b, 0.62, 0);
        leather.color.offsetHSL((rnd() - 0.5) * 0.015, 0, (rnd() - 0.5) * 0.022);
        const s = solid(spine, leather, g, 0, TALL / 2, DEEP / 2);
        s.scale.z = 0.42;
        solid(board, leather, g, -WIDE / 2 + 0.025, TALL / 2, 0);
        solid(board, leather, g, WIDE / 2 - 0.025, TALL / 2, 0);
        solid(leaves, paper, g, 0, TALL / 2 - 0.045, 0);
        const due = solid(band, gold, g, 0, 0, DEEP / 2);
        due.scale.z = 0.43;
        g.traverse((m) => { m.userData.juz = i; });

        return { g, due, leather, now: 0, goal: 0, share: 0, lift: 0 };
    });

    // One, two or three cases one behind the other, each a step higher, depending on how wide the stage is.
    let cases = [];
    let tiers = 0;
    let numerals = null;
    const label = (from, count) => paint(count * 96, 96, (c, w, h) => {
        c.fillStyle = '#efe4cb';
        c.font = "700 58px 'Amiri', serif";
        c.textAlign = 'center';
        c.textBaseline = 'middle';
        for (let k = 0; k < count; k++) {
            c.fillText(String(from + k + 1), rtl ? w - (k + 0.5) * 96 : (k + 0.5) * 96, h * 0.54);
        }
    });
    function arrange(n) {
        cases.forEach((c) => root.remove(c));
        tiers = n;
        const per = 30 / n;
        const long = per * STEP + 0.12;
        cases = Array.from({ length: n }, (_, t) => {
            const c = new Group();
            c.position.set(0, t * 1.55, -t * (DEEP + 1.15));
            root.add(c);
            const half = DEEP / 2 + 0.2;
            if (t) {
                solid(new BoxGeometry(long + 0.5, t * 1.55, DEEP + 0.8), inner, c, 0, -t * 0.775, 0);
            }
            solid(new BoxGeometry(long, 0.1, half * 2), inner, c, 0, 0.05, 0);
            solid(new BoxGeometry(long + 0.24, CASE, 0.1), wood, c, 0, CASE / 2, half);
            solid(new BoxGeometry(long + 0.24, CASE, 0.1), wood, c, 0, CASE / 2, -half);
            for (const x of [-1, 1]) {
                solid(new BoxGeometry(0.12, CASE + 0.16, half * 2 + 0.1), wood, c, x * (long / 2 + 0.06), (CASE + 0.16) / 2, 0);
            }
            for (const y of [0.05, CASE - 0.05]) {
                solid(new BoxGeometry(long + 0.24, 0.022, 0.01), inlay, c, 0, y, half + 0.054);
            }
            const plate = new Mesh(new PlaneGeometry(per * STEP, STEP), new MeshBasicMaterial({ map: label(t * per, per), transparent: true, toneMapped: false }));
            plate.position.set(0, CASE / 2, half + 0.056);
            c.add(plate);
            for (let k = 0; k < per; k++) {
                const v = volumes[t * per + k];
                v.g.position.set((k - (per - 1) / 2) * STEP * (rtl ? -1 : 1), 0, 0);
                c.add(v.g);
            }

            return c;
        });
        numerals = n;
    }

    function read(next) {
        next.juz.forEach(([share, due], i) => {
            volumes[i].goal = share;
            volumes[i].share = Math.min(due, share);
        });
        notes = next.notes ?? [];
    }
    let notes = [];
    read(state);

    const camera = new PerspectiveCamera(13, 1, 1, 160);
    const target = new Vector3();
    let distance = 40;
    let angle = 0;
    let pitch = 0.36;

    // Hover or tap a volume to read its numbers.
    const tip = host.parentElement.querySelector('[data-scene-tip]');
    const ray = new Raycaster();
    const point = new Vector3();
    let picked = -1;
    let at = null;
    if (tip) {
        const pick = (e) => {
            const r = host.getBoundingClientRect();
            at = new Vector2(((e.clientX - r.left) / r.width) * 2 - 1, 1 - ((e.clientY - r.top) / r.height) * 2);
        };
        host.addEventListener('pointermove', pick);
        host.addEventListener('pointerdown', pick);
        host.addEventListener('pointerleave', () => { at = null; });
    }
    function name() {
        let hit = -1;
        if (at) {
            ray.setFromCamera(at, camera);
            hit = ray.intersectObject(root, true).find((h) => h.object.userData.juz !== undefined)?.object.userData.juz ?? -1;
        }
        if (hit !== picked) {
            picked = hit;
            tip.toggleAttribute('data-on', hit >= 0 && Boolean(notes[hit]));
            if (hit >= 0) {
                tip.textContent = notes[hit] ?? '';
            }
        }
        if (picked >= 0) {
            volumes[picked].g.localToWorld(point.set(0, TALL + 0.18, 0)).project(camera);
            const x = ((point.x + 1) / 2) * host.clientWidth;
            const edge = tip.offsetWidth / 2 + 8;
            tip.style.transform = `translate(${MathUtils.clamp(x, edge, host.clientWidth - edge)}px, ${Math.max(tip.offsetHeight + 8, ((1 - point.y) / 2) * host.clientHeight)}px) translate(-50%, -100%)`;
        }
    }

    // The numerals wait for their typeface, then are painted again.
    document.fonts?.load("700 58px 'Amiri'").then(() => numerals && arrange(tiers));

    return {
        camera,
        resize(w, h) {
            camera.aspect = w / h;
            const n = camera.aspect > 2.3 ? 1 : camera.aspect > 0.95 ? 2 : 3;
            if (n !== tiers) {
                arrange(n);
            }
            const f = 2 * Math.tan(MathUtils.degToRad(camera.fov / 2));
            const long = (30 / n) * STEP + (n === 3 ? 3.4 : 1.4);
            const high = n === 1 ? 4.5 : n * 2.3 + 2.1;
            angle = n === 3 ? (rtl ? 0.34 : -0.34) : 0;
            pitch = n === 1 ? 0.34 : 0.42;
            distance = Math.max(long / (f * camera.aspect), high / f) + (n - 1) * 1.4;
            target.set(0, n === 1 ? 1.6 : n * 0.95 + 1.15, n === 1 ? 0 : -(n - 1) * 1.1);
            camera.updateProjectionMatrix();
        },
        update: read,
        focus() {},
        frame(dt, t) {
            volumes.forEach((v, i) => {
                const start = 0.25 + i * 0.03;
                v.now = still ? v.goal : t < start ? 0 : MathUtils.damp(v.now, v.goal, 4.2, dt);
                v.lift = still ? 0 : MathUtils.damp(v.lift, picked === i ? 0.12 : 0, 10, dt);
                v.g.position.y = CASE - TALL + 0.05 + v.now * RISE + v.lift;
                const tall = v.goal ? Math.min(v.now, (v.share / v.goal) * v.now) * RISE : 0;
                v.due.visible = tall > 0.004;
                v.due.scale.y = Math.max(0.001, tall);
                v.due.position.y = TALL - tall / 2 + 0.004;
            });
            camera.position.set(Math.sin(angle) * Math.cos(pitch) * distance, target.y + Math.sin(pitch) * distance, target.z + Math.cos(angle) * Math.cos(pitch) * distance);
            camera.lookAt(target);
            camera.updateMatrixWorld();
            if (tip) {
                name();
            }
        },
    };
}

run(build, { sky: 0xf4fff6, floor: 0x113021, fill: 0.9, key: 0xfff3dd, power: 2.6, from: [-7, 14, 11], reach: 13, exposure: 1.08, environment: 0.5 });

/**
 * The repair bench. Every open ticket is a device on the mat, lying right above its stage in the page.
 *
 * What stands for what:
 *   a dark screen            received, nobody has opened it yet; some arrive cracked
 *   a device on the pad      being checked, under the lamp
 *   a paper tag              the price is sent, the customer has to answer
 *   an opened device         in repair; an empty battery bed means a part is missing
 *   colour bars              the display test
 *   a cyan screen            it works again and waits for its owner
 *   face down                goes back unrepaired
 *
 * The login page shows one phone that comes apart and goes together again until its screen lights up.
 */
import {
    BoxGeometry, BufferAttribute, BufferGeometry, Color, CylinderGeometry, ExtrudeGeometry, Group, Mesh, MeshBasicMaterial, PerspectiveCamera, PlaneGeometry,
    Path, Shape, SphereGeometry, TorusGeometry, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { paint, run, seeded, std } from './scene-kit.js';

const STAGES = ['received', 'diagnosing', 'waiting', 'repair', 'testing', 'done'];
const S = 5; // one stage
const WIDTH = S * STAGES.length;
const NEAR = 5.9; // the front edge of the mat
const C = {
    glass: '#141b22', back: '#38434d', bed: '#20272d', battery: '#30373d', label: '#c3cacf', board: '#1f6a55', chip: '#161b1f', shield: '#a9b2b8', gold: '#c9a35a', steel: '#a4adb4', dark: '#262e35', paper: '#f3efe4',
    ink: '#5b6166', drawer: '#33495a', rack: '#22323f', grip: '#9b3b34', white: '#e9eced', crack: '#c6d2d8', copper: '#b87445',
};
const SHELLS = ['#2b333b', '#c9cdd0', '#7f93a6', '#b9a78c', '#51606a', '#8e7f97', '#dfe2e3', '#6f8a7e'];

/** Merges [geometry, colour] pairs into one painted geometry. */
function paintAll(parts) {
    return mergeGeometries(parts.map(([g, color]) => {
        const flat = g.index ? g.toNonIndexed() : g;
        const c = new Color(color);
        const n = flat.attributes.position.count;
        const a = new Float32Array(n * 3);
        for (let i = 0; i < n; i++) {
            c.toArray(a, i * 3);
        }
        const out = new BufferGeometry();
        out.setAttribute('position', flat.attributes.position);
        out.setAttribute('normal', flat.attributes.normal);
        out.setAttribute('color', new BufferAttribute(a, 3));

        return out;
    }));
}

const box = (w, h, d, x, y, z) => new BoxGeometry(w, h, d).translate(x, y + h / 2, z);
const soft = (w, h, d, x, y, z, r = 0.05) => new RoundedBoxGeometry(w, h, d, 3, Math.min(r, h / 2 - 0.001)).translate(x, y + h / 2, z);
const disc = (r, h, x, y, z, n = 20) => new CylinderGeometry(r, r, h, n).translate(x, y + h / 2, z);
/** A round bar from a to b. */
function bar(a, b, r = 0.03, r2 = r) {
    const from = new Vector3(...a);
    const to = new Vector3(...b);
    const m = new Mesh();
    m.position.copy(from).lerp(to, 0.5);
    m.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), to.clone().sub(from).normalize());
    m.updateMatrix();

    return new CylinderGeometry(r2, r, from.distanceTo(to), 12).applyMatrix4(m.matrix);
}
function outline(target, w, d, r) {
    const x = w / 2;
    const y = d / 2;
    target.moveTo(-x + r, -y).lineTo(x - r, -y).absarc(x - r, -y + r, r, -Math.PI / 2, 0).lineTo(x, y - r).absarc(x - r, y - r, r, 0, Math.PI / 2)
        .lineTo(-x + r, y).absarc(-x + r, y - r, r, Math.PI / 2, Math.PI).lineTo(-x, -y + r).absarc(-x + r, -y + r, r, Math.PI, Math.PI * 1.5);

    return target;
}
/** A flat plate with round corners, lying on y; `rim` leaves only a frame of that width. */
function plate(w, h, d, r, y = 0, rim = 0, bevel = 0) {
    const shape = outline(new Shape(), w - bevel * 2, d - bevel * 2, r);
    if (rim) {
        shape.holes.push(outline(new Path(), w - rim * 2, d - rim * 2, Math.max(0.01, r - rim)));
    }

    return new ExtrudeGeometry(shape, { depth: h - bevel * 2, bevelEnabled: bevel > 0, bevelSize: bevel, bevelThickness: bevel, bevelSegments: 3, curveSegments: 10 }).rotateX(-Math.PI / 2).translate(0, y + bevel, 0);
}

/* ───────── The devices. They lie on y = 0, face up. ───────── */
const SIZE = { phone: [0.76, 1.52], tablet: [1.2, 1.62], laptop: [1.95, 1.36] };
const sizeOf = (type) => SIZE[type] ?? SIZE.phone;
const thick = 0.11;

const shell = (type, color) => {
    const [w, d] = sizeOf(type);

    return [[plate(w, thick, d, type === 'laptop' ? 0.08 : 0.13, 0, 0, 0.018), color]];
};
const glassOf = (type, inset = 0.035) => {
    const [w, d] = sizeOf(type);

    return plate(w - inset * 2, 0.012, d - inset * 2, type === 'laptop' ? 0.05 : 0.1);
};
/** What is inside: battery, board with its chips, camera, screws. */
function inside(type, battery = true) {
    const [w, d] = sizeOf(type);
    const k = w / 0.76;
    const parts = [
        [plate(w - 0.07, 0.012, d - 0.07, 0.1, 0.028), C.bed],
        [box(0.27 * k, 0.03, 0.62, -0.17 * k, 0.04, -d / 2 + 0.42), C.board], [box(0.3 * k, 0.03, 0.24, 0.14 * k, 0.04, -d / 2 + 0.22), C.board],
        [box(0.17 * k, 0.03, 0.18, -0.17 * k, 0.07, -d / 2 + 0.5), C.shield], [box(0.13 * k, 0.025, 0.12, -0.2 * k, 0.07, -d / 2 + 0.24), C.chip], [box(0.08 * k, 0.025, 0.08, -0.07 * k, 0.07, -d / 2 + 0.24), C.chip],
        [disc(0.07, 0.05, 0.1 * k, 0.05, -d / 2 + 0.2), C.chip], [disc(0.035, 0.06, 0.1 * k, 0.05, -d / 2 + 0.2), C.shield], [disc(0.05, 0.05, 0.23 * k, 0.05, -d / 2 + 0.24), C.chip],
        [box(w - 0.2, 0.03, 0.14, 0, 0.04, d / 2 - 0.15), C.board], [box(0.16, 0.035, 0.08, 0, 0.05, d / 2 - 0.09), C.shield], [box(0.05, 0.015, d * 0.42, -0.28 * k, 0.045, 0.22), C.copper],
        ...[[-1, -1], [1, -1], [-1, 1], [1, 1]].map(([x, z]) => [disc(0.022, 0.05, x * (w / 2 - 0.075), 0.035, z * (d / 2 - 0.09), 10), C.gold]),
    ];
    if (battery) {
        parts.push([soft(0.4 * k, 0.05, d * 0.5, 0.1 * k, 0.04, 0.16, 0.02), C.battery], [box(0.26 * k, 0.004, d * 0.2, 0.1 * k, 0.09, 0.16), C.label]);
    } else {
        parts.push([plate(0.4 * k, 0.008, d * 0.5, 0.03, 0.04, 0.02).translate(0.1 * k, 0, 0.16), C.shield]);
    }

    return parts;
}
/** A blow in one corner and the lines that run from it. */
function crack(type, seed) {
    const [w, d] = sizeOf(type);
    const rnd = seeded(seed);
    const from = [(rnd() > 0.5 ? 1 : -1) * w * 0.28, (rnd() > 0.5 ? 1 : -1) * d * 0.3];

    return Array.from({ length: 7 }, (_, i) => {
        const a = (i / 7) * Math.PI * 2 + rnd() * 0.5;
        const long = 0.16 + rnd() * 0.4;
        const clamp = (v, m) => Math.max(-m, Math.min(m, v));
        const mid = [clamp(from[0] + Math.cos(a) * long * 0.5, w * 0.43), clamp(from[1] + Math.sin(a) * long * 0.5, d * 0.45)];
        const end = [clamp(from[0] + Math.cos(a + 0.35) * long, w * 0.43), clamp(from[1] + Math.sin(a + 0.35) * long, d * 0.45)];

        return [[from, mid], [mid, end]].map(([p, q]) => [bar([p[0], thick + 0.014, p[1]], [q[0], thick + 0.014, q[1]], 0.005), C.crack]);
    }).flat();
}

/* ───────── What stands behind the mat ───────── */
function drawers() {
    const parts = [[box(WIDTH * 3, 6, 0.6, 0, 0, -5.3), C.rack]];
    for (let x = -WIDTH; x < WIDTH; x += 1.25) {
        for (let y = 0.1; y < 1.4; y += 0.72) {
            parts.push([box(1.13, 0.6, 0.14, x, y, -4.97), C.drawer], [box(0.34, 0.07, 0.1, x, y + 0.13, -4.87), '#50687a'], [box(0.62, 0.13, 0.02, x, y + 0.36, -4.89), '#8fa3b0']);
        }
    }

    return paintAll(parts);
}
function tools() {
    const parts = [];
    const add = (x, z, list) => list.forEach(([g, c]) => parts.push([g.translate(x, 0, z), c]));
    const driver = (x, z, color, long = 1) => add(x, z, [[bar([0, 0.09, 0.55], [0, 0.09, 0.02], 0.085), color], [bar([0, 0.09, 0.02], [0, 0.09, -0.62 * long], 0.026), C.steel], [disc(0.06, 0.03, 0, 0.075, 0.6), C.dark]]);
    // received: a box of small bags and a roll of tags
    add(-12.6, -2.4, [[soft(2.3, 0.5, 1.2, 0, 0, 0), '#55687a'], [box(2.1, 0.02, 1, 0, 0.5, 0), C.dark], ...[-0.8, -0.4, 0, 0.4, 0.8].map((x, i) => [new BoxGeometry(0.3, 0.55, 0.9).rotateX(-0.25).translate(x, 0.66, 0), ['#a9b8c2', '#c4ced4', '#93a5b1'][i % 3]])]);
    // diagnosing: the multimeter
    add(-8.6, -2.3, [[soft(1, 0.28, 1.7, 0, 0, 0, 0.12), C.grip], [soft(0.86, 0.06, 1.54, 0, 0.26, 0, 0.02), C.dark], [box(0.66, 0.02, 0.42, 0, 0.32, -0.42), '#b5c4b4'], [disc(0.24, 0.07, 0, 0.32, 0.18, 28), '#4b565f'], [box(0.05, 0.03, 0.2, 0, 0.39, 0.1), C.white], ...[-0.24, 0, 0.24].map((x) => [disc(0.05, 0.05, x, 0.32, 0.62), C.steel])]);
    add(-6.9, -2.2, [[new TorusGeometry(0.55, 0.035, 8, 40).rotateX(Math.PI / 2).translate(0, 0.04, 0), C.grip], [new TorusGeometry(0.43, 0.035, 8, 40).rotateX(Math.PI / 2).translate(0.1, 0.09, 0.05), C.dark], [bar([0.5, 0.08, 0.3], [0.9, 0.08, 1], 0.05, 0.03), C.grip], [bar([0.9, 0.08, 1], [1.05, 0.08, 1.28], 0.012), C.steel]]);
    // waiting: the phone book of the shop, a pen
    add(-2.6, -2.4, [[box(1.5, 0.12, 1.9, 0, 0, 0), C.dark], [box(1.42, 0.09, 1.8, 0.03, 0.12, 0), C.paper], [box(1.5, 0.03, 1.9, 0, 0.21, 0), '#44586a'], [box(0.8, 0.005, 0.3, 0, 0.24, -0.4), C.paper], [bar([1.1, 0.06, -0.7], [1.25, 0.06, 0.6], 0.05), C.dark], [bar([1.25, 0.06, 0.6], [1.28, 0.06, 0.78], 0.05, 0.01), C.steel]]);
    // repair: soldering station with its iron, screwdrivers, tweezers, the screw dish
    add(3.4, -2.7, [[soft(1.7, 0.95, 1.2, 0, 0, 0, 0.09), '#3b464f'], [box(0.72, 0.3, 0.03, -0.35, 0.45, 0.6), '#10181d'], [box(0.5, 0.1, 0.02, -0.35, 0.55, 0.62), '#ff9a62'], [new CylinderGeometry(0.17, 0.17, 0.12, 24).rotateX(Math.PI / 2).translate(0.42, 0.5, 0.64), C.dark], [new CylinderGeometry(0.11, 0.11, 0.1, 24).rotateX(Math.PI / 2).translate(0.42, 0.5, 0.7), C.steel]]);
    add(5.2, -2.5, [[soft(0.8, 0.12, 0.9, 0, 0, 0), '#3b464f'], ...[0, 1, 2, 3, 4, 5].map((i) => [new TorusGeometry(0.17 + i * 0.012, 0.018, 6, 24).rotateY(0.25).rotateX(0.9).translate(0, 0.42 + i * 0.09, -0.02 - i * 0.075), C.steel]), [bar([0, 0.36, 0.1], [0, 1.02, -0.5], 0.03), C.copper], [bar([0, 1.02, -0.5], [0, 1.72, -1.1], 0.075, 0.1), '#27517a']]);
    driver(1, -1.9, C.grip);
    driver(1.32, -1.9, '#3f6f5b', 0.9);
    driver(1.64, -1.9, '#27517a', 1.1);
    add(2.1, -1.95, [[bar([-0.05, 0.05, 0.6], [0, 0.05, -0.7], 0.03, 0.008), C.steel], [bar([0.06, 0.05, 0.6], [0.01, 0.05, -0.7], 0.03, 0.008), C.steel]]);
    // testing: a charger with its cable
    add(7.6, -2.5, [[soft(0.7, 0.5, 0.7, 0, 0, 0, 0.09), C.white], [box(0.16, 0.06, 0.02, 0, 0.22, 0.35), C.dark], [new TorusGeometry(0.42, 0.03, 8, 40).rotateX(Math.PI / 2).translate(0.95, 0.04, 0.35), C.white], [new TorusGeometry(0.33, 0.03, 8, 40).rotateX(Math.PI / 2).translate(1, 0.09, 0.3), C.white], [bar([0, 0.24, 0.36], [0.62, 0.05, 0.6], 0.03), C.white]]);
    // done: a cloth and a bottle of cleaner
    add(12.2, -2.5, [[soft(1.5, 0.05, 1.2, 0, 0, 0, 0.02).rotateY(0.2), '#8aa7b5'], [soft(0.85, 0.05, 1.1, 0.12, 0.05, 0.02, 0.02).rotateY(0.28), '#9db7c3'], [disc(0.27, 0.85, 1.35, 0, -0.1, 24), '#dfe7ea'], [disc(0.1, 0.22, 1.35, 0.85, -0.1), C.dark], [box(0.36, 0.1, 0.13, 1.26, 1.05, -0.1), C.dark], [disc(0.275, 0.35, 1.35, 0.22, -0.1, 24), '#48677c']]);

    return paintAll(parts);
}
/** The lamp that hangs over the devices being checked. */
function lamp() {
    return paintAll([
        [disc(0.55, 0.12, 0, 0, 0, 32), C.dark], [bar([0, 0.1, 0], [-0.7, 2.5, -0.3], 0.05), C.steel], [bar([-0.7, 2.5, -0.3], [0.9, 3, 0.9], 0.05), C.steel], [new SphereGeometry(0.1, 14, 10).translate(-0.7, 2.5, -0.3), C.dark],
        [new TorusGeometry(0.62, 0.11, 12, 44).rotateX(Math.PI / 2 - 0.18).translate(1.35, 2.72, 1.35), C.white],
    ]);
}

const screenArt = {
    lit: () => paint(96, 192, (g, w, h) => {
        const r = g.createLinearGradient(0, 0, w, h);
        r.addColorStop(0, '#8df1ff');
        r.addColorStop(0.55, '#22d3ee');
        r.addColorStop(1, '#0a9fba');
        g.fillStyle = r;
        g.fillRect(0, 0, w, h);
        g.fillStyle = 'rgba(255,255,255,.92)';
        g.beginPath();
        g.roundRect(w / 2 - 20, 34, 40, 12, 3);
        g.roundRect(w / 2 - 12, 52, 24, 4, 2);
        g.roundRect(w / 2 - 16, h - 12, 32, 3, 1.5);
        g.fill();
    }),
    bars: () => paint(96, 192, (g, w, h) => {
        ['#e8ebec', '#cdb653', '#5fa9b0', '#5f9f64', '#a86a9d', '#b9504a', '#4a62a3', '#20262b'].forEach((c, i) => {
            g.fillStyle = c;
            g.fillRect(0, (i * h) / 8, w, h / 8 + 1);
        });
    }),
};

function bench({ scene, still }, first) {
    const paintwork = std(0xffffff, 0.6, 0.08, { vertexColors: true });
    const glass = std(C.glass, 0.16, 0.35);
    const mat = std(0x2f6480, 0.92);
    const ridge = std(0x3f7895, 0.85);
    const screens = Object.fromEntries(Object.entries(screenArt).map(([k, art]) => [k, new MeshBasicMaterial({ map: art(), toneMapped: false })]));
    const table = new Group();
    scene.add(table);
    const put = (geometry, x, y, z, material = paintwork, parent = table) => {
        const mesh = new Mesh(geometry, material);
        mesh.position.set(x, y, z);
        mesh.castShadow = mesh.receiveShadow = true;
        parent.add(mesh);

        return mesh;
    };
    const centre = (i) => (i + 0.5) * S - WIDTH / 2;

    put(new BoxGeometry(WIDTH * 4, 0.4, 20.3), 0, -0.2, 4.85, mat);
    // The mat's own moulding: a ridge between two stages and a fine grid.
    for (let i = -6; i <= 12; i++) {
        put(new RoundedBoxGeometry(0.09, 0.12, 7.2, 2, 0.04), i * S - WIDTH / 2, 0.03, 2.65, ridge);
    }
    put(new RoundedBoxGeometry(WIDTH * 4, 0.12, 0.09, 2, 0.04), 0, 0.03, -0.95, ridge);
    const grid = new MeshBasicMaterial({ color: 0x9cc7da, transparent: true, opacity: 0.13, depthWrite: false });
    const lines = [];
    for (let x = -WIDTH * 1.2; x <= WIDTH * 1.2; x += 1) {
        lines.push(new PlaneGeometry(0.022, 7).rotateX(-Math.PI / 2).translate(x, 0.004, 2.6));
    }
    for (let z = 0; z <= 6; z += 1) {
        lines.push(new PlaneGeometry(WIDTH * 2.4, 0.022).rotateX(-Math.PI / 2).translate(0, 0.004, z));
    }
    table.add(new Mesh(mergeGeometries(lines), grid));
    put(drawers(), 0, 0, 0);
    put(tools(), 0, 0, 0);
    put(lamp(), centre(1) - 1.9, 0, -1.4);

    const cache = {};
    const once = (key, make) => (cache[key] ??= make());
    const tag = paintAll([[new BoxGeometry(0.44, 0.012, 0.66), C.paper], [new BoxGeometry(0.28, 0.016, 0.05).translate(0, 0, -0.08), C.ink], [new BoxGeometry(0.2, 0.016, 0.1).translate(0, 0, 0.14), C.ink], [new CylinderGeometry(0.035, 0.035, 0.018, 12).translate(0, 0, -0.26), C.grip]]);
    const camera = new PerspectiveCamera(16, 1, 0.1, 260);
    let walk = 0;
    const aim = new Vector3();
    const home = new Vector3();
    let live = new Group();
    let items = [];
    let focused = null;
    let intro = true;
    let clock = 0;

    function device(type, look, n) {
        const g = new Group();
        const color = SHELLS[(n * 5 + 3) % SHELLS.length];
        const [w, d] = sizeOf(type);
        let lid = null;
        if (look === 'open' || look === 'part') {
            put(once(`tray${type}${color}`, () => paintAll([[plate(w, 0.09, d, 0.13, 0, 0.032), color], [plate(w - 0.04, 0.03, d - 0.04, 0.12), color]])), 0, 0, 0, paintwork, g);
            put(once(`in${type}${look}`, () => paintAll(inside(type, look === 'open'))), 0, 0, 0, paintwork, g);
            lid = new Group();
            put(once(`lid${type}`, () => paintAll([[plate(w - 0.03, 0.02, d - 0.03, 0.115), C.back]])), 0, 0, 0, paintwork, lid);
            put(once(`g${type}`, () => glassOf(type)), 0, 0.021, 0, glass, lid);
            g.add(lid);
        } else if (look === 'down') {
            put(once(`down${type}${color}`, () => paintAll([...shell(type, color), ...(type === 'laptop' ? [[plate(0.3, 0.006, 0.3, 0.14, thick), C.steel]] : [[plate(0.26, 0.03, 0.36, 0.07, thick).translate(-w / 2 + 0.22, 0, -d / 2 + 0.28), C.dark], ...[-0.09, 0.09].map((z) => [disc(0.06, 0.045, -w / 2 + 0.22, thick, -d / 2 + 0.28 + z), C.glass])])])), 0, 0, 0, paintwork, g);
        } else {
            put(once(`shell${type}${color}`, () => paintAll(shell(type, color))), 0, 0, 0, paintwork, g);
            const face = once(`g${type}`, () => glassOf(type));
            put(face, 0, thick - 0.002, 0, glass, g);
            if (look === 'lit' || look === 'bars') {
                const on = put(once(`on${type}`, () => new PlaneGeometry(w - 0.13, d - 0.13).rotateX(-Math.PI / 2)), 0, thick + 0.0135, 0, screens[look], g);
                on.castShadow = on.receiveShadow = false;
            } else if (look === 'cracked') {
                put(once(`crack${type}${n % 5}`, () => paintAll(crack(type, 11 + (n % 5) * 7))), 0, 0, 0, paintwork, g).castShadow = false;
            } else if (look === 'tagged') {
                put(tag, 0.05, thick + 0.03, d * 0.16, paintwork, g).rotation.set(0.05, 0.22 + (n % 3) * 0.12, 0);
            }
        }

        return { g, lid };
    }

    /** Fills the rows of one stage from its start edge, and draws everything a bit smaller when there is a lot. */
    function lay(stage, list) {
        const at = centre(STAGES.indexOf(stage));
        const room = S - 0.5;
        const deep = 5.6;
        const airy = stage === 'repair' ? 1.32 : 1;
        const rowsAt = (k) => {
            const rows = [[]];
            let used = 0;
            for (const it of list) {
                const w = (sizeOf(it[0])[0] + 0.2) * k * (stage === 'repair' ? 1.1 : 1);
                if (used + w > room && used) {
                    rows.push([]);
                    used = 0;
                }
                rows.at(-1).push([it, used + w / 2]);
                used += w;
                rows.at(-1).used = used;
            }

            return rows;
        };
        let k = 1.12;
        while (k > 0.7 && rowsAt(k).length * 1.8 * k * airy > deep) {
            k -= 0.04;
        }
        const step = 1.8 * k * airy;
        rowsAt(k).slice(0, Math.max(1, Math.floor((deep + 0.3) / step))).forEach((row, r, all) => {
            row.forEach(([[type, look], x], c) => {
                const n = items.length;
                const { g, lid } = device(type, look, n + c);
                g.scale.setScalar(k);
                g.position.set(at - room / 2 + x + (room - Math.max(...all.map((v) => v.used))) / 2, 0, 5.55 - (r + 0.5) * step + (airy > 1 ? 0.15 : 0));
                g.rotation.y = (((n * 37) % 9) - 4) * 0.012;
                live.add(g);
                items.push({ g, lid, stage, wait: intro ? 0.1 + n * 0.018 : 0, phase: n * 0.7 });
            });
        });
    }

    function stock(state) {
        table.remove(live);
        live = new Group();
        items = [];
        for (const stage of STAGES) {
            if (state[stage].length) {
                lay(stage, state[stage]);
            }
        }
        table.add(live);
        clock = 0;
        intro = false;
    }
    stock(first);

    return {
        camera,
        update: stock,
        focus(id) {
            focused = id;
        },
        resize(w, h, rtl) {
            table.scale.x = rtl ? -1 : 1; // the work moves in the reading direction
            const aspect = w / h;
            camera.aspect = aspect;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const tilt = 0.74;
            // The front edge of the mat is exactly as wide as the row of numbers under it.
            // On a phone that would be a far strip, so the camera stays near and walks along the bench.
            const near = Math.max(aspect, 2.5);
            walk = ((WIDTH + 0.3) * (1 - aspect / near)) / 2;
            const d = (WIDTH + 0.3) / (2 * tan * near) / (1 - (0.97 * tan) / Math.tan(tilt));
            const high = d * tan;
            aim.set(0, 0, NEAR - (high * 0.97) / Math.sin(tilt));
            home.set(0, d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.position.copy(home);
            camera.lookAt(aim);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            clock += dt;
            camera.position.x = still ? 0 : Math.cos(t * 0.16) * walk * (table.scale.x < 0 ? 1 : -1);
            for (const it of items) {
                const k = still ? 1 : Math.min(1, Math.max(0, (clock - it.wait) / 0.45));
                const on = it.stage === focused && !still;
                it.g.visible = k > 0;
                it.g.position.y = (1 - k) ** 3 * 1.8 + (on && !it.lid ? 0.07 + Math.sin(t * 3 + it.phase) * 0.05 : 0);
                if (it.lid) {
                    const open = still ? 1 : 1 - (1 - Math.min(1, Math.max(0, (clock - it.wait - 0.5) / 0.8))) ** 3;
                    it.up = (it.up ?? 0) + ((on ? 1.25 : 0.85) - (it.up ?? 0)) * (still ? 1 : Math.min(1, dt * 5));
                    const up = open * Math.max(it.up, still ? 0.85 : 0);
                    it.lid.position.set(0, 0.1 + up * 0.78, -up * 0.42);
                    it.lid.rotation.x = up * 0.42;
                }
            }
        },
    };
}

/* ───────── One phone, large: it comes apart, goes together, and lights up ───────── */
function hero({ scene, still, pointer }) {
    const W = 3.3;
    const D = 6.7;
    const metal = std(0x9fb0be, 0.32, 0.75);
    const dark = std(C.glass, 0.12, 0.4);
    const coat = std(0x3b5064, 0.35, 0.35);
    const paintwork = std(0xffffff, 0.5, 0.15, { vertexColors: true });
    const phone = new Group();
    scene.add(phone);
    const layers = [];
    const layer = (rest, gap) => {
        const g = new Group();
        phone.add(g);
        layers.push({ g, rest, gap });

        return g;
    };
    const put = (parent, geometry, material, x = 0, y = 0, z = 0) => {
        const m = new Mesh(geometry, material);
        m.position.set(x, y, z);
        m.castShadow = m.receiveShadow = true;
        parent.add(m);

        return m;
    };

    const back = layer(0, -2.5);
    put(back, plate(W, 0.1, D, 0.52, 0, 0, 0.03), coat);
    put(back, plate(W - 0.26, 0.02, D - 0.26, 0.42, 0.1), std(0x24303b, 0.8));
    put(back, new TorusGeometry(0.72, 0.05, 10, 60).rotateX(Math.PI / 2), std(C.copper, 0.4, 0.6), 0, 0.13, 0.5);
    put(back, new TorusGeometry(0.56, 0.05, 10, 60).rotateX(Math.PI / 2), std(C.copper, 0.4, 0.6), 0, 0.13, 0.5);

    const cell = layer(0.14, -1.25);
    put(cell, paintAll([[soft(1.5, 0.17, 3.5, 0.55, 0, 1.05, 0.06), C.battery], [box(1.1, 0.006, 1.5, 0.55, 0.17, 1.05), C.label], [box(0.7, 0.008, 0.1, 0.55, 0.174, 0.7), C.ink], [box(0.5, 0.008, 0.06, 0.55, 0.174, 0.95), C.ink], [box(0.4, 0.05, 0.3, 0.2, 0.05, -0.85), C.gold]]), paintwork);

    const board = layer(0.15, 0.05);
    const chips = [[-1.05, -1.9, 0.62, 0.62, C.shield], [-1.05, -1.05, 0.5, 0.4, C.chip], [-1.15, -0.45, 0.34, 0.34, C.chip], [-1.05, 0.2, 0.5, 0.5, C.shield], [-1.1, 0.95, 0.3, 0.42, C.chip], [0.1, -2.25, 0.34, 0.34, C.chip], [-0.35, -2.6, 0.4, 0.2, C.shield]];
    const rnd = seeded(9);
    put(board, paintAll([
        [plate(0.86, 0.07, 4.2, 0.12).translate(-1.05, 0, -0.75), C.board], [plate(1.3, 0.07, 1.2, 0.12).translate(-0.1, 0, -2.3), C.board], [plate(2.7, 0.07, 0.62, 0.12).translate(0, 0, 2.95), C.board],
        ...chips.map(([x, z, w, d, c]) => [soft(w, 0.09, d, x, 0.07, z, 0.02), c]),
        ...Array.from({ length: 46 }, () => [box(0.05 + rnd() * 0.05, 0.05, 0.04, -1.42 + rnd() * 0.74, 0.07, -2.7 + rnd() * 3.9), rnd() > 0.5 ? C.gold : C.dark]),
        [box(0.6, 0.12, 0.3, 0, 0.02, 3.1), C.steel], [soft(0.8, 0.13, 0.42, 0.85, 0.05, 2.95), C.dark], [disc(0.2, 0.13, -0.9, 0.05, 2.95), C.steel],
        ...[[0.75, -2.55], [0.75, -1.75]].flatMap(([x, z]) => [[disc(0.36, 0.16, x, 0, z, 32), C.dark], [disc(0.25, 0.18, x, 0.01, z, 32), '#4a5a68'], [disc(0.14, 0.19, x, 0.015, z, 32), '#0d1216']]),
    ]), paintwork);

    const frame = layer(0.06, 1.15);
    put(frame, plate(W, 0.3, D, 0.52, 0, 0.1, 0.02), metal);
    put(frame, box(0.07, 0.12, 0.8, W / 2, 0.08, -1.2), metal);
    put(frame, paintAll([[-1, -1], [1, -1], [-1, 1], [1, 1], [-1, 0], [1, 0]].map(([x, z]) => [disc(0.07, 0.34, x * (W / 2 - 0.17), -0.02, z * (D / 2 - 0.6), 14), C.gold])), paintwork);

    const front = layer(0.36, 2.5);
    put(front, plate(W - 0.05, 0.07, D - 0.05, 0.5), dark);
    const off = new MeshBasicMaterial({ color: 0x0c1318, toneMapped: false });
    const art = new MeshBasicMaterial({ map: screenArt.lit(), toneMapped: false, transparent: true, opacity: 0 });
    const face = plate(W - 0.26, 0.004, D - 0.26, 0.4, 0.071);
    put(front, face, off).castShadow = false;
    const lit = put(front, new PlaneGeometry(W - 0.5, D - 0.5).rotateX(-Math.PI / 2), art, 0, 0.08, 0);
    lit.castShadow = lit.receiveShadow = false;
    put(front, disc(0.07, 0.01, 0, 0.082, -D / 2 + 0.36), dark);

    const camera = new PerspectiveCamera(24, 1, 0.1, 200);
    const ease = (v) => (v < 0.5 ? 4 * v ** 3 : 1 - (-2 * v + 2) ** 3 / 2);
    let spread = 1;

    return {
        camera,
        update() {},
        focus() {},
        resize(w, h, rtl) {
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const d = Math.max(9.6 / (2 * tan), 9.4 / (2 * tan * camera.aspect));
            camera.position.set((rtl ? 0.34 : -0.34) * d, d * 0.52, d * 0.79);
            camera.lookAt(0, 0.25, 0);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            // 0–3 apart, 3–4.6 going together, 4.6–8.6 lit, 8.6–10.2 coming apart
            const at = still ? 1 : t % 10.2;
            const target = at < 3 ? 1 : at < 4.6 ? 1 - ease((at - 3) / 1.6) : at < 8.6 ? 0 : ease((at - 8.6) / 1.6);
            spread = target;
            for (const l of layers) {
                l.g.position.y = l.rest + l.gap * spread;
            }
            art.opacity = at > 4.7 && at < 8.6 ? Math.min(1, (at - 4.7) / 0.35) * Math.min(1, (8.6 - at) / 0.25) : 0;
            phone.rotation.y = 0.5 + (still ? 0 : Math.sin(t * 0.25) * 0.12 + pointer.x * 0.08);
            phone.rotation.x = still ? 0 : pointer.y * 0.05;
        },
    };
}

run((stage, state) => (state.hero ? hero(stage) : bench(stage, state)), { sky: 0xdcebf5, floor: 0x33566a, fill: 0.7, key: 0xfff4e6, power: 2.3, from: [-9, 17, 8], reach: 18, exposure: 1.02, environment: 0.4 });
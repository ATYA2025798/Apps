/**
 * The street. Every open order is a parcel on it, standing right above its stage in the page.
 *
 * What stands for what:
 *   a parcel at a shop       an order that still waits for a driver
 *   a parked vehicle         a driver on the way to the shop (empty) or loaded there (his parcels on it)
 *   a vehicle on the road    a driver on the way to customers, with the orders he carries
 *   a parcel at a home       delivered today
 *   a parcel with a red tag  not delivered; somebody has to decide
 */
import {
    BoxGeometry, BufferAttribute, BufferGeometry, CapsuleGeometry, Color, CylinderGeometry, Group, Mesh, MeshBasicMaterial, PerspectiveCamera, PlaneGeometry,
    SphereGeometry, TorusGeometry, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { run, seeded, std } from './scene-kit.js';

const STAGES = ['new', 'assigned', 'picked_up', 'on_the_way', 'delivered', 'failed'];
const S = 5; // one stage
const WIDTH = S * STAGES.length;
const WALK = 0.14; // height of the pavement
const KERB = 2.1; // where the pavement ends
const PARKED = 3;
const LANE = 4.75;
const EDGE = 5.9; // the near edge of the asphalt
const SPEED = 1.5;

const C = {
    stone: '#cfcbc0', plaster: '#dfe1de', rose: '#c79d8d', blue: '#8fa9b4', sand: '#c9b48f', slab: '#a9adab', dark: '#33383b', glass: '#5d7682', teal: '#2f7068', door: '#35597c', rust: '#8d4a35',
    tank: '#2c2f31', kraft: '#bf9258', tape: '#e7d2a8', go: '#facc15', white: '#f1f2f0', skin: '#a8775a', leaf: '#5f7f4b', trunk: '#7d6a55', red: '#c8372c', steel: '#8b9398', shirt: '#3c5f7d',
};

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
const soft = (w, h, d, x, y, z, r = 0.05) => new RoundedBoxGeometry(w, h, d, 2, r).translate(x, y + h / 2, z);
const ball = (r, x, y, z) => new SphereGeometry(r, 16, 12).translate(x, y, z);
/** A round bar from a to b. */
function bar(a, b, r = 0.03) {
    const from = new Vector3(...a);
    const to = new Vector3(...b);
    const g = new CylinderGeometry(r, r, from.distanceTo(to), 10);
    const m = new Mesh();
    m.position.copy(from).lerp(to, 0.5);
    m.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), to.clone().sub(from).normalize());
    m.updateMatrix();

    return g.applyMatrix4(m.matrix);
}

/* ───────── Vehicles. They face +x and stand on y = 0. `load` is where the parcels go. ───────── */
const rider = (x, y, lean = 0.12, helmet = C.white) => [
    [new CapsuleGeometry(0.15, 0.34, 4, 12).rotateZ(-lean).translate(x + 0.03, y + 0.33, 0), C.shirt],
    [ball(0.145, x + 0.1, y + 0.8, 0), helmet], [box(0.09, 0.08, 0.2, x + 0.215, y + 0.74, 0), C.dark],
    [bar([x + 0.05, y + 0.52, 0.17], [x + 0.5, y + 0.36, 0.19], 0.05), C.shirt], [bar([x + 0.05, y + 0.52, -0.17], [x + 0.5, y + 0.36, -0.19], 0.05), C.shirt],
    [bar([x, y + 0.08, 0.13], [x + 0.36, y - 0.04, 0.17], 0.07), C.dark], [bar([x + 0.36, y - 0.04, 0.17], [x + 0.24, y - 0.42, 0.17], 0.055), C.dark],
    [bar([x, y + 0.08, -0.13], [x + 0.36, y - 0.04, -0.17], 0.07), C.dark], [bar([x + 0.36, y - 0.04, -0.17], [x + 0.24, y - 0.42, -0.17], 0.055), C.dark],
];
const VEHICLES = {
    motorcycle: {
        wheels: [[-0.62, 0.3, 0.09, 0], [0.62, 0.3, 0.09, 0]], load: [-0.62, 0.92, 1], rider: [-0.12, 0.84],
        body: () => [
            [soft(0.62, 0.24, 0.24, 0, 0.32, 0), C.steel], [soft(0.44, 0.24, 0.28, 0.2, 0.6, 0, 0.09), C.go], [soft(0.66, 0.12, 0.26, -0.3, 0.72, 0), C.dark],
            [bar([0.62, 0.3, 0.09], [0.4, 0.98, 0.07]), C.steel], [bar([0.62, 0.3, -0.09], [0.4, 0.98, -0.07]), C.steel], [bar([0.38, 1, -0.3], [0.38, 1, 0.3]), C.dark],
            [ball(0.1, 0.52, 0.8, 0), C.white], [box(0.6, 0.05, 0.46, -0.62, 0.87, 0), C.dark], [bar([-0.62, 0.3, 0.12], [-0.1, 0.36, 0.12]), C.steel],
        ],
    },
    bicycle: {
        wheels: [[-0.56, 0.36, 0.045, 0], [0.56, 0.36, 0.045, 0]], load: [-0.56, 0.84, 1], rider: [-0.2, 0.88],
        body: () => [
            [bar([-0.56, 0.36, 0], [-0.18, 0.86, 0]), C.go], [bar([-0.56, 0.36, 0], [0, 0.34, 0]), C.go], [bar([0, 0.34, 0], [-0.18, 0.86, 0]), C.go], [bar([0, 0.34, 0], [0.4, 0.84, 0]), C.go],
            [bar([-0.16, 0.8, 0], [0.4, 0.84, 0]), C.go], [bar([0.56, 0.36, 0], [0.38, 0.98, 0]), C.steel], [bar([0.36, 0.98, -0.24], [0.36, 0.98, 0.24]), C.dark],
            [soft(0.26, 0.07, 0.16, -0.2, 0.86, 0, 0.03), C.dark], [box(0.5, 0.04, 0.4, -0.58, 0.8, 0), C.dark],
        ],
    },
    tuktuk: {
        wheels: [[0.95, 0.3, 0.12, 0], [-0.75, 0.3, 0.12, 0.42], [-0.75, 0.3, 0.12, -0.42]], load: [-0.72, 0.62, 6], rider: [0.32, 0.78],
        body: () => [
            [box(1.36, 0.08, 1, -0.7, 0.54, 0), C.dark], [box(1.36, 0.3, 0.05, -0.7, 0.58, 0.48), C.go], [box(1.36, 0.3, 0.05, -0.7, 0.58, -0.48), C.go], [box(0.05, 0.3, 1, -1.36, 0.58, 0), C.go],
            [box(0.05, 0.46, 1, -0.02, 0.58, 0), C.go], [soft(0.44, 0.34, 0.5, 0.3, 0.42, 0), C.dark], [soft(0.36, 0.5, 0.34, 0.78, 0.46, 0, 0.1), C.go], [ball(0.1, 0.96, 0.84, 0), C.white],
            [bar([0.95, 0.3, 0.1], [0.72, 1.08, 0.08]), C.steel], [bar([0.95, 0.3, -0.1], [0.72, 1.08, -0.08]), C.steel], [bar([0.68, 1.1, -0.34], [0.68, 1.1, 0.34]), C.dark], [box(0.9, 0.08, 0.3, 0.3, 0.34, 0), C.steel],
        ],
    },
    car: {
        wheels: [[0.86, 0.32, 0.2, 0.5], [-0.86, 0.32, 0.2, 0.5], [0.86, 0.32, 0.2, -0.5], [-0.86, 0.32, 0.2, -0.5]], load: [-0.25, 1.5, 4], rider: null,
        body: () => [
            [soft(2.7, 0.52, 1.2, 0, 0.26, 0, 0.14), C.white], [soft(1.75, 0.6, 1.06, -0.3, 0.72, 0, 0.16), C.white], [box(0.62, 0.32, 1.075, 0.12, 0.86, 0), C.glass], [box(0.62, 0.32, 1.075, -0.62, 0.86, 0), C.glass],
            [box(0.05, 0.32, 0.86, 0.565, 0.86, 0), C.glass], [box(2.3, 0.14, 1.21, -0.05, 0.52, 0), C.go], [box(0.04, 0.12, 0.24, 1.34, 0.52, 0.4), C.tape], [box(0.04, 0.12, 0.24, 1.34, 0.52, -0.4), C.tape],
            [box(0.05, 0.12, 1.1, 0.25, 1.32, 0), C.dark], [box(0.05, 0.12, 1.1, -0.75, 1.32, 0), C.dark], [box(1.3, 0.05, 0.9, -0.25, 1.43, 0), C.dark],
        ],
    },
};

const wheel = (r, w) => paintAll([
    [new TorusGeometry(r - w / 2, w / 2, 10, 24), C.dark], [new CylinderGeometry(r * 0.2, r * 0.2, w, 12).rotateX(Math.PI / 2), C.steel],
    ...[0, 1, 2, 3, 4].map((i) => [new BoxGeometry(r * 0.75, r * 0.1, w * 0.4).translate(r * 0.42, 0, 0).rotateZ((i / 5) * Math.PI * 2), C.steel]),
]);

/* ───────── Buildings: fronts stand on z = 0 and grow backwards. ───────── */
const windows = (list, w, h, y0) => list.flatMap(([x, y]) => [[box(w + 0.12, h + 0.12, 0.06, x, y0 + y - 0.06, 0.01), C.white], [box(w, h, 0.08, x, y0 + y, 0.02), C.glass], [box(w + 0.2, 0.06, 0.16, x, y0 + y - 0.1, 0.06), C.slab]]);
const tank = (x, y, z) => [[new CylinderGeometry(0.3, 0.3, 0.62, 18).translate(x, y + 0.46, z), C.tank], [new CylinderGeometry(0.1, 0.3, 0.12, 18).translate(x, y + 0.83, z), C.tank], [box(0.62, 0.15, 0.62, x, y, z), C.slab]];
const panel = (x, y, z) => [[new BoxGeometry(0.9, 0.04, 0.6).rotateX(0.55).translate(x, y + 0.34, z), '#27384f'], [bar([x, y, z - 0.15], [x, y + 0.4, z - 0.15]), C.steel]];
function awning(x, y, w, color) {
    const n = Math.round(w / 0.3);

    return Array.from({ length: n }, (_, i) => [new BoxGeometry(w / n, 0.05, 0.95).rotateX(0.42).translate(x - w / 2 + (i + 0.5) * (w / n), y, 0.42), i % 2 ? C.white : color]);
}
/** A shop with a lit window, a door, and one floor above it. */
function shop(wall, color, high = 3.5) {
    return paintAll([
        [box(4.5, high, 2.6, 0, 0, -1.3), wall], [box(4.62, 0.12, 2.7, 0, high, -1.3), C.slab], [box(3.9, 1.55, 0.05, 0, 0.12, 0.01), C.dark], [box(2.2, 1.2, 0.04, -0.75, 0.4, 0.04), '#e6c98d'], [box(2.34, 0.28, 0.12, -0.75, 0.12, 0.05), color],
        [box(0.86, 1.5, 0.04, 1.25, 0.12, 0.04), C.glass], [box(0.07, 1.5, 0.08, 0.78, 0.12, 0.05), color], [box(0.07, 1.5, 0.08, 1.7, 0.12, 0.05), color],
        ...[-1.5, -1.05, -0.6, -0.15].map((x, i) => [box(0.28, 0.34 + (i % 2) * 0.14, 0.05, x, 0.42, 0.07), [C.rust, C.teal, C.door, C.rose][i]]), [box(2.2, 0.04, 0.06, -0.75, 1.02, 0.06), C.white],
        ...[-1.4, -0.85, -0.3].map((x, i) => [box(0.32, 0.26, 0.05, x, 1.06, 0.07), [C.door, C.sand, C.teal][i]]),
        ...awning(0, 1.92, 4.2, color), ...windows([[-1.2, 0], [0.2, 0], [1.5, 0]], 0.62, 0.72, high - 1.12), ...tank(1.4, high + 0.12, -1.2), ...panel(-0.9, high + 0.12, -1),
    ]);
}
function flats() {
    const rail = (x, y) => [[box(1.3, 0.08, 0.6, x, y, 0.28), C.slab], ...[-0.6, -0.36, -0.12, 0.12, 0.36, 0.6].map((d) => [box(0.035, 0.42, 0.035, x + d, y + 0.08, 0.55), C.door]), [box(1.3, 0.05, 0.05, x, y + 0.48, 0.55), C.door], [box(0.62, 0.8, 0.05, x, y + 0.08, 0.02), C.glass]];

    return paintAll([
        [box(4.6, 4.35, 2.8, 0, 0, -1.4), C.stone], [box(4.72, 0.14, 2.9, 0, 4.35, -1.4), C.slab], ...[1.42, 2.84].map((y) => [box(4.62, 0.08, 0.06, 0, y, 0.01), C.slab]),
        ...[-1.45, 0, 1.45].flatMap((x, i) => [[box(0.96, 1.26, 0.05, x, 0, 0.01), C.white], [box(0.78, 1.14, 0.06, x, 0, 0.03), [C.door, C.teal, C.rust][i]], [ball(0.035, x + 0.28, 0.56, 0.08), C.go], [box(1.05, 0.07, 0.4, x, 0, 0.2), C.slab]]),
        ...[1.5, 2.92].flatMap((y) => [-1.25, 1.25].flatMap((x) => rail(x, y))), ...windows([[0, 0], [0, 1.42]], 0.5, 0.66, 1.86), ...tank(-1.4, 4.49, -1.3), ...tank(-0.7, 4.49, -1.5), ...panel(1.2, 4.49, -1),
    ]);
}
/** Nobody opened: a wall with its metal gate shut. */
function shutHouse() {
    return paintAll([
        [box(3.6, 2.75, 2.2, 0.2, 0, -1.9), C.rose], [box(3.72, 0.12, 2.3, 0.2, 2.75, -1.9), C.slab], ...windows([[-0.6, 0], [1.2, 0]], 0.66, 0.72, 1.62).map(([g, c]) => [g.translate(0, 0, -0.8), c === C.glass ? C.dark : c]),
        [box(4.6, 1.42, 0.22, 0, 0, 0), C.plaster], [box(4.7, 0.1, 0.32, 0, 1.42, 0), C.slab], [box(1.5, 1.5, 0.1, -0.3, 0, 0.1), C.teal], [box(0.04, 1.5, 0.12, -0.3, 0, 0.11), C.dark],
        ...[-0.86, -0.58, -0.02, 0.26].map((x) => [box(0.05, 1.3, 0.12, x, 0.1, 0.11), '#3f877d']), [ball(0.05, -0.18, 0.7, 0.18), C.steel], ...tank(1.3, 2.87, -1.9),
    ]);
}
function tree(h, seed) {
    const rnd = seeded(seed);

    return [[new CylinderGeometry(0.07, 0.13, h * 0.55, 8).translate(0, h * 0.27, 0), C.trunk], ...Array.from({ length: 7 }, () => [new SphereGeometry(0.34 + rnd() * 0.24, 10, 8).scale(1, 0.8, 1).translate((rnd() - 0.5) * 1.1, h * 0.62 + rnd() * h * 0.3, (rnd() - 0.5) * 0.7), rnd() > 0.5 ? C.leaf : '#6f8f58'])];
}
function palm(h) {
    return [[new CylinderGeometry(0.08, 0.14, h, 9).translate(0, h / 2, 0), C.trunk], ...Array.from({ length: 9 }, (_, i) => [new BoxGeometry(1.25, 0.035, 0.2).translate(0.62, 0, 0).rotateZ(-0.35 + (i % 3) * 0.32).rotateY((i / 9) * Math.PI * 2).translate(0, h, 0), i % 2 ? C.leaf : '#4e6f40'])];
}
function openRoad() {
    const place = (parts, x, z) => parts.map(([g, c]) => [g.translate(x, 0, z), c]);

    return paintAll([
        [box(S, 0.62, 0.2, 0, 0, -0.1), C.stone], [box(S, 0.08, 0.3, 0, 0.62, -0.1), C.slab], ...place(palm(3.1), -1.7, -0.9), ...place(tree(2.7, 5), 0.1, -1.1), ...place(palm(2.5), 1.6, -0.8), ...place(tree(2, 11), 2.3, -1.7), ...place(tree(2.2, 8), -0.9, -1.9),
    ]);
}

function build({ scene, still, pointer }, first) {
    const paintwork = std(0xffffff, 0.75, 0.02, { vertexColors: true });
    const asphalt = std(0x3a3e42, 0.95);
    const line = std(0xdfe2e2, 0.9);
    const street = new Group();
    scene.add(street);
    const put = (geometry, x, y = 0, z = 0, material = paintwork, parent = street) => {
        const mesh = new Mesh(geometry, material);
        mesh.position.set(x, y, z);
        mesh.castShadow = mesh.receiveShadow = true;
        parent.add(mesh);

        return mesh;
    };
    const centre = (i) => (i + 0.5) * S - WIDTH / 2;

    put(new BoxGeometry(WIDTH * 4, WALK, 8), 0, WALK / 2, KERB - 4, std(0xb9bcb9, 0.95));
    put(new BoxGeometry(WIDTH * 4, WALK + 0.02, 0.16), 0, WALK / 2, KERB, std(0xe4e5e2, 0.9));
    put(new PlaneGeometry(WIDTH * 4, 14).rotateX(-Math.PI / 2), 0, 0, KERB + 7, asphalt);
    for (let x = -WIDTH * 1.5; x < WIDTH * 1.5; x += 1.5) {
        put(new BoxGeometry(0.8, 0.012, 0.09), x, 0.006, 3.85, line).castShadow = false;
    }
    put(new BoxGeometry(WIDTH * 4, 0.012, 0.1), 0, 0.006, EDGE, line).castShadow = false;
    // The far town: flat shapes, so the street stays in front.
    const far = new MeshBasicMaterial({ color: 0x8fa5ae, transparent: true, opacity: 0.38, depthWrite: false });
    const rnd = seeded(41);
    const town = [];
    for (let x = -WIDTH * 1.3; x < WIDTH * 1.3;) {
        const w = 1.6 + rnd() * 2.6;
        const h = 2.6 + rnd() * 3.4;
        town.push(new PlaneGeometry(w, h).translate(x + w / 2, h / 2, 0), new PlaneGeometry(0.5, 0.6).translate(x + w * (0.25 + rnd() * 0.5), h + 0.3, 0));
        x += w + (rnd() > 0.7 ? 0.5 : 0);
    }
    const skyline = new Mesh(mergeGeometries(town), far);
    skyline.position.z = -7;
    street.add(skyline);

    [shop(C.plaster, C.teal), shop(C.blue, C.rust, 3.2), shop(C.sand, C.door, 3.6), openRoad(), flats(), shutHouse()].forEach((g, i) => put(g, centre(i), WALK));
    // The same street goes on past both ends for wide screens and for the vehicles that leave.
    [[flats(), -1], [shop(C.rose, C.teal, 3.3), -2], [shutHouse(), -3], [shop(C.stone, C.rust, 3.4), 6], [openRoad(), 7], [flats(), 8]].forEach(([g, i]) => put(g, centre(i), WALK));

    const parcelShapes = [[0.46, 0.34, 0.4], [0.38, 0.3, 0.36], [0.52, 0.26, 0.42]].map(([w, h, d]) => paintAll([[box(w, h, d, 0, 0, 0), C.kraft], [box(0.09, h + 0.008, d + 0.008, 0, 0, 0), C.tape]]));
    const tag = paintAll([[box(0.2, 0.26, 0.02, 0, 0, 0), C.red], [box(0.12, 0.03, 0.026, 0, 0.16, 0), C.white], [box(0.08, 0.03, 0.026, 0, 0.09, 0), C.white]]);
    const bodies = {};
    const bodyOf = (type, driving) => (bodies[type + driving] ??= paintAll([...VEHICLES[type].body(), ...(driving && VEHICLES[type].rider ? rider(...VEHICLES[type].rider) : [])]));
    const wheels = {};
    const wheelOf = (r, w) => (wheels[`${r}|${w}`] ??= wheel(r, w));

    const camera = new PerspectiveCamera(16, 1, 0.1, 260);
    const aim = new Vector3();
    const home = new Vector3();
    let live = new Group();
    let parcels = [];
    let fleet = [];
    let focused = null;
    let intro = true;
    let clock = 0;

    function drop(stage, count) {
        const at = centre(STAGES.indexOf(stage));
        const across = 5;
        const shown = Math.min(count, across * 2 * 3);
        const ground = Math.min(shown, Math.max(across, Math.ceil(shown / 3)));
        for (let i = 0; i < shown; i++) {
            const place = i % ground;
            const tier = Math.floor(i / ground);
            const row = Math.floor(place / across);
            const inRow = Math.min(across, ground - row * across);
            const shape = (i * 2 + tier) % 3;
            const mesh = put(parcelShapes[shape], at + ((place % across) - (inRow - 1) / 2) * 0.68, 0, 1.25 - row * 0.55, paintwork, live);
            mesh.rotation.y = (((i * 37) % 9) - 4) * 0.05;
            if (stage === 'failed') {
                put(tag, 0.02, 0.05, 0.25, paintwork, mesh);
            }
            parcels.push({ mesh, stage, y: WALK + tier * 0.34, wait: intro ? 0.15 + i * 0.05 : 0, phase: i * 0.7 });
        }
    }

    function ride(type, load, x, z, stage, keep, turn = 0) {
        const spec = VEHICLES[type] ?? VEHICLES.motorcycle;
        const name = VEHICLES[type] ? type : 'motorcycle';
        const g = new Group();
        put(bodyOf(name, stage === 'on_the_way'), 0, 0, 0, paintwork, g);
        const turning = spec.wheels.map(([wx, r, w, wz]) => put(wheelOf(r, w), wx, r, wz, paintwork, g));
        const [lx, ly, room] = spec.load;
        for (let i = 0; i < Math.min(load, room + 3); i++) {
            const wide = room > 1 ? i % 2 : 0;
            const long = room > 4 ? Math.floor(i / 2) % 2 : 0;
            const tier = room > 4 ? Math.floor(i / 4) : room > 1 ? Math.floor(i / 2) : i;
            put(parcelShapes[i % 3], lx + (room > 4 ? long * 0.56 - 0.28 : room > 1 ? wide * 0.6 - 0.3 : 0), ly + tier * 0.33, room > 4 ? wide * 0.46 - 0.23 : 0, paintwork, g).rotation.y = i * 0.06;
        }
        g.position.set(x, 0, z);
        g.rotation.y = turn; // a full kerb is parked at an angle
        live.add(g);
        fleet.push({ g, turning, radius: spec.wheels[0][1], stage, goal: x, x: keep ?? (intro && !still ? x - 3.4 : x), bump: x });
    }

    function stock(state) {
        const driven = new Map(fleet.filter((v) => v.stage === 'on_the_way').map((v, i) => [i, v.x]));
        street.remove(live);
        live = new Group();
        parcels = [];
        fleet = [];
        for (const stage of ['new', 'delivered', 'failed']) {
            drop(stage, state[stage]);
        }
        for (const stage of ['assigned', 'picked_up']) {
            const list = state[stage].slice(0, 4);
            const step = Math.min(2.1, (S - 0.4) / Math.max(1, list.length));
            list.forEach(([type, n], i) => ride(type, stage === 'picked_up' ? n : 0, centre(STAGES.indexOf(stage)) + (i - (list.length - 1) / 2) * step, PARKED, stage, undefined, list.length > 2 ? 0.95 : 0));
            if (stage === 'assigned') {
                drop(stage, list.reduce((s, [, n]) => s + n, 0)); // his parcels still stand at the shop
            }
        }
        const moving = state.on_the_way.slice(0, 7);
        moving.forEach(([type, n], i) => ride(type, n, centre(3) + (i - (moving.length - 1) / 2) * 2.7, LANE, 'on_the_way', driven.get(i)));
        street.add(live);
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
            street.scale.x = rtl ? -1 : 1; // the way runs in the reading direction
            const aspect = w / h;
            camera.aspect = aspect;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const wide = Math.max(WIDTH, 0);
            const d = wide / (2 * tan * aspect);
            const tilt = 0.2;
            const high = d * tan; // half of what is seen, measured at the kerb
            // The near edge line of the asphalt sits just above the bottom of the picture.
            aim.set(0, Math.max(high * 0.99 - EDGE * Math.sin(tilt) + 0.1, 0.4), 1.2);
            home.set(0, aim.y + d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            clock += dt;
            for (const p of parcels) {
                const k = still ? 1 : Math.min(1, Math.max(0, (clock - p.wait) / 0.45));
                const land = 1 - (1 - k) ** 3;
                p.mesh.visible = k > 0;
                p.mesh.position.y = p.y + (1 - land) * 1.6 + (p.stage === focused && !still ? Math.abs(Math.sin(t * 4 + p.phase)) * 0.12 : 0);
            }
            for (const v of fleet) {
                let step = 0;
                if (v.stage === 'on_the_way' && !still) {
                    step = SPEED * dt * (focused === 'on_the_way' ? 1.8 : 1);
                    v.x += step;
                    if (v.x > WIDTH * 0.62) {
                        v.x -= WIDTH * 1.24;
                    }
                } else if (v.x !== v.goal) {
                    step = still ? 0 : (v.goal - v.x) * Math.min(1, dt * 2.2);
                    v.x = still || Math.abs(v.goal - v.x) < 0.004 ? v.goal : v.x + step;
                }
                v.g.position.x = v.x;
                v.g.position.y = step > 0.004 ? Math.abs(Math.sin(v.x * 5 + v.bump)) * 0.018 : 0;
                v.g.rotation.z = v.stage === focused && v.stage !== 'on_the_way' && !still ? Math.sin(t * 9) * 0.018 : 0;
                for (const w of v.turning) {
                    w.rotation.z -= step / v.radius;
                }
            }
            camera.position.set(home.x + (still ? 0 : pointer.x * 1.6), home.y - (still ? 0 : pointer.y * 0.6), home.z);
            camera.lookAt(aim);
        },
    };
}

run(build, { sky: 0xf4f8fa, floor: 0x8a8d88, fill: 1, key: 0xfff0da, power: 2.5, from: [-9, 13, 15], reach: 20, exposure: 0.95, environment: 0.3 });

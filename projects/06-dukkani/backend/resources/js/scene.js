/**
 * The shelves. The shop seen from its own door, under the striped awning.
 *
 * What stands for what:
 *   a bay           one category (it stands right above its cell in the page)
 *   a thing on it   one product that is in stock
 *   a yellow card   one product that is about to run out: its place is empty
 */
import {
    BoxGeometry, BufferAttribute, BufferGeometry, Color, ConeGeometry, CylinderGeometry, DoubleSide, Group, InstancedMesh, LatheGeometry, Matrix4, Mesh,
    MeshBasicMaterial, PerspectiveCamera, PlaneGeometry, Quaternion, SphereGeometry, TorusGeometry, Vector2, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { run, seeded, std } from './scene-kit.js';

const SHELVES = 3;
const PITCH = 0.82; // shelf to shelf
const DEPTH = 0.86;
const FOOT = 0.2;
const UNIT = FOOT + SHELVES * PITCH; // one row of bays
const AWNING = 1.02;
const STRIPE = 0.42;
const DEEP = 3; // things behind each other on one place

const C = { tomato: '#c4412c', mustard: '#dea034', olive: '#75893a', teal: '#2e7d84', navy: '#2b4775', cream: '#efebe3', wine: '#7d2c36', tin: '#b9c0c7', wood: '#a47a4c', tan: '#c99459', brown: '#6b4326', sky: '#6fa3c4', rose: '#cf7d86', oil: '#c79a1e' };

/** Merges [geometry, colour] pairs into one mesh with painted vertices. */
function goods(parts) {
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

const at = (g, x, y, z) => g.translate(x, y, z);
const box = (w, h, d, y, r = 0.012, x = 0, z = 0) => at(new RoundedBoxGeometry(w, h, d, 2, r), x, y + h / 2, z);
const tube = (r, h, y, top = r, x = 0, z = 0) => at(new CylinderGeometry(top, r, h, 20), x, y + h / 2, z);
const turn = (points) => new LatheGeometry(points.map(([r, y]) => new Vector2(r, y)), 20);

/** Every kind of thing the shop sells, in three packagings each. Base at y = 0, no wider than 0.29. */
const KINDS = {
    carton: [C.navy, C.tomato, C.olive].map((c) => () => goods([
        [box(0.2, 0.3, 0.2, 0), C.cream], [box(0.206, 0.13, 0.206, 0.05), c],
        [at(new ConeGeometry(0.143, 0.1, 4).rotateY(Math.PI / 4), 0, 0.35, 0), C.cream], [box(0.2, 0.045, 0.02, 0.385), c],
    ])),
    bread: [C.tan, '#d9ab6c', '#b87b43'].map((c) => () => goods([
        [box(0.28, 0.17, 0.24, 0, 0.07), c], [box(0.27, 0.16, 0.23, 0.165, 0.07), c], [box(0.13, 0.07, 0.25, 0.05, 0.01), C.cream], [box(0.13, 0.07, 0.24, 0.21, 0.01), C.cream],
    ])),
    can: [C.tomato, C.mustard, C.teal].map((c) => () => goods([0, 0.245].flatMap((y) => [
        [tube(0.118, 0.235, y), C.tin], [tube(0.121, 0.17, y + 0.032), c], [tube(0.1225, 0.05, y + 0.09), C.cream],
    ]))),
    sack: [C.cream, '#d8c39c', '#e6dcc6'].map((c, i) => () => goods([
        [box(0.28, 0.42, 0.2, 0, 0.075), c], [box(0.16, 0.17, 0.204, 0.12, 0.01), [C.tomato, C.olive, C.navy][i]], [box(0.2, 0.05, 0.06, 0.4, 0.02), c],
    ])),
    oil: [C.oil, C.olive, '#d8b23c'].map((c) => () => goods([
        [turn([[0, 0], [0.095, 0], [0.105, 0.02], [0.105, 0.3], [0.045, 0.4], [0.04, 0.46], [0, 0.46]]), c], [tube(0.044, 0.05, 0.45), C.wine], [tube(0.1075, 0.13, 0.09), C.cream],
    ])),
    drink: [C.tomato, C.brown, C.teal].map((c) => () => goods([
        [turn([[0, 0], [0.09, 0], [0.1, 0.03], [0.09, 0.16], [0.1, 0.27], [0.036, 0.42], [0.034, 0.47], [0, 0.47]]), c], [tube(0.042, 0.045, 0.465), C.cream], [tube(0.099, 0.09, 0.13), C.cream],
    ])),
    jug: [C.sky, C.olive, C.rose].map((c) => () => goods([
        [box(0.24, 0.3, 0.15, 0, 0.04), c], [box(0.16, 0.14, 0.153, 0.07, 0.01), C.cream], [tube(0.045, 0.1, 0.3, 0.04, -0.05), c], [tube(0.05, 0.06, 0.38, 0.05, -0.05), C.navy],
        [at(new TorusGeometry(0.055, 0.018, 8, 16), 0.055, 0.31, 0), c],
    ])),
    crisp: [C.mustard, C.tomato, C.navy].map((c) => () => goods([
        [box(0.25, 0.3, 0.12, 0.04, 0.055), c], [box(0.25, 0.05, 0.02, 0, 0.004), c], [box(0.25, 0.05, 0.02, 0.335, 0.004), c], [box(0.15, 0.12, 0.128, 0.13, 0.01), C.cream],
    ])),
    fruit: ['#c23a26', '#8aa23a', '#e2b32f'].map((c) => () => goods([
        [box(0.29, 0.13, 0.26, 0, 0.008), C.wood], ...[-0.09, 0, 0.09].flatMap((x) => [-0.07, 0.07].map((z) => [at(new SphereGeometry(0.056, 12, 10), x, 0.15, z), c])),
        ...[-0.045, 0.045].map((x) => [at(new SphereGeometry(0.056, 12, 10), x, 0.225, 0), c]),
    ])),
    box: [C.rose, C.sky, C.mustard].map((c) => () => goods([
        [box(0.27, 0.36, 0.18, 0), c], [box(0.19, 0.15, 0.184, 0.14, 0.004), C.cream], [box(0.1, 0.03, 0.05, 0.355, 0.008), C.cream],
    ])),
    ware: [C.teal, C.wine, C.mustard].map((c) => () => goods([
        [box(0.27, 0.12, 0.2, 0), c], [box(0.25, 0.1, 0.19, 0.12), C.cream], [box(0.27, 0.11, 0.2, 0.22), c], [box(0.12, 0.05, 0.204, 0.035, 0.002), C.cream], [box(0.12, 0.05, 0.204, 0.25, 0.002), C.cream],
    ])),
};

/** Which places are empty, and how many things stand on each of the others. */
function stock(b, cols) {
    const places = cols * SHELVES;
    const rnd = seeded([...String(b.id)].reduce((s, ch) => s * 31 + ch.charCodeAt(0), 7));
    const order = Array.from({ length: places }, (_, i) => i).sort((x, y) => Math.abs(Math.floor(x / cols) - 1) - Math.abs(Math.floor(y / cols) - 1) || rnd() - 0.5);
    const gone = new Set(order.slice(0, Math.min(b.low, places - 1)));
    const left = Array(places).fill(0);
    const open = left.map((_, i) => i).filter((i) => !gone.has(i));
    for (let i = 0; i < Math.min(b.total - b.low, open.length * DEEP); i++) {
        left[open[i % open.length]]++;
    }

    return { gone, left };
}

function awningGeometry(width) {
    const n = Math.ceil(width / STRIPE) + (Math.ceil(width / STRIPE) % 2);
    const cols = 6;
    const pos = [];
    const col = [];
    const index = [];
    const orange = new Color('#d9480a');
    const cream = new Color('#f4f1ec');
    for (let s = 0; s < n; s++) {
        const c = s % 2 ? cream : orange;
        for (let i = 0; i <= cols; i++) {
            const x = (s + i / cols - n / 2) * STRIPE;
            const drop = 0.13 + 0.15 * Math.sqrt(1 - ((i / cols) * 2 - 1) ** 2);
            for (const [y, z] of [[0, 0], [-0.26, 0.42], [-0.5, 0.84], [-0.72, 1.24], [-0.72 - drop * 0.5, 1.262], [-0.72 - drop, 1.262]]) {
                pos.push(x, y, z);
                c.toArray(col, col.length);
            }
            if (i < cols) {
                const a = (s * (cols + 1) + i) * 6;
                for (let k = 0; k < 5; k++) {
                    index.push(a + k, a + k + 1, a + k + 6, a + k + 6, a + k + 1, a + k + 7);
                }
            }
        }
    }
    const g = new BufferGeometry();
    g.setAttribute('position', new BufferAttribute(new Float32Array(pos), 3));
    g.setAttribute('color', new BufferAttribute(new Float32Array(col), 3));
    g.setIndex(index);
    g.computeVertexNormals();
    g.userData.rest = Float32Array.from(pos);

    return g;
}

function build({ scene, still, pointer }, first) {
    const steel = std(0xcfd6dd, 0.5, 0.25);
    const frame = std(0x3a4a63, 0.6, 0.2);
    const back = std(0x33435b, 0.9);
    const edge = std(0xf2f4f6, 0.6);
    const card = new MeshBasicMaterial({ color: 0xffd23f, toneMapped: false });
    const print = new MeshBasicMaterial({ color: 0x2a2208, toneMapped: false });
    const pack = std(0xffffff, 0.52, 0.02, { vertexColors: true });
    const cloth = std(0xffffff, 0.85, 0, { vertexColors: true, side: DoubleSide });

    const wall = new Mesh(new PlaneGeometry(200, 80), std(0x26344a, 0.95));
    wall.position.z = -DEPTH - 0.05;
    wall.receiveShadow = true;
    scene.add(wall);

    const shapes = new Map();
    const shape = (kind, i) => {
        const key = kind + i;
        if (!shapes.has(key)) {
            shapes.set(key, (KINDS[kind] ?? KINDS.box)[i]());
        }

        return shapes.get(key);
    };

    const camera = new PerspectiveCamera(20, 1, 0.1, 160);
    const aim = new Vector3();
    const home = new Vector3();
    const racks = new Group();
    scene.add(racks);
    let awning = null;
    let things = [];
    let meshes = [];
    let tickets = [];
    let size = [1, 1];
    let rtl = true;
    let focused = null;
    let state = first;
    let clock = 0;
    let fresh = true;

    const m = new Matrix4();
    const q = new Quaternion();
    const up = new Vector3(0, 1, 0);
    const p = new Vector3();
    const s = new Vector3();

    function furnish() {
        racks.traverse((o) => !shapes.has(o.userData.shape) && o.geometry?.dispose());
        racks.clear();
        meshes = [];
        tickets = [];
        const before = new Map(things.map((t) => [t.key, t.size]));
        things = [];
        const { bays } = state;
        const n = bays.length;
        const [w, h] = size;
        const aspect = w / h;
        const rows = aspect < 1.9 && n > 4 ? 2 : 1;
        const per = Math.ceil(n / rows);
        const tall = rows * UNIT + AWNING + 0.15;
        const bay = Math.min(3.2, Math.max(1.5, (tall * 1.28 * aspect) / per)); // the bays fill the wall, so each one stands above its cell
        const wide = Math.max(per * bay, tall * aspect);
        const high = wide / aspect;
        const byShape = new Map();

        bays.forEach((b, i) => {
            const r = Math.floor(i / per);
            const inRow = Math.min(per, n - r * per);
            const cx = (rtl ? -1 : 1) * ((i % per) - (inRow - 1) / 2) * bay;
            const floor = (rows - 1 - r) * UNIT;
            const g = new Group();
            g.position.set(cx, floor, 0);
            const plate = new Mesh(new PlaneGeometry(bay, UNIT), back);
            plate.position.set(0, UNIT / 2, -DEPTH);
            plate.receiveShadow = true;
            g.add(plate);
            for (const side of [-1, 1]) {
                const post = new Mesh(new BoxGeometry(0.045, UNIT, DEPTH), frame);
                post.position.set((side * bay) / 2, UNIT / 2, -DEPTH / 2);
                post.castShadow = post.receiveShadow = true;
                g.add(post);
            }
            const cols = Math.min(Math.floor((bay - 0.1) / 0.345), Math.max(2, Math.ceil(b.total / SHELVES)));
            const step = (bay - 0.12) / cols;
            const grow = Math.min(1.3, step / 0.35);
            for (let k = 0; k < SHELVES; k++) {
                const board = new Mesh(new BoxGeometry(bay - 0.045, 0.045, DEPTH), steel);
                board.position.set(0, FOOT + k * PITCH - 0.0225, -DEPTH / 2);
                board.castShadow = board.receiveShadow = true;
                const lip = new Mesh(new BoxGeometry(bay - 0.045, 0.1, 0.02), edge);
                lip.position.set(0, FOOT + k * PITCH - 0.05, 0.012);
                g.add(board, lip);
            }
            const kick = new Mesh(new BoxGeometry(bay, FOOT - 0.1, 0.04), frame);
            kick.position.set(0, (FOOT - 0.1) / 2, -0.06);
            g.add(kick);
            racks.add(g);

            const { gone, left } = stock(b, cols);
            const kind = KINDS[b.kind] ? b.kind : 'box';
            left.forEach((count, place) => {
                const x = cx + ((place % cols) - (cols - 1) / 2) * step;
                const y = floor + FOOT + Math.floor(place / cols) * PITCH;
                if (gone.has(place)) {
                    const t = new Group();
                    const face = new Mesh(new BoxGeometry(0.27, 0.19, 0.012), card);
                    face.position.y = -0.095;
                    const line = new Mesh(new PlaneGeometry(0.17, 0.028), print);
                    line.position.set(0, -0.07, 0.008);
                    const line2 = new Mesh(new PlaneGeometry(0.1, 0.02), print);
                    line2.position.set(0, -0.125, 0.008);
                    t.add(face, line, line2);
                    t.position.set(x, y + 0.012, 0.045);
                    t.userData = { bay: String(b.id), phase: x * 1.7 };
                    racks.add(t);
                    tickets.push(t);

                    return;
                }
                const variant = (place * 5 + i * 2 + Math.floor(place / 3)) % 3;
                for (let d = 0; d < count; d++) {
                    const key = `${b.id}|${place}|${d}`;
                    const id = kind + variant;
                    if (!byShape.has(id)) {
                        byShape.set(id, { kind, variant, list: [] });
                    }
                    const thing = {
                        key, bay: String(b.id), x, y, z: -0.17 - d * 0.265, grow, turn: ((place * 37 + d * 11) % 9 - 4) * 0.022,
                        size: still ? 1 : (before.get(key) ?? 0), wait: fresh ? 0.25 + (per - 1 - (i % per)) * 0.05 + Math.floor(place / cols) * 0.12 + d * 0.05 : 0, lift: 0,
                    };
                    byShape.get(id).list.push(thing);
                    things.push(thing);
                }
            });
        });
        for (const [id, { kind, variant, list }] of byShape) {
            const mesh = new InstancedMesh(shape(kind, variant), pack, list.length);
            mesh.userData = { shape: id, list };
            mesh.castShadow = mesh.receiveShadow = true;
            mesh.frustumCulled = false;
            racks.add(mesh);
            meshes.push(mesh);
        }
        if (awning) {
            scene.remove(awning);
            awning.geometry.dispose();
        }
        awning = new Mesh(awningGeometry(wide * 1.12), cloth);
        awning.castShadow = awning.receiveShadow = true;
        awning.position.set(0, rows * UNIT + AWNING - 0.12, -0.42);
        scene.add(awning);

        const d = high / (2 * Math.tan((camera.fov * Math.PI) / 360));
        aim.set(0, high / 2 - 0.02, 0);
        home.set(0, aim.y + d * 0.03, d);
        camera.aspect = aspect;
        camera.updateProjectionMatrix();
        clock = 0;
        fresh = false;
        stand(0, true);
    }

    /** Things walk onto the shelf once, then only the touched bay moves. */
    function stand(dt, force) {
        clock += dt;
        for (const mesh of meshes) {
            let moved = force;
            mesh.userData.list.forEach((t, i) => {
                const goal = clock >= t.wait || still ? 1 : 0;
                const lift = t.bay === focused ? 1 : 0;
                if (!force && Math.abs(goal - t.size) < 0.002 && Math.abs(lift - t.lift) < 0.002) {
                    return;
                }
                t.size += still ? goal - t.size : (goal - t.size) * Math.min(1, dt * 9);
                t.lift += still ? lift - t.lift : (lift - t.lift) * Math.min(1, dt * 8);
                moved = true;
                p.set(t.x, t.y + (1 - t.size) * 0.1, t.z + t.lift * 0.09);
                q.setFromAxisAngle(up, t.turn * (1 - t.lift));
                s.setScalar(Math.max(0.001, t.size) * t.grow);
                mesh.setMatrixAt(i, m.compose(p, q, s));
            });
            if (moved) {
                mesh.instanceMatrix.needsUpdate = true;
            }
        }
    }

    function breeze(t) {
        const a = awning.geometry.attributes.position;
        const { rest } = awning.geometry.userData;
        for (let i = 0; i < a.count; i++) {
            const x = rest[i * 3];
            const fall = i % 6;
            const wave = Math.sin(x * 1.5 + t * 1.5) * 0.6 + Math.sin(x * 3.7 - t * 2.3) * 0.4;
            a.setZ(i, rest[i * 3 + 2] + (fall > 3 ? wave * 0.045 * (fall - 3) : 0));
            a.setY(i, rest[i * 3 + 1] + (fall > 0 ? wave * 0.012 : 0));
        }
        a.needsUpdate = true;
        awning.geometry.computeVertexNormals();
    }

    return {
        camera,
        update(next) {
            state = next;
            furnish();
        },
        focus(id) {
            focused = id;
        },
        resize(w, h, right) {
            size = [w, h];
            rtl = right;
            furnish();
        },
        frame(dt, t) {
            stand(dt, false);
            if (!still) {
                breeze(t);
                tickets.forEach((c) => {
                    c.rotation.x = Math.sin(t * 1.7 + c.userData.phase) * 0.05 - (c.userData.bay === focused ? 0.22 : 0);
                });
            }
            camera.position.set(home.x + (still ? 0 : pointer.x * 0.9), home.y - (still ? 0 : pointer.y * 0.4), home.z);
            camera.lookAt(aim);
        },
    };
}

run(build, { sky: 0xf3f6fa, floor: 0x46556d, fill: 0.8, key: 0xfff4e6, power: 2.1, from: [-6, 8, 15], reach: 15, exposure: 0.92, environment: 0.35 });

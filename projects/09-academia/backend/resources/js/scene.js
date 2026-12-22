/**
 * The halls of the centre, cut open at the front, each one right above its own numbers in the page.
 *
 * What stands for what:
 *   an indigo chair      a student who is enrolled in the group of this session
 *   a pale chair         a free place
 *   an amber person      a student whose attendance is registered, while the session is open
 *   an amber chair       the student was here; the session is over
 *   the screen           the attendance code. Its tiles turn over like the real code, which changes every 30 seconds
 *   a dim hall           no session is open in it
 *
 * The login page shows one hall from the back row: the code turns over and the seats fill up.
 */
import { BoxGeometry, BufferAttribute, BufferGeometry, CapsuleGeometry, Color, CylinderGeometry, Group, InstancedMesh, Mesh, Object3D, PerspectiveCamera, SphereGeometry, Vector3 } from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { run, seeded, std } from './scene-kit.js';

const WIDTH = 30;
const DEPTH = 8.4;
const WALL = 3.5;
const C = {
    here: '#f59e0b', enrolled: '#4a44ad', free: '#c4c2d6', steel: '#8e8ca6', wall: '#e9e7f2', skirting: '#bdbad4', floor: '#d6b386', seam: '#c19c6e', wood: '#a87b4e', dark: '#201e3f', tile: '#fbfaf6',
    door: '#6b66b5', coach: '#f4f2ea', glass: '#b9d3e6', slab: '#4d489a',
};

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
const soft = (w, h, d, x, y, z, r = 0.06) => new RoundedBoxGeometry(w, h, d, 2, r).translate(x, y + h / 2, z);
const rod = (r, h, x, y, z) => new CylinderGeometry(r, r, h, 8).translate(x, y + h / 2, z);

/** A chair that faces the screen (−z). White, so that every instance can take its own colour. */
const chair = () => paintAll([
    [soft(0.62, 0.1, 0.58, 0, 0.42, 0), '#fff'], [soft(0.62, 0.52, 0.09, 0, 0.62, 0.29), '#fff'],
    ...[[-0.25, -0.22], [0.25, -0.22], [-0.25, 0.27], [0.25, 0.27]].map(([x, z]) => [rod(0.026, 0.44, x, 0, z), '#9a98ad']),
]);
/** A person as a game piece: enough to be counted, nobody in particular. */
const person = () => mergeGeometries([new CapsuleGeometry(0.235, 0.36, 5, 16).translate(0, 0.93, 0.02), new SphereGeometry(0.2, 18, 14).translate(0, 1.5, -0.01)].map((g) => g.toNonIndexed()));

/** The attendance code as a wall of tiles with a light and a dark side. Decoration: it cannot be scanned. */
function codeWall(size, cells, seed) {
    const pitch = size / cells;
    const geometry = new BoxGeometry(pitch * 0.96, pitch * 0.96, pitch * 0.22).toNonIndexed();
    const colors = new Float32Array(geometry.attributes.position.count * 3);
    const normal = geometry.attributes.normal;
    const light = new Color(C.tile);
    const dark = new Color(C.dark);
    for (let i = 0; i < normal.count; i++) {
        (normal.getZ(i) < -0.5 ? dark : light).toArray(colors, i * 3);
    }
    geometry.setAttribute('color', new BufferAttribute(colors, 3));
    const mesh = new InstancedMesh(geometry, std(0xffffff, 0.55, 0, { vertexColors: true, emissive: 0xffffff, emissiveIntensity: 0 }), cells * cells);
    const rnd = seeded(seed);
    const eye = (x, y) => {
        for (const [ex, ey] of [[0, 0], [cells - 7, 0], [0, cells - 7]]) {
            const dx = x - ex;
            const dy = y - ey;
            if (dx >= -1 && dx <= 7 && dy >= -1 && dy <= 7) {
                return dx >= 0 && dx <= 6 && dy >= 0 && dy <= 6 && (dx % 6 === 0 || dy % 6 === 0 || (dx > 1 && dx < 5 && dy > 1 && dy < 5));
            }
        }

        return null;
    };
    const pose = new Object3D();
    const tiles = Array.from({ length: cells * cells }, (_, i) => {
        const x = i % cells;
        const y = Math.floor(i / cells);
        const fixed = eye(x, y);

        return { x, y, fixed, dark: fixed ?? rnd() > 0.52, turn: 0, wait: 0 };
    });
    const place = (t, i) => {
        pose.position.set((t.x - (cells - 1) / 2) * pitch, ((cells - 1) / 2 - t.y) * pitch, Math.sin(t.turn) * pitch * 0.5);
        pose.rotation.set(0, t.turn, 0);
        pose.updateMatrix();
        mesh.setMatrixAt(i, pose.matrix);
    };
    tiles.forEach((t, i) => {
        t.turn = t.dark ? Math.PI : 0;
        place(t, i);
    });

    return {
        mesh,
        next() {
            for (const t of tiles) {
                if (t.fixed === null) {
                    t.dark = rnd() > 0.52;
                }
                t.wait = (t.x + t.y) * 0.022 + rnd() * 0.08;
            }
        },
        frame(dt) {
            let moved = false;
            tiles.forEach((t, i) => {
                const to = t.dark ? Math.PI : 0;
                if (t.turn === to) {
                    return;
                }
                if ((t.wait -= dt) > 0) {
                    return;
                }
                t.turn = to > t.turn ? Math.min(to, t.turn + dt * 7) : Math.max(to, t.turn - dt * 7);
                place(t, i);
                moved = true;
            });
            mesh.instanceMatrix.needsUpdate ||= moved;
        },
    };
}

/** People who sit down one after another. */
function crowd(max, material) {
    const mesh = new InstancedMesh(person(), material, Math.max(1, max));
    mesh.castShadow = mesh.receiveShadow = true;
    mesh.frustumCulled = false;
    const pose = new Object3D();
    const folk = [];

    return {
        mesh,
        folk,
        frame(dt, t, lively, still) {
            mesh.count = folk.length;
            folk.forEach((f, i) => {
                f.age += dt;
                const k = still ? 1 : Math.min(1, Math.max(0, f.age / 0.5));
                const drop = (1 - k) ** 2;
                pose.position.set(f.x, drop * 1.5 + (lively && !still ? Math.max(0, Math.sin(t * 4 + i * 1.7)) * 0.07 : 0), f.z);
                pose.rotation.set(0, still ? f.turn : f.turn + Math.sin(t * 0.5 + i * 2.1) * 0.1, 0);
                pose.scale.setScalar(k ? f.scale * (0.6 + 0.4 * k) : 0.0001);
                pose.updateMatrix();
                mesh.setMatrixAt(i, pose.matrix);
            });
            mesh.instanceMatrix.needsUpdate = true;
        },
    };
}

/* ───────── The halls of today ───────── */
function halls({ scene, still }, first) {
    const table = new Group();
    scene.add(table);
    const chairShape = chair();
    const amber = std(C.here, 0.62);
    let rooms = [];
    let focused = null;
    let rtl = true;
    let walk = 0;

    const put = (parent, geometry, material) => {
        const m = new Mesh(geometry, material);
        m.castShadow = m.receiveShadow = true;
        parent.add(m);

        return m;
    };

    function hall(r, S, seed) {
        const g = new Group();
        const open = r.status === 'open';
        const paintwork = std(open ? 0xffffff : 0xa19fc4, 0.85, 0, { vertexColors: true });
        const inner = S - 0.3;
        const planks = [];
        for (let x = -inner / 2 + 0.9; x < inner / 2; x += 0.9) {
            planks.push([box(0.025, 0.012, DEPTH - 0.2, x, 0, 0), C.seam]);
        }
        const side = inner / 2;
        put(g, paintAll([
            [box(S, 0.3, DEPTH + 0.3, 0, -0.31, 0), C.slab], [box(inner, 0.02, DEPTH, 0, -0.012, 0), C.floor], ...planks,
            [box(S, WALL, 0.15, 0, 0, -DEPTH / 2), C.wall], [box(inner, 0.22, 0.05, 0, 0, -DEPTH / 2 + 0.1), C.skirting],
            [box(0.15, WALL, DEPTH * 0.62, -side, 0, -DEPTH * 0.19), C.wall], [box(0.15, WALL, DEPTH * 0.62, side, 0, -DEPTH * 0.19), C.wall],
            // the lecturer's side: a desk, the door
            [soft(1.5, 0.09, 0.7, side - 1.5, 0.78, -DEPTH / 2 + 1.15, 0.03), C.wood], [box(0.08, 0.78, 0.6, side - 2.15, 0, -DEPTH / 2 + 1.15), C.wood], [box(0.08, 0.78, 0.6, side - 0.85, 0, -DEPTH / 2 + 1.15), C.wood],
            [soft(0.5, 0.03, 0.34, side - 1.5, 0.87, -DEPTH / 2 + 1.12, 0.01), C.dark],
            [box(1.05, 2.3, 0.06, -side + 0.95, 0, -DEPTH / 2 + 0.09), C.door], [box(0.05, 0.3, 0.08, -side + 1.32, 1, -DEPTH / 2 + 0.13), C.free],
        ]), paintwork);

        // The screen hangs in the middle of the back wall.
        const size = Math.min(2.7, S * 0.3);
        const board = put(g, paintAll([[box(size + 1.3, size + 0.22, 0.08, 0, 0, 0), C.dark]]), std(0xffffff, 0.5, 0.1, { vertexColors: true }));
        board.position.set(0, WALL - size - 0.32, -DEPTH / 2 + 0.12);
        let code = null;
        if (open) {
            code = codeWall(size, 21, seed);
            code.mesh.material.emissiveIntensity = 0;
            code.mesh.position.set(0, WALL - size / 2 - 0.21, -DEPTH / 2 + 0.24);
            g.add(code.mesh);
            const coach = put(g, person(), std(C.coach, 0.7));
            coach.position.set(side - 2.9, 0, -DEPTH / 2 + 1.3);
            coach.scale.setScalar(1.12);
            coach.rotation.y = Math.PI;
        }

        // Seats: as many columns as fit beside an aisle, all of them behind the first row.
        const total = Math.max(r.cap, r.enrolled);
        let k = 1.14;
        let cols = 1;
        const room = DEPTH - 2.75;
        for (; k > 0.55; k -= 0.04) {
            cols = Math.min(10, Math.floor((inner - 1.1) / (0.98 * k)));
            if (Math.ceil(total / cols) * 1.18 * k <= room) {
                break;
            }
        }
        const rows = Math.ceil(total / cols);
        const seat = (i) => {
            const row = Math.floor(i / cols);
            const inRow = Math.min(cols, total - row * cols);
            const c = i % cols;
            const x = (c - (inRow - 1) / 2) * 0.98 * k + (inRow > 3 ? (c < inRow / 2 ? -0.3 : 0.3) : 0);

            return { x, z: DEPTH / 2 - 0.55 * k - (rows - 1 - row) * 1.18 * k - (room - rows * 1.18 * k) * 0.35 };
        };
        const chairs = new InstancedMesh(chairShape, paintwork, Math.max(1, total));
        chairs.count = total;
        chairs.castShadow = chairs.receiveShadow = true;
        // The order in which people sit: from the middle outwards, front rows first, with a little disorder.
        const rnd = seeded(seed + 5);
        const order = Array.from({ length: r.enrolled }, (_, i) => i).sort((a, b) => rank(a) - rank(b));
        function rank(i) {
            return ((i * 7919 + seed * 31) % 97) / 97 + Math.floor(i / cols) * 0.12;
        }
        const was = new Set(r.status === 'closed' ? order.slice(0, r.present) : []);
        const pose = new Object3D();
        for (let i = 0; i < total; i++) {
            const at = seat(i);
            pose.position.set(at.x, 0, at.z);
            pose.rotation.y = (rnd() - 0.5) * 0.14;
            pose.scale.setScalar(k);
            pose.updateMatrix();
            chairs.setMatrixAt(i, pose.matrix);
            chairs.setColorAt(i, new Color(was.has(i) ? C.here : i < r.enrolled && r.status !== 'none' ? C.enrolled : C.free));
        }
        g.add(chairs);
        const people = crowd(r.enrolled, amber);
        g.add(people.mesh);
        table.add(g);

        return { g, r, code, people, order, seat, k, wait: 3 + seed % 4 };
    }

    /** Lets everybody who is present and not yet seated sit down. */
    function seatAll(room, from) {
        const n = room.r.status === 'open' ? room.r.present : 0;
        for (let i = room.people.folk.length; i < n; i++) {
            const at = room.seat(room.order[i]);
            room.people.folk.push({ ...at, z: at.z - 0.02, scale: room.k, turn: 0, age: -(from + (i - room.people.folk.length) * 0.09 + i * 0.03) });
        }
    }
    const shape = (list) => JSON.stringify(list.map((r) => [r.id, r.cap, r.enrolled, r.status, r.status === 'closed' ? r.present : 0]));
    let now = '';
    function arrange() {
        rooms.forEach((h, i) => h.g.position.set((i + 0.5 - rooms.length / 2) * (WIDTH / rooms.length) * (rtl ? -1 : 1), 0, 0));
    }
    function show(list) {
        if (now !== shape(list) || rooms.some((h, i) => h.people.folk.length > list[i].present)) {
            rooms.forEach((h) => table.remove(h.g));
            rooms = list.map((r, i) => hall(r, WIDTH / list.length, 11 + i * 13));
            now = shape(list);
            arrange();
        }
        rooms.forEach((h, i) => {
            h.r = list[i];
            seatAll(h, 0.3);
        });
    }
    show(first);

    const camera = new PerspectiveCamera(17, 1, 0.1, 300);
    const aim = new Vector3();
    const home = new Vector3();

    return {
        camera,
        update: show,
        focus(id) {
            focused = id;
        },
        resize(w, h, right) {
            rtl = right;
            arrange();
            const aspect = w / h;
            camera.aspect = aspect;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const tilt = 0.64;
            const near = Math.max(aspect, 2.6);
            walk = ((WIDTH + 0.4) * (1 - aspect / near)) / 2;
            // The front edge of the floor is as wide as the row of numbers under it.
            const edge = 0.9 * tan;
            const reach = Math.sin(tilt) + edge * Math.cos(tilt);
            const d = ((WIDTH + 0.4) / (2 * tan * near)) * (reach / Math.sin(tilt));
            aim.set(0, 0, DEPTH / 2 + 0.15 - (d * edge) / reach);
            home.set(0, d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.position.copy(home);
            camera.lookAt(aim);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            camera.position.x = still ? 0 : Math.cos(t * 0.14) * walk;
            for (const h of rooms) {
                h.people.frame(dt, t, h.r.id === Number(focused) && focused !== null, still);
                if (h.code && !still) {
                    if ((h.wait -= dt) < 0) {
                        h.code.next();
                        h.wait = 6;
                    }
                    h.code.frame(dt);
                }
            }
        },
    };
}

/* ───────── Login: one hall from the back row ───────── */
function hero({ scene, still, pointer }) {
    const world = new Group();
    scene.add(world);
    const paintwork = std(0xffffff, 0.85, 0, { vertexColors: true });
    const put = (geometry, material = paintwork) => {
        const m = new Mesh(geometry, material);
        m.castShadow = m.receiveShadow = true;
        world.add(m);

        return m;
    };
    const back = -5;
    const planks = [];
    for (let x = -20; x < 20; x += 0.95) {
        planks.push([box(0.028, 0.012, 26, x, 0, 6), C.seam]);
    }
    put(paintAll([[box(44, 0.3, 26, 0, -0.31, 6), C.floor], ...planks]));
    put(paintAll([[box(44, 16, 0.3, 0, 0, back - 0.2), '#3f3a93'], [box(44, 0.3, 0.1, 0, 0, back), '#2b2769']]));
    const size = 6.6;
    const frame = put(paintAll([[soft(size + 0.7, size + 0.7, 0.25, 0, 0, 0, 0.08), C.dark]]));
    frame.position.set(0, 1.55, back + 0.1);
    const code = codeWall(size, 25, 77);
    code.mesh.position.set(0, 1.9 + size / 2, back + 0.36);
    code.mesh.castShadow = true;
    world.add(code.mesh);

    const spots = [];
    for (let row = 0; row < 4; row++) {
        for (let i = 0; i < 7; i++) {
            spots.push({ x: (i - 3) * 1.12 + (i < 3 ? -0.35 : i > 3 ? 0.35 : 0) + (row % 2 ? 0.16 : 0), z: -0.9 + row * 1.45 });
        }
    }
    const chairs = new InstancedMesh(chair(), paintwork, spots.length);
    chairs.castShadow = chairs.receiveShadow = true;
    const pose = new Object3D();
    spots.forEach((s, i) => {
        pose.position.set(s.x, 0, s.z);
        pose.scale.setScalar(1.18);
        pose.updateMatrix();
        chairs.setMatrixAt(i, pose.matrix);
        chairs.setColorAt(i, new Color(C.enrolled).lerp(new Color('#ffffff'), 0.14));
    });
    world.add(chairs);
    const people = crowd(spots.length, std(C.here, 0.62));
    world.add(people.mesh);
    const order = spots.map((_, i) => i).sort((a, b) => ((a * 37 + 5) % 29) - ((b * 37 + 5) % 29));
    const add = (n) => {
        for (let i = 0; i < n && people.folk.length < spots.length - 4; i++) {
            people.folk.push({ ...spots[order[people.folk.length]], scale: 1.18, turn: 0, age: -0.9 - i * 0.22 });
        }
    };
    add(still ? 17 : 9);

    const camera = new PerspectiveCamera(30, 1, 0.1, 200);
    let wait = 2.5;
    let hold = 0;

    return {
        camera,
        update() {},
        focus() {},
        resize(w, h, rtl) {
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const d = Math.max(13.2 / (2 * tan), 9.6 / (2 * tan * camera.aspect));
            camera.position.set((rtl ? 0.3 : -0.3) * d, 4 + d * 0.3, back + d * 0.93);
            camera.lookAt(0, camera.aspect < 1.2 ? 4.1 : 3.9, back + 1.5);
            // On a phone the sentence sits above the screen, not on it.
            if (h < 320) {
                camera.setViewOffset(w, h, 0, -40, w, h);
            } else {
                camera.clearViewOffset();
            }
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            world.rotation.y = still ? 0 : Math.sin(t * 0.2) * 0.05 + pointer.x * 0.04;
            people.frame(dt, t, false, still);
            if (still) {
                return;
            }
            if ((wait -= dt) < 0) {
                code.next();
                wait = 5;
                if (people.folk.length < spots.length - 4) {
                    add(4);
                } else if (++hold > 2) {
                    people.folk.length = 0;
                    hold = 0;
                    add(5);
                }
            }
            code.frame(dt);
        },
    };
}

run((stage, state) => (state.hero ? hero(stage) : halls(stage, state)), { sky: 0xf0eeff, floor: 0x6d5a4a, fill: 0.75, key: 0xfff3e0, power: 2.2, from: [-10, 17, 11], reach: 18, exposure: 1.05, environment: 0.38 });

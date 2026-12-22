/**
 * The day at the door, as weight.
 *
 * What stands for what:
 *   a peg                an hour the gym is open, right above its own number in the page
 *   a black plate        a member who came in during that hour
 *   a lime plate         a member who came in during the hour that is running now
 *   the white crossbar   how many come in an ordinary hour like this one
 *   a red plate on the floor   somebody the door turned away
 *
 * The login page shows one bar being loaded.
 */
import { BoxGeometry, Color, CylinderGeometry, Group, InstancedMesh, LatheGeometry, Mesh, Object3D, PerspectiveCamera, Vector2, Vector3 } from 'three';
import { run, std } from './scene-kit.js';

const C = { rubber: '#222b26', go: '#a3e635', steel: '#c9d2cc', frame: '#eef3ef', mat: '#2f8f55', seam: '#23794a', edge: '#17552f', no: '#d8392f' };
const P = 1.7;
const R = 0.7;

/** A bumper plate lying down: thick rim, a dish, a raised hub. The steel sleeve is a mesh of its own. */
const rubber = (r, h) => new LatheGeometry([[0.2, 0], [0.97, 0], [1, 0.08], [1, 0.92], [0.97, 1], [0.76, 1], [0.7, 0.72], [0.4, 0.72], [0.36, 0.94], [0.2, 0.94]].map(([x, y]) => new Vector2(x * r, y * h)), 44);
const sleeve = (r, h) => new LatheGeometry([[0.1, 0], [0.24, 0], [0.24, 1], [0.1, 1]].map(([x, y]) => new Vector2(x * r, y * h)), 24);

function mesh(parent, geometry, material) {
    const m = new Mesh(geometry, material);
    m.castShadow = m.receiveShadow = true;
    parent.add(m);

    return m;
}

function day({ scene, still }, first) {
    const world = new Group();
    scene.add(world);
    const steel = std(C.steel, 0.32, 0.75);
    const frame = std(C.frame, 0.45, 0.1);
    let state = first;
    let rtl = true;
    let focused = null;
    let fixed = null;
    let plates = [];
    let key = '';
    let th = 0.34;
    let black;
    let hubs;
    const pose = new Object3D();
    const paint = { black: new Color(C.rubber), go: new Color(C.go), no: new Color(C.no) };
    const at = (i) => (i - (state.hours.length - 1) / 2) * P * (rtl ? -1 : 1);
    const width = () => state.hours.length * P;

    /** Everything that does not move: mats, pegs, uprights and the ordinary height of every hour. */
    function build() {
        fixed && world.remove(fixed);
        fixed = new Group();
        world.add(fixed);
        const n = state.hours.length;
        const top = Math.max(4, ...state.hours.map((h) => Math.max(h.n, h.usual)));
        th = Math.min(0.6, 6 / top);
        const H = 7;
        mesh(fixed, new BoxGeometry(width(), 0.4, 4.6).translate(0, -0.2, 0.35), std(C.mat, 0.92));
        mesh(fixed, new BoxGeometry(width(), 0.42, 0.06).translate(0, -0.22, 2.66), std(C.edge, 0.9));
        for (let i = 0; i <= n; i++) {
            const x = (i - n / 2) * P;
            if (i && i < n) {
                mesh(fixed, new BoxGeometry(0.03, 0.01, 4.6).translate(x, 0.005, 0.35), std(C.seam, 1));
            }
            const px = Math.max(-width() / 2 + 0.09, Math.min(width() / 2 - 0.09, x));
            mesh(fixed, new BoxGeometry(0.15, H, 0.15).translate(px, H / 2, -1.25), std(C.edge, 0.5, 0.2));
        }
        mesh(fixed, new BoxGeometry(width(), 0.15, 0.15).translate(0, H, -1.25), std(C.edge, 0.5, 0.2));
        state.hours.forEach((h, i) => {
            const peg = Math.max(h.n, h.usual, 2) * th + 0.75;
            mesh(fixed, new CylinderGeometry(0.085, 0.085, peg, 16).translate(at(i), peg / 2, 0), steel);
            mesh(fixed, new CylinderGeometry(0.42, 0.46, 0.07, 28).translate(at(i), 0.035, 0), steel);
            if (h.usual > 0) {
                mesh(fixed, new BoxGeometry(P - 0.15, 0.1, 0.12).translate(at(i), h.usual * th + 0.07, -1.14), frame);
            }
        });
        black && world.remove(black, hubs);
        black = new InstancedMesh(rubber(R, th * 0.94), std(0xffffff, 0.62), 900);
        hubs = new InstancedMesh(sleeve(R, th * 0.95), steel, 900);
        for (const m of [black, hubs]) {
            m.castShadow = m.receiveShadow = true;
            m.frustumCulled = false;
            world.add(m);
        }
    }
    function show(next) {
        state = next;
        const shape = JSON.stringify([rtl, state.hours.map((h) => [h.id, h.usual, Math.max(h.n, h.usual)])]);
        if (shape !== key) {
            key = shape;
            build();
        }
        const old = new Map(plates.map((p) => [p.key, p]));
        plates = [];
        let fresh = 0;
        state.hours.forEach((h, i) => {
            for (let k = 0; k < Math.min(h.n, 60); k++) {
                const id = `${h.id}/${k}`;
                const was = old.get(id);
                plates.push({ key: id, hour: h.id, i, k, kind: h.now ? 'go' : 'black', age: was ? was.age : -(old.size ? 0.3 + fresh++ * 0.12 : i * 0.05 + k * 0.05), gap: was?.gap ?? 0 });
            }
            for (let k = 0; k < Math.min(h.denied, 4); k++) {
                const id = `${h.id}/x${k}`;
                plates.push({ key: id, hour: h.id, i, k, kind: 'no', age: old.get(id)?.age ?? -0.8, gap: 0 });
            }
        });
        black.count = hubs.count = Math.min(900, plates.length);
        plates.forEach((p, j) => black.setColorAt(j, paint[p.kind]));
        if (black.instanceColor) {
            black.instanceColor.needsUpdate = true;
        }
    }
    show(first);

    const camera = new PerspectiveCamera(17, 1, 0.1, 400);

    return {
        camera,
        update: show,
        focus(id) {
            focused = id;
        },
        resize(w, h, right) {
            if (rtl !== right) {
                rtl = right;
                show(state);
            }
            const aspect = w / h;
            camera.aspect = aspect;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const tilt = 0.3;
            // The front edge of the mats is exactly as wide as the row of hours under it.
            const edge = 0.94 * tan;
            const reach = Math.sin(tilt) + edge * Math.cos(tilt);
            const d = (width() / (2 * tan * aspect)) * (reach / Math.sin(tilt));
            const aim = new Vector3(0, 0, 2.7 - (d * edge) / reach);
            camera.position.set(0, d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.lookAt(aim);
            camera.updateProjectionMatrix();
        },
        frame(dt) {
            plates.forEach((p, j) => {
                if (j >= 900) {
                    return;
                }
                p.age += dt;
                const lift = p.hour === Number(focused) && focused !== null && p.kind !== 'no' ? 0.16 : 0;
                p.gap = still ? lift : p.gap + (lift - p.gap) * Math.min(1, dt * 9);
                const k = still ? 1 : Math.max(0, Math.min(1, p.age / 0.42));
                const drop = (1 - k * k) * 4.5;
                const bounce = k === 1 && !still ? Math.max(0, Math.sin((p.age - 0.42) * 16)) * Math.exp(-(p.age - 0.42) * 9) * 0.18 : 0;
                if (p.kind === 'no') {
                    pose.position.set(at(p.i) - 0.32 + p.k * 0.24, 0.02 + p.k * 0.05, 1.75);
                    pose.rotation.set(0.12 * (p.k > 0 ? 1 : 0), 0, 0);
                    pose.scale.set(0.62, 0.62, 0.62);
                } else {
                    pose.position.set(at(p.i), 0.07 + p.k * th * (1 + p.gap) + drop + bounce, 0);
                    pose.rotation.set(0, p.k * 0.7, 0);
                    pose.scale.setScalar(1);
                }
                if (k === 0) {
                    pose.scale.setScalar(0.0001);
                }
                pose.updateMatrix();
                black.setMatrixAt(j, pose.matrix);
                hubs.setMatrixAt(j, pose.matrix);
            });
            black.instanceMatrix.needsUpdate = hubs.instanceMatrix.needsUpdate = true;
        },
    };
}

/* ───────── Login: a bar on the rack, loaded plate by plate ───────── */
function hero({ scene, still, pointer }) {
    const world = new Group();
    scene.add(world);
    const steel = std(C.steel, 0.28, 0.8);
    const paintwork = std(C.frame, 0.42, 0.12);
    mesh(world, new BoxGeometry(46, 0.4, 34).translate(0, -0.2, 0), std(C.mat, 0.92));
    for (let i = -11; i <= 11; i++) {
        mesh(world, new BoxGeometry(0.04, 0.012, 34).translate(i * 2, 0.006, 0), std(C.seam, 1));
        mesh(world, new BoxGeometry(46, 0.012, 0.04).translate(0, 0.006, i * 2), std(C.seam, 1));
    }
    const Y = 4.3;
    for (const s of [-1, 1]) {
        mesh(world, new BoxGeometry(0.34, 7.4, 0.34).translate(s * 2.1, 3.7, -0.5), paintwork);
        mesh(world, new BoxGeometry(0.34, 0.26, 4.2).translate(s * 2.1, 0.13, -0.2), paintwork);
        mesh(world, new BoxGeometry(0.4, 0.2, 0.72).translate(s * 2.1, Y - 0.24, -0.02), std(C.rubber, 0.6));
        mesh(world, new BoxGeometry(0.4, 0.42, 0.12).translate(s * 2.1, Y - 0.08, 0.3), std(C.rubber, 0.6));
        for (let y = 1; y < 7; y += 0.55) {
            mesh(world, new CylinderGeometry(0.07, 0.07, 0.02, 14).rotateX(Math.PI / 2).translate(s * 2.1, y, -0.32), std(C.rubber, 0.7));
        }
    }
    mesh(world, new BoxGeometry(4.54, 0.34, 0.34).translate(0, 7.4, -0.5), paintwork);
    mesh(world, new CylinderGeometry(0.085, 0.085, 6.2, 20).rotateZ(Math.PI / 2).translate(0, Y, 0), steel);
    for (const s of [-1, 1]) {
        mesh(world, new CylinderGeometry(0.15, 0.15, 2.7, 24).rotateZ(Math.PI / 2).translate(s * 4.3, Y, 0), steel);
        mesh(world, new CylinderGeometry(0.27, 0.27, 0.14, 28).rotateZ(Math.PI / 2).translate(s * 2.98, Y, 0), steel);
    }
    const load = [[1.55, 0.46, C.rubber], [1.55, 0.46, C.rubber], [1.55, 0.4, C.go], [1.05, 0.3, C.rubber], [0.72, 0.24, C.rubber]];
    const parts = [];
    for (const s of [-1, 1]) {
        let x = 3.08;
        load.forEach(([r, h, color], i) => {
            const g = new Group();
            mesh(g, rubber(r, h), std(color, 0.58));
            mesh(g, new LatheGeometry([[0.16, 0], [0.34, 0], [0.34, h * 1.02], [0.16, h * 1.02]].map(([a, b]) => new Vector2(a, b)), 28), steel);
            g.rotation.z = -s * Math.PI / 2;
            g.position.set(s * x, Y, 0);
            world.add(g);
            parts.push({ g, s, x, i });
            x += h + 0.03;
        });
    }
    const camera = new PerspectiveCamera(26, 1, 0.1, 200);
    const N = load.length;
    const cycle = N * 0.9 + 6 + N * 0.35 + 1;
    const ease = (v) => 1 - (1 - Math.min(1, Math.max(0, v))) ** 3;

    return {
        camera,
        update() {},
        focus() {},
        resize(w, h, rtl) {
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const d = Math.max(11.5 / (2 * tan), 11.6 / (2 * tan * camera.aspect));
            const side = rtl ? -1 : 1;
            camera.position.set(side * d * 0.52, 3.4 + d * 0.2, d * 0.84);
            camera.lookAt(0, camera.aspect < 1.2 ? 4 : 4.3, 0);
            if (h < 320) {
                camera.setViewOffset(w, h, 0, -26, w, h);
            } else {
                camera.clearViewOffset();
            }
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            world.rotation.y = still ? 0 : Math.sin(t * 0.18) * 0.07 + pointer.x * 0.05;
            const now = still ? N : (t + 2.4) % cycle;
            for (const p of parts) {
                const on = still ? 1 : ease((now - p.i * 0.9 - (p.s > 0 ? 0.25 : 0)) / 0.8);
                const off = still ? 0 : ease((now - N * 0.9 - 6 - (N - 1 - p.i) * 0.35) / 0.5);
                const k = on * (1 - off);
                p.g.visible = k > 0.01;
                p.g.position.x = p.s * (p.x + (1 - k) * 4.2);
                p.g.scale.setScalar(Math.max(0.001, Math.min(1, k * 2.4)));
            }
        },
    };
}

run((stage, state) => (state.hero ? hero(stage) : day(stage, state)), { sky: 0xf3fff6, floor: 0x2c5a3c, fill: 0.85, key: 0xfffbef, power: 2.3, from: [-9, 17, 13], reach: 19, exposure: 1.05, environment: 0.45 });
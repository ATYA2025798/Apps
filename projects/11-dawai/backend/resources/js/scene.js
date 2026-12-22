/**
 * Thirteen weeks of expiry dates, as a blister pack.
 *
 * What stands for what:
 *   a pocket            one day; a column is a week, and today is the first pocket of the first column
 *   a capsule           stock that expires on that day; the more it cost, the bigger the capsule
 *   an amber half       it expires within 30 days
 *   an empty pocket     nothing expires that day
 *
 * The columns stand right above the weekly amounts in the page. The login page shows one strip by itself.
 */
import {
    BoxGeometry, CapsuleGeometry, Color, CylinderGeometry, ExtrudeGeometry, Group, InstancedMesh, LatheGeometry, Mesh, MeshPhysicalMaterial, Object3D,
    PerspectiveCamera, PointLight, Shape, SphereGeometry, Vector2, Vector3,
} from 'three';
import { run, std } from './scene-kit.js';

const C = { foil: '#cfd8da', edge: '#aab7ba', well: '#93a3a6', white: '#fbfaf5', later: '#07564f', soon: '#f08a00', desk: '#137a72' };
const WEEKS = 13;
const DAYS = 7;
const R = 0.4;

const foil = () => std(C.foil, 0.36, 0.55);
const clear = () => new MeshPhysicalMaterial({ color: '#ffffff', roughness: 0.06, metalness: 0, transparent: true, opacity: 0.12, depthWrite: false, clearcoat: 1, clearcoatRoughness: 0.05 });

function plate(w, d, r, h) {
    const s = new Shape();
    const [x, y] = [w / 2, d / 2];
    s.moveTo(-x + r, -y).lineTo(x - r, -y).quadraticCurveTo(x, -y, x, -y + r).lineTo(x, y - r).quadraticCurveTo(x, y, x - r, y)
        .lineTo(-x + r, y).quadraticCurveTo(-x, y, -x, y - r).lineTo(-x, -y + r).quadraticCurveTo(-x, -y, -x + r, -y);

    return new ExtrudeGeometry(s, { depth: h, bevelEnabled: true, bevelThickness: 0.02, bevelSize: 0.02, bevelSegments: 2, curveSegments: 10 }).rotateX(-Math.PI / 2).translate(0, -h, 0);
}

/** The two halves of a capsule lying along x; the coloured cap is a hair wider, like a real one. */
function halves(r, len) {
    const cut = (radius, side) => {
        const pts = [];
        for (let i = 0; i <= 10; i++) {
            const a = (i / 10) * (Math.PI / 2);
            pts.push(new Vector2(Math.sin(a) * radius, len / 2 + Math.cos(a) * radius));
        }
        pts.push(new Vector2(radius, side > 0 ? -0.02 : 0));

        return new LatheGeometry(pts.reverse(), 22).rotateZ(-side * Math.PI / 2);
    };

    return [cut(r, -1), cut(r * 1.05, 1)];
}

function put(parent, geometry, material, shadow = true) {
    const m = new Mesh(geometry, material);
    m.castShadow = shadow;
    m.receiveShadow = true;
    parent.add(m);

    return m;
}

function calendar({ scene, still }, first) {
    const world = new Group();
    scene.add(world);
    put(world, plate(WEEKS, DAYS + 0.5, 0.35, 0.1), foil());
    // Perforations between weeks: this is a pack you tear a week from.
    for (let w = 1; w < WEEKS; w++) {
        put(world, new BoxGeometry(0.025, 0.012, DAYS + 0.3).translate(w - WEEKS / 2, 0.022, 0), std(C.edge, 0.7, 0.2), false);
    }
    const N = WEEKS * DAYS;
    const pose = new Object3D();
    const tint = { later: new Color(C.later), soon: new Color(C.soon) };
    const make = (geometry, material, shadow) => {
        const m = new InstancedMesh(geometry, material, N);
        m.castShadow = shadow;
        m.receiveShadow = true;
        m.frustumCulled = false;
        world.add(m);

        return m;
    };
    const wells = make(new CylinderGeometry(R, R, 0.012, 32), std(C.well, 0.55, 0.4), false);
    const [a, b] = halves(0.155, 0.2);
    const bodies = make(a, std(C.white, 0.32), true);
    const caps = make(b, std(0xffffff, 0.3), true);
    const domes = make(new SphereGeometry(R, 28, 12, 0, Math.PI * 2, 0, Math.PI / 2).scale(1, 0.8, 1), clear(), false);
    domes.renderOrder = 2;
    const shine = new PointLight(0xffffff, 16, 9, 1.8);
    scene.add(shine);

    let state = first;
    let rtl = true;
    let focused = null;
    let pills = [];
    const x = (i) => (Math.floor(i / DAYS) - (WEEKS - 1) / 2) * (rtl ? -1 : 1);
    const z = (i) => (i % DAYS) - (DAYS - 1) / 2;

    function show(next) {
        state = next;
        const top = Math.max(1, ...state.days.map((d) => d.cost));
        const old = pills;
        pills = state.days.map((d, i) => ({
            i,
            on: d.n > 0,
            size: 0.74 + 0.56 * Math.sqrt(d.cost / top),
            age: old[i]?.on ? old[i].age : -(old.length ? 0.2 : 0.2 + i * 0.013),
            lift: old[i]?.lift ?? 0,
        }));
        pills.forEach((p) => {
            caps.setColorAt(p.i, p.i <= 30 ? tint.soon : tint.later);
            pose.position.set(x(p.i), 0.026, z(p.i));
            pose.rotation.set(0, 0, 0);
            pose.scale.setScalar(1);
            pose.updateMatrix();
            wells.setMatrixAt(p.i, pose.matrix);
            domes.setMatrixAt(p.i, pose.matrix);
        });
        caps.instanceColor.needsUpdate = wells.instanceMatrix.needsUpdate = domes.instanceMatrix.needsUpdate = true;
    }
    show(first);

    const camera = new PerspectiveCamera(15, 1, 0.1, 400);

    return {
        camera,
        update: show,
        focus(id) {
            focused = id === null ? null : Number(id);
        },
        resize(w, h, right) {
            if (rtl !== right) {
                rtl = right;
                show(state);
            }
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            // The front edge of the pack is as wide as the row of weeks under it.
            const tilt = Math.min(1.25, Math.max(0.5, Math.asin(Math.min(0.95, (WEEKS / camera.aspect) / (DAYS + 1.1)))));
            const front = DAYS / 2 + 0.3;
            const edge = 0.95 * tan;
            const d = (WEEKS / (2 * tan * camera.aspect)) * (Math.sin(tilt) + edge * Math.cos(tilt)) / Math.sin(tilt);
            const aim = new Vector3(0, 0, front - (d * edge) / (Math.sin(tilt) + edge * Math.cos(tilt)));
            camera.position.set(0, d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.lookAt(aim);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            const turn = rtl ? -1 : 1;
            for (const p of pills) {
                p.age += dt;
                const up = focused !== null && focused === Math.floor(p.i / DAYS) ? 1 : 0;
                p.lift = still ? up : p.lift + (up - p.lift) * Math.min(1, dt * 8);
                const k = still ? 1 : Math.max(0, Math.min(1, p.age / 0.45));
                const s = p.on && k > 0 ? p.size : 0.0001;
                pose.position.set(x(p.i), 0.05 + 0.155 * p.size + (1 - k * k) * 2.6 + p.lift * 0.5, z(p.i));
                pose.rotation.set(0, turn * (Math.PI / 4 + (1 - k) * 2) + p.lift * turn * Math.sin(t * 1.6 + p.i) * 0.25, 0);
                pose.scale.setScalar(s);
                pose.updateMatrix();
                bodies.setMatrixAt(p.i, pose.matrix);
                caps.setMatrixAt(p.i, pose.matrix);
            }
            bodies.instanceMatrix.needsUpdate = caps.instanceMatrix.needsUpdate = true;
            // A light passing slowly over the foil, the way you tilt a pack to read the date on it.
            shine.position.set(still ? -3 : Math.sin(t * 0.22) * 7.5, 2.4, -1.5);
        },
    };
}

/* ───────── Login: one strip, its capsules leaving and returning in turn ───────── */
function strip({ scene, still, pointer }) {
    const world = new Group();
    scene.add(world);
    put(scene, new BoxGeometry(80, 0.2, 80).translate(0, -1.1, 0), std(C.desk, 0.95), false);
    const pack = new Group();
    world.add(pack);
    const [cols, rows, gap] = [5, 2, 2.15];
    put(pack, plate(cols * gap + 0.5, rows * gap + 0.5, 0.5, 0.12), foil());
    for (let c = 1; c < cols; c++) {
        put(pack, new BoxGeometry(0.03, 0.02, rows * gap + 0.2).translate((c - cols / 2) * gap, 0.025, 0), std(C.edge, 0.7, 0.2), false);
    }
    const [a, b] = halves(0.42, 0.72);
    const pills = [];
    for (let i = 0; i < cols * rows; i++) {
        const at = new Vector3(((i % cols) - (cols - 1) / 2) * gap, 0, (Math.floor(i / cols) - (rows - 1) / 2) * gap);
        put(pack, new CylinderGeometry(0.93, 0.93, 0.015, 48).translate(at.x, 0.03, at.z), std(C.well, 0.55, 0.4), false);
        const g = new Group();
        put(g, a, std(C.white, 0.3));
        put(g, b, std(i % cols === 0 ? C.soon : C.later, 0.28));
        pack.add(g);
        const dome = put(pack, new SphereGeometry(0.93, 40, 16, 0, Math.PI * 2, 0, Math.PI / 2).scale(1, 0.94, 1).translate(at.x, 0.03, at.z), clear(), false);
        dome.renderOrder = 2;
        pills.push({ g, at });
    }
    const shine = new PointLight(0xffffff, 60, 18, 1.8);
    scene.add(shine);
    const camera = new PerspectiveCamera(24, 1, 0.1, 200);
    const ease = (v) => v * v * (3 - 2 * v);

    return {
        camera,
        update() {},
        focus() {},
        resize(w, h, rtl) {
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const d = Math.max(9 / (2 * tan), 13.4 / (2 * tan * camera.aspect));
            const side = rtl ? -1 : 1;
            camera.position.set(side * d * 0.36, d * 0.7, d * 0.62);
            camera.lookAt(0, h < 320 ? 1.1 : 0.9, 0);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            pack.rotation.set(-0.06, still ? 0.12 : 0.12 + Math.sin(t * 0.2) * 0.08 + pointer.x * 0.06, 0.05);
            const span = 2.6;
            pills.forEach(({ g, at }, i) => {
                const local = still ? (i === 3 ? 0.5 : 0) : Math.min(1, (((t + 1.2 - i * 1.7) % (pills.length * 1.7)) + pills.length * 1.7) % (pills.length * 1.7) / span);
                const up = ease(1 - Math.abs(local * 2 - 1));
                g.position.set(at.x, 0.48 + up * 2.5, at.z);
                g.rotation.set(up * 0.5, Math.PI / 4 + ease(local) * Math.PI * 2, up * 0.45);
            });
            shine.position.set(still ? -4 : Math.sin(t * 0.35) * 8, 4, -2);
        },
    };
}

run((stage, state) => (state.hero ? strip(stage) : calendar(stage, state)), { sky: 0xffffff, floor: 0x3f7f79, fill: 0.45, key: 0xfffaf0, power: 1.8, from: [-7, 15, 8], reach: 11, exposure: 1.0, environment: 0.45 });

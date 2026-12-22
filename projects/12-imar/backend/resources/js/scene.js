/**
 * The neighbourhoods as an architect's model, one plot per area.
 *
 * What stands for what:
 *   a storey           one home; a building is as tall as the homes surveyed in it
 *   white card         its file is still on paper (surveyed, verified, approved or funded)
 *   an open frame      it is being built
 *   brick              it was handed over to the family
 *   (the stepped ground is only the way such models are cut, it is not data)
 *   a lit window       a family lives there now although the home is not safe
 *
 * The plots stand right above the areas in the page. The login page shows one building going up.
 */
import {
    BoxGeometry, CylinderGeometry, DoubleSide, Group, InstancedMesh, Mesh, MeshBasicMaterial, Object3D, PerspectiveCamera, PlaneGeometry,
    ShadowMaterial, Vector3,
} from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { glow, run, seeded, std } from './scene-kit.js';

const C = { card: '#f3f1ee', frame: '#8f8983', brick: '#86300f', pane: '#38130a', lit: '#fbbf24', plot: '#c6c0ba' };
const WIDTH = 12;
const DEPTH = 3.7;
const STEP = 0.085; // the ground climbs one contour layer per row, so the back rows look over the front ones

// Every storey is one unit wide, deep and high, standing on y = 0.
const box = (w, h, d, x, y, z) => new BoxGeometry(w, h, d).translate(x, y, z);
const solid = () => mergeGeometries([box(0.76, 0.9, 0.76, 0, 0.45, 0), box(0.84, 0.1, 0.84, 0, 0.95, 0)]);
const frame = () => mergeGeometries([
    box(0.84, 0.14, 0.84, 0, 0.93, 0), box(0.8, 0.06, 0.8, 0, 0.03, 0),
    ...[[-1, -1], [1, -1], [-1, 1], [1, 1]].map(([x, z]) => box(0.1, 0.9, 0.1, x * 0.33, 0.45, z * 0.33)),
]);
const panes = () => mergeGeometries([-0.2, 0.2].map((x) => new PlaneGeometry(0.17, 0.46).translate(x, 0.47, 0.384)));
const window = () => new PlaneGeometry(0.34, 0.54).translate(0, 0.47, 0.392);
const halo = () => new PlaneGeometry(1.5, 1.7).translate(0, 0.47, 0.41);

const litPane = () => new MeshBasicMaterial({ color: C.lit, toneMapped: false });
const litHalo = () => new MeshBasicMaterial({ color: '#ffb300', map: glow(), transparent: true, opacity: 0.5, depthWrite: false, toneMapped: false });
const STUFF = { w: 'card', b: 'frame', d: 'brick' };

function model({ scene, still }, first) {
    const world = new Group();
    scene.add(world);
    const camera = new PerspectiveCamera(15, 1, 0.1, 400);
    const pose = new Object3D();
    let rtl = true;
    let plots = [];
    let homes = [];
    let meshes = {};
    let focused = null;
    let age = 0;
    let moving = true;

    function show({ areas }) {
        world.children.slice().forEach((m) => {
            m.geometry.dispose();
            m.material.dispose();
            world.remove(m);
        });
        const most = Math.max(1, ...areas.map((a) => a.buildings.length));
        const width = WIDTH / Math.max(1, areas.length);
        const cols = Math.max(2, Math.round(Math.sqrt((most * width * 1.7) / DEPTH)));
        const rows = Math.ceil(most / cols);
        const pitch = (DEPTH - 0.1) / rows;
        const cell = Math.min((width * 0.9) / cols, pitch);
        const rise = Math.min(0.13, cell * 0.6);
        const slab = mergeGeometries(Array.from({ length: rows }, (_, r) => {
            const deep = DEPTH - r * pitch;

            return new BoxGeometry(width * 0.95, STEP, deep).translate(0, (r - 0.5) * STEP, -DEPTH / 2 + deep / 2);
        }));
        homes = [];
        plots = areas.map((area, n) => {
            const mesh = new Mesh(slab, std(C.plot, 0.9));
            mesh.receiveShadow = true;
            mesh.castShadow = true;
            mesh.position.x = (n - (areas.length - 1) / 2) * width * (rtl ? -1 : 1);
            world.add(mesh);
            const random = seeded(area.id * 97 + 11);
            // Tall buildings at the back and those with a lit window in front, where the window can be seen.
            const rank = (code) => (/[A-Z]/.test(code) ? 0 : 10) + code.length;
            [...area.buildings].sort((a, b) => rank(b) - rank(a)).forEach((building, i) => {
                const at = {
                    x: ((i % cols) - (cols - 1) / 2) * cell + (random() - 0.5) * cell * 0.08,
                    y: (rows - 1 - Math.floor(i / cols)) * STEP,
                    z: (Math.floor(i / cols) - (rows - 1) / 2) * pitch,
                    turn: (random() - 0.5) * 0.12,
                    wait: 0.15 + n * 0.05 + Math.floor(i / cols) * 0.05,
                };
                [...building].forEach((code, floor) => homes.push({ n, at, floor, stuff: STUFF[code.toLowerCase()], lit: code !== code.toLowerCase() }));
            });

            return { id: String(area.id), mesh, lift: 0 };
        });
        const pick = {
            card: homes.filter((h) => h.stuff === 'card'), frame: homes.filter((h) => h.stuff === 'frame'), brick: homes.filter((h) => h.stuff === 'brick'),
        };
        pick.pane = pick.brick.filter((h) => !h.lit);
        pick.lit = pick.halo = homes.filter((h) => h.lit);
        const make = {
            card: [solid(), std(C.card, 0.85)], frame: [frame(), std(C.frame, 0.9)], brick: [solid(), std(C.brick, 0.8)],
            pane: [panes(), std(C.pane, 0.35)], lit: [window(), litPane()], halo: [halo(), litHalo()],
        };
        meshes = {};
        for (const [name, list] of Object.entries(pick)) {
            const m = new InstancedMesh(...make[name], Math.max(1, list.length));
            m.count = list.length;
            m.castShadow = m.receiveShadow = ['card', 'frame', 'brick'].includes(name);
            m.frustumCulled = false;
            m.userData = { list, size: [cell, rise, cell] };
            world.add(m);
            meshes[name] = m;
        }
        moving = true;
    }

    function place() {
        for (const m of Object.values(meshes)) {
            const [w, h, d] = m.userData.size;
            m.userData.list.forEach(({ n, at, floor }, i) => {
                const k = still ? 1 : Math.max(0.001, Math.min(1, (age - at.wait) / 0.6));
                const up = 1 - (1 - k) ** 3;
                pose.position.set(plots[n].mesh.position.x + at.x, plots[n].lift + at.y + floor * h * up, at.z);
                pose.rotation.y = at.turn;
                pose.scale.set(w, h * up, d);
                pose.updateMatrix();
                m.setMatrixAt(i, pose.matrix);
            });
            m.instanceMatrix.needsUpdate = true;
        }
    }
    show(first);
    let state = first;

    return {
        camera,
        update(next) {
            state = next;
            show(next);
        },
        focus(id) {
            focused = id;
            moving = true;
        },
        resize(w, h, right) {
            if (rtl !== right) {
                rtl = right;
                show(state);
            }
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            // The front edge of the model is as wide as the row of areas under it.
            let tilt = 0.45;
            while (tilt < 1.1 && (DEPTH * Math.sin(tilt) + 1.35 * Math.cos(tilt)) * camera.aspect < WIDTH * 0.96) {
                tilt += 0.01;
            }
            const edge = 0.94 * tan;
            const d = (WIDTH / (2 * tan * camera.aspect)) * (Math.sin(tilt) + edge * Math.cos(tilt)) / Math.sin(tilt);
            const aim = new Vector3(0, 0, DEPTH / 2 - (d * edge) / (Math.sin(tilt) + edge * Math.cos(tilt)));
            camera.position.set(0, d * Math.sin(tilt), aim.z + d * Math.cos(tilt));
            camera.lookAt(aim);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            age += dt;
            if (moving) {
                moving = age < 3;
                for (const p of plots) {
                    const goal = p.id === focused ? 0.28 : 0;
                    p.lift = still ? goal : p.lift + (goal - p.lift) * Math.min(1, dt * 9);
                    moving ||= Math.abs(goal - p.lift) > 0.002;
                    p.mesh.position.y = p.lift;
                }
                place();
            }
            meshes.halo.material.opacity = still ? 0.5 : 0.48 + Math.sin(t * 1.1) * 0.12;
        },
    };
}

/* ───────── Login: one building goes up between its neighbours, frame first, then brick ───────── */
function site({ scene, still, pointer }) {
    const world = new Group();
    scene.add(world);
    const put = (geometry, material, parent = world, shadow = true) => {
        const m = new Mesh(geometry, material);
        m.castShadow = m.receiveShadow = shadow;
        parent.add(m);

        return m;
    };
    const ground = put(new PlaneGeometry(120, 120).rotateX(-Math.PI / 2).translate(0, -0.3, 0), new ShadowMaterial({ opacity: 0.28 }));
    ground.castShadow = false;
    put(new BoxGeometry(11.6, 0.3, 6.4).translate(0, -0.15, 0), std(C.plot, 0.9));
    const [W, H, D] = [2.5, 1.12, 2.3];
    const storey = (geometry, material, x, floor, z, parent = world) => {
        const m = put(geometry, material, parent);
        m.scale.set(W, H, D);
        m.position.set(x, floor * H, z);

        return m;
    };
    const flat = (geometry, material, x, floor, z) => {
        const m = storey(geometry, material, x, floor, z);
        m.castShadow = m.receiveShadow = false;

        return m;
    };
    [[-3.9, 1.5, 2], [-3.9, -1.5, 3], [3.9, -1.5, 2], [3.9, 1.5, 1]].forEach(([x, z, floors]) => {
        for (let f = 0; f < floors; f++) {
            storey(solid(), std(C.card, 0.85), x, f, z);
        }
    });
    flat(window(), litPane(), -3.9, 1, 1.5);
    const light = flat(halo(), litHalo(), -3.9, 1, 1.5);

    const FLOORS = 4;
    const floors = Array.from({ length: FLOORS }, (_, f) => ({
        frame: storey(frame(), std(C.frame, 0.9), 0, f, 0),
        brick: storey(solid(), std(C.brick, 0.8), 0, f, 0),
        pane: flat(panes(), std(C.pane, 0.35, 0, { side: DoubleSide }), 0, f, 0),
    }));

    // The crane that brings each storey.
    const steel = std('#e9e4df', 0.6, 0.2);
    const TOP = 8.1;
    put(new BoxGeometry(0.2, TOP, 0.2).translate(1.9, TOP / 2, -2.3), steel);
    const jib = new Group();
    jib.position.set(1.9, TOP, -2.3);
    world.add(jib);
    put(new BoxGeometry(5.4, 0.16, 0.16).translate(-1.6, 0, 0), steel, jib);
    put(new BoxGeometry(0.6, 0.45, 0.4).translate(0.95, -0.2, 0), std(C.frame, 0.9), jib);
    const REACH = Math.hypot(1.9, 2.3);
    const rope = put(new CylinderGeometry(0.018, 0.018, 1, 6).translate(0, -0.5, 0), steel, jib);
    rope.position.x = -REACH;
    const home = Math.atan2(2.3, 1.9); // the jib points at the building

    const camera = new PerspectiveCamera(24, 1, 0.1, 200);
    const ease = (v) => {
        const k = Math.max(0, Math.min(1, v));

        return k * k * (3 - 2 * k);
    };
    const STEP = 2.6;
    const TOTAL = FLOORS * STEP + FLOORS * 0.7 + 6;

    return {
        camera,
        update() {},
        focus() {},
        resize(w, h, rtl) {
            camera.aspect = w / h;
            const tan = Math.tan((camera.fov * Math.PI) / 360);
            const small = h < 320;
            const d = Math.max((small ? 14 : 12) / (2 * tan), 13.6 / (2 * tan * camera.aspect)); // on a phone the crane stays under the sentence
            camera.position.set((rtl ? -1 : 1) * d * 0.3, d * 0.42, d * 0.86);
            camera.lookAt(0, small ? 5 : 3.7, 0);
            camera.updateProjectionMatrix();
        },
        frame(dt, t) {
            const now = still ? FLOORS * STEP + 1.5 : (t + STEP * 1.6) % TOTAL;
            const gone = ease((now - TOTAL + 1.2) / 1.2);
            world.rotation.y = still ? 0 : pointer.x * 0.05 + Math.sin(t * 0.15) * 0.04;
            let hook = 1.2;
            let swing = 0.9;
            floors.forEach(({ frame: f, brick, pane }, i) => {
                const k = (now - i * STEP) / STEP;
                const drop = ease((k - 0.35) / 0.5);
                const turn = 1 - ease(k / 0.4);
                f.visible = k > 0 && gone < 1;
                const y = i * H + (1 - drop) * (TOP - 1.6 - H - i * H);
                if (k > 0 && k <= 1) {
                    hook = TOP - y - H;
                    swing = turn * 0.9;
                    if (k > 0.85) {
                        hook = Math.max(1.2, hook - ((k - 0.85) / 0.15) * hook);
                        swing = ((k - 0.85) / 0.15) * 0.9;
                    }
                }
                const a = Math.PI - home + turn * 0.9;
                f.position.set(1.9 + Math.cos(a) * REACH, y * (1 - gone), -2.3 + Math.sin(a) * REACH);
                f.scale.y = H * Math.max(0.001, 1 - gone);
                const wall = ease((now - FLOORS * STEP - i * 0.7) / 0.9);
                brick.visible = pane.visible = wall > 0 && gone < 1;
                brick.position.y = pane.position.y = i * H * (1 - gone);
                brick.scale.set(W * 1.01, H * Math.max(0.001, wall * (1 - gone)), D * 1.01);
                pane.scale.set(W, brick.scale.y, D * 1.02);
            });
            jib.rotation.y = home - swing;
            rope.scale.y = Math.max(0.2, hook);
            light.material.opacity = still ? 0.5 : 0.48 + Math.sin(t * 1.1) * 0.12;
        },
    };
}

run((stage, state) => (state.hero ? site(stage) : model(stage, state)), { sky: 0xffffff, floor: 0x8a5a48, fill: 0.55, key: 0xfff4e6, power: 2.1, from: [-9, 13, 9], reach: 11, exposure: 1.0, environment: 0.35 });
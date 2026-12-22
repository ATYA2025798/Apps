/**
 * The waiting hall. One door per doctor with its number box above, and the chairs in front of it.
 *
 * What stands for what:
 *   number box  the ticket in or on its way in. Coral = being called now, white = inside with the doctor, dark = nobody
 *   open door   somebody is inside
 *   pale chair  a waiting ticket, its number on the back, in serving order from the front row
 *   dark chair  a free seat
 */
import {
    BoxGeometry, ExtrudeGeometry, Group, Mesh, MeshBasicMaterial, PerspectiveCamera, PlaneGeometry, PointLight, Shape, Vector3, AdditiveBlending,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { glow, paint, run, std } from './scene-kit.js';

const BAY = 5.7;
const WALL = 16;
const PER_ROW = 5;
const MAX_ROWS = 3;
const PITCH = 0.92;
const CORAL = '#ff8a5c';
const DOOR = { w: 1.3, h: 2.35 };

/** Side profile of a moulded shell: seat, one bend, back. Extruded to the width of a person. */
function shellGeometry() {
    const s = new Shape();
    s.moveTo(-0.36, 0.42);
    s.quadraticCurveTo(-0.38, 0.47, -0.32, 0.475);
    s.lineTo(0.08, 0.43);
    s.quadraticCurveTo(0.2, 0.43, 0.225, 0.56);
    s.lineTo(0.33, 1.16);
    s.quadraticCurveTo(0.35, 1.2, 0.39, 1.17);
    s.lineTo(0.285, 0.52);
    s.quadraticCurveTo(0.25, 0.36, 0.08, 0.365);
    s.closePath();
    const g = new ExtrudeGeometry(s, { depth: 0.7, bevelEnabled: true, bevelSize: 0.018, bevelThickness: 0.035, bevelSegments: 3, curveSegments: 10 });
    g.translate(0, 0, -0.35);
    g.rotateY(-Math.PI / 2); // profile x (front to back) becomes world z

    return g;
}

const numeral = (text, color, w, h, size, ground = null) => paint(w, h, (g) => {
    if (ground) {
        g.fillStyle = ground;
        g.fillRect(0, 0, w, h);
    }
    g.fillStyle = color;
    g.font = `700 ${size}px "IBM Plex Sans Arabic", system-ui, sans-serif`;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText(text, w / 2, h / 2 + size * 0.04);
});

function build({ scene, still, pointer }, first) {
    const wall = std(0x0d3042, 0.95);
    const dado = std(0x092433, 0.9);
    const trim = std(0xb9cbd4, 0.5);
    const leaf = std(0x4f8aa5, 0.5);
    const steel = std(0xaab8bf, 0.3, 0.85);
    const casing = std(0x0a2433, 0.45, 0.3);
    const taken = std(0xe6eef1, 0.42);
    const free = std(0x215a75, 0.55);
    const shell = shellGeometry();
    const plate = new PlaneGeometry(0.6, 0.5);
    const spot = glow();
    // The consulting room: a bright window wall over a darker floor.
    const inside = paint(64, 128, (g, w, h) => {
        const fall = g.createLinearGradient(0, 0, 0, h);
        fall.addColorStop(0, '#fff7e6');
        fall.addColorStop(0.72, '#f3dfbd');
        fall.addColorStop(0.73, '#c9a77a');
        fall.addColorStop(1, '#a98455');
        g.fillStyle = fall;
        g.fillRect(0, 0, w, h);
    });

    const camera = new PerspectiveCamera(24, 1, 0.1, 80);
    const stage = new Group();
    scene.add(stage);

    const floor = new Mesh(new PlaneGeometry(90, 40), std(0x0c2937, 0.6));
    floor.rotation.x = -Math.PI / 2;
    floor.position.z = 12;
    floor.receiveShadow = true;
    scene.add(floor);

    let state = first;
    let bays = [];
    let rtl = true;
    let size = [1, 1];
    let focused = null;
    let shown = '';

    const box = (w, h, d, material, x, y, z, parent, cast = false) => {
        const m = new Mesh(new BoxGeometry(w, h, d), material);
        m.position.set(x, y, z);
        m.castShadow = cast;
        m.receiveShadow = true;
        parent.add(m);

        return m;
    };

    function makeBay(rows) {
        const g = new Group();
        const side = (BAY - DOOR.w) / 2;
        for (const s of [-1, 1]) {
            box(side, WALL, 0.2, wall, s * (DOOR.w + side) / 2, WALL / 2, -0.1, g);
            box(side, 0.95, 0.03, dado, s * (DOOR.w + side) / 2, 0.475, 0.012, g);
            box(side, 0.05, 0.06, trim, s * (DOOR.w + side) / 2, 0.97, 0.02, g);
            box(0.09, DOOR.h + 0.09, 0.3, trim, s * (DOOR.w / 2 + 0.045), (DOOR.h + 0.09) / 2, -0.03, g, true);
        }
        box(DOOR.w, WALL - DOOR.h, 0.2, wall, 0, DOOR.h + (WALL - DOOR.h) / 2, -0.1, g);
        box(DOOR.w + 0.18, 0.09, 0.3, trim, 0, DOOR.h + 0.045, -0.03, g, true);

        // The room behind the door: only its light is ever visible.
        const room = new Mesh(new PlaneGeometry(DOOR.w, DOOR.h), new MeshBasicMaterial({ map: inside }));
        room.position.set(0, DOOR.h / 2, -0.6);
        g.add(room);
        const spill = new Mesh(new PlaneGeometry(3.2, 3.4), new MeshBasicMaterial({ map: spot, color: 0xffe3b8, transparent: true, opacity: 0, blending: AdditiveBlending, depthWrite: false }));
        spill.rotation.x = -Math.PI / 2;
        spill.position.set(0, 0.012, 0.9);
        g.add(spill);

        const hinge = new Group();
        hinge.position.set(-DOOR.w / 2, 0, -0.06);
        const slab = new Mesh(new RoundedBoxGeometry(DOOR.w, DOOR.h, 0.07, 2, 0.015), leaf);
        slab.position.set(DOOR.w / 2, DOOR.h / 2, 0);
        slab.castShadow = true;
        hinge.add(slab);
        box(0.045, 0.42, 0.05, steel, DOOR.w - 0.17, 1.1, 0.07, hinge);
        box(0.3, 0.95, 0.012, std(0x8fc4d8, 0.2, 0.1), DOOR.w / 2, 1.62, 0.036, hinge);
        g.add(hinge);

        const sign = new Group();
        sign.position.set(0, DOOR.h + 0.72, 0.16);
        const body = new Mesh(new RoundedBoxGeometry(1.75, 1, 0.24, 3, 0.05), casing);
        body.castShadow = true;
        sign.add(body);
        const face = new Mesh(new PlaneGeometry(1.6, 0.85), new MeshBasicMaterial({ toneMapped: false }));
        face.position.z = 0.125;
        sign.add(face);
        g.add(sign);
        const lamp = new PointLight(CORAL, 0, 6, 1.6);
        lamp.position.set(0, DOOR.h + 0.6, 1.1);
        g.add(lamp);

        const chairs = [];
        for (let r = 0; r < rows; r++) {
            const z = 3.1 + r * 1.5;
            box(PITCH * PER_ROW - 0.15, 0.07, 0.09, steel, 0, 0.33, z, g, true);
            for (const x of [-1.6, 1.6]) {
                box(0.07, 0.32, 0.07, steel, x, 0.17, z, g, true);
                box(0.07, 0.04, 0.62, steel, x, 0.02, z, g, true);
            }
            for (let c = 0; c < PER_ROW; c++) {
                const seat = new Group();
                const s = new Mesh(shell, free);
                s.castShadow = s.receiveShadow = true;
                seat.add(s);
                const n = new Mesh(plate, new MeshBasicMaterial({ transparent: true, depthWrite: false }));
                n.position.set(0, 0.89, 0.378);
                n.rotation.x = 0.16;
                n.visible = false;
                seat.add(n);
                seat.position.set(0, 0, z);
                seat.userData = { column: c };
                g.add(seat);
                chairs.push({ seat, s, n, number: null });
            }
        }

        return { g, hinge, room, spill, sign, face, lamp, chairs, label: undefined, status: undefined, flip: 1, open: 0, called: 0 };
    }

    function dress(bay, d, instant) {
        const label = `${d.number ?? ''}|${d.status ?? ''}`;
        if (bay.label !== label) {
            bay.label = label;
            bay.status = d.status;
            bay.face.material.map?.dispose();
            bay.face.material.map = d.status === 'called'
                ? numeral(String(d.number), '#2a0d02', 320, 170, 152, CORAL)
                : numeral(d.number ? String(d.number) : '', '#f4fbff', 320, 170, 152, '#06202e');
            bay.face.material.needsUpdate = true;
            bay.flip = instant ? 1 : 0;
        }
        bay.chairs.forEach((c, i) => {
            const number = d.waiting[i] ?? null;
            if (c.number === number) {
                return;
            }
            c.number = number;
            c.s.material = number === null ? free : taken;
            c.n.visible = number !== null;
            if (number !== null) {
                c.n.material.map?.dispose();
                c.n.material.map = numeral(String(number), '#0a2a3c', 144, 120, 92);
                c.n.material.needsUpdate = true;
            }
        });
        if (instant) {
            bay.open = d.status ? 1 : 0;
            bay.called = d.status === 'called' ? 1 : 0;
        }
    }

    function place() {
        const n = bays.length;
        const dir = rtl ? -1 : 1;
        bays.forEach((bay, i) => {
            bay.g.position.x = dir * (i - (n - 1) / 2) * BAY;
            bay.chairs.forEach(({ seat }) => {
                seat.position.x = dir * (seat.userData.column - (PER_ROW - 1) / 2) * PITCH;
            });
        });
        const [w, h] = size;
        camera.aspect = w / h;
        const wide = Math.max(n * BAY * 1.2, 6 * camera.aspect);
        const half = Math.tan((camera.fov * Math.PI) / 360);
        const d = wide / (2 * half * camera.aspect);
        const pitch = 0.36;
        // Head room for the title; on tall stages the hall sits a little below the middle.
        aim.set(0, 1.95 + Math.max(0, wide / camera.aspect - 6) * 0.06, 1.8);
        home.set(0, aim.y + Math.sin(pitch) * d, aim.z + Math.cos(pitch) * d);
        camera.updateProjectionMatrix();
    }
    const aim = new Vector3();
    const home = new Vector3();

    function update(next) {
        state = next;
        const rows = Math.min(MAX_ROWS, Math.max(2, Math.ceil(Math.max(0, ...next.doctors.map((d) => d.waiting.length)) / PER_ROW)));
        const key = `${next.doctors.map((d) => d.id).join()}/${rows}`;
        const fresh = key !== shown;
        if (fresh) {
            shown = key;
            stage.clear();
            bays = next.doctors.map(() => makeBay(rows));
            bays.forEach((b) => stage.add(b.g));
            // The wall carries on past the last door.
            for (const s of [-1, 1]) {
                const x = s * ((bays.length * BAY) / 2 + 15);
                box(30, WALL, 0.2, wall, x, WALL / 2, -0.1, stage);
                box(30, 0.95, 0.03, dado, x, 0.475, 0.012, stage);
                box(30, 0.05, 0.06, trim, x, 0.97, 0.02, stage);
            }
            place();
        }
        bays.forEach((b, i) => dress(b, next.doctors[i], fresh || still));
    }

    update(first);
    // Numerals are drawn on canvas: redraw once the page's own font has arrived.
    document.fonts?.load('700 40px "IBM Plex Sans Arabic"').then(() => {
        bays.forEach((b) => {
            b.label = undefined;
            b.chairs.forEach((c) => {
                c.number = undefined;
            });
        });
        bays.forEach((b, i) => dress(b, state.doctors[i], true));
    }).catch(() => {});

    const ease = (from, to, dt, speed) => from + (to - from) * Math.min(1, dt * speed);

    return {
        camera,
        update,
        focus(id) {
            focused = id;
        },
        resize(w, h, right) {
            size = [w, h];
            rtl = right;
            place();
        },
        frame(dt, t) {
            bays.forEach((b, i) => {
                const calling = b.status === 'called';
                b.open = still ? Number(Boolean(b.status)) : ease(b.open, b.status ? 1 : 0, dt, 3);
                b.called = still ? Number(calling) : ease(b.called, calling ? 1 : 0, dt, 4);
                b.flip = Math.min(1, b.flip + dt * 2.6);
                b.hinge.rotation.y = b.open * 1.05;
                b.room.visible = b.open > 0.02;
                b.spill.material.opacity = b.open * 0.4;
                b.lamp.intensity = b.called * (still ? 9 : 8 + Math.sin(t * 3.2) * 3);
                b.face.scale.y = Math.abs(Math.cos(b.flip * Math.PI)) || 0.01;
                const grow = String(state.doctors[i]?.id) === focused ? 1.1 : 1;
                const s = still ? grow : ease(b.sign.scale.x, grow, dt, 9);
                b.sign.scale.setScalar(s);
            });
            camera.position.set(home.x + (still ? 0 : pointer.x * 0.5), home.y - (still ? 0 : pointer.y * 0.25), home.z);
            camera.lookAt(aim);
        },
    };
}

run(build, { sky: 0xdfeaee, floor: 0x0c2c3d, fill: 0.9, key: 0xf3fbff, power: 2, from: [-6, 12, 11], reach: 12, exposure: 1.1, environment: 0.4 });

/**
 * The month's sponsorships as envelopes on a sorting desk. Each envelope is one paid month of one sponsorship; its pile is
 * the station it has reached. Gold appears only on envelopes whose sponsor has watched the delivery video.
 *
 * State: { stations: [n, n, n, n, n] } in journey order: to deliver, video to upload, to review, link not opened, watched.
 * Build: see docs/DESIGN.md.
 */
import {
    BoxGeometry, BufferGeometry, Float32BufferAttribute, Group, MathUtils, Mesh, PerspectiveCamera, PlaneGeometry, PointLight, ShadowMaterial,
    Vector3,
} from 'three';
import { paint, run, seeded, std } from './scene-kit.js';

const GAP = 4.2;
const THICK = 0.13;
const SIZE = [2.3, 1.5];
const SEEN = 4;
const TALLEST = 24;

const face = (seal) => paint(512, 334, (g, w, h) => {
    g.fillStyle = '#f3efe6';
    g.fillRect(0, 0, w, h);
    g.strokeStyle = 'rgba(70,80,76,.22)';
    g.lineWidth = 3;
    g.strokeRect(2, 2, w - 4, h - 4);
    // The flap folds down from the far edge.
    g.fillStyle = '#e9e4d8';
    g.beginPath();
    g.moveTo(4, 4);
    g.lineTo(w / 2, h * 0.62);
    g.lineTo(w - 4, 4);
    g.closePath();
    g.fill();
    g.stroke();
    g.fillStyle = seal;
    g.beginPath();
    g.arc(w / 2, h * 0.58, 30, 0, Math.PI * 2);
    g.fill();
    g.strokeStyle = 'rgba(255,255,255,.5)';
    g.lineWidth = 3;
    g.beginPath();
    g.arc(w / 2, h * 0.58, 21, 0, Math.PI * 2);
    g.stroke();
});

function build({ scene, still, host, pointer }, state) {
    const rtl = getComputedStyle(host).direction === 'rtl';
    const at = (s) => (s - 2) * GAP * (rtl ? -1 : 1);
    const rnd = seeded(17);

    const floor = new Mesh(new PlaneGeometry(80, 40), new ShadowMaterial({ opacity: 0.42 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    // Trays: a base plate with a raised back and sides, open towards the viewer.
    const metal = std(0x1c5a54, 0.45, 0.35);
    const lip = std(0x2b7a72, 0.4, 0.35);
    const slab = (material, [x, y, z], [w, h, d]) => {
        const m = new Mesh(new BoxGeometry(w, h, d), material);
        m.position.set(x, y, z);
        m.castShadow = m.receiveShadow = true;
        scene.add(m);
    };
    for (let s = 0; s < 5; s++) {
        slab(metal, [at(s), 0.05, 0], [2.9, 0.1, 2.05]);
        slab(lip, [at(s), 0.24, -1], [2.9, 0.34, 0.06]);
        slab(lip, [at(s) - 1.43, 0.2, -0.3], [0.06, 0.26, 1.4]);
        slab(lip, [at(s) + 1.43, 0.2, -0.3], [0.06, 0.26, 1.4]);
        if (s < 4) {
            slab(metal, [(at(s) + at(s + 1)) / 2, 0.012, 0], [GAP - 3.1, 0.02, 0.07]);
        }
    }

    const edge = std(0xe2dccd, 0.9);
    const gold = std(0xd4a72c, 0.34, 0.75, { emissive: 0x5a3f00, emissiveIntensity: 0.5 });
    const paper = [edge, edge, std(0xffffff, 0.86, 0, { map: face('#0f766e') }), edge, edge, edge];
    const seen = [gold, gold, std(0xffffff, 0.7, 0, { map: face('#d4a72c') }), gold, gold, gold];
    const shape = new BoxGeometry(SIZE[0], THICK * 0.8, SIZE[1]);

    // The open flap and the letter that rises from the last pile once a sponsor has watched.
    const opened = new Group();
    const flap = new BufferGeometry();
    flap.setAttribute('position', new Float32BufferAttribute([-SIZE[0] / 2, 0, 0, SIZE[0] / 2, 0, 0, 0, 0.92, 0], 3));
    flap.computeVertexNormals();
    const liner = gold.clone();
    liner.side = 2;
    const wing = new Mesh(flap, liner);
    wing.position.z = -SIZE[1] / 2;
    wing.castShadow = true;
    opened.add(wing);
    const warm = new PointLight(0xffd36b, 0, 6, 1.6);
    warm.position.set(0, 1.5, 0.9);
    opened.add(warm);
    scene.add(opened);

    const pool = [];
    const lift = [0, 0, 0, 0, 0];
    let hovered = null;
    let heights = [0, 0, 0, 0, 0];
    let clock = 0;

    function assign(counts) {
        const unit = Math.max(1, Math.ceil(Math.max(...counts) / TALLEST));
        heights = counts.map((n) => Math.ceil(n / unit));
        const slots = heights.flatMap((n, s) => Array.from({ length: n }, (_, level) => ({ s, level })));
        slots.forEach((slot, i) => {
            let e = pool[i];
            if (!e) {
                const mesh = new Mesh(shape, paper);
                mesh.castShadow = mesh.receiveShadow = true;
                mesh.visible = false;
                scene.add(mesh);
                e = pool[i] = { mesh, slot: null };
            }
            const to = new Vector3(at(slot.s) + (rnd() - 0.5) * 0.14, 0.17 + slot.level * THICK, (rnd() - 0.5) * 0.12);
            const fresh = !e.slot;
            const same = e.slot && e.slot.s === slot.s && e.slot.level === slot.level;
            if (same) {
                return;
            }
            Object.assign(e, {
                slot, to, from: fresh ? to.clone().add(new Vector3(0, 3.4, 0)) : e.mesh.position.clone(), turn: (rnd() - 0.5) * 0.13,
                start: clock + (fresh ? 0.25 + i * 0.022 : (i % 14) * 0.03), arc: fresh ? 0 : 1.6,
            });
        });
        pool.slice(slots.length).forEach((e) => {
            e.slot = null;
            e.mesh.visible = false;
        });
    }
    assign(state.stations);

    const camera = new PerspectiveCamera(19, 1, 1, 120);
    const target = new Vector3(0, 1.15, 0);
    let distance = 40;
    let sway = 0;
    let angle = 0; // a tall stage (login) looks along the desk instead of straight at it

    return {
        camera,
        resize(w, h) {
            camera.aspect = w / h;
            const wide = (GAP * 5) / (2 * Math.tan(MathUtils.degToRad(camera.fov / 2)) * camera.aspect);
            const tall = camera.aspect < 1.5;
            angle = tall ? (rtl ? 0.62 : -0.62) : 0;
            distance = Math.max(tall ? wide * 0.7 : wide, 17);
            target.y = Math.min(1.5, 1.15 * Math.max(1, wide / 34));
            camera.updateProjectionMatrix();
        },
        update(next) {
            assign(next.stations);
        },
        focus(id) {
            hovered = id === null ? null : Number(id);
        },
        frame(dt, t) {
            clock = t;
            for (let s = 0; s < 5; s++) {
                lift[s] = still ? 0 : MathUtils.damp(lift[s], hovered === s ? 0.09 : 0, 9, dt);
            }
            pool.forEach((e) => {
                if (!e.slot) {
                    return;
                }
                const k = still ? 1 : MathUtils.clamp((t - e.start) / 0.62, 0, 1);
                const ease = 1 - (1 - k) ** 3;
                e.mesh.visible = k > 0;
                e.mesh.position.lerpVectors(e.from, e.to, ease);
                // Hovering a station fans its pile a little, so single envelopes can be told apart.
                e.mesh.position.y += Math.sin(Math.PI * k) * e.arc + lift[e.slot.s] * e.slot.level;
                e.mesh.rotation.y = e.turn;
                e.mesh.material = e.slot.s === SEEN && k > 0.7 ? seen : paper;
            });
            const n = heights[SEEN];
            opened.visible = n > 0;
            opened.position.set(at(SEEN), 0.17 + (n - 1 + 0.45) * THICK + lift[SEEN] * (n - 1), 0);
            const last = 0.25 + pool.length * 0.022 + 0.5;
            const open = still ? 1 : MathUtils.smoothstep(t, last, last + 0.8);
            wing.rotation.x = MathUtils.lerp(Math.PI / 2, -0.32, open);
            wing.scale.setScalar(Math.max(0.001, open));
            warm.intensity = open * 9;
            sway = still ? 0 : MathUtils.damp(sway, pointer.x * 0.05, 3, dt);
            const pitch = angle ? 0.42 : 0.5;
            camera.position.set(target.x + Math.sin(angle + sway) * Math.cos(pitch) * distance, target.y + Math.sin(pitch) * distance, Math.cos(angle + sway) * Math.cos(pitch) * distance);
            camera.lookAt(target);
        },
    };
}

run(build, { sky: 0xe6fffb, floor: 0x0d3b37, fill: 0.9, key: 0xfff6e2, power: 2.4, from: [-7, 15, 9], reach: 15, exposure: 1.05, environment: 0.4 });
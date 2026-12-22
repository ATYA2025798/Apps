/**
 * The day's cooking as a serving line: a copper pot, then one table per distribution point. Every tin on a table is food
 * nobody has collected yet; when households collect, tins leave the table and the stew in the pot sinks.
 *
 * State: { level: 0..1 share of the cooked food still waiting, hot: is distribution open, points: [[allocated, waiting], …] }.
 * Build: see docs/DESIGN.md.
 */
import {
    AdditiveBlending, BoxGeometry, CircleGeometry, CylinderGeometry, Group, LatheGeometry, MathUtils, Mesh, PerspectiveCamera, PlaneGeometry, PointLight,
    ShadowMaterial, Sprite, SpriteMaterial, TorusGeometry, Vector2, Vector3,
} from 'three';
import { glow, run, seeded, std } from './scene-kit.js';

const GAP = 4.4;
const COLS = 5;
const ROWS = 3;
const LAYERS = 3;
const SLOTS = COLS * ROWS * LAYERS;
const TABLE = 0.62;

function build({ scene, still, host, pointer }, state) {
    const rtl = getComputedStyle(host).direction === 'rtl';
    const rnd = seeded(23);
    const group = new Group();
    scene.add(group);
    let count = 0;
    const at = (i) => (i - count / 2) * GAP * (rtl ? -1 : 1);

    const floor = new Mesh(new PlaneGeometry(90, 50), new ShadowMaterial({ opacity: 0.45 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    const solid = (shape, material, parent = group) => {
        const m = new Mesh(shape, material);
        m.castShadow = m.receiveShadow = true;
        parent.add(m);

        return m;
    };

    // The pot: hammered copper outside, tinned inside, on an iron ring.
    const pot = new Group();
    group.add(pot);
    const copper = std(0xc4693c, 0.3, 0.85);
    const outer = [[0.02, 0.32], [0.95, 0.32], [1.28, 0.46], [1.42, 0.78], [1.4, 1.5], [1.46, 1.86], [1.56, 1.92], [1.5, 1.97], [1.38, 1.9], [1.32, 1.5], [1.32, 0.8], [1.1, 0.5], [0.02, 0.44]];
    copper.side = 2;
    solid(new LatheGeometry(outer.map(([x, y]) => new Vector2(x, y)), 72), copper, pot);
    const iron = std(0x2b211e, 0.7, 0.5);
    for (const side of [-1, 1]) {
        const ear = solid(new TorusGeometry(0.25, 0.055, 12, 28), copper, pot);
        ear.position.set(side * 1.56, 1.5, 0);
        ear.rotation.y = 0.25 * side;
    }
    for (let i = 0; i < 3; i++) {
        const leg = solid(new CylinderGeometry(0.07, 0.09, 0.42, 12), iron, pot);
        const a = (i / 3) * Math.PI * 2 + 0.5;
        leg.position.set(Math.cos(a) * 1.02, 0.2, Math.sin(a) * 1.02);
    }
    const stewStuff = std(0xd9861c, 0.55, 0, { emissive: 0xa34c04, emissiveIntensity: 0.5 });
    const stew = solid(new CircleGeometry(1.31, 64), stewStuff, pot);
    stew.rotation.x = -Math.PI / 2;
    const bits = [];
    for (let i = 0; i < 46; i++) {
        const r = Math.sqrt(rnd()) * 1.15;
        const a = rnd() * Math.PI * 2;
        const bit = solid(new BoxGeometry(0.09 + rnd() * 0.08, 0.05, 0.08 + rnd() * 0.05), std([0xf6d79a, 0xc95a24, 0x7d9a3f, 0xf2e7cf][i % 4], 0.8), stew);
        bit.position.set(Math.cos(a) * r, Math.sin(a) * r, 0.015);
        bit.rotation.set(0, 0, rnd() * 3);
        bits.push(bit);
    }
    const flame = new PointLight(0xff8a2a, 0, 5, 1.7);
    flame.position.set(0, 0.12, 0.5);
    pot.add(flame);
    const haze = glow();
    const steam = Array.from({ length: 16 }, (_, i) => {
        const s = new Sprite(new SpriteMaterial({ map: haze, color: 0xffe9d2, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending }));
        s.userData = { offset: i / 16, x: (rnd() - 0.5) * 1.5, z: (rnd() - 0.5) * 1.1, sway: rnd() * 6 };
        pot.add(s);

        return s;
    });

    // Tables and tins.
    const steel = std(0x7d706b, 0.42, 0.7);
    const legs = std(0x4a3a34, 0.6, 0.5);
    const tinSide = std(0xd9d6d3, 0.32, 0.75);
    const lidHot = std(0xe08a0c, 0.62, 0.05, { emissive: 0x7a3c00, emissiveIntensity: 0.3 });
    const lidCold = std(0xcfc8c4, 0.75);
    const tinBody = new CylinderGeometry(0.235, 0.19, 0.15, 20);
    const tinLid = new CylinderGeometry(0.245, 0.245, 0.025, 20);
    let tables = [];
    let hovered = null;
    let level = 0;
    let goal = 0;
    let hot = false;
    let clock = 0;

    function lay(points) {
        tables.forEach((t) => group.remove(t.group));
        count = points.length;
        pot.position.x = at(0);
        const unit = Math.max(1, Math.ceil(Math.max(1, ...points.map(([all]) => all)) / SLOTS));
        tables = points.map(([all, waiting], i) => {
            const g = new Group();
            g.position.x = at(i + 1);
            group.add(g);
            const top = solid(new BoxGeometry(3.3, 0.07, 2), steel, g);
            top.position.y = TABLE;
            for (const x of [-1.5, 1.5]) {
                for (const z of [-0.88, 0.88]) {
                    const leg = solid(new BoxGeometry(0.07, TABLE, 0.07), legs, g);
                    leg.position.set(x, TABLE / 2, z);
                }
            }
            const total = Math.min(SLOTS, Math.ceil(all / unit));
            const left = all ? Math.min(total, waiting ? Math.max(1, Math.round((waiting / all) * total)) : 0) : 0;
            const tins = Array.from({ length: total }, (_, n) => {
                const tin = new Group();
                const layer = Math.floor(n / (COLS * ROWS));
                const k = n % (COLS * ROWS);
                solid(tinBody, tinSide, tin);
                tin.userData.lid = solid(tinLid, lidHot, tin);
                tin.userData.lid.position.y = 0.085;
                tin.userData.home = new Vector3(((k % COLS) - 2) * 0.6 + (rnd() - 0.5) * 0.05, TABLE + 0.115 + layer * 0.185, (Math.floor(k / COLS) - 1) * 0.58 + (rnd() - 0.5) * 0.05);
                tin.userData.lands = clock + 0.2 + i * 0.18 + n * 0.012;
                tin.userData.leaves = n >= left ? clock + 1.3 + i * 0.18 + (total - n) * 0.03 : null;
                tin.visible = false;
                g.add(tin);

                return tin;
            });

            return { group: g, tins, lift: 0 };
        });
    }

    let seen = '';
    function read(next) {
        const key = JSON.stringify(next.points);
        hot = next.hot;
        goal = next.level;
        if (key !== seen) {
            seen = key;
            lay(next.points);
        }
    }
    read(state);

    const camera = new PerspectiveCamera(19, 1, 1, 140);
    const target = new Vector3(0, 0.95, 0);
    let distance = 40;
    let sway = 0;
    let angle = 0;
    let shift = 0;

    return {
        camera,
        resize(w, h) {
            camera.aspect = w / h;
            const f = 2 * Math.tan(MathUtils.degToRad(camera.fov / 2));
            const wide = (GAP * (count + 1)) / (f * camera.aspect);
            const tall = camera.aspect < 1.5;
            // A tall stage (login) stands beside the pot and looks down the line of tables.
            angle = tall ? (rtl ? 0.72 : -0.72) : 0;
            shift = tall ? at(0) * 0.42 : 0;
            distance = tall ? Math.max(wide * 0.62, 15) : Math.max(wide, 12.5);
            target.y = tall ? 1.9 : Math.min(1.75, 1.35 * Math.max(1, distance / 22));
            camera.updateProjectionMatrix();
        },
        update: read,
        focus(id) {
            hovered = id === null ? null : Number(id);
        },
        frame(dt, t) {
            clock = t;
            level = still ? goal : MathUtils.damp(level, t < 1 ? 1 : goal, 2.2, dt);
            stew.position.y = 0.62 + level * 1.08;
            stew.scale.setScalar(level > 0.55 ? 1 : 0.995);
            stew.visible = level > 0.01;
            stewStuff.emissiveIntensity = hot ? 0.5 : 0.05;
            flame.intensity = hot ? 7 + (still ? 0 : Math.sin(t * 9) * 0.8 + Math.sin(t * 5.3) * 0.7) : 0;
            steam.forEach((s) => {
                const { offset, x, z, sway: phase } = s.userData;
                const k = still ? offset : (offset + t * 0.11) % 1;
                s.position.set(x * (1 - k * 0.3) + Math.sin(phase + t * 0.7) * 0.12 * k, stew.position.y + 0.15 + k * 2, z);
                s.scale.setScalar(0.6 + k * 1.3);
                s.material.opacity = hot ? Math.sin(Math.PI * k) * 0.085 * (0.4 + level) : 0;
            });
            tables.forEach((table, i) => {
                table.lift = still ? 0 : MathUtils.damp(table.lift, hovered === i ? 1 : 0, 9, dt);
                for (const tin of table.tins) {
                    const { home, lands, leaves, lid } = tin.userData;
                    const inn = still ? 1 : MathUtils.clamp((t - lands) / 0.45, 0, 1);
                    const out = leaves === null ? 0 : still ? 1 : MathUtils.clamp((t - leaves) / 0.5, 0, 1);
                    tin.visible = inn > 0 && out < 1;
                    tin.position.copy(home);
                    tin.position.y += (1 - inn) ** 3 * 1.6 + out * out * 1.5 + table.lift * 0.12;
                    tin.scale.setScalar(Math.max(0.001, 1 - out ** 3));
                    lid.material = hot ? lidHot : lidCold;
                }
            });
            sway = still ? 0 : MathUtils.damp(sway, pointer.x * 0.05, 3, dt);
            const pitch = angle ? 0.4 : 0.44;
            camera.position.set(shift + Math.sin(angle + sway) * Math.cos(pitch) * distance, target.y + Math.sin(pitch) * distance, Math.cos(angle + sway) * Math.cos(pitch) * distance);
            target.x = shift;
            camera.lookAt(target);
        },
    };
}

run(build, { sky: 0xfff1e6, floor: 0x3b1b12, fill: 0.85, key: 0xfff0da, power: 2.5, from: [-6, 15, 9], reach: 16, exposure: 1.05, environment: 0.55 });

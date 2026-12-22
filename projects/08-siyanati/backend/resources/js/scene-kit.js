/**
 * Shared plumbing for the 3D scenes: renderer, night lighting, sizing, the render loop and the link to the page.
 * A scene only describes what stands on the stage.
 *
 *   <div data-scene></div>  <script type="application/json" data-scene-state>{…}</script>
 *
 * The state element may be refreshed by Livewire at any time; the scene receives it through update().
 */
import {
    ACESFilmicToneMapping, CanvasTexture, DirectionalLight, HemisphereLight, MeshStandardMaterial, PCFSoftShadowMap, PMREMGenerator, Scene,
    SRGBColorSpace, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

export const std = (color, roughness = 0.8, metalness = 0, extra = {}) => new MeshStandardMaterial({ color, roughness, metalness, ...extra });

/** Deterministic random: the scene must not rearrange itself on every visit. */
export function seeded(seed) {
    let s = seed >>> 0;

    return () => {
        s = (s * 1664525 + 1013904223) >>> 0;

        return s / 4294967296;
    };
}

export function paint(w, h, draw) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    draw(c.getContext('2d'), w, h);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    t.anisotropy = 4;

    return t;
}

export const glow = () => paint(64, 64, (g) => {
    const r = g.createRadialGradient(32, 32, 0, 32, 32, 32);
    r.addColorStop(0, 'rgba(255,255,255,1)');
    r.addColorStop(0.3, 'rgba(255,255,255,.35)');
    r.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = r;
    g.fillRect(0, 0, 64, 64);
});

function mount(host, state, build, look) {
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let renderer;
    try {
        renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch {
        return null; // The page carries the same numbers as text.
    }
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFSoftShadowMap;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = look.exposure ?? 1.2;
    renderer.domElement.setAttribute('aria-hidden', 'true');
    host.appendChild(renderer.domElement);

    const scene = new Scene();
    scene.environment = new PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = look.environment ?? 0.35;
    scene.add(new HemisphereLight(look.sky, look.floor, look.fill ?? 0.8));
    const key = new DirectionalLight(look.key ?? 0xffffff, look.power ?? 2);
    key.position.set(...(look.from ?? [-8, 16, 10]));
    key.castShadow = true;
    key.shadow.mapSize.set(2048, 2048);
    key.shadow.radius = 5;
    key.shadow.bias = -0.0004;
    key.shadow.normalBias = 0.03;
    const reach = look.reach ?? 16;
    Object.assign(key.shadow.camera, { left: -reach, right: reach, top: reach, bottom: -reach, near: 1, far: 60 });
    scene.add(key);

    const pointer = { x: 0, y: 0 };
    const view = build({ scene, still, host, pointer }, state);
    const began = performance.now();
    const draw = (dt, now = performance.now()) => {
        view.frame(dt, (now - began) / 1000);
        renderer.render(scene, view.camera);
    };
    const resize = () => {
        const { clientWidth: w, clientHeight: h } = host;
        if (w && h) {
            renderer.setSize(w, h, false);
            view.resize(w, h, getComputedStyle(host).direction === 'rtl');
            draw(0);
        }
    };

    let last = 0;
    let frame = 0;
    let visible = false;
    const loop = (now) => {
        frame = requestAnimationFrame(loop);
        if (now - last >= 30) { // ~30 fps is plenty for slow motion and keeps laptops cool.
            const dt = Math.min(0.1, (now - last) / 1000);
            last = now;
            draw(dt, now);
        }
    };
    const sync = () => {
        cancelAnimationFrame(frame);
        if (visible && !document.hidden && !still) {
            last = performance.now();
            frame = requestAnimationFrame(loop);
        }
    };
    new IntersectionObserver(([e]) => {
        visible = e.isIntersecting;
        sync();
    }).observe(host);
    document.addEventListener('visibilitychange', sync);
    new ResizeObserver(resize).observe(host);
    host.closest('.ui-stage, .ui-login').addEventListener('pointermove', (e) => {
        if (e.pointerType === 'mouse') {
            const r = host.getBoundingClientRect();
            pointer.x = ((e.clientX - r.left) / r.width) * 2 - 1;
            pointer.y = ((e.clientY - r.top) / r.height) * 2 - 1;
        }
    });
    resize();
    host.dataset.ready = '';
    const settle = (fn) => (...args) => {
        fn?.(...args);
        if (still) {
            draw(0);
        }
    };

    return { update: settle(view.update), focus: settle(view.focus) };
}

export function run(build, look) {
    const boot = () => document.querySelectorAll('[data-scene]:not([data-booted])').forEach((host) => {
        const root = host.closest('.ui-stage, .ui-login');
        const source = root.querySelector('[data-scene-state]');
        host.dataset.booted = '';
        const view = mount(host, JSON.parse(source.textContent), build, look);
        if (!view) {
            return;
        }
        root.querySelectorAll('[data-scene-item]').forEach((el) => {
            const id = el.dataset.sceneItem;
            for (const [event, value] of [['pointerenter', id], ['focusin', id], ['pointerleave', null], ['focusout', null]]) {
                el.addEventListener(event, () => view.focus(value));
            }
        });
        new MutationObserver(() => view.update(JSON.parse(source.textContent)))
            .observe(source, { childList: true, characterData: true, subtree: true });
    });
    boot();
    document.addEventListener('livewire:navigated', boot);
}
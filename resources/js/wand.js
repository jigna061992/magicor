/**
 * The 3D part of the intro: a wand, gold dust and the ring it draws. Loaded only while the intro plays.
 * The caller animates `state`; this file only turns it into a picture.
 */
import {
    ACESFilmicToneMapping, AddEquation, BufferAttribute, BufferGeometry, CanvasTexture, CatmullRomCurve3, Color, Curve, CustomBlending, Group,
    IcosahedronGeometry, LatheGeometry, OneFactor, SrcAlphaFactor, ZeroFactor, Mesh, MeshBasicMaterial, MeshStandardMaterial, PerspectiveCamera, PMREMGenerator,
    PointLight, Points, PointsMaterial, Scene, Sprite, SpriteMaterial, TorusGeometry, TubeGeometry, Vector2, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const CAMERA_Z = 10;
const FOV = 40;
const DUST = 1100;

/** Adds light to the page behind the canvas without covering it (normal additive blending leaves dark halos on a see-through canvas). */
const light = {
    transparent: true, depthWrite: false, blending: CustomBlending, blendEquation: AddEquation,
    blendSrc: SrcAlphaFactor, blendDst: OneFactor, blendSrcAlpha: ZeroFactor, blendDstAlpha: OneFactor,
};

class CircleCurve extends Curve {
    /** Starts at the top and runs clockwise. */
    getPoint(t, target = new Vector3()) {
        const angle = Math.PI / 2 - t * Math.PI * 2;
        return target.set(Math.cos(angle), Math.sin(angle), 0);
    }
}

function glowTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 64;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(32, 32, 0, 32, 32, 32);
    gradient.addColorStop(0, 'rgba(255,255,255,1)');
    gradient.addColorStop(0.25, 'rgba(255,255,255,.55)');
    gradient.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 64, 64);
    return new CanvasTexture(canvas);
}

/** The tip is at the origin and the handle hangs below it, so moving the group moves the tip. */
function buildWand(glow) {
    const wand = new Group();
    const body = new Group();
    wand.add(body);

    const wood = new MeshStandardMaterial({ color: 0x5a1fae, roughness: 0.24, metalness: 0.35 });
    const gold = new MeshStandardMaterial({ color: 0xffc044, roughness: 0.2, metalness: 1 });
    const lathe = (points, material) => body.add(new Mesh(new LatheGeometry(points.map(([x, y]) => new Vector2(x, y)).reverse(), 48), material));

    // Shaft, then the turned handle.
    lathe([[0.035, -0.12], [0.05, -0.6], [0.065, -1.4], [0.082, -2.1]], wood);
    lathe([[0.082, -2.1], [0.12, -2.2], [0.1, -2.32], [0.13, -2.5], [0.15, -2.8], [0.13, -3.05], [0.1, -3.2], [0.15, -3.3], [0.12, -3.42], [0, -3.46]], wood);

    for (const [y, radius, tube] of [[-0.14, 0.05, 0.02], [-2.1, 0.1, 0.028], [-2.34, 0.115, 0.022], [-3.2, 0.115, 0.024], [-3.3, 0.15, 0.02]]) {
        const band = new Mesh(new TorusGeometry(radius, tube, 16, 48), gold);
        band.rotation.x = Math.PI / 2;
        band.position.y = y;
        body.add(band);
    }

    // Gold thread wound around the shaft.
    const thread = [];
    for (let i = 0; i <= 140; i++) {
        const t = i / 140;
        const radius = 0.045 + t * 0.045;
        thread.push(new Vector3(Math.cos(t * Math.PI * 12) * radius, -0.2 - t * 1.85, Math.sin(t * Math.PI * 12) * radius));
    }
    body.add(new Mesh(new TubeGeometry(new CatmullRomCurve3(thread), 420, 0.0095, 8), gold));

    const crystal = new Mesh(
        new IcosahedronGeometry(0.1, 0),
        new MeshStandardMaterial({ color: 0xfff0c0, emissive: 0xffb938, emissiveIntensity: 1.6, roughness: 0.05, metalness: 0, flatShading: true }),
    );
    crystal.scale.y = 1.5;
    body.add(crystal);

    const halo = new Sprite(new SpriteMaterial({ map: glow, color: 0xffac2e, ...light }));
    halo.scale.setScalar(1.5);
    wand.add(halo, new PointLight(0xffc04a, 14, 7));

    return { wand, body, halo };
}

export function createWandScene(canvas) {
    const renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
    renderer.toneMapping = ACESFilmicToneMapping;

    const scene = new Scene();
    const camera = new PerspectiveCamera(FOV, 1, 0.1, 50);
    camera.position.z = CAMERA_Z;

    const pmrem = new PMREMGenerator(renderer);
    const environment = pmrem.fromScene(new RoomEnvironment()).texture;
    scene.environment = environment;

    const rim = new PointLight(0xa66bff, 60, 20);
    rim.position.set(-4, 3, 4);
    scene.add(rim);

    const glow = glowTexture();
    const { wand, body, halo } = buildWand(glow);
    scene.add(wand);

    // Ring: a bright core and two wider, fainter tubes as its glow.
    const ring = new Group();
    const layers = [[0.013, 0xffe9a8, 1], [0.03, 0xffa91f, 0.55], [0.06, 0xff9a1f, 0.16], [0.11, 0x8d47ea, 0.16]].map(([radius, color, opacity]) => {
        const geometry = new TubeGeometry(new CircleCurve(), 240, radius, 10);
        const mesh = new Mesh(geometry, new MeshBasicMaterial({ color, opacity, ...light, toneMapped: false }));
        ring.add(mesh);
        return { mesh, opacity, total: geometry.index.count };
    });
    scene.add(ring);

    // Dust: a fixed pool, the oldest speck is reused.
    const positions = new Float32Array(DUST * 3).fill(999);
    const colors = new Float32Array(DUST * 3);
    const speck = Array.from({ length: DUST }, () => ({ life: 0, span: 1, vx: 0, vy: 0, vz: 0, color: new Color() }));
    const dustGeometry = new BufferGeometry();
    dustGeometry.setAttribute('position', new BufferAttribute(positions, 3));
    dustGeometry.setAttribute('color', new BufferAttribute(colors, 3));
    const dust = new Points(dustGeometry, new PointsMaterial({ map: glow, size: 0.17, vertexColors: true, ...light, toneMapped: false }));
    dust.frustumCulled = false;
    scene.add(dust);

    const palette = [0xffd561, 0xfff3cd, 0xfdbf2d, 0xc9a4ff].map((hex) => new Color(hex));
    let cursor = 0;

    function emit(x, y, z, speed) {
        const i = cursor;
        cursor = (cursor + 1) % DUST;
        const angle = Math.random() * Math.PI * 2;
        const force = Math.random() * speed;
        Object.assign(speck[i], { life: 0, span: 0.7 + Math.random() * 1.3, vx: Math.cos(angle) * force, vy: Math.sin(angle) * force, vz: (Math.random() - 0.5) * speed });
        speck[i].color = palette[Math.floor(Math.random() * palette.length)];
        positions.set([x, y, z], i * 3);
    }

    const state = {
        x: 6, y: -6, z: 0, tilt: -0.7, lean: 0.25, spin: 0,   // wand: tip position and angles
        wandScale: 1, emission: 0,
        ringRadius: 2, ringProgress: 0, ringScale: 1, ringOpacity: 1,
    };
    let unitsPerPixel = 1;
    let carry = 0;

    function resize() {
        const { innerWidth: width, innerHeight: height } = window;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        unitsPerPixel = (2 * Math.tan((FOV * Math.PI) / 360) * CAMERA_Z) / height;
    }

    function render(delta) {
        wand.position.set(state.x, state.y, state.z);
        wand.rotation.set(state.lean, 0, state.tilt);
        wand.scale.setScalar(state.wandScale);
        wand.visible = state.wandScale > 0.01;
        body.rotation.y = state.spin;
        halo.scale.setScalar(1.35 + Math.random() * 0.3);

        ring.scale.setScalar(state.ringRadius * state.ringScale);
        for (const { mesh, opacity, total } of layers) {
            mesh.geometry.setDrawRange(0, Math.floor((total * state.ringProgress) / 60) * 60);
            mesh.material.opacity = opacity * state.ringOpacity;
        }

        carry += state.emission * delta;
        for (; carry >= 1; carry--) emit(state.x, state.y, state.z, 0.55);

        for (let i = 0; i < DUST; i++) {
            const s = speck[i];
            s.life += delta;
            const left = Math.max(0, 1 - s.life / s.span);
            s.vy -= 0.35 * delta;
            positions[i * 3] += s.vx * delta;
            positions[i * 3 + 1] += s.vy * delta;
            positions[i * 3 + 2] += s.vz * delta;
            const light = left * (0.65 + Math.random() * 0.35);
            colors[i * 3] = s.color.r * light;
            colors[i * 3 + 1] = s.color.g * light;
            colors[i * 3 + 2] = s.color.b * light;
        }
        dustGeometry.attributes.position.needsUpdate = true;
        dustGeometry.attributes.color.needsUpdate = true;

        renderer.render(scene, camera);
    }

    /** A burst of dust all along the ring. */
    function burst(count) {
        for (let i = 0; i < count; i++) {
            const angle = Math.random() * Math.PI * 2;
            emit(Math.cos(angle) * state.ringRadius, Math.sin(angle) * state.ringRadius, 0, 2.6);
        }
    }

    function dispose() {
        scene.traverse((object) => {
            object.geometry?.dispose();
            object.material?.dispose();
        });
        glow.dispose();
        environment.dispose();
        pmrem.dispose();
        renderer.dispose();
        renderer.forceContextLoss();
    }

    resize();

    return { state, render, resize, burst, dispose, toUnits: (pixels) => pixels * unitsPerPixel };
}

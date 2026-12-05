/**
 * Moves the wand along a slow figure of eight and lets gold and violet dust fall from its head.
 * The wand is a picture moved by CSS transform; only the dust is drawn (at most 30 times a second).
 * Stops while the tab is hidden or the intro plays, and does not start with reduced motion.
 */
const ROUND = 52;            // seconds for one figure of eight
const FRAME = 1000 / 30;

const COLORS = {
    gold: ['255,243,205', '253,191,45'],
    amber: ['255,214,140', '242,140,40'],
    violet: ['240,220,255', '150,75,240'],
};

/** A soft glowing dot, drawn once and then copied. */
function dot([core, edge]) {
    const size = 48;
    const canvas = Object.assign(document.createElement('canvas'), { width: size, height: size });
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
    gradient.addColorStop(0, `rgba(${core},1)`);
    gradient.addColorStop(0.22, `rgba(${edge},.85)`);
    gradient.addColorStop(0.5, `rgba(${edge},.22)`);
    gradient.addColorStop(1, `rgba(${edge},0)`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, size, size);
    return canvas;
}

export function startMagicBackground() {
    const layer = document.querySelector('[data-magic-background]');
    if (!layer || layer.dataset.started) return;   // never two dust systems on one page
    layer.dataset.started = '1';

    const calm = matchMedia('(prefers-reduced-motion: reduce)');
    const wand = layer.querySelector('[data-magic-wand]');
    const canvas = layer.querySelector('[data-magic-dust]');
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const sprites = Object.values(COLORS).map(dot);
    const dust = [];
    let width, height, limit, rate;
    let frame = 0;
    let last = 0;
    let drawn = 0;
    let carry = 0;
    let cost = 0;              // average time one drawing takes
    let clock = Math.random() * ROUND;   // another place on every page
    let tip = null;

    function resize() {
        width = canvas.width = innerWidth;   // one canvas pixel per CSS pixel is enough for soft dots
        height = canvas.height = innerHeight;
        const small = width < 768;
        limit = small ? 80 : 230;
        rate = small ? 15 : 46;
    }

    function place(seconds) {
        const t = (seconds / ROUND) * Math.PI * 2;
        const menu = width >= 1024 ? 256 : 0;   // the sidebar covers this part
        const area = width - menu;
        const x = menu + area * (0.63 + 0.3 * Math.sin(t));
        const y = height * (0.4 + 0.24 * Math.sin(2 * t + 0.6));
        const turn = 42 + 20 * Math.sin(t + 0.8) + 4 * Math.sin(t * 5);
        wand.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) rotate(${turn.toFixed(2)}deg)`;
        return { x, y };
    }

    function emit(from) {
        const angle = Math.random() * Math.PI * 2;
        const reach = 6 + Math.random() * 46;
        const force = 4 + Math.random() * 22;
        const pick = Math.random();
        const big = Math.random() < 0.09;
        dust.push({
            x: from.x + Math.cos(angle) * reach, y: from.y + Math.sin(angle) * reach,
            vx: Math.cos(angle) * force, vy: Math.sin(angle) * force - 5,
            sway: Math.random() * 6.28, age: 0, life: 2.6 + Math.random() * 4.4,
            size: big ? 22 + Math.random() * 16 : 4 + Math.random() ** 2 * 14,
            light: big ? 0.45 : 0.95,
            sprite: sprites[pick < 0.48 ? 0 : pick < 0.68 ? 1 : 2],
        });
    }

    function draw(delta) {
        const before = performance.now();

        carry += rate * delta;
        for (; carry >= 1; carry--) if (dust.length < limit) emit(tip);

        ctx.clearRect(0, 0, width, height);
        ctx.globalCompositeOperation = 'lighter';
        for (let i = dust.length - 1; i >= 0; i--) {
            const p = dust[i];
            p.age += delta;
            if (p.age >= p.life) {
                dust[i] = dust[dust.length - 1];
                dust.pop();
                continue;
            }
            p.vx *= 1 - 0.25 * delta;
            p.vy += 3.2 * delta;
            p.x += (p.vx + Math.sin(p.age * 1.3 + p.sway) * 9) * delta;
            p.y += p.vy * delta;
            const left = p.age / p.life;
            const fade = Math.min(1, left * 8) * (1 - left) ** 1.2;
            ctx.globalAlpha = fade * p.light * (0.78 + 0.22 * Math.sin(p.age * 7 + p.sway));
            ctx.drawImage(p.sprite, p.x - p.size / 2, p.y - p.size / 2, p.size, p.size);
        }

        // A slow device gets less dust.
        cost += (performance.now() - before - cost) * 0.05;
        if (cost > 7 && limit > 40) {
            limit = Math.round(limit * 0.7);
            rate *= 0.7;
            cost = 3;
        }
    }

    function tick(now) {
        frame = requestAnimationFrame(tick);
        const delta = Math.min(now - last, 100) / 1000;
        last = now;
        if (document.documentElement.classList.contains('intro-on')) return;

        clock += delta;
        tip = place(clock);
        if (now - drawn >= FRAME - 2) {
            draw(Math.min(now - drawn, 100) / 1000);
            drawn = now;
        }
    }

    function update() {
        cancelAnimationFrame(frame);
        if (calm.matches) {
            wand.style.removeProperty('transform');
            ctx.clearRect(0, 0, width, height);
            return;
        }
        if (document.hidden) return;
        last = drawn = performance.now();
        frame = requestAnimationFrame(tick);
    }

    resize();
    addEventListener('resize', resize);
    document.addEventListener('visibilitychange', update);
    calm.addEventListener('change', update);
    update();
}

/**
 * Opening animation: logo → wand → dust → ring → logo in the ring → portal → page. About 8 seconds.
 * Without 3D the same story plays with an SVG ring. Any failure opens the page at once.
 */
import { gsap } from 'gsap';

const root = document.documentElement;
let running = false;

/** A real graphics chip? Software 3D would freeze the page. */
function has3D() {
    try {
        const gl = document.createElement('canvas').getContext('webgl2', { failIfMajorPerformanceCaveat: true });
        if (!gl) return false;
        const info = gl.getExtension('WEBGL_debug_renderer_info');
        const name = info ? gl.getParameter(info.UNMASKED_RENDERER_WEBGL) : '';
        gl.getExtension('WEBGL_lose_context')?.loseContext();
        return !/swiftshader|llvmpipe|software|basic render/i.test(name);
    } catch {
        return false;
    }
}

export async function playIntro() {
    const intro = document.querySelector('[data-magic-intro]');
    if (!intro || running) return;
    running = true;
    clearTimeout(window.introFailsafe);

    const sky = intro.querySelector('[data-intro-sky]');
    const logo = intro.querySelector('[data-intro-logo]');
    const svg = intro.querySelector('[data-intro-ring]');
    const skip = intro.querySelector('[data-intro-skip]');
    const others = [...document.body.children].filter((element) => element !== intro && !element.inert && !['SCRIPT', 'STYLE'].includes(element.tagName));
    const previousFocus = document.activeElement;
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

    let timeline;
    let stage;
    let canvas;
    let closed = false;

    // Too slow on this device: open the page instead of showing a slide show.
    let frames = 0;
    let slow = 0;
    const tick = (time, delta) => {
        if (++frames > 5 && delta > 110 && ++slow > 12) return close();
        stage.render(Math.min(delta, 50) / 1000);
    };
    const onResize = () => stage?.resize();
    const onKey = (event) => event.key === 'Escape' && close();

    function close() {
        if (closed) return;
        closed = true;
        timeline?.kill();
        gsap.ticker.remove(tick);
        removeEventListener('resize', onResize);
        removeEventListener('keydown', onKey);
        skip.removeEventListener('click', close);
        root.classList.remove('intro-on');
        others.forEach((element) => (element.inert = false));
        stage?.dispose();
        canvas?.remove();
        gsap.set([logo, skip, svg], { clearProps: 'all' });
        sky.style.removeProperty('--hole');
        if (previousFocus?.isConnected) previousFocus.focus?.({ preventScroll: true });
        running = false;
    }

    try {
        sessionStorage.setItem('magicor-intro', '1');
    } catch { /* plays again on the next page; harmless */ }

    root.classList.add('intro-on');
    others.forEach((element) => (element.inert = true));
    addEventListener('resize', onResize);
    addEventListener('keydown', onKey);
    skip.addEventListener('click', close);
    skip.focus({ preventScroll: true });

    const size = Math.min(innerWidth, innerHeight);
    const radius = size * 0.3;
    const logoSize = radius * 1.72;
    const reach = Math.hypot(innerWidth, innerHeight) / 2 + 60;
    gsap.set(logo, { xPercent: -50, yPercent: -50, width: logoSize, height: logoSize, opacity: 0, scale: 0.7 });

    // Replay with reduced motion: the logo only, no movement.
    if (still) {
        timeline = gsap.timeline({ onComplete: close })
            .set(logo, { scale: 1 }).to(logo, { opacity: 1, duration: 0.6 }).to({}, { duration: 1 }).to(intro, { opacity: 0, duration: 0.4 }).set(intro, { clearProps: 'opacity' });
        return;
    }

    // The 3D file loads while the logo glows; it gets a moment, then the SVG version takes over.
    const loading = Promise.race([
        has3D() ? import('./wand.js') : Promise.reject(new Error('No graphics chip')),
        new Promise((resolve, reject) => setTimeout(() => reject(new Error('3D took too long')), 4000)),
    ]);
    loading.catch(() => {});

    timeline = gsap.timeline().to(logo, { opacity: 1, scale: 0.82, duration: 1.1, ease: 'power2.out' }).to(logo, { filter: 'drop-shadow(0 0 60px rgb(253 191 45 / .95))', duration: 0.5, yoyo: true, repeat: 1 }, 0.5);
    await timeline;
    if (closed) return;

    try {
        const { createWandScene } = await loading;
        if (closed) return;
        canvas = document.createElement('canvas');
        canvas.setAttribute('aria-hidden', 'true');
        sky.after(canvas);
        stage = createWandScene(canvas);
        stage.render(0);   // the slow first frame happens now, behind the logo, not while the wand flies
        gsap.ticker.add(tick);
    } catch {
        canvas?.remove();
        stage = null;
        if (closed) return;
    }

    const portal = { hole: 0 };
    const cut = () => sky.style.setProperty('--hole', `${portal.hole}px`);
    // The page appears inside the ring, then ring and opening grow together.
    const openPortal = (t, at) => t
        .to(logo, { scale: 1.35, opacity: 0, duration: 0.5, ease: 'power2.in' }, at)
        .to(portal, { hole: radius, duration: 0.5, ease: 'power2.out', onUpdate: cut }, at)
        .to(portal, { hole: reach, duration: 0.95, ease: 'power2.in', onUpdate: cut }, at + 0.5)
        .to(skip, { opacity: 0, duration: 0.3 }, at);

    timeline = gsap.timeline({ onComplete: close }).timeScale(1.25).to(logo, { opacity: 0, scale: 0.5, duration: 0.45, ease: 'power2.in' }, 0);

    if (stage) {
        const s = stage.state;
        const r = stage.toUnits(radius);
        const pen = { angle: Math.PI / 2 };
        const edge = stage.toUnits(innerWidth / 2);
        Object.assign(s, { ringRadius: r, x: edge + 3, y: -r * 1.4, wandScale: Math.min(1, r / 2) + 0.15, emission: 90 });

        timeline
            // Enter, float, turn.
            .to(s, { x: r * 0.1, y: r * 0.75, tilt: -0.28, duration: 1.25, ease: 'power3.out' }, 0.2)
            .to(s, { spin: Math.PI * 5, duration: 3.9, ease: 'power1.inOut' }, 0.2)
            .to(s, { tilt: 0.35, lean: -0.3, y: r * 0.95, duration: 0.65, ease: 'sine.inOut' }, 1.45)
            .to(s, { x: 0, y: r, tilt: -0.35, lean: 0.35, duration: 0.45, ease: 'sine.inOut' }, 2.1)
            // Draw the ring.
            .set(s, { emission: 420 }, 2.55)
            .to(pen, {
                angle: Math.PI / 2 - Math.PI * 2, duration: 1.9, ease: 'power1.inOut',
                onUpdate: () => {
                    s.x = Math.cos(pen.angle) * r;
                    s.y = Math.sin(pen.angle) * r;
                    s.tilt = -0.35 - Math.cos(pen.angle) * 0.3;
                    s.ringProgress = (Math.PI / 2 - pen.angle) / (Math.PI * 2);
                },
            }, 2.55)
            // The ring closes, the wand leaves, the logo appears.
            .add(() => stage?.burst(380), 4.45)
            .set(s, { emission: 60 }, 4.45)
            .to(s, { x: edge + 3, y: r * 2.6, tilt: -1.1, duration: 0.95, ease: 'power2.in' }, 4.5)
            .fromTo(logo, { scale: 0.55, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.75, ease: 'back.out(1.5)' }, 4.5)
            .set(s, { emission: 0, wandScale: 0 }, 5.5);

        openPortal(timeline, 5.75)
            .to(s, { ringScale: reach / radius, duration: 0.95, ease: 'power2.in' }, 6.25);
    } else {
        gsap.set(svg, { display: 'block', width: radius * 2, height: radius * 2 });
        const arcs = svg.querySelectorAll('circle');
        timeline
            .fromTo(arcs, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 1.7, ease: 'power1.inOut' }, 0.3)
            .fromTo(logo, { scale: 0.55, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.7, ease: 'back.out(1.5)' }, 1.9);
        openPortal(timeline, 3.1).to(svg, { scale: reach / radius, duration: 0.95, ease: 'power2.in' }, 3.6);
    }
}

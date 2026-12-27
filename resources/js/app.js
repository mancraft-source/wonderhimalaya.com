document.documentElement.classList.add('js');

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ------------------------------------------------------------------
 | Scroll reveals: [data-reveal], [data-stagger] (children), [data-clip]
 * ------------------------------------------------------------------ */
const revealObserver = new IntersectionObserver(
    (entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }
        });
    },
    { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
);

function observeReveals(root = document) {
    root.querySelectorAll('[data-stagger]').forEach((group) => {
        [...group.children].forEach((child, i) => child.style.setProperty('--d', String(i)));
    });
    root.querySelectorAll('[data-reveal]:not(.is-visible), [data-stagger]:not(.is-visible), [data-clip]:not(.is-visible), [data-draw]:not(.is-visible)').forEach((el) =>
        revealObserver.observe(el),
    );
}

/* ------------------------------------------------------------------
 | Count-up numbers: <span data-count="2,500+">2,500+</span>
 * ------------------------------------------------------------------ */
const countObserver = new IntersectionObserver(
    (entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            countObserver.unobserve(entry.target);
            const el = entry.target;
            const raw = el.dataset.count;
            const match = raw.match(/^([^\d]*)([\d,.]+)(.*)$/);
            if (!match || reducedMotion) return;
            const [, prefix, number, suffix] = match;
            const target = parseFloat(number.replace(/,/g, ''));
            const decimals = (number.split('.')[1] || '').length;
            const start = performance.now();
            const duration = 1800;
            const tick = (now) => {
                const p = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - p, 4);
                el.textContent = prefix + (target * eased).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    },
    { threshold: 0.4 },
);

/* ------------------------------------------------------------------
 | Hero video: loads after the page over its still image and fades in once it plays. Not loaded for visitors
 | who prefer less motion or save data (they can press play); pauses while off screen.
 * ------------------------------------------------------------------ */
function initHeroVideo(hero) {
    const video = hero.querySelector('video');
    const source = video?.querySelector('source');
    const toggle = hero.querySelector('[data-hero-video-toggle]');
    if (!source || !toggle) return;
    let wanted = !reducedMotion && !navigator.connection?.saveData;
    let onScreen = true;

    const label = () => {
        toggle.querySelector('[data-icon-pause]').toggleAttribute('hidden', !wanted);
        toggle.querySelector('[data-icon-play]').toggleAttribute('hidden', wanted);
        toggle.setAttribute('aria-label', wanted ? 'Pause background video' : 'Play background video');
    };
    const sync = () => {
        label();
        if (!wanted || !onScreen) return video.pause();
        if (!source.src) {
            source.src = (window.matchMedia('(max-width: 639px)').matches && source.dataset.srcSmall) || source.dataset.src;
            video.load();
        }
        // Browsers may refuse autoplay (e.g. iPhone low-power mode): keep the still and offer play.
        video.play().catch((error) => {
            if (error.name === 'NotAllowedError') { wanted = false; label(); }
        });
    };

    video.muted = true;
    video.addEventListener('playing', () => video.classList.remove('opacity-0'), { once: true });
    source.addEventListener('error', () => { toggle.hidden = true; });
    toggle.addEventListener('click', () => { wanted = !wanted; sync(); });
    label();
    toggle.hidden = false;
    // Wait until the page itself has loaded, so the video never competes with text, styles and photos.
    const start = () => setTimeout(() => new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; sync(); }).observe(hero), 300);
    if (document.readyState === 'complete') start();
    else window.addEventListener('load', start, { once: true });
}

/* ------------------------------------------------------------------
 | Hero slideshow: [data-hero] with .hero-slide + .hero-progress items
 * ------------------------------------------------------------------ */
function initHero(hero) {
    const slides = [...hero.querySelectorAll('.hero-slide')];
    const bars = [...hero.querySelectorAll('.hero-progress')];
    const captions = [...hero.querySelectorAll('[data-hero-caption]')];
    const ms = parseInt(hero.dataset.interval || '7000', 10);
    hero.style.setProperty('--slide-ms', ms + 'ms');
    let index = 0;
    let timer = null;

    const show = (i) => {
        index = (i + slides.length) % slides.length;
        slides.forEach((s, k) => s.classList.toggle('is-active', k === index));
        captions.forEach((c, k) => c.toggleAttribute('hidden', k !== index));
        bars.forEach((b, k) => {
            b.classList.remove('is-active', 'is-done');
            void b.offsetWidth;
            if (k < index) b.classList.add('is-done');
            if (k === index) b.classList.add('is-active');
        });
    };
    const play = () => {
        clearInterval(timer);
        if (slides.length > 1 && !reducedMotion) timer = setInterval(() => show(index + 1), ms);
    };

    bars.forEach((bar, k) => bar.addEventListener('click', () => { show(k); play(); }));
    hero.addEventListener('mouseenter', () => clearInterval(timer));
    hero.addEventListener('mouseleave', play);
    document.addEventListener('visibilitychange', () => (document.hidden ? clearInterval(timer) : play()));

    let touchX = null;
    hero.addEventListener('touchstart', (e) => (touchX = e.touches[0].clientX), { passive: true });
    hero.addEventListener('touchend', (e) => {
        if (touchX === null) return;
        const dx = e.changedTouches[0].clientX - touchX;
        if (Math.abs(dx) > 50) { show(index + (dx < 0 ? 1 : -1)); play(); }
        touchX = null;
    });

    show(0);
    play();
}

/* ------------------------------------------------------------------
 | Carousel: [data-carousel] > [data-track] (scroll-snap), prev/next, progress
 * ------------------------------------------------------------------ */
function initCarousel(root) {
    const track = root.querySelector('[data-track]');
    const progress = root.querySelector('[data-progress]');
    const prev = root.querySelector('[data-prev]');
    const next = root.querySelector('[data-next]');
    if (!track) return;

    const step = () => (track.querySelector(':scope > *')?.getBoundingClientRect().width || 300) + 24;
    const update = () => {
        const max = track.scrollWidth - track.clientWidth;
        const p = max > 0 ? track.scrollLeft / max : 1;
        if (progress) progress.style.transform = `scaleX(${Math.max(0.08, p)})`;
        if (prev) prev.disabled = track.scrollLeft <= 4;
        if (next) next.disabled = track.scrollLeft >= max - 4;
    };

    prev?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
    next?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);

    // Mouse drag-to-scroll (touch already scrolls natively).
    let down = false;
    let startX = 0;
    let startLeft = 0;
    let moved = false;
    track.addEventListener('pointerdown', (e) => {
        if (e.pointerType !== 'mouse') return;
        down = true; moved = false; startX = e.clientX; startLeft = track.scrollLeft;
        track.style.scrollSnapType = 'none';
    });
    window.addEventListener('pointermove', (e) => {
        if (!down) return;
        const dx = e.clientX - startX;
        if (Math.abs(dx) > 5) moved = true;
        track.scrollLeft = startLeft - dx;
    });
    window.addEventListener('pointerup', () => {
        if (!down) return;
        down = false;
        track.style.scrollSnapType = '';
    });
    track.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); } }, true);
    track.addEventListener('dragstart', (e) => e.preventDefault());

    update();
}

/* ------------------------------------------------------------------
 | Parallax: [data-parallax="0.08"] (fraction of scroll, relative to element)
 * ------------------------------------------------------------------ */
function initParallax() {
    const items = [...document.querySelectorAll('[data-parallax]')];
    if (!items.length || reducedMotion) return;
    let ticking = false;
    const render = () => {
        const vh = window.innerHeight;
        items.forEach((el) => {
            const speed = parseFloat(el.dataset.parallax || '0.08') || 0.08;
            const rect = el.parentElement.getBoundingClientRect();
            if (rect.bottom < -200 || rect.top > vh + 200) return;
            const offset = (rect.top + rect.height / 2 - vh / 2) * -speed;
            el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
        ticking = false;
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(render); } }, { passive: true });
    render();
}

/* ------------------------------------------------------------------
 | Header: solid after scrolling past the top.
 * ------------------------------------------------------------------ */
function initHeader() {
    const header = document.querySelector('[data-site-header]');
    if (!header) return;
    const onScroll = () => header.toggleAttribute('data-scrolled', window.scrollY > 40);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

/* ------------------------------------------------------------------
 | Altimeter + header ridge: scroll progress as a climb to 8,849 m.
 * ------------------------------------------------------------------ */
function initAltimeter() {
    const meter = document.querySelector('[data-altimeter]');
    const header = document.querySelector('[data-site-header]');
    const base = meter ? Number(meter.dataset.base) : 0;
    const summit = meter ? Number(meter.dataset.summit) : 0;
    const waypoints = meter ? JSON.parse(meter.dataset.waypoints || '[]') : [];
    const value = meter?.querySelector('[data-alt-value]');
    const place = meter?.querySelector('[data-alt-place]');
    let idle;
    let ticking = false;

    const render = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const p = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
        header?.style.setProperty('--read', p.toFixed(4));
        if (meter) {
            const alt = Math.round(base + p * (summit - base));
            meter.style.setProperty('--p', p.toFixed(4));
            meter.toggleAttribute('data-active', window.scrollY > window.innerHeight * 0.6);
            value.textContent = `${alt.toLocaleString('en-US')} m`;
            place.textContent = [...waypoints].reverse().find(([, a]) => a <= alt)?.[0] ?? '';
        }
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (meter) {
            meter.setAttribute('data-moving', '');
            clearTimeout(idle);
            idle = setTimeout(() => meter.removeAttribute('data-moving'), 1400);
        }
        if (!ticking) { ticking = true; requestAnimationFrame(render); }
    }, { passive: true });
    window.addEventListener('resize', render, { passive: true });
    render();
}

/* ------------------------------------------------------------------
 | Trip section bar: slides in under the header while the trip details are on screen, marks the section
 | being read and keeps its link in view on narrow screens.
 * ------------------------------------------------------------------ */
function initSectionBar(bar) {
    const area = document.querySelector('[data-section-area]');
    const track = bar.querySelector('[data-section-track]');
    const links = [...bar.querySelectorAll('[data-section-link]')];
    const sections = links.map((a) => document.getElementById(a.hash.slice(1)));
    if (!area || !track) return;
    let current = null;
    let ticking = false;

    const render = () => {
        ticking = false;
        const line = parseFloat(getComputedStyle(bar).top) + bar.offsetHeight;
        const { top, bottom } = area.getBoundingClientRect();
        const shown = top <= line && bottom > line;
        bar.toggleAttribute('data-shown', shown);
        bar.inert = !shown;
        if (!shown) return;

        const reading = line + window.innerHeight * 0.2;
        const index = Math.max(0, sections.findLastIndex((el) => el && el.getBoundingClientRect().top <= reading));
        if (links[index] === current) return;
        current?.removeAttribute('aria-current');
        current = links[index];
        current.setAttribute('aria-current', 'true');
        track.scrollTo({ left: current.offsetLeft - (track.clientWidth - current.offsetWidth) / 2, behavior: reducedMotion ? 'auto' : 'smooth' });
    };
    const queue = () => { if (!ticking) { ticking = true; requestAnimationFrame(render); } };

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    render();
}

/* ------------------------------------------------------------------
 | "On this page" index: highlight the section being read.
 * ------------------------------------------------------------------ */
function initToc(nav) {
    const links = [...nav.querySelectorAll('[data-toc-link]')];
    const targets = links.map((a) => document.getElementById(a.hash.slice(1))).filter(Boolean);
    if (!targets.length) return;
    const update = () => {
        const line = window.innerHeight * 0.3;
        let current = targets[0];
        targets.forEach((t) => { if (t.getBoundingClientRect().top <= line) current = t; });
        links.forEach((a) => a.toggleAttribute('data-active', a.hash === `#${current.id}`));
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
}

/* ------------------------------------------------------------------
 | Process step tracker (x-site.process-stepper): the step being read is "current", earlier ones "done";
 | the rail fills to the reader's position between nodes and the chip strip keeps the current chip in view.
 * ------------------------------------------------------------------ */
function initStepper(nav) {
    const items = [...nav.querySelectorAll('[data-step-item]')];
    const links = items.map((item) => item.querySelector('[data-step-link]'));
    const targets = links.map((a) => document.getElementById(a.hash.slice(1)));
    if (!items.length || targets.some((t) => !t)) return;
    const fill = nav.querySelector('[data-stepper-fill]');
    const track = nav.querySelector('[data-stepper-track]');
    const nodeCentre = (item) => item.offsetTop + (item.querySelector('.stepper-node')?.offsetHeight ?? 0) / 2;
    let previous = -1;

    const update = () => {
        const line = window.innerHeight * 0.35;
        const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
        const tops = targets.map((t) => t.getBoundingClientRect().top);
        let current = atEnd ? targets.length - 1 : -1;
        if (!atEnd) tops.forEach((top, i) => { if (top <= line) current = i; });
        const next = tops[current + 1];
        const partial = current >= 0 && next !== undefined && !atEnd ? Math.min(1, Math.max(0, (line - tops[current]) / (next - tops[current]))) : 0;

        items.forEach((item, i) => {
            item.dataset.state = i < current ? 'done' : i === current ? 'current' : 'upcoming';
            if (i === current) links[i].setAttribute('aria-current', 'step');
            else links[i].removeAttribute('aria-current');
        });
        nav.style.setProperty('--progress', String(Math.max(0, current + partial + (current >= 0 ? 1 : 0)) / items.length));

        if (fill) fill.parentElement.style.height = `${nodeCentre(items[items.length - 1]) - nodeCentre(items[0])}px`;
        if (fill && current >= 0) {
            const from = nodeCentre(items[0]);
            const to = nodeCentre(items[current]) + partial * ((items[current + 1] ? nodeCentre(items[current + 1]) : nodeCentre(items[current])) - nodeCentre(items[current]));
            fill.style.setProperty('--fill', `${to - from}px`);
        } else if (fill) {
            fill.style.setProperty('--fill', '0px');
        }

        if (track && current !== previous && current >= 0) {
            const chip = items[current];
            track.scrollTo({ left: chip.offsetLeft - (track.clientWidth - chip.offsetWidth) / 2, behavior: reducedMotion ? 'auto' : 'smooth' });
        }
        previous = current;
    };

    let frame = 0;
    const schedule = () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(update); };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    update();
}

/**
 * Smooth open/close for native <details data-accordion> (FAQs). The element stays a real <details>, so it works
 * without JS and with "Expand all"; this only animates the height and fades the answer up.
 */
function initAccordion(details) {
    const summary = details.querySelector('summary');
    const body = details.querySelector('[data-accordion-body]');
    if (!summary || !body || reducedMotion) return;
    let animation = null;

    summary.addEventListener('click', (event) => {
        event.preventDefault();
        const closing = details.open && !details.dataset.closing;
        const from = details.getBoundingClientRect().height;
        animation?.cancel();
        details.style.overflow = 'hidden';

        if (closing) {
            details.dataset.closing = '1';
        } else {
            delete details.dataset.closing;
            details.open = true;
            body.animate([{ opacity: 0, transform: 'translateY(-6px)' }, { opacity: 1, transform: 'none' }], { duration: 450, delay: 80, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'backwards' });
        }

        const to = closing ? summary.offsetHeight : details.scrollHeight;
        animation = details.animate({ height: [`${from}px`, `${to}px`] }, { duration: closing ? 320 : 480, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
        animation.onfinish = () => {
            if (details.dataset.closing) details.open = false;
            delete details.dataset.closing;
            details.style.overflow = '';
            animation = null;
        };
    });
}

function boot() {
    observeReveals();
    document.querySelectorAll('[data-count]').forEach((el) => countObserver.observe(el));
    document.querySelectorAll('[data-hero]').forEach(initHero);
    document.querySelectorAll('[data-hero-video]').forEach(initHeroVideo);
    document.querySelectorAll('[data-carousel]').forEach(initCarousel);
    initParallax();
    initHeader();
    initAltimeter();
    document.querySelectorAll('[data-section-bar]').forEach(initSectionBar);
    document.querySelectorAll('[data-toc]').forEach(initToc);
    document.querySelectorAll('[data-stepper]').forEach(initStepper);
    document.querySelectorAll('details[data-accordion]').forEach(initAccordion);
    watchForNewReveals();
}

/**
 * Elements added after load — e.g. a Livewire form swapping itself for its thank-you message — must
 * also be revealed, or they stay at opacity 0 (the tailor-made confirmation was invisible).
 */
function watchForNewReveals() {
    const selector = '[data-reveal], [data-stagger], [data-clip], [data-draw]';
    let queued = false;
    new MutationObserver((mutations) => {
        if (queued || !mutations.some((m) => [...m.addedNodes].some((n) => n.nodeType === 1 && (n.matches(selector) || n.querySelector(selector))))) {
            return;
        }
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            observeReveals();
        });
    }).observe(document.body, { childList: true, subtree: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
document.addEventListener('livewire:navigated', () => observeReveals());

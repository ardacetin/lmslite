/* ---------------------------------------------------------------------------
 * Accessibility tool (partials/accessibility.blade.php).
 *
 * Every option is a class on <html> (`a11y-<flag>`), saved in localStorage.
 * An inline script in the layout applies the classes before first paint (only
 * while the tool is switched on in the settings). Most options are pure CSS
 * (app.css); the magnifier, the text magnifier and image descriptions need the
 * small helpers below, which only run while their option is on.
 * ------------------------------------------------------------------------- */
export const A11Y_FLAGS = [
    'contrast', 'dark', 'mono', 'magnifier', 'font', 'alt', 'links', 'headings',
    'elements', 'zoom', 'reader', 'textzoom', 'spacing', 'motion', 'cursor',
];
const EXCLUSIVE = { contrast: 'dark', dark: 'contrast' };
const MAX_TEXT = 3;
const ZOOM_STEPS = [1, 1.1, 1.25, 1.5, 1.75, 2];

const root = () => document.querySelector('.a11y-root');
const inWidget = (el) => !!(el && el.closest && el.closest('.a11y-root, .a11y-lens, .a11y-tip'));
const strings = () => {
    try {
        return JSON.parse(root()?.dataset.a11yI18n || '{}');
    } catch (e) {
        return {};
    }
};

/* --- Floating tooltip shared by the text magnifier and image descriptions --- */
let tip = null;
function showTip(html, x, y, large) {
    if (!tip) {
        tip = document.createElement('div');
        tip.className = 'a11y-tip';
        tip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tip);
    }
    tip.classList.toggle('a11y-tip--large', large);
    tip.replaceChildren(...html);
    tip.hidden = false;
    placeTip(x, y);
}
function placeTip(x, y) {
    if (!tip || tip.hidden) return;
    const pad = 16, w = tip.offsetWidth, h = tip.offsetHeight;
    let left = x + pad, top = y + pad;
    if (left + w > innerWidth - 8) left = Math.max(8, x - w - pad);
    if (top + h > innerHeight - 8) top = Math.max(8, y - h - pad);
    tip.style.transform = `translate(${left}px, ${top}px)`;
}
function hideTip() {
    if (tip) tip.hidden = true;
}

const TEXT_SELECTOR = 'p, h1, h2, h3, h4, h5, h6, li, a, button, label, td, th, dt, dd, blockquote, figcaption, summary, legend, caption, span';

function onPointerOver(e) {
    const store = window.Alpine.store('a11y');
    const t = e.target;
    if (inWidget(t)) return hideTip();

    if (store.flags.alt && t instanceof HTMLImageElement) {
        const alt = t.getAttribute('alt');
        if (alt === '') return hideTip(); // decorative image
        const s = strings();
        const label = document.createElement('strong');
        label.textContent = s.image || 'Image description';
        const text = document.createElement('span');
        text.textContent = alt ? alt : s.noAlt || '';
        return showTip([label, text], e.clientX, e.clientY, false);
    }

    if (store.flags.textzoom) {
        const el = t.closest(TEXT_SELECTOR);
        const text = el ? el.innerText.replace(/\s+/g, ' ').trim() : '';
        if (!text) return hideTip();
        const span = document.createElement('span');
        span.textContent = text.length > 280 ? text.slice(0, 277) + '…' : text;
        return showTip([span], e.clientX, e.clientY, true);
    }
    hideTip();
}

/* --- Magnifier: a lens following the mouse with an enlarged copy of the page --- */
const LENS_SIZE = 260, LENS_SCALE = 2;
// Rebuilding the copy clones the whole page, so it happens at most this often (sliders and
// video progress bars change the page many times a second).
const LENS_REBUILD_MS = 500;
// Only these can be position: fixed (Tailwind's `fixed` class or an inline style), so the
// rest of the page needs no getComputedStyle call.
const FIXED_CANDIDATES = '[class*="fixed"], [style*="fixed"]';
let lens = null, lensContent = null, fixedClones = [], lensDirty = true, observer = null, lastX = 0, lastY = 0, frame = 0;
let lastBuild = 0, rebuildTimer = 0;

/** The factor the Zoom buttons apply to the page (and to the lens copy, see app.css). */
function pageZoom() {
    const html = document.documentElement;
    return html.classList.contains('a11y-zoom') ? parseFloat(getComputedStyle(html).getPropertyValue('--a11y-zoom')) || 1 : 1;
}

function buildLensCopy() {
    lensDirty = false;
    lastBuild = performance.now();
    const copy = document.createElement('div');
    copy.className = 'a11y-lens__page';
    copy.style.width = document.documentElement.clientWidth / pageZoom() + 'px';
    fixedClones = [];
    for (const child of document.body.children) {
        if (child === lens || child === tip || child.matches('script, .a11y-root, template')) continue;
        const clone = child.cloneNode(true);
        // Fixed bars (top navigation) should stay where they appear on screen.
        const originals = [child, ...child.querySelectorAll('*')];
        const clones = [clone, ...clone.querySelectorAll('*')];
        originals.forEach((o, i) => {
            if (o.matches(FIXED_CANDIDATES) && getComputedStyle(o).position === 'fixed') fixedClones.push(clones[i]);
        });
        copy.appendChild(clone);
    }
    copy.querySelectorAll('script, iframe, video, audio, .a11y-root').forEach((n) => n.remove());
    copy.querySelectorAll('[id]').forEach((n) => n.removeAttribute('id'));
    lensContent.replaceChildren(copy);
}

function moveLens() {
    frame = 0;
    if (!lens) return;
    if (lensDirty) {
        const wait = LENS_REBUILD_MS - (performance.now() - lastBuild);
        if (wait <= 0) buildLensCopy();
        else if (!rebuildTimer) {
            rebuildTimer = setTimeout(() => {
                rebuildTimer = 0;
                if (lens && lensDirty) moveLens();
            }, wait);
        }
    }
    const r = LENS_SIZE / 2;
    lens.style.transform = `translate(${lastX - r}px, ${lastY - r}px)`;
    const px = lastX + scrollX, py = lastY + scrollY;
    lensContent.style.transform = `translate(${r - px * LENS_SCALE}px, ${r - py * LENS_SCALE}px) scale(${LENS_SCALE})`;
    // The copy is zoomed like the page (Zoom buttons), so offsets inside it shrink by that factor.
    const zoom = pageZoom();
    fixedClones.forEach((c) => (c.style.translate = `${scrollX / zoom}px ${scrollY / zoom}px`));
}

function onPointerMove(e) {
    if (e.pointerType !== 'mouse') return;
    lastX = e.clientX;
    lastY = e.clientY;
    placeTip(lastX, lastY);
    if (lens) {
        lens.hidden = inWidget(e.target);
        if (!frame) frame = requestAnimationFrame(moveLens);
    }
}

function startMagnifier() {
    if (lens) return;
    lens = document.createElement('div');
    lens.className = 'a11y-lens';
    lens.setAttribute('aria-hidden', 'true');
    lens.setAttribute('x-ignore', ''); // Alpine must not bring the copied components to life
    lens.inert = true;
    lens.hidden = true;
    lensContent = document.createElement('div');
    lensContent.className = 'a11y-lens__content';
    lens.appendChild(lensContent);
    document.body.appendChild(lens);
    lensDirty = true;
    observer = new MutationObserver((records) => {
        if (records.some((r) => !lens.contains(r.target) && !(tip && tip.contains(r.target)))) lensDirty = true;
    });
    observer.observe(document.body, { subtree: true, childList: true, attributes: true, characterData: true });
    addEventListener('resize', markLensDirty);
    addEventListener('scroll', onScroll, { passive: true });
}
function markLensDirty() {
    lensDirty = true;
}
function onScroll() {
    if (lens && !frame) frame = requestAnimationFrame(moveLens);
}
function stopMagnifier() {
    if (!lens) return;
    clearTimeout(rebuildTimer);
    rebuildTimer = 0;
    observer.disconnect();
    removeEventListener('resize', markLensDirty);
    removeEventListener('scroll', onScroll);
    lens.remove();
    lens = lensContent = observer = null;
    fixedClones = [];
}

let listening = false;
function syncHelpers(flags) {
    flags.magnifier ? startMagnifier() : stopMagnifier();
    const need = flags.magnifier || flags.textzoom || flags.alt;
    if (need && !listening) {
        document.addEventListener('pointerover', onPointerOver);
        document.addEventListener('pointermove', onPointerMove, { passive: true });
        document.addEventListener('pointerleave', hideTip);
        listening = true;
    } else if (!need && listening) {
        document.removeEventListener('pointerover', onPointerOver);
        document.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerleave', hideTip);
        listening = false;
    }
    if (!flags.textzoom && !flags.alt) hideTip();
}

export function registerA11y(Alpine) {
    Alpine.store('a11y', {
        text: 0,
        zoom: 0,
        maxZoom: ZOOM_STEPS.length - 1,
        flags: Object.fromEntries(A11Y_FLAGS.map((f) => [f, false])),
        init() {
            try {
                const saved = JSON.parse(localStorage.getItem('a11y') || '{}');
                this.text = Math.min(MAX_TEXT, Math.max(0, parseInt(saved.text, 10) || 0));
                this.zoom = Math.min(this.maxZoom, Math.max(0, parseInt(saved.zoomLevel, 10) || 0));
                A11Y_FLAGS.forEach((f) => (this.flags[f] = saved[f] === true));
            } catch (e) {
                /* storage unavailable or corrupt */
            }
            if (document.querySelector('.a11y-root')) syncHelpers(this.flags);
        },
        get active() {
            return (this.text > 0 ? 1 : 0) + A11Y_FLAGS.filter((f) => this.flags[f]).length;
        },
        get zoomFactor() {
            return ZOOM_STEPS[this.zoom];
        },
        setText(level) {
            this.text = Math.min(MAX_TEXT, Math.max(0, level));
            this.apply();
        },
        setZoom(level) {
            this.zoom = Math.min(this.maxZoom, Math.max(0, level));
            this.apply();
        },
        toggle(flag) {
            this.flags[flag] = !this.flags[flag];
            if (this.flags[flag] && EXCLUSIVE[flag]) this.flags[EXCLUSIVE[flag]] = false;
            this.apply();
        },
        reset() {
            this.text = 0;
            this.zoom = 0;
            A11Y_FLAGS.forEach((f) => (this.flags[f] = false));
            this.apply();
        },
        apply() {
            const html = document.documentElement;
            A11Y_FLAGS.forEach((f) => html.classList.toggle('a11y-' + f, this.flags[f]));
            if (this.text > 0) html.dataset.a11yText = String(this.text);
            else delete html.dataset.a11yText;
            html.style.setProperty('--a11y-zoom', String(this.zoomFactor));
            markLensDirty(); // the copy's width depends on the zoom factor
            syncHelpers(this.flags);
            try {
                localStorage.setItem('a11y', JSON.stringify({ text: this.text, zoomLevel: this.zoom, ...this.flags }));
            } catch (e) {
                /* storage unavailable */
            }
        },
    });
}

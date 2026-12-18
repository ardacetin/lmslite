import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import sort from '@alpinejs/sort';
import { registerA11y } from './a11y';
import richEditor from './rich-editor';
import { h5pPlayer, scormPlayer } from './packages';
import { focusFirstError, registerFilePreviews, registerFormHelpers, registerStickySides } from './forms';

Alpine.plugin(focus);
Alpine.plugin(collapse);
Alpine.plugin(sort);

/* ---------------------------------------------------------------------------
 * Theme (light / dark) — class on <html>, preference in localStorage.
 * An inline script in the layout applies it before first paint.
 * ------------------------------------------------------------------------- */
Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        } catch (e) {
            /* storage unavailable */
        }
    },
});

/* Accessibility tool — see a11y.js. */
function reducedMotion() {
    return document.documentElement.classList.contains('a11y-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}
registerA11y(Alpine);
registerFormHelpers();
registerFilePreviews();
const onReady = () => {
    focusFirstError();
    registerStickySides();
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', onReady);
else onReady();

/* ---------------------------------------------------------------------------
 * Toasts
 * ------------------------------------------------------------------------- */
Alpine.store('toasts', {
    items: [],
    // Errors stay until closed; other toasts close after a while unless the pointer is on them.
    push(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type, timer: null });
        if (type !== 'error') this.schedule(id);
    },
    schedule(id, delay = 5000) {
        const toast = this.items.find((t) => t.id === id);
        if (!toast || toast.type === 'error') return;
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => this.remove(id), delay);
    },
    hold(id) {
        const toast = this.items.find((t) => t.id === id);
        if (toast) clearTimeout(toast.timer);
    },
    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
});

/* ---------------------------------------------------------------------------
 * Rich text editor (TipTap) — see rich-editor.js and components/ui/rich-editor.blade.php.
 * ------------------------------------------------------------------------- */
Alpine.data('richEditor', richEditor);

/* ---------------------------------------------------------------------------
 * SCORM / H5P lesson packages — see packages.js. The H5P player loads on demand.
 * ------------------------------------------------------------------------- */
Alpine.data('scormPlayer', scormPlayer);
Alpine.data('h5pPlayer', h5pPlayer);

/* ---------------------------------------------------------------------------
 * Charts (ApexCharts) — lazy loaded.
 * <div x-data="chart(@js($options))"></div>
 * ------------------------------------------------------------------------- */
Alpine.data('chart', (options) => ({
    chart: null,
    async init() {
        const { default: ApexCharts } = await import('apexcharts');
        const css = getComputedStyle(document.documentElement);
        const token = (name) => css.getPropertyValue(name).trim();
        const isDark = document.documentElement.classList.contains('dark');
        const { chart: chartOptions = {}, ...rest } = options;
        this.chart = new ApexCharts(this.$el, {
            chart: { toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'Inter Variable, sans-serif', background: 'transparent', foreColor: token('--color-text-tertiary'), ...chartOptions },
            theme: { mode: isDark ? 'dark' : 'light' },
            colors: [token('--color-chart-1'), token('--color-chart-2'), token('--color-chart-3'), token('--color-chart-4'), token('--color-chart-5')].filter(Boolean),
            grid: { borderColor: token('--color-separator-border'), strokeDashArray: 4 },
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 2 },
            ...rest,
        });
        this.chart.render();
    },
    destroy() {
        this.chart?.destroy();
    },
}));

/* ---------------------------------------------------------------------------
 * Quiz player — client-side stepper; answers are posted as a normal form.
 * ------------------------------------------------------------------------- */
Alpine.data('quizPlayer', (config) => ({
    index: 0,
    total: config.total,
    // Seconds left, worked out by the server from the attempt's start time, so a reload keeps the clock.
    remaining: config.remainingSeconds ?? null,
    timer: null,
    init() {
        if (this.remaining === null) return;
        const deadline = Date.now() + this.remaining * 1000;
        const tick = () => {
            this.remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            if (this.remaining <= 0) {
                clearInterval(this.timer);
                // requestSubmit (not submit) so the page knows it is leaving and does not warn about unsaved answers.
                this.$refs.form.dataset.confirmed = '1';
                this.$refs.form.requestSubmit();
            }
        };
        tick();
        if (this.remaining > 0) this.timer = setInterval(tick, 1000);
    },
    get clock() {
        if (this.remaining === null) return '';
        const m = Math.floor(this.remaining / 60);
        const s = this.remaining % 60;
        return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    },
    next() {
        if (this.index < this.total - 1) this.index++;
    },
    prev() {
        if (this.index > 0) this.index--;
    },
}));

/* ---------------------------------------------------------------------------
 * Homepage slider — autoplay with progress, pause on hover/focus, swipe,
 * keyboard arrows. Autoplay is off for prefers-reduced-motion.
 * ------------------------------------------------------------------------- */
Alpine.data('slider', ({ count, interval = 6500 }) => ({
    index: 0,
    progress: 0,
    paused: false,
    timer: null,
    startX: null,
    init() {
        if (count < 2 || reducedMotion()) return;
        const step = 100;
        this.timer = setInterval(() => {
            if (this.paused || document.hidden || reducedMotion()) return;
            this.progress += (step / interval) * 100;
            if (this.progress >= 100) this.next();
        }, step);
    },
    destroy() {
        clearInterval(this.timer);
    },
    go(i) {
        this.index = (i + count) % count;
        this.progress = 0;
    },
    next() {
        this.go(this.index + 1);
    },
    prev() {
        this.go(this.index - 1);
    },
    pause() {
        this.paused = true;
    },
    resume() {
        this.paused = false;
    },
    dragStart(e) {
        this.startX = e.clientX;
    },
    dragEnd(e) {
        if (this.startX === null) return;
        const dx = e.clientX - this.startX;
        this.startX = null;
        if (Math.abs(dx) > 50) dx < 0 ? this.next() : this.prev();
    },
}));

/* Count-up number that starts when scrolled into view. */
Alpine.data('counter', (target) => ({
    display: new Intl.NumberFormat(document.documentElement.lang || 'tr').format(target),
    init() {
        if (!('IntersectionObserver' in window) || reducedMotion()) return;
        const fmt = new Intl.NumberFormat(document.documentElement.lang || 'tr');
        this.display = fmt.format(0);
        const io = new IntersectionObserver((entries) => {
            if (!entries[0].isIntersecting) return;
            io.disconnect();
            const start = performance.now();
            const tick = (now) => {
                const t = Math.min(1, (now - start) / 1200);
                this.display = fmt.format(Math.round(target * (1 - Math.pow(1 - t, 3))));
                if (t < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
        io.observe(this.$el);
    },
}));

/* ---------------------------------------------------------------------------
 * x-reveal — the element rises and fades in once when it enters the viewport.
 * Content stays visible without JavaScript; elements already on screen are not hidden.
 * ------------------------------------------------------------------------- */
Alpine.directive('reveal', (el, _, { cleanup }) => {
    if (!('IntersectionObserver' in window)) return;
    if (el.getBoundingClientRect().top < window.innerHeight * 0.9) return;
    el.classList.add('reveal-pending');
    requestAnimationFrame(() => el.classList.add('reveal-ready'));
    const io = new IntersectionObserver(
        (entries) => {
            if (!entries[0].isIntersecting) return;
            el.classList.remove('reveal-pending');
            io.disconnect();
        },
        { rootMargin: '0px 0px -10% 0px' },
    );
    io.observe(el);
    cleanup(() => io.disconnect());
});

/* Tagline: each word goes from a muted tone to full colour as it crosses the middle of the screen. */
Alpine.data('wordReveal', () => ({
    io: null,
    init() {
        if (!('IntersectionObserver' in window) || reducedMotion()) return;
        const words = [...this.$el.querySelectorAll('[data-word]')];
        words.forEach((w) => w.classList.replace('opacity-100', 'opacity-30'));
        this.io = new IntersectionObserver(
            (entries) => {
                // Words that cross together (one line) still light up one after another, in reading order.
                entries
                    .filter((e) => e.isIntersecting)
                    .map((e) => e.target)
                    .sort((a, b) => words.indexOf(a) - words.indexOf(b))
                    .forEach((w, i) => {
                        this.io.unobserve(w);
                        setTimeout(() => w.classList.replace('opacity-30', 'opacity-100'), i * 90);
                    });
            },
            { rootMargin: '0px 0px -45% 0px' },
        );
        words.forEach((w) => this.io.observe(w));
    },
    destroy() {
        this.io?.disconnect();
    },
}));

window.Alpine = Alpine;
Alpine.start();

/* Video player (Plyr) — loaded only when the page has a video. */
if (document.querySelector('[data-video-player]')) {
    import('./video-player').then((m) => m.initVideoPlayers());
}

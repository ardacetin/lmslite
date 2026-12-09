import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import sort from '@alpinejs/sort';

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

/* ---------------------------------------------------------------------------
 * Accessibility tool — visitor preferences as classes on <html>, stored in
 * localStorage. An inline script in the layout applies them before first paint
 * (only while the tool is switched on in the settings).
 * ------------------------------------------------------------------------- */
const A11Y_FLAGS = ['contrast', 'links', 'spacing', 'motion', 'focus', 'cursor'];
const A11Y_MAX_TEXT = 3;

function reducedMotion() {
    return document.documentElement.classList.contains('a11y-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

Alpine.store('a11y', {
    text: 0,
    flags: Object.fromEntries(A11Y_FLAGS.map((f) => [f, false])),
    init() {
        try {
            const saved = JSON.parse(localStorage.getItem('a11y') || '{}');
            this.text = Math.min(A11Y_MAX_TEXT, Math.max(0, parseInt(saved.text, 10) || 0));
            A11Y_FLAGS.forEach((f) => (this.flags[f] = saved[f] === true));
        } catch (e) {
            /* storage unavailable or corrupt */
        }
    },
    get active() {
        return (this.text > 0 ? 1 : 0) + A11Y_FLAGS.filter((f) => this.flags[f]).length;
    },
    setText(level) {
        this.text = Math.min(A11Y_MAX_TEXT, Math.max(0, level));
        this.apply();
    },
    toggle(flag) {
        this.flags[flag] = !this.flags[flag];
        this.apply();
    },
    reset() {
        this.text = 0;
        A11Y_FLAGS.forEach((f) => (this.flags[f] = false));
        this.apply();
    },
    apply() {
        const html = document.documentElement;
        A11Y_FLAGS.forEach((f) => html.classList.toggle('a11y-' + f, this.flags[f]));
        if (this.text > 0) html.dataset.a11yText = String(this.text);
        else delete html.dataset.a11yText;
        try {
            localStorage.setItem('a11y', JSON.stringify({ text: this.text, ...this.flags }));
        } catch (e) {
            /* storage unavailable */
        }
    },
});

/* ---------------------------------------------------------------------------
 * Toasts
 * ------------------------------------------------------------------------- */
Alpine.store('toasts', {
    items: [],
    push(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type });
        setTimeout(() => this.remove(id), 4500);
    },
    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
});

/* ---------------------------------------------------------------------------
 * Markdown editor (EasyMDE) — lazy loaded.
 * <textarea x-data="markdownEditor" name="body">…</textarea>
 * ------------------------------------------------------------------------- */
Alpine.data('markdownEditor', () => ({
    async init() {
        const [{ default: EasyMDE }, { default: DOMPurify }] = await Promise.all([import('easymde'), import('dompurify')]);
        const editor = new EasyMDE({
            element: this.$el,
            // The preview renders raw HTML from the Markdown; sanitize it so stored content
            // cannot run scripts in the browser of whoever opens the editor.
            renderingConfig: { sanitizerFunction: (html) => DOMPurify.sanitize(html) },
            spellChecker: false,
            status: false,
            autoDownloadFontAwesome: true,
            minHeight: this.$el.dataset.minHeight || '220px',
            toolbar: ['bold', 'italic', 'heading', '|', 'quote', 'unordered-list', 'ordered-list', '|', 'link', 'image', 'code', 'table', '|', 'preview', 'side-by-side', 'fullscreen'],
        });
        editor.codemirror.on('change', () => {
            this.$el.value = editor.value();
        });
    },
}));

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
    remaining: config.durationSeconds || null,
    timer: null,
    init() {
        if (this.remaining) {
            this.timer = setInterval(() => {
                this.remaining--;
                if (this.remaining <= 0) {
                    clearInterval(this.timer);
                    this.$refs.form.submit();
                }
            }, 1000);
        }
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

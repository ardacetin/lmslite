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
        const { default: EasyMDE } = await import('easymde');
        const editor = new EasyMDE({
            element: this.$el,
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

window.Alpine = Alpine;
Alpine.start();

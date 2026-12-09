/* ---------------------------------------------------------------------------
 * Our own video player (components/video-player.blade.php), built on Plyr.
 * Loaded only on pages that have a video. YouTube runs without its own
 * controls; app.css crops the embed so YouTube's title bar, logo and links
 * stay out of view and keeps the pointer away from the YouTube frame.
 * ------------------------------------------------------------------------- */
export async function initVideoPlayers() {
    const boxes = document.querySelectorAll('[data-video-player]:not([data-ready])');
    if (!boxes.length) return;

    const [{ default: Plyr }, { default: iconUrl }] = await Promise.all([
        import('plyr'),
        import('../../node_modules/plyr/dist/plyr.svg?url'), // the sprite is not in the package exports
        import('plyr/dist/plyr.css'),
    ]);

    boxes.forEach((box) => {
        box.dataset.ready = '';
        const target = box.querySelector('video, [data-plyr-provider]');
        if (!target) return;
        let i18n = {};
        try {
            i18n = JSON.parse(box.dataset.i18n || '{}');
        } catch (e) {
            /* fall back to English */
        }

        const provider = target.dataset.plyrProvider; // Plyr rewrites the element, so read it first
        const player = new Plyr(target, {
            iconUrl,
            loadSprite: true,
            i18n,
            title: box.dataset.title || '',
            controls: ['play-large', 'rewind', 'play', 'fast-forward', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings', 'pip', 'fullscreen'],
            settings: ['speed', 'quality'],
            speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2] },
            seekTime: 10,
            ratio: '16:9',
            resetOnEnd: true,
            keyboard: { focused: true, global: false },
            tooltips: { controls: true, seek: true },
            fullscreen: { enabled: true, fallback: true, iosNative: true },
            youtube: {
                noCookie: true, rel: 0, showinfo: 0, iv_load_policy: 3, modestbranding: 1, playsinline: 1, disablekb: 1, fs: 0,
                cc_load_policy: 0, cc_lang_pref: document.documentElement.lang || 'tr',
            },
            vimeo: { byline: false, portrait: false, title: false, transparent: false, dnt: true },
        });

        if (provider === 'youtube') {
            // The control bar exists right away; the YouTube player behind it may still be loading.
            if (!addYoutubeCaptionsButton(player, i18n)) player.once('ready', () => addYoutubeCaptionsButton(player, i18n));
        }
    });
}

/*
 * YouTube's own controls (and its "c" shortcut) are hidden, and Plyr cannot show YouTube's
 * captions itself, so this puts a captions toggle in our control bar that switches YouTube's
 * caption module on and off. It uses Plyr's own button markup and icons.
 */
function addYoutubeCaptionsButton(player, i18n) {
    const bar = player.elements.container?.querySelector('.plyr__controls');
    if (!bar) return false;
    if (bar.querySelector('[data-captions-toggle]')) return true;

    const on = i18n.disableCaptions || 'Disable captions';
    const off = i18n.enableCaptions || 'Enable captions';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'plyr__controls__item plyr__control';
    button.setAttribute('aria-pressed', 'false');
    button.dataset.captionsToggle = '';
    // Point at the same sprite Plyr's own icons use (it may be an external file, not inlined).
    const existing = bar.querySelector('use');
    const sprite = (existing?.getAttribute('href') || existing?.getAttribute('xlink:href') || '').split('#')[0];
    button.innerHTML =
        `<svg class="icon--pressed" aria-hidden="true" focusable="false"><use href="${sprite}#plyr-captions-on"></use></svg>` +
        `<svg class="icon--not-pressed" aria-hidden="true" focusable="false"><use href="${sprite}#plyr-captions-off"></use></svg>` +
        '<span class="label--pressed plyr__sr-only"></span><span class="label--not-pressed plyr__sr-only"></span>' +
        '<span class="plyr__tooltip"></span>';
    button.querySelector('.label--pressed').textContent = on;
    button.querySelector('.label--not-pressed').textContent = off;
    const tooltip = button.querySelector('.plyr__tooltip');
    tooltip.textContent = off;

    let showing = false;
    button.addEventListener('click', () => {
        const embed = player.embed;
        if (!embed || typeof embed.loadModule !== 'function') return; // YouTube has not loaded yet
        showing = !showing;
        if (showing) embed.loadModule('captions');
        else embed.unloadModule('captions');
        button.setAttribute('aria-pressed', String(showing));
        button.classList.toggle('plyr__control--pressed', showing);
        tooltip.textContent = showing ? on : off;
    });

    const anchor = bar.querySelector('.plyr__menu') || bar.querySelector('[data-plyr="pip"], [data-plyr="fullscreen"]');
    bar.insertBefore(button, anchor?.parentNode === bar ? anchor : null);
    return true;
}

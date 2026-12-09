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

        new Plyr(target, {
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
            youtube: { noCookie: true, rel: 0, showinfo: 0, iv_load_policy: 3, modestbranding: 1, playsinline: 1, disablekb: 1, fs: 0, cc_load_policy: 0 },
            vimeo: { byline: false, portrait: false, title: false, transparent: false, dnt: true },
        });
    });
}

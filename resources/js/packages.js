/* ---------------------------------------------------------------------------
 * Interactive lesson packages: SCORM 1.2 / 2004 runtime and the H5P player.
 *
 * SCORM content looks for the LMS API on its parent windows (window.API for 1.2,
 * window.API_1484_11 for 2004), so the lesson page installs it before the package's
 * iframe is pointed at its launch file. Values the content sets are kept in memory and
 * sent to the server on Commit / Finish, and once more when the page is left.
 * ------------------------------------------------------------------------- */

const ERRORS_12 = {
    0: 'No error', 101: 'General exception', 201: 'Invalid argument error', 202: 'Element cannot have children',
    203: 'Element not an array. Cannot have count.', 301: 'Not initialized', 401: 'Not implemented error',
    402: 'Invalid set value, element is a keyword', 403: 'Element is read only', 404: 'Element is write only',
    405: 'Incorrect data type',
};

const ERRORS_2004 = {
    0: 'No error', 101: 'General exception', 102: 'General initialization failure', 103: 'Already initialized',
    104: 'Content instance terminated', 111: 'General termination failure', 112: 'Termination before initialization',
    113: 'Termination after termination', 122: 'Retrieve data before initialization', 123: 'Retrieve data after termination',
    132: 'Store data before initialization', 133: 'Store data after termination', 142: 'Commit before initialization',
    143: 'Commit after termination', 201: 'General argument error', 301: 'General get failure', 351: 'General set failure',
    391: 'General commit failure', 401: 'Undefined data model element', 402: 'Unimplemented data model element',
    403: 'Data model element value not initialized', 404: 'Data model element is read only',
    405: 'Data model element is write only', 406: 'Data model element type mismatch',
};

const READ_ONLY_12 = ['cmi.core.student_id', 'cmi.core.student_name', 'cmi.core.credit', 'cmi.core.entry', 'cmi.core.total_time', 'cmi.core.lesson_mode', 'cmi.launch_data', 'cmi.comments_from_lms'];
const WRITE_ONLY_12 = ['cmi.core.exit', 'cmi.core.session_time'];
const READ_ONLY_2004 = ['cmi.learner_id', 'cmi.learner_name', 'cmi.credit', 'cmi.entry', 'cmi.total_time', 'cmi.mode', 'cmi.launch_data', 'cmi.completion_threshold', 'cmi.scaled_passing_score', 'cmi.max_time_allowed', 'cmi.time_limit_action'];
const WRITE_ONLY_2004 = ['cmi.exit', 'cmi.session_time'];

const CHILDREN = {
    'cmi.core._children': 'student_id,student_name,lesson_location,credit,lesson_status,entry,score,total_time,lesson_mode,exit,session_time',
    'cmi.core.score._children': 'raw,min,max',
    'cmi.objectives._children': 'id,score,status',
    'cmi.interactions._children': 'id,objectives,time,type,correct_responses,weighting,student_response,result,latency',
    'cmi.student_data._children': 'mastery_score,max_time_allowed,time_limit_action',
    'cmi.student_preference._children': 'audio,language,speed,text',
    'cmi._children': 'comments_from_learner,comments_from_lms,completion_status,completion_threshold,credit,entry,exit,interactions,launch_data,learner_id,learner_name,learner_preference,location,max_time_allowed,mode,objectives,progress_measure,scaled_passing_score,score,session_time,success_status,suspend_data,time_limit_action,total_time',
    'cmi.score._children': 'scaled,raw,min,max',
    'cmi.learner_preference._children': 'audio_level,language,delivery_speed,audio_captioning',
};

/** Largest body a keepalive request (and sendBeacon) may carry. */
const KEEPALIVE_LIMIT = 60000;

function post(url, csrf, payload, keepalive = false) {
    const body = JSON.stringify(payload);
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        keepalive: keepalive && body.length < KEEPALIVE_LIMIT,
        body,
    }).then((response) => (response.ok ? response.json() : Promise.reject(response)));
}

/** Tells the page (status chip, bottom bar) about a saved result. */
function announce(result, messages) {
    window.dispatchEvent(new CustomEvent('package-progress', { detail: result }));
    if (result.justCompleted) {
        window.dispatchEvent(new CustomEvent('package-completed'));
        window.Alpine?.store('toasts')?.push(messages.completed);
    }
}

/**
 * Alpine component for a SCORM package.
 * config: { version: 'scorm12' | 'scorm2004', launchUrl, data, trackUrl (null when nothing is saved), csrf, messages }
 */
export function scormPlayer(config) {
    const is2004 = config.version === 'scorm2004';
    const values = { ...(config.data || {}) };
    let dirty = {};
    let state = 'new'; // new → running → done
    let lastError = 0;
    let sending = Promise.resolve();

    const readOnly = is2004 ? READ_ONLY_2004 : READ_ONLY_12;
    const writeOnly = is2004 ? WRITE_ONLY_2004 : WRITE_ONLY_12;

    const fail = (code, result = 'false') => {
        lastError = code;
        return result;
    };

    const send = (finish, keepalive = false) => {
        if (!config.trackUrl) {
            dirty = {};
            return Promise.resolve();
        }
        const changes = dirty;
        dirty = {};
        if (!finish && Object.keys(changes).length === 0) return sending;
        sending = sending
            .catch(() => {})
            .then(() => post(config.trackUrl, config.csrf, { values: changes, finish }, keepalive))
            .then((result) => announce(result, config.messages))
            .catch(() => {
                // Keep what was not saved for the next commit.
                dirty = { ...changes, ...dirty };
            });
        return sending;
    };

    const count = (element) => {
        const prefix = element.slice(0, -'_count'.length);
        let highest = -1;
        Object.keys(values).forEach((key) => {
            if (!key.startsWith(prefix)) return;
            const index = parseInt(key.slice(prefix.length), 10);
            if (!Number.isNaN(index)) highest = Math.max(highest, index);
        });
        return String(highest + 1);
    };

    const getValue = (element) => {
        element = String(element ?? '');
        if (state !== 'running') return fail(state === 'new' ? (is2004 ? 122 : 301) : is2004 ? 123 : 101, '');
        if (element === '') return fail(is2004 ? 301 : 201, '');
        if (element.endsWith('._children')) {
            return element in CHILDREN ? (lastError = 0, CHILDREN[element]) : fail(is2004 ? 301 : 202, '');
        }
        if (element.endsWith('._count')) {
            lastError = 0;
            return count(element);
        }
        if (element === 'cmi._version') {
            lastError = 0;
            return is2004 ? '1.0' : '3.4';
        }
        if (writeOnly.includes(element)) return fail(is2004 ? 405 : 404, '');
        if (!element.startsWith('cmi.') && !element.startsWith('adl.')) return fail(is2004 ? 401 : 201, '');
        lastError = 0;
        return values[element] ?? '';
    };

    const setValue = (element, value) => {
        element = String(element ?? '');
        if (state !== 'running') return fail(state === 'new' ? (is2004 ? 132 : 301) : is2004 ? 133 : 101);
        if (element === '' || (!element.startsWith('cmi.') && !element.startsWith('adl.'))) return fail(is2004 ? 351 : 201);
        if (element.endsWith('._children') || element.endsWith('._count') || element === 'cmi._version') return fail(is2004 ? 404 : 402);
        if (readOnly.includes(element)) return fail(is2004 ? 404 : 403);
        if (!element.startsWith('cmi.')) {
            // adl.nav.* requests are accepted and ignored: one package per lesson, nothing to navigate to.
            lastError = 0;
            return 'true';
        }
        values[element] = String(value ?? '');
        dirty[element] = values[element];
        lastError = 0;
        return 'true';
    };

    const initialize = () => {
        if (state === 'running') return fail(is2004 ? 103 : 101);
        if (state === 'done') return fail(is2004 ? 104 : 101);
        state = 'running';
        lastError = 0;
        return 'true';
    };

    const commit = () => {
        if (state !== 'running') return fail(state === 'new' ? (is2004 ? 142 : 301) : is2004 ? 143 : 101);
        send(false);
        lastError = 0;
        return 'true';
    };

    const finish = (keepalive = true) => {
        if (state !== 'running') return fail(state === 'new' ? (is2004 ? 112 : 301) : is2004 ? 113 : 101);
        state = 'done';
        send(true, keepalive);
        lastError = 0;
        return 'true';
    };

    const errorString = (code) => (is2004 ? ERRORS_2004 : ERRORS_12)[parseInt(code, 10)] ?? '';

    const api = is2004
        ? {
              Initialize: initialize,
              Terminate: () => finish(),
              GetValue: getValue,
              SetValue: setValue,
              Commit: commit,
              GetLastError: () => String(lastError),
              GetErrorString: errorString,
              GetDiagnostic: (code) => errorString(code || lastError),
          }
        : {
              LMSInitialize: initialize,
              LMSFinish: () => finish(),
              LMSGetValue: getValue,
              LMSSetValue: setValue,
              LMSCommit: commit,
              LMSGetLastError: () => String(lastError),
              LMSGetErrorString: errorString,
              LMSGetDiagnostic: (code) => errorString(code || lastError),
          };

    return {
        loaded: false,
        fullscreen: false,
        init() {
            window[is2004 ? 'API_1484_11' : 'API'] = api;
            // Content that never calls Finish still gets its time and state saved when the learner leaves.
            const leave = () => {
                if (state === 'running') finish(true);
                else if (Object.keys(dirty).length) send(false, true);
            };
            window.addEventListener('pagehide', leave);
            document.addEventListener('fullscreenchange', () => (this.fullscreen = document.fullscreenElement === this.$root));
            this.$refs.frame.src = config.launchUrl;
        },
        toggleFullscreen() {
            if (document.fullscreenElement) document.exitFullscreen?.();
            else this.$root.requestFullscreen?.();
        },
    };
}

/**
 * Alpine component for an H5P package, rendered with h5p-standalone (loaded on demand).
 * config: { id, baseUrl, trackUrl (null when nothing is saved), csrf, messages }
 */
export function h5pPlayer(config) {
    return {
        loading: true,
        failed: false,
        async init() {
            try {
                const [{ H5P }, { default: frameJs }, { default: frameCss }] = await Promise.all([
                    import('h5p-standalone'),
                    import('h5p-standalone/dist/frame.bundle.js?url'),
                    import('h5p-standalone/dist/styles/h5p.css?url'),
                ]);
                await new H5P(this.$refs.target, {
                    id: `lesson-${config.id}`,
                    h5pJsonPath: config.baseUrl,
                    frameJs,
                    frameCss,
                    frame: false,
                    copyright: false,
                    export: false,
                    embed: false,
                    icon: false,
                    fullScreen: true,
                });
                this.loading = false;
                this.track();
            } catch (error) {
                console.error(error);
                this.loading = false;
                this.failed = true;
            }
        },
        track() {
            const dispatcher = window.H5P?.externalDispatcher;
            if (!config.trackUrl || !dispatcher) return;
            let since = Date.now();
            dispatcher.on('xAPI', (event) => {
                const statement = event?.data?.statement;
                const verb = statement?.verb?.id ?? '';
                if (!/\/(completed|answered)$/.test(verb)) return;
                // Only the content as a whole counts, not each question inside it.
                const extensions = statement?.object?.definition?.extensions ?? {};
                if (extensions['http://h5p.org/x-api/h5p-subContentId']) return;

                const result = statement.result ?? {};
                const score = result.score ?? {};
                const now = Date.now();
                const seconds = Math.round((now - since) / 1000);
                since = now;
                post(config.trackUrl, config.csrf, {
                    completed: true,
                    success: typeof result.success === 'boolean' ? result.success : null,
                    raw: typeof score.raw === 'number' ? score.raw : null,
                    max: typeof score.max === 'number' ? score.max : null,
                    scaled: typeof score.scaled === 'number' ? Math.max(-1, Math.min(1, score.scaled)) : null,
                    seconds,
                })
                    .then((saved) => announce(saved, config.messages))
                    .catch(() => window.Alpine?.store('toasts')?.push(config.messages.failed, 'error'));
            });
        },
    };
}

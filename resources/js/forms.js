/* ---------------------------------------------------------------------------
 * Form helpers that apply to every page:
 *  - A form is sent once: further submits are ignored and the clicked button shows a spinner until the next page loads.
 *  - Forms marked data-unsaved warn before leaving the page with changes that were not saved.
 *  - Ctrl/Cmd+S saves the form marked data-unsaved (or the form the cursor is in).
 *  - After a failed save, the first field with an error is scrolled into view and focused.
 *  - Picking an image in a file input shows a preview of it (opt out with data-no-preview).
 * Opt out of locking with data-no-lock on the form.
 * ------------------------------------------------------------------------- */

const LOCK_CLASS = 'is-submitting';

function lock(form, submitter) {
    if (form.method.toLowerCase() === 'get' || form.hasAttribute('data-no-lock') || form.target === '_blank') {
        return;
    }
    form.classList.add(LOCK_CLASS);
    // Disable after the browser has read the form's fields, so the clicked button's name/value is still sent.
    setTimeout(() => {
        // Not `disabled`: that would grey the buttons out. The lock class already stops a second submit.
        submitButtons(form).forEach((button) => {
            button.setAttribute('aria-busy', 'true');
            button.setAttribute('aria-disabled', 'true');
        });
        if (submitter) submitter.classList.add('is-loading');
    }, 0);
    // A response that does not leave the page (a file download, for example) must not leave the form stuck.
    setTimeout(unlockAll, 15000);
}

// The form's own submit buttons, including those outside it that point at it with form="id".
function submitButtons(form) {
    return [...form.elements].filter((el) => el.matches('button[type=submit], button:not([type]), input[type=submit]'));
}

function unlockAll() {
    document.querySelectorAll(`form.${LOCK_CLASS}`).forEach((form) => form.classList.remove(LOCK_CLASS));
    document.querySelectorAll('[aria-busy="true"]').forEach((button) => {
        button.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
        button.classList.remove('is-loading');
    });
}

export function registerFormHelpers() {
    let leaving = false;

    // Bubble phase: confirm() dialogs and Alpine @submit handlers have already had their say.
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (form.classList.contains(LOCK_CLASS)) {
            event.preventDefault(); // Second click while the first is still on its way.
            return;
        }
        leaving = true;
        lock(form, event.submitter);
    });

    // Coming back with the browser's back button restores the page from cache: unlock it.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            leaving = false;
            unlockAll();
        }
    });

    // Unsaved changes.
    const dirty = new Set();
    const markDirty = (event) => {
        const form = event.target.closest?.('form[data-unsaved]') ?? event.target.form;
        if (!form?.hasAttribute('data-unsaved')) return;
        dirty.add(form);
        form.setAttribute('data-dirty', '');
    };
    document.addEventListener('input', markDirty, true);
    document.addEventListener('change', markDirty, true);
    window.addEventListener('beforeunload', (event) => {
        if (leaving || ![...dirty].some((form) => form.isConnected)) return;
        event.preventDefault();
        event.returnValue = '';
    });

    // Ctrl/Cmd+S.
    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey) || event.altKey || event.key.toLowerCase() !== 's') return;
        const active = document.activeElement?.closest?.('form');
        const form = active && active.method.toLowerCase() !== 'get' ? active : document.querySelector('form[data-unsaved]');
        if (!form) return;
        event.preventDefault();
        if (form.classList.contains(LOCK_CLASS)) return;
        // Prefer the form's own "save" button when it has several (e.g. Save draft / Publish).
        const buttons = submitButtons(form);
        const preferred = buttons.find((button) => button.hasAttribute('data-save-shortcut')) ?? buttons[0];
        form.requestSubmit(preferred);
    });
}

function fieldOf(marker) {
    if (marker.matches('input, select, textarea')) return marker;
    // An error hint sits after its field, inside the same wrapper.
    let node = marker.parentElement;
    while (node && node !== document.body) {
        const field = node.querySelector('input:not([type=hidden]), select, textarea');
        if (field) return field;
        node = node.parentElement;
    }
    return null;
}

export function focusFirstError() {
    if (!document.querySelector('[data-form-errors]')) return;
    const marker = document.querySelector('main [aria-invalid="true"], main [data-field-error]');
    if (!marker) return;
    const field = fieldOf(marker);
    const target = field && field.offsetParent !== null ? field : marker;
    requestAnimationFrame(() => {
        target.scrollIntoView({ block: 'center', behavior: 'smooth' });
        if (target === field) field.focus({ preventScroll: true });
    });
}

function formatSize(bytes) {
    if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function registerFilePreviews() {
    // data-max-bytes: refuse a file the server would reject before the whole upload is sent.
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxBytes) return;
        const max = Number(input.dataset.maxBytes);
        const file = input.files?.[0];
        input.setCustomValidity(file && max > 0 && file.size > max ? input.dataset.maxMessage || `${file.name}: ${formatSize(file.size)} > ${formatSize(max)}` : '');
        input.reportValidity();
    });

    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || input.hasAttribute('data-no-preview')) return;
        let box = input.nextElementSibling?.matches?.('[data-file-preview]') ? input.nextElementSibling : null;
        const file = input.files?.[0];
        if (!file) {
            box?.remove();
            return;
        }
        if (!box) {
            box = document.createElement('div');
            box.setAttribute('data-file-preview', '');
            box.className = 'mt-2 flex items-center gap-3 rounded-2lg bg-background-tertiary-default p-2 text-caption-1-medium text-text-secondary';
            input.after(box);
        }
        box.replaceChildren();
        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = '';
            img.className = 'size-14 shrink-0 rounded-lg object-cover';
            img.onload = () => URL.revokeObjectURL(img.src);
            box.append(img);
        }
        const text = document.createElement('span');
        text.className = 'min-w-0 truncate';
        text.textContent = `${file.name} · ${formatSize(file.size)}`;
        box.append(text);
    });
}

/* Sticky side columns: data-sticky keeps an element in view while the page scrolls (lg and up).
 * One taller than the screen scrolls along until its end is visible, then stays, so the save
 * button at its end can always be reached. */
export function registerStickySides() {
    const items = new Set();
    const update = (el) => {
        const header = 80; // top bar (56px) + gap
        const room = window.innerHeight - el.offsetHeight - 16;
        el.style.top = `${Math.min(header, room)}px`;
    };
    const observer = 'ResizeObserver' in window ? new ResizeObserver((entries) => entries.forEach((e) => update(e.target))) : null;
    const scan = () => document.querySelectorAll('[data-sticky]').forEach((el) => {
        if (items.has(el)) return;
        items.add(el);
        update(el);
        observer?.observe(el);
    });
    scan();
    window.addEventListener('resize', () => items.forEach(update), { passive: true });
}

/* ---------------------------------------------------------------------------
 * Rich text editor (TipTap) — a WYSIWYG editor with a toolbar, image upload
 * (button, drag & drop, paste), tables, task lists, a source view and full screen.
 *
 * Two formats:
 *  - "markdown": loads and saves Markdown, so fields that store Markdown keep working.
 *  - "html": saves HTML (sanitized on the server) and adds alignment, highlight,
 *    buttons, image layout and YouTube/Vimeo embeds. Used by pages.
 *
 * Markup lives in resources/views/components/ui/rich-editor.blade.php.
 * ------------------------------------------------------------------------- */

let modules;
async function loadTiptap() {
    modules ??= Promise.all([
        import('@tiptap/core'),
        import('@tiptap/starter-kit'),
        import('@tiptap/extension-link'),
        import('@tiptap/extension-image'),
        import('@tiptap/extension-table'),
        import('@tiptap/extension-list'),
        import('@tiptap/extensions'),
        import('@tiptap/markdown'),
        import('@tiptap/extension-text-align'),
        import('@tiptap/extension-highlight'),
        import('@tiptap/extension-youtube'),
    ]);

    return modules;
}

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export default (options = {}) => {
    // The editor lives outside Alpine's reactive proxy: ProseMirror breaks when its objects are wrapped.
    let editor = null;
    const html = options.format === 'html';

    return {
        ready: false,
        failed: false,
        tick: 0,
        source: false,
        sourceText: '',
        fullscreen: false,
        panel: null,
        url: '',
        text: '',
        newTab: false,
        uploading: false,
        error: '',
        words: 0,
        html,
        canUpload: Boolean(options.uploadUrl),

        async init() {
            try {
                await this.boot();
            } catch (e) {
                console.error(e);
                this.failed = true; // The plain textarea stays usable.
            }
        },

        async boot() {
            const [core, starter, linkMod, imageMod, tableMod, listMod, extras, markdownMod, alignMod, highlightMod, youtubeMod] = await loadTiptap();
            const input = this.$refs.input;

            const Link = linkMod.default.extend({
                addAttributes() {
                    return { ...this.parent?.(), class: { default: null } };
                },
            });
            const Image = imageMod.default.extend({
                addAttributes() {
                    return {
                        ...this.parent?.(),
                        align: {
                            default: null,
                            parseHTML: (el) => (el.className.match(/align-(left|center|right|wide)/) || [])[1] || null,
                            renderHTML: (a) => (a.align ? { class: `align-${a.align}` } : {}),
                        },
                        width: {
                            default: null,
                            parseHTML: (el) => el.style.width || null,
                            renderHTML: (a) => (a.width ? { style: `width: ${a.width}` } : {}),
                        },
                    };
                },
            });

            const extensions = [
                starter.StarterKit.configure({ heading: { levels: [2, 3, 4] }, link: false, underline: html ? {} : false }),
                Link.configure({ openOnClick: false, autolink: true, defaultProtocol: 'https', HTMLAttributes: { rel: null, target: null } }),
                Image.configure({ allowBase64: false }),
                tableMod.TableKit.configure({ table: { resizable: false } }),
                listMod.TaskList,
                listMod.TaskItem.configure({ nested: true }),
                extras.Placeholder.configure({ placeholder: options.placeholder || '' }),
                extras.CharacterCount,
            ];
            if (html) {
                extensions.push(
                    alignMod.TextAlign.configure({ types: ['heading', 'paragraph'] }),
                    highlightMod.Highlight,
                    youtubeMod.Youtube.configure({ nocookie: true, controls: true, width: 640, height: 360 }),
                );
            } else {
                extensions.push(markdownMod.Markdown);
            }

            editor = new core.Editor({
                element: this.$refs.content,
                extensions,
                content: input.value || '',
                contentType: html ? 'html' : 'markdown',
                editorProps: {
                    attributes: {
                        class: 'prose-lms rich-editor-content',
                        'aria-label': options.label || '',
                        'aria-multiline': 'true',
                        role: 'textbox',
                    },
                    handlePaste: (view, event) => this.uploadFiles(event.clipboardData?.files),
                    handleDrop: (view, event) => this.uploadFiles(event.dataTransfer?.files, view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos),
                },
                onUpdate: () => this.sync(),
                onTransaction: () => this.tick++,
            });

            this.ready = true;
            this.sync(false);

            // Keep the form value current right before submit (e.g. while the source view is open).
            input.form?.addEventListener('submit', () => {
                if (this.source) this.applySource();
                this.sync(false);
            });
        },

        destroy() {
            editor?.destroy();
        },

        /* ------------------------------------------------------------ state */

        value() {
            if (!editor || editor.isEmpty) return '';
            return html ? editor.getHTML() : editor.getMarkdown();
        },

        sync(notify = true) {
            if (!editor) return;
            const input = this.$refs.input;
            const before = input.value;
            input.value = this.value();
            this.words = editor.storage.characterCount?.words() ?? 0;
            if (notify && before !== input.value) input.dispatchEvent(new Event('input', { bubbles: true }));
        },

        is(name, attrs = {}) {
            this.tick; // Re-evaluate on every transaction.
            return editor ? editor.isActive(name, attrs) : false;
        },

        isAligned(value) {
            this.tick;
            return editor ? editor.isActive({ textAlign: value }) : false;
        },

        can(command) {
            this.tick;
            return editor ? editor.can()[command]?.() : false;
        },

        get block() {
            this.tick;
            if (!editor) return 'paragraph';
            for (const level of [2, 3, 4]) if (editor.isActive('heading', { level })) return `h${level}`;
            if (editor.isActive('codeBlock')) return 'code';
            return 'paragraph';
        },

        set block(value) {
            const chain = editor.chain().focus();
            if (value === 'paragraph') chain.setParagraph().run();
            else if (value === 'code') chain.toggleCodeBlock().run();
            else chain.setHeading({ level: Number(value.slice(1)) }).run();
        },

        /* ---------------------------------------------------------- commands */

        run(command, ...args) {
            editor?.chain().focus()[command](...args).run();
        },

        insertTable() {
            this.run('insertTable', { rows: 3, cols: 3, withHeaderRow: true });
        },

        imageAttr(key, value) {
            const current = editor.getAttributes('image')[key];
            editor.chain().focus().updateAttributes('image', { [key]: current === value ? null : value }).run();
        },

        imageAlt() {
            this.tick;
            return editor?.getAttributes('image').alt || '';
        },

        setImageAlt(value) {
            editor.chain().updateAttributes('image', { alt: value || null }).run();
        },

        /* ------------------------------------------------------------ panels */

        openPanel(name) {
            this.error = '';
            if (this.panel === name) {
                this.panel = null;
                return;
            }
            const { from, to } = editor.state.selection;
            this.text = editor.state.doc.textBetween(from, to, ' ');
            this.url = name === 'link' || name === 'button' ? editor.getAttributes('link').href || '' : '';
            this.newTab = editor.getAttributes('link').target === '_blank';
            this.panel = name;
            this.$nextTick(() => this.$refs.panelUrl?.focus());
        },

        closePanel() {
            this.panel = null;
            editor?.commands.focus();
        },

        applyPanel() {
            const url = this.url.trim();
            if (this.panel === 'link' || this.panel === 'button') {
                this.applyLink(url, this.panel === 'button');
            } else if (this.panel === 'image') {
                if (!url) return;
                editor.chain().focus().setImage({ src: url, alt: this.text || null }).run();
            } else if (this.panel === 'video') {
                const ok = editor.chain().focus().setYoutubeVideo({ src: url }).run();
                if (!ok) {
                    this.error = options.messages?.badVideo || 'Unsupported video address.';
                    return;
                }
            }
            this.panel = null;
        },

        applyLink(url, asButton) {
            const chain = editor.chain().focus().extendMarkRange('link');
            if (!url) {
                chain.unsetLink().run();
                return;
            }
            const attrs = { href: url, target: this.newTab ? '_blank' : null, class: asButton ? 'btn' : null };
            if (editor.state.selection.empty && !editor.isActive('link')) {
                const label = this.text || (asButton ? options.messages?.button || 'Button' : url);
                const content = { type: 'text', text: label, marks: [{ type: 'link', attrs }] };
                editor.chain().focus().insertContent(asButton ? { type: 'paragraph', content: [content] } : content).run();
            } else {
                chain.setLink(attrs).run();
            }
        },

        removeLink() {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            this.panel = null;
        },

        /* ------------------------------------------------------------ images */

        pickImage() {
            this.$refs.file.click();
        },

        async onFile(event) {
            await this.uploadFiles(event.target.files);
            event.target.value = '';
        },

        uploadFiles(files, pos) {
            const images = Array.from(files || []).filter((f) => f.type.startsWith('image/'));
            if (!images.length || !this.canUpload) return false;
            this.doUpload(images, pos);
            return true;
        },

        async doUpload(images, pos) {
            this.uploading = true;
            this.error = '';
            try {
                for (const file of images) {
                    const body = new FormData();
                    body.append('image', file);
                    const response = await fetch(options.uploadUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                        body,
                    });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.url) {
                        throw new Error(data.errors?.image?.[0] || data.message || options.messages?.uploadFailed || 'Upload failed.');
                    }
                    const node = { type: 'image', attrs: { src: data.url, alt: file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ') } };
                    if (pos != null) editor.chain().focus().insertContentAt(pos, node).run();
                    else editor.chain().focus().insertContent(node).run();
                }
            } catch (e) {
                this.error = e.message;
            } finally {
                this.uploading = false;
            }
        },

        /* ------------------------------------------------------ source & view */

        toggleSource() {
            if (this.source) {
                this.applySource();
                this.source = false;
                this.$nextTick(() => editor.commands.focus());
            } else {
                this.sourceText = this.value();
                this.source = true;
                this.$nextTick(() => this.$refs.source?.focus());
            }
        },

        applySource() {
            editor.commands.setContent(this.sourceText, { contentType: html ? 'html' : 'markdown', emitUpdate: true });
            this.sync();
        },

        toggleFullscreen() {
            this.fullscreen = !this.fullscreen;
            document.documentElement.classList.toggle('overflow-hidden', this.fullscreen);
        },
    };
};

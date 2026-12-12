{{--
    Rich text editor (TipTap). The value lives in a hidden <textarea name="…">, so forms post it as usual.
    format: "markdown" stores Markdown (existing fields), "html" stores HTML (pages; sanitized on save).
--}}
@props(['name', 'value' => null, 'id' => null, 'format' => 'markdown', 'rows' => 12, 'placeholder' => null, 'minHeight' => null, 'invalid' => false, 'label' => null])
@php
    $html = $format === 'html';
    $uploadUrl = auth()->user()?->can('access-studio') ? route('studio.editor.images') : null;
    $config = [
        'format' => $html ? 'html' : 'markdown',
        'uploadUrl' => $uploadUrl,
        'placeholder' => $placeholder ?? __('Start writing…'),
        'label' => $label,
        'messages' => [
            'uploadFailed' => __('The image could not be uploaded.'),
            'badVideo' => __('Paste a YouTube or Vimeo address.'),
            'button' => __('Button'),
        ],
    ];
    $btn = 'flex size-8 shrink-0 items-center justify-center rounded-lg text-[18px] text-foreground-icon-secondary outline-none hover:bg-background-secondary-hover hover:text-foreground-icon-primary focus-visible:ring-2 focus-visible:ring-border-focus-ring disabled:opacity-40';
    $on = 'bg-background-secondary-default text-foreground-icon-primary';
    $sep = 'mx-1 h-5 w-px shrink-0 bg-separator-border';
@endphp
<div x-data="richEditor(@js($config))"
     {{ $attributes->class(['rich-editor flex w-full flex-col overflow-clip rounded-2lg border bg-background-primary-default', 'border-text-destructive' => $invalid, 'border-border-button-default' => ! $invalid]) }}
     :class="{ 'rich-editor--fullscreen': fullscreen }"
     @keydown.escape="fullscreen && toggleFullscreen()"
     @keydown.ctrl.k.prevent="ready && ! source && openPanel('link')"
     @keydown.meta.k.prevent="ready && ! source && openPanel('link')"
     style="--editor-min-height: {{ $minHeight ?: ($rows * 1.6).'rem' }}">

    {{-- Toolbar, panels and messages stay in view under the top bar while the text scrolls. --}}
    <div class="rich-editor-bar sticky top-14 z-20 flex flex-col rounded-t-2lg bg-background-primary-default">
    {{-- Toolbar --}}
    <div role="toolbar" aria-label="{{ __('Formatting') }}" aria-controls="{{ $id ?? $name }}-content"
         class="flex flex-wrap items-center gap-0.5 border-b border-separator-border bg-background-primary-default p-1.5" x-show="ready && ! failed" x-cloak>
        <button type="button" class="{{ $btn }}" title="{{ __('Undo') }}" aria-label="{{ __('Undo') }}" @mousedown.prevent @click="run('undo')" :disabled="! can('undo')"><i class="ri-arrow-go-back-line"></i></button>
        <button type="button" class="{{ $btn }}" title="{{ __('Redo') }}" aria-label="{{ __('Redo') }}" @mousedown.prevent @click="run('redo')" :disabled="! can('redo')"><i class="ri-arrow-go-forward-line"></i></button>
        <span class="{{ $sep }}"></span>

        <select x-model="block" :disabled="source" aria-label="{{ __('Text style') }}"
                class="h-8 rounded-lg border-0 bg-transparent px-2 text-body-2-medium text-text-primary outline-none hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring">
            <option value="paragraph">{{ __('Paragraph') }}</option>
            <option value="h2">{{ __('Heading 2') }}</option>
            <option value="h3">{{ __('Heading 3') }}</option>
            <option value="h4">{{ __('Heading 4') }}</option>
            <option value="code">{{ __('Code block') }}</option>
        </select>
        <span class="{{ $sep }}"></span>

        <button type="button" class="{{ $btn }}" :class="is('bold') && @js($on)" :aria-pressed="is('bold')" title="{{ __('Bold') }} (Ctrl+B)" aria-label="{{ __('Bold') }}" @mousedown.prevent @click="run('toggleBold')"><i class="ri-bold"></i></button>
        <button type="button" class="{{ $btn }}" :class="is('italic') && @js($on)" :aria-pressed="is('italic')" title="{{ __('Italic') }} (Ctrl+I)" aria-label="{{ __('Italic') }}" @mousedown.prevent @click="run('toggleItalic')"><i class="ri-italic"></i></button>
        @if ($html)
            <button type="button" class="{{ $btn }}" :class="is('underline') && @js($on)" :aria-pressed="is('underline')" title="{{ __('Underline') }} (Ctrl+U)" aria-label="{{ __('Underline') }}" @mousedown.prevent @click="run('toggleUnderline')"><i class="ri-underline"></i></button>
        @endif
        <button type="button" class="{{ $btn }}" :class="is('strike') && @js($on)" :aria-pressed="is('strike')" title="{{ __('Strikethrough') }}" aria-label="{{ __('Strikethrough') }}" @mousedown.prevent @click="run('toggleStrike')"><i class="ri-strikethrough"></i></button>
        @if ($html)
            <button type="button" class="{{ $btn }}" :class="is('highlight') && @js($on)" :aria-pressed="is('highlight')" title="{{ __('Highlight') }}" aria-label="{{ __('Highlight') }}" @mousedown.prevent @click="run('toggleHighlight')"><i class="ri-mark-pen-line"></i></button>
        @endif
        <button type="button" class="{{ $btn }}" :class="is('code') && @js($on)" :aria-pressed="is('code')" title="{{ __('Inline code') }}" aria-label="{{ __('Inline code') }}" @mousedown.prevent @click="run('toggleCode')"><i class="ri-code-line"></i></button>
        <button type="button" class="{{ $btn }}" :class="(is('link') && ! is('link', { class: 'btn' })) && @js($on)" title="{{ __('Link') }} (Ctrl+K)" aria-label="{{ __('Link') }}" @mousedown.prevent @click="openPanel('link')"><i class="ri-link"></i></button>
        <span class="{{ $sep }}"></span>

        @if ($html)
            <button type="button" class="{{ $btn }}" :class="isAligned('left') && @js($on)" title="{{ __('Align left') }}" aria-label="{{ __('Align left') }}" @mousedown.prevent @click="run('setTextAlign', 'left')"><i class="ri-align-left"></i></button>
            <button type="button" class="{{ $btn }}" :class="isAligned('center') && @js($on)" title="{{ __('Align center') }}" aria-label="{{ __('Align center') }}" @mousedown.prevent @click="run('setTextAlign', 'center')"><i class="ri-align-center"></i></button>
            <button type="button" class="{{ $btn }}" :class="isAligned('right') && @js($on)" title="{{ __('Align right') }}" aria-label="{{ __('Align right') }}" @mousedown.prevent @click="run('setTextAlign', 'right')"><i class="ri-align-right"></i></button>
            <span class="{{ $sep }}"></span>
        @endif

        <button type="button" class="{{ $btn }}" :class="is('bulletList') && @js($on)" title="{{ __('Bulleted list') }}" aria-label="{{ __('Bulleted list') }}" @mousedown.prevent @click="run('toggleBulletList')"><i class="ri-list-unordered"></i></button>
        <button type="button" class="{{ $btn }}" :class="is('orderedList') && @js($on)" title="{{ __('Numbered list') }}" aria-label="{{ __('Numbered list') }}" @mousedown.prevent @click="run('toggleOrderedList')"><i class="ri-list-ordered"></i></button>
        <button type="button" class="{{ $btn }}" :class="is('taskList') && @js($on)" title="{{ __('Checklist') }}" aria-label="{{ __('Checklist') }}" @mousedown.prevent @click="run('toggleTaskList')"><i class="ri-list-check-3"></i></button>
        <button type="button" class="{{ $btn }}" :class="is('blockquote') && @js($on)" title="{{ __('Quote') }}" aria-label="{{ __('Quote') }}" @mousedown.prevent @click="run('toggleBlockquote')"><i class="ri-double-quotes-l"></i></button>
        <button type="button" class="{{ $btn }}" title="{{ __('Divider') }}" aria-label="{{ __('Divider') }}" @mousedown.prevent @click="run('setHorizontalRule')"><i class="ri-separator"></i></button>
        <span class="{{ $sep }}"></span>

        <button type="button" class="{{ $btn }}" title="{{ __('Image') }}" aria-label="{{ __('Image') }}" @mousedown.prevent @click="openPanel('image')"><i class="ri-image-add-line"></i></button>
        @if ($html)
            <button type="button" class="{{ $btn }}" title="{{ __('Video') }}" aria-label="{{ __('Video') }}" @mousedown.prevent @click="openPanel('video')"><i class="ri-video-add-line"></i></button>
            <button type="button" class="{{ $btn }}" :class="is('link', { class: 'btn' }) && @js($on)" title="{{ __('Button') }}" aria-label="{{ __('Button') }}" @mousedown.prevent @click="openPanel('button')"><i class="ri-rectangle-line"></i></button>
        @endif
        <button type="button" class="{{ $btn }}" :class="is('table') && @js($on)" title="{{ __('Table') }}" aria-label="{{ __('Table') }}" @mousedown.prevent @click="is('table') ? openPanel('table') : insertTable()"><i class="ri-table-line"></i></button>

        <div class="ms-auto flex items-center gap-0.5">
            <button type="button" class="{{ $btn }}" :class="source && @js($on)" :aria-pressed="source" title="{{ $html ? __('HTML source') : __('Markdown source') }}" aria-label="{{ $html ? __('HTML source') : __('Markdown source') }}" @click="toggleSource()"><i class="ri-code-s-slash-line"></i></button>
            <button type="button" class="{{ $btn }}" :aria-pressed="fullscreen" :title="fullscreen ? @js(__('Exit full screen')) : @js(__('Full screen'))" :aria-label="fullscreen ? @js(__('Exit full screen')) : @js(__('Full screen'))" @click="toggleFullscreen()"><i :class="fullscreen ? 'ri-fullscreen-exit-line' : 'ri-fullscreen-line'"></i></button>
        </div>
    </div>

    {{-- Panels: link / button / image / video / table --}}
    <div x-show="panel" x-cloak class="flex flex-col gap-2 border-b border-separator-border bg-background-secondary-default p-3" @keydown.escape.stop="closePanel()">
        <template x-if="panel === 'table'">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="me-1 text-body-2-semibold text-text-primary">{{ __('Table') }}</span>
                <x-ui.button type="button" size="small" variant="secondary" @mousedown.prevent @click="run('addRowAfter')">{{ __('Add row') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="secondary" @mousedown.prevent @click="run('addColumnAfter')">{{ __('Add column') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="secondary" @mousedown.prevent @click="run('deleteRow')">{{ __('Delete row') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="secondary" @mousedown.prevent @click="run('deleteColumn')">{{ __('Delete column') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="secondary" @mousedown.prevent @click="run('toggleHeaderRow')">{{ __('Header row') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="ghost" class="text-text-destructive" @mousedown.prevent @click="run('deleteTable'); panel = null">{{ __('Delete table') }}</x-ui.button>
                <x-ui.button type="button" size="small" variant="ghost" class="ms-auto" @click="closePanel()">{{ __('Close') }}</x-ui.button>
            </div>
        </template>
        <template x-if="panel && panel !== 'table'">
            <div class="flex flex-col gap-2" @keydown.enter.prevent="applyPanel()">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <label class="flex flex-1 flex-col gap-1">
                        <span class="text-caption-1-medium text-text-secondary"
                              x-text="{ link: @js(__('Link address')), button: @js(__('Button link')), image: @js(__('Image address')), video: @js(__('YouTube or Vimeo address')) }[panel]"></span>
                        <input x-ref="panelUrl" x-model="url" type="text" inputmode="url" placeholder="https://"
                               class="h-9 rounded-lg border border-border-button-default bg-background-primary-default px-2.5 text-body-2-regular text-text-primary outline-none focus:ring-2 focus:ring-border-focus-ring">
                    </label>
                    <label class="flex flex-1 flex-col gap-1" x-show="panel !== 'video'">
                        <span class="text-caption-1-medium text-text-secondary" x-text="panel === 'image' ? @js(__('Alt text (describe the image)')) : @js(__('Text'))"></span>
                        <input x-model="text" type="text"
                               class="h-9 rounded-lg border border-border-button-default bg-background-primary-default px-2.5 text-body-2-regular text-text-primary outline-none focus:ring-2 focus:ring-border-focus-ring">
                    </label>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex items-center gap-1.5 text-body-2-regular text-text-secondary" x-show="panel === 'link' || panel === 'button'">
                        <input type="checkbox" x-model="newTab" class="size-4 rounded accent-accent-600"> {{ __('Open in a new tab') }}
                    </label>
                    <template x-if="panel === 'image' && canUpload">
                        <x-ui.button type="button" size="small" variant="secondary" icon="ri-upload-2-line" @click="pickImage()">{{ __('Upload from computer') }}</x-ui.button>
                    </template>
                    <div class="ms-auto flex items-center gap-2">
                        <x-ui.button type="button" size="small" variant="ghost" x-show="(panel === 'link' || panel === 'button') && is('link')" @click="removeLink()">{{ __('Remove link') }}</x-ui.button>
                        <x-ui.button type="button" size="small" variant="ghost" @click="closePanel()">{{ __('Cancel') }}</x-ui.button>
                        <x-ui.button type="button" size="small" @click="applyPanel()">{{ __('Apply') }}</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Image bar: shows while an image is selected --}}
    <div x-show="ready && is('image') && ! source" x-cloak class="flex flex-wrap items-center gap-1 border-b border-separator-border bg-background-secondary-default px-3 py-2">
        <span class="me-1 text-caption-1-semibold text-text-secondary">{{ __('Image') }}</span>
        @if ($html)
            @foreach (['left' => ['ri-align-item-left-line', __('Float left')], 'center' => ['ri-align-item-horizontal-center-line', __('Center')], 'right' => ['ri-align-item-right-line', __('Float right')], 'wide' => ['ri-expand-width-line', __('Full width')]] as $align => [$icon, $title])
                <button type="button" class="{{ $btn }}" :class="is('image', { align: @js($align) }) && @js($on)" title="{{ $title }}" aria-label="{{ $title }}" @mousedown.prevent @click="imageAttr('align', @js($align))"><i class="{{ $icon }}"></i></button>
            @endforeach
            <span class="{{ $sep }}"></span>
            @foreach (['25%', '50%', '75%', '100%'] as $w)
                <button type="button" class="h-8 rounded-lg px-2 text-caption-1-medium text-text-secondary hover:bg-background-secondary-hover" :class="is('image', { width: @js($w) }) && @js($on)" @mousedown.prevent @click="imageAttr('width', @js($w))">{{ $w }}</button>
            @endforeach
            <span class="{{ $sep }}"></span>
        @endif
        <label class="flex min-w-48 flex-1 items-center gap-1.5 text-caption-1-medium text-text-secondary">
            {{ __('Alt text') }}
            <input type="text" :value="imageAlt()" @change="setImageAlt($event.target.value)"
                   class="h-8 min-w-0 flex-1 rounded-lg border border-border-button-default bg-background-primary-default px-2 text-body-2-regular text-text-primary outline-none focus:ring-2 focus:ring-border-focus-ring">
        </label>
        <button type="button" class="{{ $btn }}" title="{{ __('Remove image') }}" aria-label="{{ __('Remove image') }}" @mousedown.prevent @click="run('deleteSelection')"><i class="ri-delete-bin-line"></i></button>
    </div>

    <p x-show="error" x-cloak role="alert" class="border-b border-separator-border bg-background-tertiary-error px-3 py-2 text-body-2-medium text-text-destructive" x-text="error"></p>
    <p x-show="uploading" x-cloak role="status" class="flex items-center gap-2 border-b border-separator-border px-3 py-2 text-body-2-medium text-text-secondary"><i class="ri-loader-4-line animate-spin"></i>{{ __('Uploading image…') }}</p>
    </div>

    {{-- Editing surface --}}
    <div class="relative flex-1">
        <div x-ref="content" id="{{ $id ?? $name }}-content" x-show="! source && ! failed" class="rich-editor-surface"></div>
        <textarea x-ref="source" x-show="source" x-cloak x-model="sourceText" spellcheck="false" aria-label="{{ $html ? __('HTML source') : __('Markdown source') }}"
                  class="rich-editor-source block w-full resize-y border-0 bg-background-secondary-default p-4 font-mono text-[13px] leading-relaxed text-text-primary outline-none"></textarea>
        {{-- The submitted value; also the fallback editor if the rich editor fails to load. --}}
        <textarea x-ref="input" name="{{ $name }}" id="{{ $id ?? $name }}" rows="{{ $rows }}" @if ($label) aria-label="{{ $label }}" @endif
                  :class="failed ? 'block' : 'hidden'"
                  class="hidden w-full resize-y border-0 bg-transparent p-3 font-mono text-body-2-regular text-text-primary outline-none">{{ $value }}</textarea>
    </div>

    <div x-show="ready && ! failed" x-cloak class="flex items-center justify-between gap-3 border-t border-separator-border px-3 py-1.5 text-caption-1-regular text-text-tertiary">
        <span>{{ $uploadUrl ? __('Drag and drop or paste images to upload.') : '' }}</span>
        <span x-text="@js(__(':count words')).replace(':count', words)"></span>
    </div>

    <input type="file" x-ref="file" data-no-preview accept="image/jpeg,image/png,image/webp,image/gif" multiple class="hidden" @change="onFile($event)">
</div>

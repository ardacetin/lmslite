{{-- Drip release for a chapter or lesson. $model: the chapter or lesson; $idPrefix keeps the ids unique; $inherited: what applies
     when "none" is chosen; $useOld: false when several of these forms share a page and the failed one was another. --}}
@php
    $mode = ($useOld ?? true) ? old('release_mode', $model->releaseMode()) : $model->releaseMode();
    $options = ['none' => __('Always available'), 'date' => __('On a date'), 'days' => __('Days after enrolling')];
@endphp
<div class="flex flex-col gap-3" x-data="{ mode: @js($mode) }">
    <x-ui.select name="release_mode" :id="$idPrefix.'release_mode'" :label="__('Release')" :options="$options" :value="$mode" x-model="mode" />
    <div x-show="mode === 'date'" x-cloak>
        <x-ui.input name="release_at" type="datetime-local" :id="$idPrefix.'release_at'" :label="__('Available from')" :value="$model->release_at?->format('Y-m-d\TH:i')" />
    </div>
    <div x-show="mode === 'days'" x-cloak>
        <x-ui.input name="release_after_days" type="number" min="1" max="3650" :id="$idPrefix.'release_after_days'" :label="__('Days after enrolling')" :value="$model->release_after_days" />
    </div>
    <x-ui.hint x-show="mode === 'none'">{{ $inherited ?? __('Learners can open it as soon as they enroll.') }}</x-ui.hint>
    @error('release_at')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
    @error('release_after_days')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
</div>

{{-- One admin-defined sign-up question. Expects $field (SignupField) and $value (stored value or null). --}}
@php
    use App\Enums\SignupFieldType as T;
    $name = 'extra['.$field->id.']';
    $key = $field->key();
    $id = 'extra_'.$field->id;
    $current = old() ? old($key) : $field->formValue($value ?? null);
    $error = $errors->first($key) ?: $errors->first($key.'.*');
@endphp
@switch ($field->type)
    @case (T::Textarea)
        <x-ui.textarea :name="$name" :id="$id" :label="$field->label" :required="$field->required" rows="3" :value="$current" :placeholder="$field->placeholder" :hint="$field->help" />
        @break
    @case (T::Select)
        <x-ui.select :name="$name" :id="$id" :label="$field->label" :required="$field->required" :options="array_combine($field->options ?? [], $field->options ?? [])" :value="$current" :placeholder="$field->placeholder ?: __('Choose…')" :hint="$field->help" />
        @break
    @case (T::Radio)
    @case (T::Checkboxes)
        <fieldset class="flex flex-col gap-1.5" @if($error) aria-invalid="true" @endif>
            <legend class="mb-1.5 text-body-medium text-text-primary">{{ $field->label }}@if ($field->required)<span class="ms-0.5 text-text-error-primary" aria-hidden="true">*</span>@endif</legend>
            <div class="flex flex-col gap-2">
                @foreach ($field->options ?? [] as $i => $option)
                    @if ($field->type === T::Radio)
                        <x-ui.radio :name="$name" :value="$option" :checked="$current === $option" :id="$id.'_'.$i" :label="$option" @if($field->required) required @endif />
                    @else
                        <x-ui.checkbox :name="$name.'[]'" :value="$option" :id="$id.'_'.$i" :checked="in_array($option, (array) $current, true)" :label="$option" />
                    @endif
                @endforeach
            </div>
            @if ($error)<x-ui.hint error>{{ $error }}</x-ui.hint>@elseif ($field->help)<x-ui.hint>{{ $field->help }}</x-ui.hint>@endif
        </fieldset>
        @break
    @case (T::Consent)
        <div class="flex flex-col gap-1.5">
            <input type="hidden" name="{{ $name }}" value="0">
            <x-ui.checkbox :name="$name" :id="$id" :checked="(bool) $current" :label="$field->label.($field->required ? ' *' : '')" :description="$field->help" />
            @if ($error)<x-ui.hint error>{{ $error }}</x-ui.hint>@endif
        </div>
        @break
    @default
        <x-ui.input :name="$name" :id="$id" :label="$field->label" :required="$field->required" :value="$current" :placeholder="$field->placeholder" :hint="$field->help"
            :type="match ($field->type) { T::Number => 'number', T::Phone => 'tel', T::Date => 'date', default => 'text' }"
            :autocomplete="$field->type === T::Phone ? 'tel' : null" />
@endswitch

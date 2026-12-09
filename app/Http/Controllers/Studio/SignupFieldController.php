<?php

namespace App\Http\Controllers\Studio;

use App\Enums\SignupFieldType;
use App\Http\Controllers\Controller;
use App\Models\SignupField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SignupFieldController extends Controller
{
    public function index()
    {
        return view('studio.signup-fields.index', [
            'fields' => SignupField::query()->withCount('answers')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('studio.signup-fields.form', ['field' => new SignupField(['type' => SignupFieldType::Text, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $field = SignupField::create($this->validated($request) + ['position' => (int) SignupField::max('position') + 1]);

        return redirect()->route('studio.signup-fields.index')->with('success', __('Question ":label" added to the sign-up form.', ['label' => $field->label]));
    }

    public function edit(SignupField $field)
    {
        return view('studio.signup-fields.form', ['field' => $field->loadCount('answers')]);
    }

    public function update(Request $request, SignupField $field)
    {
        $field->update($this->validated($request, $field));

        return redirect()->route('studio.signup-fields.index')->with('success', __('Question saved.'));
    }

    public function toggle(SignupField $field)
    {
        $field->update(['is_active' => ! $field->is_active]);

        return back()->with('success', $field->is_active ? __('The question is shown on the sign-up form.') : __('The question is hidden. Answers already given are kept.'));
    }

    public function destroy(SignupField $field)
    {
        $field->delete(); // answers are removed with it (cascade)

        return redirect()->route('studio.signup-fields.index')->with('success', __('Question deleted.'));
    }

    public function reorder(Request $request)
    {
        $ids = $request->validate(['fields' => ['required', 'array'], 'fields.*' => ['integer']])['fields'];

        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                SignupField::whereKey($id)->update(['position' => $i]);
            }
        });

        return response()->json(['message' => __('Order saved.')]);
    }

    protected function validated(Request $request, ?SignupField $field = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(SignupFieldType::class)],
            'options' => ['nullable', 'string', 'max:5000'],
            'help' => ['nullable', 'string', 'max:500'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'required' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $type = SignupFieldType::from($data['type']);
        $options = collect(preg_split('/\R/', (string) ($data['options'] ?? '')))
            ->map(fn ($o) => trim($o))->filter(fn ($o) => $o !== '')->unique()->values();

        if ($type->hasOptions() && $options->count() < 2) {
            throw ValidationException::withMessages(['options' => __('Add at least two options, one per line.')]);
        }
        if ($options->contains(fn ($o) => mb_strlen($o) > 255)) {
            throw ValidationException::withMessages(['options' => __('Each option can be at most 255 characters.')]);
        }

        return [
            'label' => $data['label'],
            'type' => $type,
            'options' => $type->hasOptions() ? $options->all() : null,
            'help' => $data['help'] ?? null,
            'placeholder' => in_array($type, [SignupFieldType::Consent, SignupFieldType::Radio, SignupFieldType::Checkboxes, SignupFieldType::Date], true) ? null : ($data['placeholder'] ?? null),
            'required' => $request->boolean('required'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}

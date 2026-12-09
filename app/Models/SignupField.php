<?php

namespace App\Models;

use App\Enums\SignupFieldType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** An extra question on the sign-up form, managed by admins. */
class SignupField extends Model
{
    protected $fillable = ['label', 'type', 'options', 'help', 'placeholder', 'required', 'is_active', 'position'];

    protected function casts(): array
    {
        return [
            'type' => SignupFieldType::class,
            'options' => 'array',
            'required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SignupAnswer::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    /** Form input key: extra[<id>]. */
    public function key(): string
    {
        return 'extra.'.$this->id;
    }

    /** @return array<string, array> validation rules keyed by input path */
    public function rules(): array
    {
        $presence = $this->required ? 'required' : 'nullable';
        $options = $this->options ?? [];

        return match ($this->type) {
            SignupFieldType::Text => [$this->key() => [$presence, 'string', 'max:255']],
            SignupFieldType::Textarea => [$this->key() => [$presence, 'string', 'max:5000']],
            SignupFieldType::Number => [$this->key() => [$presence, 'numeric', 'between:-999999999,999999999']],
            SignupFieldType::Phone => [$this->key() => [$presence, 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/']],
            SignupFieldType::Date => [$this->key() => [$presence, 'date']],
            SignupFieldType::Select, SignupFieldType::Radio => [$this->key() => [$presence, 'string', Rule::in($options)]],
            SignupFieldType::Checkboxes => [
                $this->key() => [$this->required ? 'required' : 'nullable', 'array', $this->required ? 'min:1' : 'min:0'],
                $this->key().'.*' => ['string', Rule::in($options)],
            ],
            SignupFieldType::Consent => [$this->key() => $this->required ? ['accepted'] : ['nullable', 'boolean']],
        };
    }

    /** Normalise a submitted value for storage (null = no answer). */
    public function normalize(mixed $value): ?string
    {
        if ($this->type === SignupFieldType::Checkboxes) {
            $values = array_values(array_intersect($this->options ?? [], (array) $value));

            return $values ? json_encode($values, JSON_UNESCAPED_UNICODE) : null;
        }
        if ($this->type === SignupFieldType::Consent) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : null;
        }

        return filled($value) ? trim((string) $value) : null;
    }

    /** The stored value as the form expects it (array for multiple choice). */
    public function formValue(?string $stored): mixed
    {
        return $this->type === SignupFieldType::Checkboxes ? (json_decode((string) $stored, true) ?: []) : $stored;
    }

    /** Human-readable answer for admin screens and exports. */
    public function display(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }

        return match ($this->type) {
            SignupFieldType::Checkboxes => implode(', ', $this->formValue($stored)),
            SignupFieldType::Consent => __('Yes'),
            SignupFieldType::Date => rescue(fn () => Carbon::parse($stored)->translatedFormat('d F Y'), $stored, false),
            default => $stored,
        };
    }
}

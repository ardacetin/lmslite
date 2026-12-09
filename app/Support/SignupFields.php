<?php

namespace App\Support;

use App\Models\SignupAnswer;
use App\Models\SignupField;
use App\Models\User;
use Illuminate\Support\Collection;

/** Extra sign-up questions: validation and storage of the answers. */
class SignupFields
{
    /** @return Collection<int, SignupField> */
    public static function active(): Collection
    {
        return SignupField::query()->active()->get();
    }

    public static function rules(?Collection $fields = null): array
    {
        return ($fields ?? static::active())->flatMap(fn (SignupField $f) => $f->rules())->all();
    }

    /** Field labels for validation messages ("The Phone field is required."). */
    public static function attributes(?Collection $fields = null): array
    {
        return ($fields ?? static::active())->flatMap(fn (SignupField $f) => [$f->key() => $f->label, $f->key().'.*' => $f->label])->all();
    }

    /** Store the answers to the given fields; an empty answer removes the stored one. */
    public static function save(User $user, array $input, ?Collection $fields = null): void
    {
        foreach ($fields ?? static::active() as $field) {
            $value = $field->normalize($input[$field->id] ?? null);
            if ($value === null) {
                SignupAnswer::query()->where('user_id', $user->id)->where('signup_field_id', $field->id)->delete();
            } else {
                SignupAnswer::query()->updateOrCreate(['user_id' => $user->id, 'signup_field_id' => $field->id], ['value' => $value]);
            }
        }
    }

    /** @return array<int, string> field id => stored value */
    public static function answersFor(User $user): array
    {
        return SignupAnswer::query()->where('user_id', $user->id)->pluck('value', 'signup_field_id')->all();
    }
}

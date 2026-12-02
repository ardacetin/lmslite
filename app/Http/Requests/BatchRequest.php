<?php

namespace App\Http\Requests;

use App\Enums\BatchMedium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by policy in the controller
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'batch_details' => ['nullable', 'string', 'max:100000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'timezone' => ['required', 'timezone'],
            'medium' => ['required', Rule::enum(BatchMedium::class)],
            'seat_count' => ['nullable', 'integer', 'min:1'],
            'last_enrollment_date' => ['nullable', 'date', 'before_or_equal:end_date'],
            'allow_self_enrollment' => ['boolean'],
            'published' => ['boolean'],
            'certification' => ['boolean'],
            'evaluation_required' => ['boolean'],
            'evaluation_end_date' => ['nullable', 'date'],
            'show_live_class' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
            'instructors' => ['nullable', 'array'],
            'instructors.*' => ['integer', 'exists:users,id'],
        ];
    }
}

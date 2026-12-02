<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by policy in the controller
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'short_introduction' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:100000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'video_link' => ['nullable', 'url', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'instructors' => ['nullable', 'array'],
            'instructors.*' => ['integer', 'exists:users,id'],
        ];
    }

    /** @return array<string> */
    public function tagList(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn ($t) => trim($t))->filter()->unique()->take(10)->values()->all();
    }
}

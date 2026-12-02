<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by policy in the controller
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'tags' => ['nullable', 'string', 'max:255'],
            'published' => ['boolean'],
            'featured' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string> */
    public function tagList(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn ($t) => trim($t))->filter()->unique()->take(10)->values()->all();
    }
}

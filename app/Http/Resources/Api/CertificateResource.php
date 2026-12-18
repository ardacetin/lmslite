<?php

namespace App\Http\Resources\Api;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Certificate */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'user' => $this->whenLoaded('user', fn () => UserResource::summary($this->user)),
            'course' => $this->whenLoaded('course', fn () => CourseResource::summary($this->course)),
            'batch_id' => $this->batch_id,
            'issue_date' => $this->issue_date?->toDateString(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'published' => (bool) $this->published,
            'url' => route('certificates.show', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

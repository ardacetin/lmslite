<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\Api\CertificateResource;
use App\Models\Certificate;
use Illuminate\Http\Request;

class CertificateController extends ApiController
{
    public function index(Request $request)
    {
        [$filters, $perPage] = $this->listQuery($request, [
            'user_id' => ['sometimes', 'integer'],
            'course_id' => ['sometimes', 'integer'],
        ]);

        $certificates = Certificate::query()->with('user', 'course')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['course_id'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        return CertificateResource::collection($certificates);
    }
}

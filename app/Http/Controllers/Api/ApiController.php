<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    public const DEFAULT_PER_PAGE = 25;

    public const MAX_PER_PAGE = 100;

    /**
     * Validate the query string: `page`, `per_page` (1–100) and the given filters.
     *
     * @return array{0: array, 1: int} the validated filters and the page size
     */
    protected function listQuery(Request $request, array $filters = []): array
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            ...$filters,
        ]);

        return [$data, (int) ($data['per_page'] ?? self::DEFAULT_PER_PAGE)];
    }
}

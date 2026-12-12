<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Images dropped or pasted into the rich text editor. */
class EditorUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120']]);

        $path = $request->file('image')->store('editor/'.now()->format('Y/m'), 'public');

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }
}

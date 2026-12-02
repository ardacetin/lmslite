<?php

namespace App\Http\Controllers\Studio;

use App\Enums\BadgeTrigger;
use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BadgeController extends Controller
{
    public const COLORS = ['yellow', 'orange', 'rose', 'purple', 'blue', 'cyan', 'lime', 'neutral'];

    public function index()
    {
        return view('studio.badges.index', ['badges' => Badge::withCount('assignments')->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('studio.badges.form', ['badge' => new Badge(['trigger' => BadgeTrigger::Manual, 'icon' => 'ri-medal-line', 'color' => 'yellow', 'enabled' => true, 'grant_only_once' => true])]);
    }

    public function store(Request $request)
    {
        $badge = new Badge($this->validated($request));
        $this->handleImage($request, $badge);
        $badge->save();

        return redirect()->route('studio.badges.index')->with('success', __('Badge created.'));
    }

    public function edit(Badge $badge)
    {
        return view('studio.badges.form', ['badge' => $badge->load(['assignments' => fn ($q) => $q->with('user')->latest('issued_at')->take(20)])]);
    }

    public function update(Request $request, Badge $badge)
    {
        $badge->fill($this->validated($request, $badge));
        $this->handleImage($request, $badge);
        $badge->save();

        return back()->with('success', __('Badge saved.'));
    }

    public function destroy(Badge $badge)
    {
        if ($badge->image) {
            Storage::disk('public')->delete($badge->image);
        }
        $badge->delete();

        return redirect()->route('studio.badges.index')->with('success', __('Badge deleted.'));
    }

    public function assign(Request $request, Badge $badge, BadgeService $service)
    {
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']], ['email.exists' => __('No user with this email address.')]);
        $assignment = $service->award($badge, User::where('email', $data['email'])->firstOrFail(), null, $request->user());

        return back()->with($assignment ? 'success' : 'error', $assignment ? __('Badge awarded.') : __('This learner already has this badge.'));
    }

    protected function validated(Request $request, ?Badge $badge = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100', Rule::unique('badges')->ignore($badge?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['required', 'string', 'max:60', 'regex:/^ri-[a-z0-9-]+$/'],
            'color' => ['required', Rule::in(self::COLORS)],
            'trigger' => ['required', Rule::enum(BadgeTrigger::class)],
            'threshold' => ['nullable', 'integer', 'min:1'],
            'grant_only_once' => ['boolean'],
            'enabled' => ['boolean'],
        ]);
    }

    protected function handleImage(Request $request, Badge $badge): void
    {
        $request->validate(['image' => ['nullable', 'image', 'max:1024']]);
        if ($request->hasFile('image')) {
            if ($badge->image) {
                Storage::disk('public')->delete($badge->image);
            }
            $badge->image = $request->file('image')->store('badges', 'public');
        }
    }
}

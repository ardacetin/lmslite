<?php

namespace App\Http\Controllers\Studio;

use App\Enums\HomeBlockType;
use App\Http\Controllers\Controller;
use App\Models\HomeBlock;
use App\Models\HomeSlide;
use App\Support\HomeDefaults;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HomePageController extends Controller
{
    /** Site-relative path ("/courses") or an absolute http(s) URL; blocks javascript: and similar. */
    public const LINK_RULE = 'regex:#^(/(?!/)|https?://)#i';

    public function index()
    {
        HomeDefaults::initialize();

        return view('studio.home.index', [
            'slides' => HomeSlide::query()->orderBy('position')->orderBy('id')->get(),
            'blocks' => HomeBlock::query()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    /* ---------------------------------------------------------------- slides */

    public function createSlide()
    {
        return view('studio.home.slide', ['slide' => new HomeSlide(['theme' => 'accent', 'is_active' => true])]);
    }

    public function storeSlide(Request $request)
    {
        $slide = new HomeSlide($this->slideData($request));
        $slide->position = (int) HomeSlide::query()->max('position') + 1;
        $this->storeImage($request, $slide);
        $slide->save();

        return redirect()->route('studio.home.index')->with('success', __('Slide created.'));
    }

    public function editSlide(HomeSlide $slide)
    {
        return view('studio.home.slide', ['slide' => $slide]);
    }

    public function updateSlide(Request $request, HomeSlide $slide)
    {
        $slide->fill($this->slideData($request));
        $this->storeImage($request, $slide);
        $slide->save();

        return redirect()->route('studio.home.index')->with('success', __('Slide saved.'));
    }

    public function destroySlide(HomeSlide $slide)
    {
        $this->deleteImage($slide->image);
        $slide->delete();

        return back()->with('success', __('Slide deleted.'));
    }

    /* ---------------------------------------------------------------- blocks */

    public function createBlock(Request $request)
    {
        $type = HomeBlockType::tryFrom((string) $request->query('type')) ?? HomeBlockType::Text;

        return view('studio.home.block', ['block' => new HomeBlock(['type' => $type, 'is_active' => true, 'background' => 'default', 'image_position' => 'right'])]);
    }

    public function storeBlock(Request $request)
    {
        $block = new HomeBlock($this->blockData($request));
        $block->position = (int) HomeBlock::query()->max('position') + 1;
        $this->storeImage($request, $block);
        $block->save();

        return redirect()->route('studio.home.index')->with('success', __('Section created.'));
    }

    public function editBlock(HomeBlock $block)
    {
        return view('studio.home.block', ['block' => $block]);
    }

    public function updateBlock(Request $request, HomeBlock $block)
    {
        $block->fill($this->blockData($request, $block));
        $this->storeImage($request, $block);
        $block->save();

        return redirect()->route('studio.home.index')->with('success', __('Section saved.'));
    }

    public function destroyBlock(HomeBlock $block)
    {
        $this->deleteImage($block->image);
        $block->delete();

        return back()->with('success', __('Section deleted.'));
    }

    /* ---------------------------------------------------------------- shared */

    public function toggle(Request $request, string $kind, int $id)
    {
        $model = ($kind === 'slides' ? HomeSlide::query() : HomeBlock::query())->findOrFail($id);
        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('success', $model->is_active ? __('Shown on the homepage.') : __('Hidden from the homepage.'));
    }

    /** Payload: { slides: [id, ...], blocks: [id, ...] } in display order. */
    public function reorder(Request $request)
    {
        $data = $request->validate([
            'slides' => ['nullable', 'array'], 'slides.*' => ['integer'],
            'blocks' => ['nullable', 'array'], 'blocks.*' => ['integer'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['slides'] ?? [] as $i => $id) {
                HomeSlide::whereKey($id)->update(['position' => $i]);
            }
            foreach ($data['blocks'] ?? [] as $i => $id) {
                HomeBlock::whereKey($id)->update(['position' => $i]);
            }
        });

        return response()->json(['ok' => true, 'message' => __('Order saved.')]);
    }

    /** Replace everything with the starter content. */
    public function options(Request $request)
    {
        app(Settings::class)->set(['home_show_proof' => $request->boolean('home_show_proof')]);

        return back()->with('success', __('Homepage options saved.'));
    }

    public function reset()
    {
        DB::transaction(function () {
            foreach (HomeSlide::all() as $slide) {
                $this->deleteImage($slide->image);
            }
            foreach (HomeBlock::all() as $block) {
                $this->deleteImage($block->image);
            }
            HomeSlide::query()->delete();
            HomeBlock::query()->delete();
        });
        app(Settings::class)->set(['home_initialized' => false]);
        HomeDefaults::initialize();

        return back()->with('success', __('The homepage was reset to the starter content.'));
    }

    protected function slideData(Request $request): array
    {
        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'theme' => ['required', Rule::in(HomeSlide::THEMES)],
            'button_label' => ['nullable', 'string', 'max:40'],
            'button_url' => ['nullable', 'required_with:button_label', 'string', 'max:500', self::LINK_RULE],
            'secondary_label' => ['nullable', 'string', 'max:40'],
            'secondary_url' => ['nullable', 'required_with:secondary_label', 'string', 'max:500', self::LINK_RULE],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        return collect($data)->except(['image', 'remove_image'])->all();
    }

    protected function blockData(Request $request, ?HomeBlock $block = null): array
    {
        $type = $block?->type ?? HomeBlockType::tryFrom((string) $request->input('type'));
        $tagline = $type === HomeBlockType::Tagline;

        $data = $request->validate([
            'type' => [$block ? 'prohibited' : 'required', Rule::enum(HomeBlockType::class)],
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => [$tagline ? 'required' : 'nullable', 'string', 'max:'.($tagline ? 255 : 160)],
            'subtitle' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:20000'],
            'image_position' => ['nullable', Rule::in(['left', 'right'])],
            'button_label' => ['nullable', 'string', 'max:40'],
            'button_url' => ['nullable', 'required_with:button_label', 'string', 'max:500', self::LINK_RULE],
            'item_limit' => ['nullable', 'integer', 'min:1', 'max:12'],
            'background' => ['required', Rule::in(HomeBlock::BACKGROUNDS)],
            'is_active' => ['boolean'],
            'items' => ['nullable', 'array', 'max:'.max(1, $type?->maxItems() ?? 0)],
            'items.*.icon' => ['nullable', 'string', 'max:60', 'regex:/^ri-[a-z0-9-]+$/'],
            'items.*.title' => ['nullable', 'string', 'max:160'],
            'items.*.text' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $data['items'] = $type?->maxItems()
            ? collect($data['items'] ?? [])
                ->filter(fn ($i) => filled($i['title'] ?? null))
                ->map(fn ($i) => array_filter([
                    'icon' => $type === HomeBlockType::Features ? (($i['icon'] ?? null) ?: 'ri-star-line') : null,
                    'title' => $i['title'],
                    'text' => $i['text'] ?? null,
                ], fn ($v) => $v !== null))
                ->values()->all()
            : null;

        return collect($data)->except(['image', 'remove_image'])->all();
    }

    protected function storeImage(Request $request, HomeSlide|HomeBlock $model): void
    {
        if (($request->boolean('remove_image') || $request->hasFile('image')) && $model->image) {
            $this->deleteImage($model->image);
            $model->image = null;
        }
        if ($request->hasFile('image')) {
            $model->image = $request->file('image')->store('home', 'public');
        }
    }

    protected function deleteImage(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}

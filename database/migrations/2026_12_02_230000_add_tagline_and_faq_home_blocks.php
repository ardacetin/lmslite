<?php

use App\Enums\HomeBlockType;
use App\Models\HomeBlock;
use App\Support\HomeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Homepages already saved by an admin get the new tagline and FAQ sections once:
 * the tagline after the first catalogue section, the FAQ just before the closing call to action.
 * Homepages still on the starter content pick them up from HomeDefaults automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('settings')->where('key', 'home_initialized')->whereIn('value', ['1', 'true'])->exists()) {
            return;
        }

        DB::transaction(function () {
            $blocks = HomeBlock::query()->orderBy('position')->orderBy('id')->get()->values();

            if (! $blocks->contains(fn ($b) => $b->type === HomeBlockType::Tagline)) {
                $after = $blocks->search(fn ($b) => $b->type === HomeBlockType::Courses);
                $blocks->splice($after === false ? min(1, $blocks->count()) : $after + 1, 0, [new HomeBlock(HomeDefaults::tagline())]);
            }

            if (! $blocks->contains(fn ($b) => $b->type === HomeBlockType::Faq)) {
                $last = $blocks->last();
                $blocks->splice($last && $last->type === HomeBlockType::Cta ? $blocks->count() - 1 : $blocks->count(), 0, [new HomeBlock(HomeDefaults::faq())]);
            }

            foreach ($blocks->values() as $i => $block) {
                $block->position = $i;
                $block->is_active ??= true;
                $block->background ??= 'default';
                $block->save();
            }
        });
    }

    public function down(): void
    {
        // Content migration; the sections can be removed from Studio > Homepage.
    }
};

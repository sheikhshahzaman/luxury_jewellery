<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Product;

/**
 * The migrations turn Silver Bars into the PSL / RGL / KBE collection (new 5 and 100 tola sections, the other sizes hidden).
 * Tests that exercise the generic sample catalogue or the generic pricing rules want the original silver bar shape back.
 */
trait RestoresOriginalSilverBars
{
    protected function restoreOriginalSilverBars(): void
    {
        Product::whereNotNull('brand')->delete();
        $group = Category::whereNull('parent_id')->where('slug', 'silver-bars')->first();
        if ($group) {
            Category::where('parent_id', $group->id)->whereIn('slug', ['5-tola', '100-tola'])->delete();
            Category::where('parent_id', $group->id)->update(['is_active' => true]);
        }
    }
}
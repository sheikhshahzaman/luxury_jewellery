<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The menu categories (Gold/Silver Jewellery, Gold/Silver Bars) become the only category structure.
 *
 *  - Mangalsutra is removed; its products move up to Gold/Silver Jewellery.
 *  - The old flat categories are removed. Their products move to the matching gold-jewellery
 *    sub-category (rings, necklaces, earrings, bracelets, chains …) or, when there is no match
 *    (e.g. "Gold piece", "Jewelry"), to Gold Jewellery itself. Nothing is left without a category.
 *    Move any silver pieces to Silver Jewellery from Admin → Products afterwards.
 */
return new class extends Migration
{
    private const GROUPS = ['gold-jewellery', 'silver-jewellery', 'gold-plated-jewellery', 'gold-bars', 'silver-bars'];

    public function up(): void
    {
        $gold = DB::table('categories')->whereNull('parent_id')->where('slug', 'gold-jewellery')->value('id');
        if (! $gold) {
            return; // menu categories missing; leave everything as it is
        }

        // Mangalsutra → its group.
        foreach (DB::table('categories')->where('slug', 'mangalsutra')->whereNotNull('parent_id')->get() as $row) {
            DB::table('products')->where('category_id', $row->id)->update(['category_id' => $row->parent_id]);
            DB::table('categories')->where('id', $row->id)->delete();
        }

        // Old flat categories → gold-jewellery sub-category of the same name, else Gold Jewellery.
        $children = DB::table('categories')->where('parent_id', $gold)->pluck('id', 'slug');
        $aliases = ['chain' => 'chains', 'bangle' => 'bangles', 'pendant' => 'pendants', 'set' => 'sets'];

        $legacy = DB::table('categories')->whereNull('parent_id')->whereNotIn('slug', self::GROUPS)->get();
        foreach ($legacy as $row) {
            $target = $children[$row->slug] ?? $children[$aliases[$row->slug] ?? ''] ?? $gold;
            DB::table('products')->where('category_id', $row->id)->update(['category_id' => $target]);
            DB::table('categories')->where('id', $row->id)->delete();
        }
    }

    public function down(): void
    {
        // The removed categories are not restored.
    }
};

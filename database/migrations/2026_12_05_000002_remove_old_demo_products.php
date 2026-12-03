<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Removes the 20 demo products the store shipped with before the sample catalog (gold/silver
 * jewellery and bars). Matched by their exact slugs, so the new sample products and anything
 * the admin has added are never touched.
 *
 * Their gallery images, reviews and wishlist entries go with them; past orders keep the
 * product name and price they were placed with.
 */
return new class extends Migration
{
    protected array $names = [
        'Aurelia Band Duo', 'Solene Solitaire', 'Ivy Gemstone Set', 'Muse Twin Rings', 'Elara Sculpt Pair',
        'Vermeil Heritage Set', 'Signet of Hours', 'Cascade Pendant', 'Petite Orbit Studs', 'Linea Chain Cuff',
        'Gilded Hour Choker', 'Atelier Pearl Drops', 'Meridian Bangle', 'Lumen Stacking Ring', 'Sable Rope Chain',
        'Crescent Ear Cuffs', 'Odessa Tennis Bracelet', 'Nova Trio Band', 'Voile Lariat', 'Ember Huggie Hoops',
    ];

    public function up(): void
    {
        DB::table('products')->whereIn('slug', array_map(fn ($n) => Str::slug($n), $this->names))->delete();
    }

    public function down(): void
    {
        // The demo products are not restored.
    }
};

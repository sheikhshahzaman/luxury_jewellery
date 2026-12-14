<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns on the Raw gold (Rawa) rate. It follows the live 24K gold rate (the same market price and margins as the 1 tola
 * row) and gets its premium on Admin -> Rate premium, so no figure is invented: it starts equal to the plain live rate and
 * the owner moves it with the premium. A Rawa row the owner has already switched on or edited is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rawa = DB::table('metal_rates')->where('key', 'gold_rawa_1_tola')->first();
        if (! $rawa || $rawa->is_active) {
            return;
        }

        $base = DB::table('metal_rates')->where('metal', 'gold')->where('unit', 'tola')->where('quantity', 1)->where('key', '!=', 'gold_rawa_1_tola')->orderBy('sort_order')->orderBy('id')->first();
        if (! $base) {
            return;
        }

        DB::table('metal_rates')->where('id', $rawa->id)->update([
            'pricing' => $base->pricing, 'buy_margin' => $base->buy_margin, 'sell_margin' => $base->sell_margin,
            'buy' => $base->buy, 'sell' => $base->sell, 'is_active' => true, 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('metal_rates')->where('key', 'gold_rawa_1_tola')->update(['is_active' => false]);
    }
};
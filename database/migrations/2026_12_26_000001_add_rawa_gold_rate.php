<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "Raw gold (Rawa)" row to the live rates board.
 *
 * It starts switched OFF, with the 24K 1-tola prices copied in as a placeholder, so nothing new shows on the
 * website until the owner types the real Rawa price in Admin -> Live rates and ticks it active. Existing rows
 * and prices are not touched, and an existing Rawa row is never overwritten.
 */
return new class extends Migration
{
    private const KEY = 'gold_rawa_1_tola';

    public function up(): void
    {
        if (DB::table('metal_rates')->where('key', self::KEY)->exists()) {
            return;
        }

        $base = DB::table('metal_rates')->where('metal', 'gold')->where('unit', 'tola')->where('quantity', 1)->orderBy('sort_order')->orderBy('id')->first();
        if (! $base) {
            return;
        }

        DB::table('metal_rates')->insert([
            'key' => self::KEY,
            'metal' => 'gold',
            'label' => '1 Tola',
            'note' => 'Raw gold (Rawa)',
            'unit' => 'tola',
            'quantity' => 1,
            'pricing' => 'manual',
            'buy_margin' => 0,
            'sell_margin' => 0,
            'buy' => $base->buy,
            'sell' => $base->sell,
            'sort_order' => (int) DB::table('metal_rates')->max('sort_order') + 1,
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('metal_rates')->where('key', self::KEY)->delete();
    }
};
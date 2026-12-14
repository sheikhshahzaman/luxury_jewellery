<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Metal Pricing & Premium Management.
 *
 * Adds the per-product premium columns (mode, type, value, unit) and writes the starting configuration for the four
 * sections (gold bars, silver bars, gold jewellery, silver jewellery) from what the store already uses, so that EVERY
 * existing product keeps exactly the price it has now:
 *   - bars: the common premium becomes the section's default; a bar that differs keeps its own premium.
 *   - silver jewellery: making + wastage + premium % become one premium (the common value is the default).
 *   - other products: their own premium % is kept as a custom premium.
 * Old columns and settings are left in place (nothing is deleted); the pricing engine no longer reads them.
 * The one deliberate price change comes later, when the owner switches on the 24K rule for 21K gold jewellery.
 */
return new class extends Migration
{
    private const GROUPS = ['gold-bars' => 'gold_bars', 'silver-bars' => 'silver_bars', 'gold-jewellery' => 'gold_jewellery', 'silver-jewellery' => 'silver_jewellery'];

    public function up(): void
    {
        if (! Schema::hasColumn('products', 'premium_mode')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('premium_mode', 10)->default('global');   // global | custom | none
                $table->string('premium_type', 10)->default('percent');  // percent | fixed
                $table->decimal('premium_value', 14, 6)->default(0);
                $table->string('premium_unit', 10)->default('piece');    // piece | gram | tola (for fixed premiums)
            });
        }

        if (DB::table('settings')->where('key', 'metal_pricing_gold_bars')->exists()) {
            return; // already converted
        }

        $setting = function (string $key): float {
            $value = DB::table('settings')->where('key', $key)->value('value');

            return is_numeric($value) ? (float) $value : 0.0;
        };

        $rows = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as g', 'g.id', '=', 'c.parent_id')
            ->select('p.id', 'p.pricing_method', 'p.making_percent', 'p.wastage_percent', 'p.premium_percent', 'p.uses_common_premium',
                'p.premium_override', 'p.brand', 'c.slug as cslug', 'g.slug as gslug')
            ->get();

        // The premium % each product has today.
        $current = [];
        $group = [];
        foreach ($rows as $p) {
            $slug = $p->gslug ?: $p->cslug;
            $g = self::GROUPS[$slug] ?? 'other';
            $group[$p->id] = $g;

            if (in_array($g, ['gold_bars', 'silver_bars'], true)) {
                if ($p->uses_common_premium) {
                    $brand = strtoupper((string) $p->brand);
                    $current[$p->id] = $p->premium_override !== null
                        ? (float) $p->premium_override
                        : $setting(in_array($brand, ['PSL', 'RGL', 'KBE'], true) ? 'silver_bar_premium_'.strtolower($brand) : 'ary_bar_premium_percent');
                } else {
                    $current[$p->id] = (float) $p->premium_percent;
                }
            } elseif ($g === 'silver_jewellery' && $p->pricing_method === 'live') {
                $current[$p->id] = (float) $p->making_percent + (float) $p->wastage_percent + (float) $p->premium_percent;
            } else {
                $current[$p->id] = (float) $p->premium_percent;
            }
        }

        // Each section's default: the value most of its products already use (bars and silver jewellery only).
        $defaults = ['gold_bars' => $setting('ary_bar_premium_percent'), 'silver_bars' => 0.0, 'gold_jewellery' => 0.0, 'silver_jewellery' => 0.0];
        foreach (['gold_bars', 'silver_bars', 'silver_jewellery'] as $g) {
            $counts = [];
            foreach ($rows as $p) {
                if ($group[$p->id] !== $g || $p->pricing_method !== 'live') {
                    continue;
                }
                $key = number_format($current[$p->id], 6, '.', '');
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            if ($counts) {
                arsort($counts);
                $defaults[$g] = (float) array_key_first($counts);
            }
        }

        foreach ($rows as $p) {
            $g = $group[$p->id];
            $value = round($current[$p->id], 6);
            $usesDefault = in_array($g, ['gold_bars', 'silver_bars', 'silver_jewellery'], true)
                ? abs($value - $defaults[$g]) < 0.0000005
                : $value == 0.0;

            DB::table('products')->where('id', $p->id)->update($usesDefault
                ? ['premium_mode' => 'global', 'premium_type' => 'percent', 'premium_value' => 0, 'premium_unit' => 'piece']
                : ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => $value, 'premium_unit' => 'piece']);
        }

        $now = now();
        $config = fn (float $default) => ['default' => ['type' => 'percent', 'value' => round($default, 6), 'unit' => 'piece']];
        $write = fn (string $section, array $data) => DB::table('settings')->insert([
            'key' => 'metal_pricing_'.$section, 'value' => json_encode($data), 'created_at' => $now, 'updated_at' => $now,
        ]);

        $write('gold_bars', $config($defaults['gold_bars']) + ['weights' => (object) []]);
        $write('silver_bars', $config($defaults['silver_bars']) + ['weights' => (object) []]);
        $write('gold_jewellery', $config(0) + ['special_enabled' => true, 'karats' => ['21K']]);
        $write('silver_jewellery', $config($defaults['silver_jewellery']) + ['use_purity' => true]);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['metal_pricing_gold_bars', 'metal_pricing_silver_bars', 'metal_pricing_gold_jewellery', 'metal_pricing_silver_jewellery'])->delete();

        if (Schema::hasColumn('products', 'premium_mode')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['premium_mode', 'premium_type', 'premium_value', 'premium_unit']));
        }
    }
};

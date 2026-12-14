<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A premium on every size of the Live Rates board (Admin -> Rate premium), and the switch that makes it the only place
 * premium is added.
 *
 * On a store that already has a board, the premiums start where today's prices are: gold sizes 0.336175% (the gold bar
 * premium) and silver sizes 5% (the silver bar premium), and the switch is turned on. The old Metal pricing premiums are
 * left in the database untouched; setting premium_source back to "legacy" brings them back. A store with no board yet
 * (a new install) is left on "legacy" until someone sets it up.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('metal_rates', 'premium_type')) {
            Schema::table('metal_rates', function (Blueprint $table) {
                $table->string('premium_type', 10)->default('percent');
                $table->decimal('premium_value', 14, 6)->default(0);
            });
        }

        if (! DB::table('metal_rates')->exists()) {
            return;
        }

        $start = ['gold' => 0.336175, 'silver' => 5.0];
        foreach ($start as $metal => $value) {
            DB::table('metal_rates')->where('metal', $metal)->where('key', '!=', 'gold_rawa_1_tola')
                ->where('premium_value', 0)->update(['premium_type' => 'percent', 'premium_value' => $value]);
        }

        DB::table('settings')->updateOrInsert(['key' => 'premium_source'], ['value' => 'rates', 'updated_at' => now(), 'created_at' => now()]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'premium_source')->delete();
        if (Schema::hasColumn('metal_rates', 'premium_type')) {
            Schema::table('metal_rates', function (Blueprint $table) {
                $table->dropColumn(['premium_type', 'premium_value']);
            });
        }
    }
};
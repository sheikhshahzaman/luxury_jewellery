<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page's best-seller heading follows the new homepage copy. Only values that still hold the original
 * demo text change; anything the admin has edited in Settings is left alone.
 */
return new class extends Migration
{
    protected array $changes = [
        'bestsellers_eyebrow' => ['Most loved', 'Top selling'],
        'bestsellers_title' => ['Best sellers', 'Best-selling products'],
    ];

    public function up(): void
    {
        foreach ($this->changes as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }
    }

    public function down(): void
    {
        foreach ($this->changes as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
    }
};

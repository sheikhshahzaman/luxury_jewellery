<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The demo contact details pointed at a Lisbon atelier. LAX Jewellers is in F-7 Markaz, Islamabad, and
 * the SEO copy, structured data and Contact page all say so. Only values that still match the original
 * demo text are changed; anything the admin has set is left alone. The demo phone number was a
 * placeholder, so it is cleared (the Contact page simply hides an empty phone).
 */
return new class extends Migration
{
    /** key => [demo value, new value] */
    protected array $changes = [
        'contact_address' => ['Atelier 12, Rua do Ouro, Lisbon, Portugal', 'F-7 Markaz, Islamabad, Pakistan'],
        'map_latitude' => ['38.7071', '33.7210'],
        'map_longitude' => ['-9.1355', '73.0560'],
        'contact_phone' => ['+1 (555) 010-1999', ''],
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

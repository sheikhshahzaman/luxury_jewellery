<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * LAX Jewellers' real contact details replace the demo ones. Only values that still hold the old demo
 * text (or are empty) are changed; anything the admin has edited since is left alone.
 */
return new class extends Migration
{
    /** key => [old values that may be replaced, new value] */
    protected array $changes = [
        'contact_email' => [['care@eluxee.com'], 'Shop@laxjewellers.com'],
        'contact_phone' => [['', '+1 (555) 010-1999'], '+92 326 1167111'],
        'contact_address' => [
            ['F-7 Markaz, Islamabad, Pakistan', 'Atelier 12, Rua do Ouro, Lisbon, Portugal'],
            'Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad',
        ],
    ];

    public function up(): void
    {
        foreach ($this->changes as $key => [$olds, $new]) {
            if (DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->where('key', $key)->whereIn('value', $olds)->update(['value' => $new]);
            } else {
                DB::table('settings')->insert(['key' => $key, 'value' => $new]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->changes as $key => [$olds, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $olds[0]]);
        }
    }
};

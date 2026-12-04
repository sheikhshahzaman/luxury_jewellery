<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Points the Contact page map and address link at the shop's Google Maps place ("Lax Jewellers",
 * Shop LG-18, Pakland Trade Center). The embed is only set while the admin has not put their own
 * embed URL in; the link is only set while empty. Nothing the admin entered is overwritten.
 */
return new class extends Migration
{
    protected string $link = 'https://www.google.com/maps/place/Lax+Jewellers/data=!4m2!3m1!1s0x0:0xad8776b2d855ea05?sa=X&ved=1t:2428&ictx=111';

    protected string $embed = 'https://maps.google.com/maps?cid=12504093400923236869&output=embed';

    public function up(): void
    {
        foreach (['map_embed_url' => $this->embed, 'map_link_url' => $this->link] as $key => $value) {
            $row = DB::table('settings')->where('key', $key)->first();
            if (! $row) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value]);
            } elseif (trim((string) $row->value) === '') {
                DB::table('settings')->where('key', $key)->update(['value' => $value]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'map_embed_url')->where('value', $this->embed)->update(['value' => '']);
        DB::table('settings')->where('key', 'map_link_url')->where('value', $this->link)->update(['value' => '']);
    }
};

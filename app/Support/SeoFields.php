<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Validation and clean-up for the SEO box (see admin/partials/seo-fields). */
class SeoFields
{
    public static function rules(bool $alt = true): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'noindex' => ['nullable', 'boolean'],
        ] + ($alt ? ['image_alt' => ['nullable', 'string', 'max:255']] : []);
    }

    /** Empty strings become null (so the automatic value is used) and the tick-box becomes a real boolean. */
    public static function clean(Request $request, array $data): array
    {
        foreach (['meta_title', 'meta_description', 'canonical_url', 'image_alt'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = trim((string) $data[$key]) !== '' ? trim((string) $data[$key]) : null;
            }
        }
        $data['noindex'] = $request->boolean('noindex');

        return $data;
    }
}
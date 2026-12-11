<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SeoOverride;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin → SEO: title, description, canonical link and indexing for the site's main pages. */
class SeoController extends Controller
{
    public function edit(): View
    {
        $pages = [];
        foreach (SeoOverride::PAGES as $route => $label) {
            $key = SeoOverride::key($route);
            $pages[$route] = [
                'label' => $label,
                'key' => $key,
                'title' => (string) setting($key.'_title'),
                'description' => (string) setting($key.'_description'),
                'canonical' => (string) setting($key.'_canonical'),
                'noindex' => (bool) setting($key.'_noindex'),
                'url' => $route === 'home' ? url('/') : route($route),
            ];
        }

        return view('admin.seo', [
            'pages' => $pages,
            'hidden' => (bool) setting('hide_from_search', '1'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (SeoOverride::PAGES as $route => $label) {
            $key = SeoOverride::key($route);
            $rules[$key.'_title'] = ['nullable', 'string', 'max:70'];
            $rules[$key.'_description'] = ['nullable', 'string', 'max:320'];
            $rules[$key.'_canonical'] = ['nullable', 'url', 'max:500'];
            $rules[$key.'_noindex'] = ['nullable', 'boolean'];
        }
        $request->validate($rules);

        foreach (SeoOverride::PAGES as $route => $label) {
            $key = SeoOverride::key($route);
            foreach (['title', 'description', 'canonical'] as $field) {
                Setting::set($key.'_'.$field, trim((string) $request->input($key.'_'.$field)));
            }
            Setting::set($key.'_noindex', $request->boolean($key.'_noindex') ? '1' : '0');
        }

        return back()->with('success', 'SEO settings saved.');
    }
}
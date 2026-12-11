<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DiamondRates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin → Diamond rates: the rupee rates shown on the Live rates and Diamond pages. */
class DiamondRateController extends Controller
{
    public function edit(): View
    {
        $data = DiamondRates::stored();
        $rows = old('rows', $data['rows']);

        return view('admin.diamond-rates', [
            'rows' => array_pad(array_values($rows), max(count($rows) + 1, 3), ['label' => '', 'low' => '', 'high' => '', 'unit' => 'carat']),
            'note' => old('note', $data['note']),
            'source' => old('source', $data['source']),
            'updated_on' => old('updated_on', $data['updated_on'] ?? now()->toDateString()),
            'units' => DiamondRates::UNITS,
            'usingManual' => DiamondRates::manual() !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['nullable', 'array', 'max:30'],
            'rows.*.label' => ['nullable', 'string', 'max:120'],
            'rows.*.low' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'rows.*.high' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'rows.*.unit' => ['nullable', 'in:'.implode(',', array_keys(DiamondRates::UNITS))],
            'note' => ['nullable', 'string', 'max:600'],
            'source' => ['nullable', 'string', 'max:200'],
            'updated_on' => ['nullable', 'date'],
        ]);

        $rows = [];
        foreach ($data['rows'] ?? [] as $i => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '' && ($row['low'] ?? '') === '' && ($row['high'] ?? '') === '') {
                continue; // an untouched blank line
            }
            if ($label === '' || ($row['low'] ?? '') === '' || ($row['high'] ?? '') === '') {
                return back()->withInput()->withErrors(['rows' => 'Line '.($i + 1).': give the stone, the lowest price and the highest price (or clear the whole line).']);
            }
            if ((float) $row['high'] < (float) $row['low']) {
                return back()->withInput()->withErrors(['rows' => 'Line '.($i + 1).': the highest price cannot be lower than the lowest price.']);
            }
            $rows[] = ['label' => $label, 'low' => (int) round((float) $row['low']), 'high' => (int) round((float) $row['high']), 'unit' => $row['unit'] ?? 'carat'];
        }

        DiamondRates::save($rows, $data['note'] ?? null, $data['source'] ?? null, $data['updated_on'] ?? null);

        return back()->with('success', $rows === []
            ? 'Your diamond rates were cleared. The converted price guide is shown again.'
            : 'Diamond rates saved. They now show on the Live rates and Diamond pages.');
    }
}
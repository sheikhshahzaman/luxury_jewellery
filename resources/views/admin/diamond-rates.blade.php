@extends('layouts.admin')

@section('title', 'Diamond rates')

@section('content')
<p class="muted" style="font-size:13.5px;margin:0 0 16px">
    Diamonds have no daily market rate, so you set the rupee rates you quote. When at least one line is saved here, it replaces the converted price guide on the
    <a class="row-link" href="{{ route('rates.index') }}#diamond-rates" target="_blank" rel="noopener">Live rates</a> and
    <a class="row-link" href="{{ route('rate.diamond') }}" target="_blank" rel="noopener">Diamond</a> pages, together with the date and note you add. Clear every line to go back to the converted guide.
    @if ($usingManual)<b>Your rates are live on the website.</b>@else Nothing is saved yet, so the converted guide is shown.@endif
</p>

<form class="adm-form" method="POST" action="{{ route('admin.diamond-rates.update') }}">
    @csrf
    <div class="adm-panel">
        <h2>Rates (PKR)</h2>
        @error('rows')<div class="reject-note" style="margin-bottom:14px">{{ $message }}</div>@enderror
        <div class="adm-table-wrap" style="border:none">
            <table class="adm-table">
                <thead><tr><th>Stone (e.g. 0.50 ct, G–H, VS)</th><th>Lowest price (Rs)</th><th>Highest price (Rs)</th><th>Priced</th></tr></thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        <tr>
                            <td><input type="text" name="rows[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="120" aria-label="Stone {{ $i + 1 }}"></td>
                            <td><input type="number" min="0" step="1" name="rows[{{ $i }}][low]" value="{{ $row['low'] ?? '' }}" aria-label="Lowest price {{ $i + 1 }}"></td>
                            <td><input type="number" min="0" step="1" name="rows[{{ $i }}][high]" value="{{ $row['high'] ?? '' }}" aria-label="Highest price {{ $i + 1 }}"></td>
                            <td>
                                <select name="rows[{{ $i }}][unit]" aria-label="Unit {{ $i + 1 }}">
                                    @foreach ($units as $value => $label)
                                        <option value="{{ $value }}" @selected(($row['unit'] ?? 'carat') === $value)>{{ ucfirst($label) }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted" style="font-size:12.5px;margin-top:10px">Save to add more empty lines (up to 30). A line left completely blank is ignored.</p>
    </div>

    <div class="adm-panel">
        <h2>Date, source and note</h2>
        <div class="form-grid">
            <div class="field">
                <label for="updated_on">Rates valid as of</label>
                <input id="updated_on" type="date" name="updated_on" value="{{ $updated_on }}">
            </div>
            <div class="field">
                <label for="source">Source (optional)</label>
                <input id="source" type="text" name="source" value="{{ $source }}" maxlength="200" placeholder="e.g. LAX Jewellers price list">
            </div>
            <div class="field full">
                <label for="note">Note shown under the table (limits, what is included)</label>
                <textarea id="note" name="note" rows="3" maxlength="600" placeholder="e.g. Indicative ranges for natural stones with a grading report. The final price depends on the stone.">{{ $note }}</textarea>
            </div>
        </div>
    </div>
    <button type="submit" class="btn-sm">Save diamond rates</button>
</form>
@endsection
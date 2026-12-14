<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\MetalPricing;
use App\Services\ProductPricing;
use App\Services\RatePremium;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Admin → Metal Pricing & Premium: one tab per section (gold bars, silver bars, gold jewellery, silver jewellery). */
class PricingController extends Controller
{
    public const TABS = [
        'gold-bars' => ['gold_bars', 'Gold Bars'],
        'silver-bars' => ['silver_bars', 'Silver Bars'],
        'gold-jewellery' => ['gold_jewellery', 'Gold Jewellery'],
        'silver-jewellery' => ['silver_jewellery', 'Silver Jewellery'],
    ];

    public function index(Request $request, ProductPricing $pricing): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'gold-bars';
        [$section, $label] = self::TABS[$tab];
        $config = MetalPricing::get($section);

        return view('admin.pricing.index', [
            'tabs' => self::TABS, 'tab' => $tab, 'section' => $section, 'label' => $label, 'config' => $config,
        ] + $this->panel($section, $config, $pricing));
    }

    public function update(Request $request, string $tab, ProductPricing $pricing): RedirectResponse
    {
        abort_unless(array_key_exists($tab, self::TABS), 404);
        [$section, $label] = self::TABS[$tab];

        $config = $this->configFrom($request, $section, validate: true);
        MetalPricing::save($section, $config);
        $changed = $pricing->repriceAll(); // every live-rate product follows the new premiums straight away

        return redirect()->route('admin.pricing.index', ['tab' => $tab])
            ->with('success', "$label pricing saved."
                .($changed ? " $changed ".str('price')->plural($changed).' updated on the website.' : ' No product price changed.'));
    }

    /** The preview: the prices the posted (unsaved) settings would give, worked out by the same pricing engine. */
    public function preview(Request $request, ProductPricing $pricing): JsonResponse
    {
        $tab = (string) $request->input('tab');
        abort_unless(array_key_exists($tab, self::TABS), 404);
        [$section] = self::TABS[$tab];

        $panel = $this->panel($section, $this->configFrom($request, $section, validate: false), $pricing);

        return response()->json([
            'tiers' => collect($panel['tiers'])->map(fn ($t) => ['key' => $t['key']] + $this->figures($t['sample']))->values(),
            'rows' => collect($panel['rows'])->map(fn ($r) => ['id' => $r['id']] + $this->figures($r))->values(),
        ]);
    }

    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function figures(?array $row): array
    {
        return $row === null ? ['ok' => false] : [
            'ok' => $row['ok'], 'base' => $row['base'], 'premium' => $row['premium'], 'final' => $row['final'],
            'source' => $row['source'], 'text' => $row['text'], 'rule' => $row['rule'],
        ];
    }

    /** Build the section settings from the posted form. Validates (and throws back to the form) only when saving. */
    protected function configFrom(Request $request, string $section, bool $validate): array
    {
        $rules = [
            'default.type' => ['required', Rule::in(array_keys(MetalPricing::TYPES))],
            'default.value' => ['required', 'numeric', 'min:0', $this->maxRule('default.type')],
            'default.unit' => ['nullable', Rule::in(array_keys(MetalPricing::UNITS))],
        ];

        if (in_array($section, ['gold_bars', 'silver_bars'], true)) {
            $rules += [
                'weights' => ['nullable', 'array', 'max:60'],
                'weights.*.key' => ['required', 'regex:/^\d+(\.\d+)?$/'],
                'weights.*.mode' => ['required', Rule::in(['default', 'custom'])],
                'weights.*.type' => ['nullable', Rule::in(array_keys(MetalPricing::TYPES))],
                'weights.*.value' => ['nullable', 'numeric', 'min:0'],
                'weights.*.unit' => ['nullable', Rule::in(array_keys(MetalPricing::UNITS))],
            ];
        } elseif ($section === 'gold_jewellery') {
            $rules += ['special_enabled' => ['nullable', 'boolean'], 'karats' => ['nullable', 'array'], 'karats.*' => [Rule::in(MetalPricing::KARATS)]];
        } else {
            $rules += ['use_purity' => ['nullable', 'boolean']];
        }

        // With Admin -> Rate premium switched on, premium is not set here: only the other options are, and the saved premiums are kept as they are.
        $ratesMode = RatePremium::active();
        if ($ratesMode) {
            $rules = array_filter($rules, fn ($key) => ! str_starts_with($key, 'default.') && ! str_starts_with($key, 'weights'), ARRAY_FILTER_USE_KEY);
        }

        $messages = [
            'default.value.required' => 'Enter the premium (0 for none).',
            'default.value.numeric' => 'The premium must be a number.',
            'default.value.min' => 'The premium cannot be negative.',
            'weights.*.value.numeric' => 'Each custom weight premium must be a number.',
            'weights.*.value.min' => 'A premium cannot be negative.',
        ];

        $input = $validate ? $request->validate($rules, $messages) : $request->all();

        $saved = $ratesMode ? MetalPricing::get($section) : [];
        $config = ['default' => $ratesMode ? ($saved['default'] ?? []) : ($input['default'] ?? [])];

        if (in_array($section, ['gold_bars', 'silver_bars'], true)) {
            $weights = [];
            foreach ($ratesMode ? [] : (array) ($input['weights'] ?? []) as $row) {
                if (($row['mode'] ?? 'default') === 'custom' && isset($row['key'])) {
                    $weights[(string) $row['key']] = $row;
                }
            }
            $config['weights'] = $ratesMode ? ($saved['weights'] ?? []) : $weights;
        } elseif ($section === 'gold_jewellery') {
            $config['special_enabled'] = $request->boolean('special_enabled');
            $config['karats'] = (array) ($input['karats'] ?? []);
        } else {
            $config['use_purity'] = $request->boolean('use_purity');
        }

        if ($validate) {
            // A percentage above 1000% is a typo, and so is a fixed amount above 100 million rupees; say which field it is.
            $check = function (array $premium, string $field) {
                $value = (float) ($premium['value'] ?? 0);
                if (($premium['type'] ?? 'percent') === 'percent' && $value > 1000) {
                    throw ValidationException::withMessages([$field => 'A percentage premium cannot be more than 1000%.']);
                }
                if (($premium['type'] ?? 'percent') === 'fixed' && $value > 100000000) {
                    throw ValidationException::withMessages([$field => 'A fixed premium cannot be more than Rs. 100,000,000.']);
                }
            };
            if (! $ratesMode) {
                $check($config['default'], 'default.value');
            }
            foreach ($ratesMode ? [] : (array) ($input['weights'] ?? []) as $i => $row) {
                if (($row['mode'] ?? 'default') === 'custom') {
                    $check($row, "weights.$i.value");
                }
            }

            // The 24K rule switched on but covering no karat would do nothing, so ask for one.
            if ($section === 'gold_jewellery' && $config['special_enabled'] && $config['karats'] === []) {
                throw ValidationException::withMessages(['karats' => 'Tick at least one karat for the 24K rule, or switch the rule off.']);
            }
        }
        return MetalPricing::normalize($section, $config);
    }

    protected function maxRule(string $typeField): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($typeField) {
            $type = request()->input($typeField);
            if (is_numeric($value) && $type === 'fixed' && (float) $value > 100000000) {
                $fail('A fixed premium cannot be more than Rs. 100,000,000.');
            }
        };
    }

    /**
     * Everything one tab shows: the rate in use, the products and what each would cost with the given settings, and
     * (for bars) one line per weight.
     *
     * @return array{rate: ?array, rows: array, tiers: array, counts: array}
     */
    protected function panel(string $section, array $config, ProductPricing $pricing): array
    {
        $metal = str_starts_with($section, 'gold') ? 'Gold' : 'Silver';
        $rate = $pricing->rateFor($metal);
        $rates = [$metal => $pricing->rateRows($metal)]; // every board row: each product is priced from the row of its size
        $configs = [$section => $config];

        $group = Category::where('slug', str_replace('_', '-', $section))->whereNull('parent_id')->first();
        $products = $group
            ? Product::with('category.parent')->whereIn('category_id', $group->productCategoryIds())->orderBy('name')->get()
            : collect();

        $rows = $products->map(function (Product $product) use ($pricing, $rates, $configs) {
            $live = $product->usesLivePricing();
            $b = $live ? $pricing->breakdown($product, $rates, $configs) : null;

            if ($b) {
                $base = round($b['base']);

                return $this->row($product, true, $base, $b['final'] - $base, (float) $b['final'], $b['premium_source'], $b['premium_text'], (bool) $b['rule_24k']);
            }

            return $this->row($product, false, 0, 0, (float) $product->price, $live ? 'error' : 'fixed', '', false);
        });

        // Live-rate products first (they are the ones this page prices), then fixed-price ones, each by name.
        $rows = $rows->sortBy(fn ($r) => ($r['live'] ? '0' : '1').strtolower($r['name']))->values();

        $tiers = [];
        if (in_array($section, ['gold_bars', 'silver_bars'], true)) {
            // One line per weight, from the active bars only; its figures come from a bar that follows the section / weight premium,
            // so a bar with its own premium (or a hidden old one) does not stand in for the weight.
            foreach ($rows->where('live', true)->where('ok', true)->where('active', true)->groupBy('weight_key') as $key => $items) {
                $sample = $items->first(fn ($r) => in_array($r['source'], ['default', 'weight'], true)) ?? $items->first();
                $tiers[] = [
                    'key' => (string) $key, 'label' => $sample['size'], 'grams' => $sample['grams'], 'count' => $items->count(), 'sample' => $sample,
                    'custom' => $config['weights'][(string) $key] ?? null,
                ];
            }
            usort($tiers, fn ($a, $b) => $a['grams'] <=> $b['grams']);
        }

        return [
            'rate' => $rate,
            'rows' => $rows->all(),
            'tiers' => $tiers,
            'counts' => [
                'live' => $rows->where('live', true)->count(),
                'fixed' => $rows->where('live', false)->count(),
                'custom' => $rows->where('source', 'product')->count(),
                'none' => $rows->where('source', 'none')->count(),
                'rule' => $rows->where('rule', true)->count(),
                'error' => $rows->where('source', 'error')->count(),
            ],
        ];
    }

    /** One product as the page shows it. */
    protected function row(Product $product, bool $ok, float $base, float $premium, float $final, string $source, string $text, bool $rule): array
    {
        $grams = $product->weight !== null ? ProductPricing::weightInGrams((float) $product->weight, $product->weight_unit ?: 'gram') : 0.0;
        $weightText = rtrim(rtrim(number_format((float) $product->weight, 3, '.', ''), '0'), '.').' '.($product->weight_unit ?: 'gram');

        return [
            'id' => $product->id, 'name' => $product->name, 'edit' => route('admin.products.edit', $product),
            'size' => $product->category?->name ?? $weightText, 'weight_text' => $weightText, 'grams' => $grams,
            'weight_key' => MetalPricing::weightKey($grams), 'purity' => $product->purity, 'active' => (bool) $product->is_active,
            'live' => $product->usesLivePricing(), 'ok' => $ok, 'base' => $base, 'premium' => $premium, 'final' => $final,
            'source' => $source, 'text' => $text, 'rule' => $rule,
        ];
    }
}

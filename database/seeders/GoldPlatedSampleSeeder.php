<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A handful of SAMPLE gold-plated listings so the collection can be previewed. Run it by hand, locally:
 *   php artisan db:seed --class=GoldPlatedSampleSeeder
 * It is not part of any migration and is never run on the live site. Every row is tagged "Sample" (so it is
 * noindex and kept out of the sitemap) and its price is a placeholder, not a LAX Jewellers price. The admin adds
 * the real gold-plated pieces in Admin → Products and can delete these.
 */
class GoldPlatedSampleSeeder extends Seeder
{
    public function run(): void
    {
        $group = Category::whereNull('parent_id')->where('slug', 'gold-plated-jewellery')->first();
        if (! $group) {
            $this->command?->warn('Run the migrations first: the Gold-Plated Jewellery collection does not exist yet.');

            return;
        }

        $img = fn (string $id) => "https://images.unsplash.com/photo-{$id}?w=800&q=80";
        $rows = [
            // category slug => [name, price (placeholder), photo id]
            'rings' => [['Gold-Plated Classic Band Ring', 2200, '1622398925373-3f91b1e275f5'], ['Gold-Plated Solitaire-Style Ring', 2800, '1598560917807-1bae44bd2be8']],
            'bangles' => [['Gold-Plated Plain Bangle Pair', 3600, '1758995116383-f51775896add'], ['Gold-Plated Textured Kada Bangle', 3200, '1728381031272-ba3f537feadd']],
            'necklaces' => [['Gold-Plated Floral Necklace', 4200, '1783541507490-edb026e2a961'], ['Gold-Plated Layered Necklace', 3800, '1620656798579-1984d9e87df7']],
            'earrings' => [['Gold-Plated Jhumka Earrings', 1800, '1590166223826-12dee1677420'], ['Gold-Plated Hoop Earrings', 1500, '1758995115857-2de1eb6283d0']],
            'bracelets' => [['Gold-Plated Chain Bracelet', 2000, '1602173574767-37ac01994b2a']],
            'sets' => [['Gold-Plated Necklace and Earring Set', 6500, '1694062045776-f48d9b6de57e']],
            'chains' => [['Gold-Plated Rope Chain', 2400, '1771734065116-61e16b353ded']],
            'pendants' => [['Gold-Plated Initial Pendant', 1600, '1758995115560-59c10d6cc28f']],
        ];

        foreach ($rows as $childSlug => $items) {
            $child = Category::where('parent_id', $group->id)->where('slug', $childSlug)->first();
            if (! $child) {
                continue;
            }
            foreach ($items as [$name, $price, $photo]) {
                Product::firstOrCreate(['slug' => Str::slug($name)], [
                    'category_id' => $child->id,
                    'name' => $name,
                    'description' => "Sample listing for a gold-plated piece: a thin layer of gold over another metal. The price and photo are placeholders, not a LAX Jewellers price or product.",
                    'price' => $price,
                    'stock' => 10,
                    'image' => $img($photo),
                    'tag' => 'Sample',
                    'is_active' => true,
                    'pricing_method' => 'fixed',
                ]);
            }
        }
    }
}
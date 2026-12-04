<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\MetalRate;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Support\CategoryTree;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->seedSettings();
        CategoryTree::sync();
        self::seedMetalRates(); // the rates board comes first: live-rate products are priced from it
        (new SampleCatalogSeeder)->run();
        $products = Product::orderBy('id')->get()->values();
        $this->seedTestimonials();
        $this->seedBankAccounts();
        $this->seedCoupons();
        $this->seedOrdersAndReviews($products);
        $this->seedNewsletter();
        $this->seedMessages();
    }

    protected function seedUsers(): void
    {
        User::create([
            'name' => 'Store Admin',
            'email' => 'admin@eluxee.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // Primary demo customer (used for login).
        User::create([
            'name' => 'Amira Khan',
            'email' => 'customer@eluxee.test',
            'password' => 'password',
            'phone' => '+92 300 1234567',
            'role' => 'customer',
        ]);

        // Additional real customers so the admin shows realistic volume.
        $extra = [
            ['Daniel Rivera', 'daniel.rivera@example.com', '+44 7700 900123'],
            ['Sofia Marino', 'sofia.marino@example.com', '+39 320 1234567'],
            ['Liam O\'Connor', 'liam.oconnor@example.com', '+353 85 1234567'],
            ['Yuki Tanaka', 'yuki.tanaka@example.com', '+81 90 1234 5678'],
            ['Noor Al-Farsi', 'noor.alfarsi@example.com', '+971 50 1234567'],
            ['Emma Larsson', 'emma.larsson@example.com', '+46 70 123 45 67'],
            ['Carlos Mendes', 'carlos.mendes@example.com', '+351 912 345 678'],
        ];
        foreach ($extra as [$name, $email, $phone]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => 'password',
                'role' => 'customer',
            ]);
        }

        // Block one customer to demonstrate the blocked state.
        User::where('email', 'carlos.mendes@example.com')->update(['is_blocked' => true]);
    }

    protected function seedSettings(): void
    {
        $defaults = [
            'store_name' => 'Lax Jewellers',
            'store_tagline' => 'Fine jewelry handcrafted in small batches since 1999. Recycled gold, made to last, lifetime care.',
            'announcement' => 'Complimentary shipping on orders over Rs. 50,000 ✦ Easy 30 day returns',
            'currency_symbol' => 'Rs.',
            'shipping_fee' => '500',
            'free_shipping_min' => '50000',
            'tax_rate' => '0',
            'contact_email' => 'Shop@laxjewellers.com',
            'contact_phone' => '+92 326 1167111',
            'contact_address' => 'Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad',
            'instagram_handle' => '@eluxee',
            'instagram_url' => 'https://instagram.com',
            'marquee_text' => 'Fine Jewelry|Handcrafted|Ethically Sourced|Recycled Gold|Since 1999',
            'banner_eyebrow' => 'Seasonal drop',
            'banner_title' => 'The Gilded Hour Collection',
            'banner_text' => 'Warm gold tones and soft silhouettes, made for evening light. A limited run of 200 numbered pieces.',
            'banner_image' => 'https://images.unsplash.com/photo-1602173574767-37ac01994b2a?w=1000&q=80',
            'banner_pill' => 'Up to 30% off',
            'categories_title' => 'Shop by category',
            'bestsellers_eyebrow' => 'Most loved',
            'bestsellers_title' => 'Best sellers',
            'testimonials_title' => 'Loved by our customers',
            'newsletter_title' => 'Receive first access to new pieces',
            'newsletter_text' => 'Early collection previews, private offers, and care guides. One email a month, nothing more.',
            'value_1_title' => 'Ethically sourced',
            'value_1_text' => 'Certified recycled 18k gold in every piece.',
            'value_2_title' => 'Free worldwide shipping',
            'value_2_text' => 'Insured express delivery on all orders over Rs. 50,000.',
            'value_3_title' => 'Lifetime warranty',
            'value_3_text' => 'Complimentary resizing, polishing and repairs, forever.',
            'value_4_title' => 'Secure checkout',
            'value_4_text' => 'Verified bank transfer with a simple upload-and-confirm flow.',
            'offers_title' => 'Offers & coupons',
            'offers_intro' => 'Copy a code below and paste it in your cart to save on your next order. Codes are limited — use them while they last.',
            'map_latitude' => '33.7210',
            'map_longitude' => '73.0560',
            'map_embed_url' => 'https://maps.google.com/maps?cid=12504093400923236869&output=embed',
            'map_link_url' => 'https://www.google.com/maps/place/Lax+Jewellers/data=!4m2!3m1!1s0x0:0xad8776b2d855ea05?sa=X&ved=1t:2428&ictx=111',
            'gallery_images' => json_encode([
                'https://images.unsplash.com/photo-1617038220319-276d3cfab638?w=500&q=80',
                'https://images.unsplash.com/photo-1620656798579-1984d9e87df7?w=500&q=80',
                'https://images.unsplash.com/photo-1610694955371-d4a3e0ce4b52?w=500&q=80',
                'https://images.unsplash.com/photo-1602173574767-37ac01994b2a?w=500&q=80',
                'https://images.unsplash.com/photo-1590166223826-12dee1677420?w=500&q=80',
            ]),
        ];

        foreach ($defaults as $key => $value) {
            Setting::set($key, $value);
        }
    }

    /** Base PKR rates for the live rates board (public so existing databases can be given them). */
    public static function seedMetalRates(): void
    {
        if (MetalRate::exists()) {
            return;
        }

        $rows = [
            ['gold', '1 Tola', null, 438993, 434990],
            ['gold', '10 Gram', null, 376389, 372958],
            ['gold', '5 Gram', null, 188183, 186469],
            ['gold', '1 Gram', null, 37632, 37303],
            ['silver', '10 Tola', 'QR Packaging', 72010, 67998],
            ['silver', '10 Tola', '999', 70997, 67001],
            ['silver', '1 KG', null, 595825, 574398],
            ['silver', '5 Tola', 'Bar', 36752, 33494],
            ['silver', '1 Tola', 'Bar', 7996, 6994],
        ];

        $taken = [];
        foreach ($rows as $i => [$metal, $label, $note, $buy, $sell]) {
            [$quantity, $unit] = MetalRate::parseSize($label);
            $key = $taken[] = MetalRate::makeKey($metal, $quantity, $unit, $note, $taken);
            MetalRate::create(compact('key', 'metal', 'label', 'note', 'unit', 'quantity', 'buy', 'sell') + ['sort_order' => $i]);
        }
    }

    protected function seedTestimonials(): void
    {
        $rows = [
            ['quote' => 'The Solene ring exceeded every expectation. The weight, the finish, the box it arrived in. Flawless.', 'name' => 'Amira K.', 'location' => 'Dubai'],
            ['quote' => 'I bought the Aurelia duo for our anniversary. My wife has not taken them off since. Worth every dollar.', 'name' => 'Daniel R.', 'location' => 'London'],
            ['quote' => 'Customer care resized my ring in four days, free of charge. This is how luxury service should feel.', 'name' => 'Sofia M.', 'location' => 'Milan'],
        ];

        foreach ($rows as $i => $row) {
            Testimonial::create($row + ['rating' => 5, 'sort_order' => $i]);
        }
    }

    protected function seedBankAccounts(): void
    {
        BankAccount::create([
            'bank_name' => 'Meezan Bank',
            'account_name' => 'Lax Jewellers (Pvt) Ltd',
            'account_number' => '0101-0987654321',
            'iban' => 'PK36MEZN0001010987654321',
            'branch' => 'Main Boulevard Branch',
            'instructions' => 'Please use your full name as the transfer reference and upload a clear screenshot of the confirmation.',
            'sort_order' => 0,
        ]);

        BankAccount::create([
            'bank_name' => 'HBL',
            'account_name' => 'Lax Jewellers (Pvt) Ltd',
            'account_number' => '2233-4455667788',
            'iban' => 'PK80HABB0022334455667788',
            'branch' => 'Clifton Branch',
            'instructions' => 'Transfers usually verify within 2 business hours.',
            'sort_order' => 1,
        ]);

        self::seedWallets();
    }

    /** Demo JazzCash / Easypaisa wallets (public so existing databases can add them). */
    public static function seedWallets(): void
    {
        BankAccount::firstOrCreate(['type' => 'jazzcash', 'account_number' => '0300-1234567'], [
            'bank_name' => 'JazzCash',
            'account_name' => 'Lax Jewellers',
            'instructions' => 'Send the order total from your JazzCash app, then upload the confirmation screenshot with its transaction ID.',
            'sort_order' => 2,
        ]);

        BankAccount::firstOrCreate(['type' => 'easypaisa', 'account_number' => '0345-7654321'], [
            'bank_name' => 'Easypaisa',
            'account_name' => 'Lax Jewellers',
            'instructions' => 'Send the order total from your Easypaisa app, then upload the confirmation screenshot with its transaction ID.',
            'sort_order' => 3,
        ]);
    }

    protected function seedCoupons(): void
    {
        Coupon::create([
            'code' => 'WELCOME10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 10000,
            'is_active' => true,
            'is_public' => true,
        ]);

        Coupon::create([
            'code' => 'GILDED50',
            'type' => 'fixed',
            'value' => 5000,
            'min_order' => 50000,
            'max_uses' => 100,
            'expires_at' => now()->addMonths(2),
            'is_active' => true,
            'is_public' => true,
        ]);

        // A private code (won't show on the public offers page).
        Coupon::create([
            'code' => 'VIP15',
            'type' => 'percent',
            'value' => 15,
            'min_order' => 30000,
            'is_active' => true,
            'is_public' => false,
        ]);
    }

    protected function seedOrdersAndReviews($products): void
    {
        $customers = User::where('role', 'customer')->orderBy('id')->get()->values();
        $banks = BankAccount::orderBy('id')->get();
        $coupons = Coupon::all()->keyBy('code');
        $screenshot = $this->makeDemoScreenshot();

        // Shipping location per customer index.
        $locations = [
            ['Amira Khan', 'House 12, Street 4, DHA Phase 5', 'Lahore', 'Pakistan'],
            ['Daniel Rivera', '18 Camden High Street', 'London', 'United Kingdom'],
            ['Sofia Marino', 'Via Montenapoleone 8', 'Milan', 'Italy'],
            ["Liam O'Connor", '42 Grafton Street', 'Dublin', 'Ireland'],
            ['Yuki Tanaka', '3-1 Marunouchi, Chiyoda', 'Tokyo', 'Japan'],
            ['Noor Al-Farsi', 'Jumeirah Beach Road 55', 'Dubai', 'United Arab Emirates'],
            ['Emma Larsson', 'Drottninggatan 21', 'Stockholm', 'Sweden'],
            ['Carlos Mendes', 'Rua Augusta 100', 'Lisbon', 'Portugal'],
        ];

        // [customerIdx, monthsAgo, status, payment, [productIdx...], couponCode|null]
        $specs = [
            [0, 5, 'delivered', 'verified', [0, 2], null],
            [1, 5, 'delivered', 'verified', [4], null],
            [2, 4, 'delivered', 'verified', [7, 13], 'WELCOME10'],
            [0, 4, 'delivered', 'verified', [5], null],
            [3, 3, 'delivered', 'verified', [1], null],
            [4, 3, 'delivered', 'verified', [8, 9], null],
            [5, 3, 'shipped', 'verified', [10], null],
            [1, 2, 'delivered', 'verified', [11], 'GILDED50'],
            [2, 2, 'shipped', 'verified', [12], null],
            [6, 2, 'delivered', 'verified', [3, 6], null],
            [0, 1, 'processing', 'verified', [14], null],
            [3, 1, 'shipped', 'verified', [15], null],
            [4, 1, 'cancelled', 'verified', [16], null],
            [5, 1, 'delivered', 'verified', [17], null],
            [0, 0, 'processing', 'verified', [18], null],
            [1, 0, 'pending', 'submitted', [19], null],
            [2, 0, 'pending', 'submitted', [2], null],
            [6, 0, 'pending', 'rejected', [4], null],
            [7, 0, 'pending', 'submitted', [7, 8], null],
        ];

        foreach ($specs as [$custIdx, $months, $status, $payment, $itemIdx, $couponCode]) {
            $customer = $customers[$custIdx];
            [$shipName, $shipAddr, $shipCity, $shipCountry] = $locations[$custIdx];
            $when = now()->subMonths($months)->subDays(random_int(0, 20))->subHours(random_int(0, 22));

            $items = collect($itemIdx)->map(fn ($i) => $products[$i]);
            $subtotal = round($items->sum(fn ($p) => $p->current_price), 2);

            $discount = 0;
            if ($couponCode && $coupons->has($couponCode)) {
                $discount = $coupons[$couponCode]->discountFor($subtotal);
            }
            $shipping = ($subtotal - $discount) >= 50000 ? 0 : 500;
            $total = round($subtotal - $discount + $shipping, 2);

            $bank = $banks->random();
            $order = Order::create([
                'user_id' => $customer->id,
                'status' => $status,
                'payment_status' => $payment,
                'payment_method' => $bank->type,
                'bank_account_id' => $bank->id,
                'payment_screenshot' => $screenshot,
                'payment_reference' => 'TRX-'.random_int(100000, 999999),
                'payer_name' => $customer->name,
                'payment_verified_at' => $payment === 'verified' ? $when->copy()->addHours(3) : null,
                'payment_note' => $payment === 'rejected'
                    ? 'The transferred amount did not match the order total. Please resend a corrected receipt.'
                    : null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'coupon_code' => $discount > 0 ? $couponCode : null,
                'shipping_fee' => $shipping,
                'tax' => 0,
                'total' => $total,
                'ship_name' => $shipName,
                'ship_phone' => $customer->phone,
                'ship_address' => $shipAddr,
                'ship_city' => $shipCity,
                'ship_country' => $shipCountry,
                'tracking_number' => in_array($status, ['shipped', 'delivered']) ? 'ELX'.random_int(10000000, 99999999) : null,
                'shipped_at' => in_array($status, ['shipped', 'delivered']) ? $when->copy()->addDay() : null,
                'delivered_at' => $status === 'delivered' ? $when->copy()->addDays(4) : null,
                'cancelled_at' => $status === 'cancelled' ? $when->copy()->addDays(1) : null,
            ]);

            foreach ($items as $product) {
                $qty = random_int(1, 2);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'price' => $product->current_price,
                    'quantity' => $qty,
                    'line_total' => round($product->current_price * $qty, 2),
                ]);
            }

            // Recompute totals from the (randomised) quantities.
            $realSubtotal = round($order->items()->sum('line_total'), 2);
            $realDiscount = ($couponCode && $coupons->has($couponCode)) ? $coupons[$couponCode]->discountFor($realSubtotal) : 0;
            $realShipping = ($realSubtotal - $realDiscount) >= 50000 ? 0 : 500;
            $order->forceFill([
                'subtotal' => $realSubtotal,
                'discount' => $realDiscount,
                'shipping_fee' => $realShipping,
                'total' => round($realSubtotal - $realDiscount + $realShipping, 2),
            ])->saveQuietly();

            if ($realDiscount > 0) {
                $coupons[$couponCode]->increment('used_count');
            }

            // Backdate for the dashboard chart.
            $order->timestamps = false;
            $order->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
        }

        // Reviews from real buyers — a mix of approved (live) and pending (moderation queue).
        // [productIdx, customerIdx, rating, comment, approved]
        $reviewData = [
            [0, 0, 5, 'The weight and finish are extraordinary. It arrived beautifully boxed with its numbered certificate.', true],
            [2, 2, 5, 'Even better in person — the stones catch the light constantly. Sizing was perfect.', true],
            [4, 4, 4, 'Gorgeous pair, exactly as photographed. Shipping took a day longer than expected.', true],
            [7, 4, 5, 'My third piece from this atelier. The pendant sits perfectly and the chain feels substantial.', true],
            [5, 6, 5, 'A heirloom in the making. The craftsmanship is unmatched.', true],
            [1, 3, 5, 'Absolutely stunning solitaire — still waiting on the complimentary resize but thrilled so far.', false],
            [8, 4, 4, 'Delicate studs, exactly as pictured. Would love more color options.', false],
        ];

        foreach ($reviewData as [$pIdx, $cIdx, $rating, $comment, $approved]) {
            Review::create([
                'product_id' => $products[$pIdx]->id,
                'user_id' => $customers[$cIdx]->id,
                'rating' => $rating,
                'comment' => $comment,
                'is_approved' => $approved,
            ]);
        }

        // Refresh cached ratings (counts approved reviews only).
        Product::all()->each->refreshRating();
    }

    protected function seedNewsletter(): void
    {
        $emails = [
            'sophie.dubois@example.com', 'daniel.rivera@example.com', 'amira.k@example.com',
            'marco.rossi@example.com', 'hannah.schmidt@example.com', 'priya.nair@example.com',
            'olivia.brown@example.com', 'kenji.sato@example.com', 'lucia.ferrari@example.com',
        ];
        foreach ($emails as $email) {
            NewsletterSubscriber::create(['email' => $email]);
        }
    }

    protected function seedMessages(): void
    {
        $messages = [
            ['Isabelle Laurent', 'isabelle.l@example.com', '+33 6 12 34 56 78', 'Ring resize', 'Hello, I ordered the Solene Solitaire last week. Could I request a resize to EU 54 before it ships? Thank you.', false],
            ['George Whitfield', 'g.whitfield@example.com', null, 'Engraving options', 'Do you offer engraving on the Aurelia band duo? I would like a short date inside the band.', false],
            ['Mei Lin', 'mei.lin@example.com', '+65 8123 4567', 'International shipping', 'Is insured express shipping available to Singapore, and how long does verification of the bank transfer usually take?', false],
            ['Thomas Berg', 'thomas.berg@example.com', null, 'Thank you', 'Just received the Cascade pendant — the packaging and finish exceeded expectations. Wonderful service.', true],
            ['Ana Costa', 'ana.costa@example.com', '+351 913 000 111', 'Care guide', 'Could you send the care instructions for recycled 18k gold? I want to keep my bracelet looking new.', true],
        ];

        foreach ($messages as [$name, $email, $phone, $subject, $message, $isRead]) {
            ContactMessage::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'subject' => $subject,
                'message' => $message,
                'is_read' => $isRead,
            ]);
        }
    }

    /** Create a demo payment screenshot on the private disk; returns its path. */
    protected function makeDemoScreenshot(): string
    {
        $path = 'payments/demo-receipt.png';

        if (function_exists('imagecreatetruecolor')) {
            $im = imagecreatetruecolor(620, 400);
            $bg = imagecolorallocate($im, 243, 239, 231);
            $ink = imagecolorallocate($im, 30, 41, 33);
            $gold = imagecolorallocate($im, 195, 165, 114);
            imagefilledrectangle($im, 0, 0, 620, 400, $bg);
            imagefilledrectangle($im, 0, 0, 620, 70, $ink);
            imagestring($im, 5, 24, 26, 'DEMO BANK - TRANSFER CONFIRMATION', $bg);
            imagestring($im, 4, 24, 100, 'Status:    SUCCESSFUL', $ink);
            imagestring($im, 4, 24, 140, 'Amount:    (demo screenshot)', $ink);
            imagestring($im, 4, 24, 180, 'To:        Lax Jewellers (Pvt) Ltd', $ink);
            imagestring($im, 4, 24, 220, 'Reference: TRX-000000', $ink);
            imagestring($im, 3, 24, 300, 'This image was generated by the database seeder.', $gold);
            ob_start();
            imagepng($im);
            $png = ob_get_clean();
            imagedestroy($im);
        } else {
            // 1x1 fallback pixel.
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        Storage::disk('local')->put($path, $png);

        return $path;
    }
}

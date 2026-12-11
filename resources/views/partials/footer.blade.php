<footer>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <div class="brand">@include('partials.brand-mark')<span class="brand-name">{{ setting('store_name', 'Lax Jewellers') }}</span></div>
                <p>{{ setting('store_tagline', 'Fine jewelry handcrafted in small batches since 1999. Recycled gold, made to last, lifetime care.') }}</p>
            </div>
            <div>
                <h4>Shop</h4>
                <ul>
                    @foreach ($navTree as $footerCategory)
                        <li><a href="{{ $footerCategory->url }}">{{ $footerCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4>Company</h4>
                <ul>
                    <li><a href="{{ route('page.about') }}">Our story</a></li>
                    <li><a href="{{ route('rates.index') }}">Live Rate</a></li>
                    <li><a href="{{ route('rate.gold') }}">Gold rate today</a></li>
                    <li><a href="{{ route('rate.silver') }}">Silver rate today</a></li>
                    <li><a href="{{ route('rate.diamond') }}">Diamond rate guide</a></li>
                    <li><a href="{{ route('page.offers') }}">Offers &amp; coupons</a></li>
                    <li><a href="{{ route('page.reviews') }}">Customer reviews</a></li>
                    <li><a href="{{ route('blog.index') }}">Gold information</a></li>
                    <li><a href="{{ route('news.index') }}">News</a></li>
                    <li><a href="{{ route('page.contact') }}">Contact us</a></li>
                    <li><a href="{{ route('account.dashboard') }}">My account</a></li>
                    <li><a href="{{ route('account.orders') }}">Track my order</a></li>
                    @foreach (\App\Models\Page::inFooter()->get() as $footerPage)
                        <li><a href="{{ $footerPage->url }}">{{ $footerPage->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    @if (setting('contact_email'))
                        <li><a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></li>
                    @endif
                    @if (setting('contact_phone'))
                        <li><a href="tel:{{ preg_replace('/[^+\d]/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></li>
                    @endif
                    @if (setting('contact_address'))
                        <li><span style="font-size:14px">{{ setting('contact_address') }}</span></li>
                    @endif
                    @if (setting('opening_hours'))
                        <li><span style="font-size:14px">{{ setting('opening_hours') }}</span></li>
                    @endif
                    @php
                        $socials = array_filter([
                            'Instagram' => setting('instagram_url'),
                            'Facebook' => setting('facebook_url'),
                            'TikTok' => setting('tiktok_url'),
                            'YouTube' => setting('youtube_url'),
                            'LinkedIn' => setting('linkedin_url'),
                            'WhatsApp' => setting('whatsapp_number') ? 'https://wa.me/'.preg_replace('/\D/', '', setting('whatsapp_number')) : null,
                        ]);
                    @endphp
                    @if ($socials)
                        <li class="footer-social" style="display:flex;flex-wrap:wrap;gap:6px 14px;font-size:14px">
                            @foreach ($socials as $label => $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener me">{{ $label }}</a>
                            @endforeach
                        </li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ now()->year }} {{ setting('store_name', 'Lax Jewellers') }}. All rights reserved.</span>
            <span>Secure payment · {{ payment_methods_summary() }}</span>
        </div>
    </div>
</footer>

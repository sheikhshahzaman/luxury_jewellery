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
                        // Every account saved in Admin → Settings → Social media (and the WhatsApp number) appears here, in this order.
                        $socials = array_filter([
                            'Instagram' => setting('instagram_url'),
                            'Facebook' => setting('facebook_url'),
                            'TikTok' => setting('tiktok_url'),
                            'YouTube' => setting('youtube_url'),
                            'LinkedIn' => setting('linkedin_url'),
                            'WhatsApp' => setting('whatsapp_number') ? 'https://wa.me/'.preg_replace('/\D/', '', setting('whatsapp_number')) : null,
                        ], fn ($url) => filled(trim((string) $url)));
                        $socialIcons = [
                            'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
                            'Facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
                            'TikTok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3a5 5 0 0 0 5 5"/>',
                            'YouTube' => '<path d="M22 8.5a3 3 0 0 0-2.1-2.1C18 6 12 6 12 6s-6 0-7.9.4A3 3 0 0 0 2 8.5 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.5a3 3 0 0 0 2.1 2.1C6 18 12 18 12 18s6 0 7.9-.4a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-3.5 31 31 0 0 0-.4-3.5z"/><path d="m10 15 5-3-5-3z"/>',
                            'LinkedIn' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
                            'WhatsApp' => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>',
                        ];
                    @endphp
                    @if ($socials)
                        <li class="footer-social">
                            @foreach ($socials as $label => $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener me" aria-label="{{ $label }}" title="{{ $label }}">
                                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $socialIcons[$label] !!}</svg>
                                    <span class="sr-only">{{ $label }}</span>
                                </a>
                            @endforeach
                        </li>
                    @endif                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ now()->year }} {{ setting('store_name', 'Lax Jewellers') }}. All rights reserved.</span>
            <span>Secure payment · {{ payment_methods_summary() }}</span>
        </div>
    </div>
</footer>

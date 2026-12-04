@php
    $phone = setting('contact_phone');
    $mapLink = trim((string) setting('map_link_url'));
    $mapLink = filter_var($mapLink, FILTER_VALIDATE_URL) ? $mapLink : null;
    $services = ['Gold jewellery', 'Silver jewellery', 'Gold & silver bars', 'Diamond jewellery', 'Sell my metals', 'Custom jewellery', 'Purity testing', 'Zakat valuation'];
@endphp
<section class="hg" id="contact">
    <div class="container hg-grid">
        <div class="hg-info reveal">
            <div class="eyebrow">Visit or call us</div>
            <h2 class="display">Get in <em>touch</em></h2>
            <p>We are in F-7 Markaz, Islamabad. Walk in for live rate quotes, jewellery consultations and bullion purchases.</p>
            <ul class="hg-cards">
                @if (setting('contact_address'))
                    <li><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <div><span>Address</span>@if ($mapLink)<a href="{{ $mapLink }}" target="_blank" rel="noopener">{{ setting('contact_address') }}</a>@else{{ setting('contact_address') }}@endif</div></li>
                @endif
                @if ($phone)
                    <li><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
                        <div><span>Phone / WhatsApp</span><a href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}">{{ $phone }}</a></div></li>
                @endif
                @if (setting('contact_email'))
                    <li><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <div><span>Email</span><a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></div></li>
                @endif
            </ul>
        </div>
        <form class="hg-form reveal" method="POST" action="{{ route('page.contact.submit') }}">
            @csrf
            <h3>Send an enquiry</h3>
            <p class="hg-sub">Tell us what you are looking for and our team will reply.</p>
            <div class="hg-row">
                <label>Full name<input type="text" name="name" value="{{ old('name') }}" placeholder="Your name" required></label>
                <label>Email<input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required></label>
            </div>
            <div class="hg-row">
                <label>Phone<input type="text" name="phone" value="{{ old('phone') }}" placeholder="03xx xxxxxxx"></label>
                <label>Service required
                    <select name="subject">
                        @foreach ($services as $service)<option @selected(old('subject') === $service)>{{ $service }}</option>@endforeach
                    </select>
                </label>
            </div>
            <label>Message<textarea name="message" rows="3" placeholder="How can we help you?" required>{{ old('message') }}</textarea></label>
            @if ($errors->any() && ! $errors->has('email_newsletter'))<p class="hg-err">{{ $errors->first() }}</p>@endif
            <button type="submit" class="btn btn-solid">Send enquiry
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </button>
        </form>
    </div>
</section>

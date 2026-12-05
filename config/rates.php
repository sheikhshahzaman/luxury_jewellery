<?php

/*
| Spot-rate fetching (app/Services/SpotRates.php, run by `php artisan rates:fetch`
| on the scheduler). Whether the site uses fetched or hand-entered spot values
| is chosen in Admin → Live rates; this file only configures the providers.
*/
return [

    // Gold & silver spot, USD per troy ounce, tried in this order until one
    // gives a valid reading (so one provider being down doesn't freeze the page):
    //   kitco       Kitco's quote feed — free, no key, bid/ask; the bid is the
    //               spot price quoted by Kitco, TradingView and most news sites
    //   gold_api    api.gold-api.com — free, no key, one price (bid = ask); rounded
    //               to whole dollars and off the market at times, so only a backup
    //   goldapi_io  www.goldapi.io   — needs GOLDAPI_IO_KEY, real bid/ask
    // RATES_PROVIDERS sets the whole list ("kitco,gold_api"); an older
    // RATES_PROVIDER value is kept as the backup behind Kitco.
    'providers' => array_values(array_unique(array_filter(array_map('trim',
        explode(',', (string) env('RATES_PROVIDERS', 'kitco,'.env('RATES_PROVIDER', 'gold_api'))))))),

    // A Kitco quote older than this (days) is treated as stale. Covers
    // weekends and holidays, when the market is shut and the last price stands.
    'max_quote_age_days' => 5,

    'goldapi_io_key' => env('GOLDAPI_IO_KEY'),

    // USD → PKR for rupee conversions: open_er_api (free, no key, updates daily) or "none".
    'fx_provider' => env('RATES_FX_PROVIDER', 'open_er_api'),

    // How often the scheduler fetches gold and silver, in minutes (1–60).
    'fetch_every_minutes' => (int) env('RATES_FETCH_EVERY', 1),

    // The dollar rate changes about once a day and its free provider limits
    // frequent callers, so it is asked for at most this often (minutes).
    'fx_every_minutes' => (int) env('RATES_FX_EVERY', 60),

    // Per request: seconds before giving up, and waits (ms) between retries.
    'timeout' => 8,
    'retry_backoff_ms' => [500, 1500, 4000],

    // Spot history older than this is deleted daily (0 keeps everything). The
    // site only uses the last day (sparkline, 24h change); a reading a minute
    // makes ~2,900 rows a day, so a month keeps the database small.
    'keep_history_days' => (int) env('RATES_KEEP_DAYS', 30),

    // How often open pages ask the server for fresh numbers, in seconds.
    'poll_seconds' => 30,

    // A board price not saved for this many hours is shown with a "may not be current" note
    // on product pages (the last saved rate is still shown, never a made-up one).
    'stale_after_hours' => (int) env('RATES_STALE_HOURS', 24),

    // Readings outside these ranges are treated as bad data and not saved.
    'sane' => [
        'XAU' => [300, 50000],
        'XAG' => [3, 2000],
        'USDPKR' => [50, 2000],
    ],

    // Display shuffle (on/off, rupee range and speed are set in Admin → Live rates):
    // spot prices move only after the decimal point, by this many cents.
    'shuffle_cents' => [
        'gold' => [5, 45],
        'silver' => [1, 5],
    ],

    'grams_per_troy_ounce' => 31.1035,
    'grams_per_tola' => 11.6638,
];

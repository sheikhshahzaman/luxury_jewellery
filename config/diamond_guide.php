<?php

/*
| Diamond price guide shown on /diamond-rate.
|
| These are NOT live prices and NOT LAX Jewellers prices. They are ranges published by the named sources, copied
| exactly as published (currency symbol as the source shows it, units as stated), with the date on each source and the
| date this research was done. Nothing is estimated, averaged or converted. To refresh the guide, re-read each source,
| change the figures and dates below, and update 'researched_on'. Delete a row or a source that can no longer be
| checked: the page is built only from what is listed here.
*/
return [

    'researched_on' => '2026-12-05',

    'sources' => [
        'be' => [
            'name' => 'Brilliant Earth: Diamond price guide',
            'url' => 'https://www.brilliantearth.com/guides/diamond-price/',
            'dated' => 'Updated 4 November 2026',
            'currency' => '$ (the page shows "$" without naming the currency)',
            'unit' => 'Total price of one diamond',
            'basis' => 'Published as "general estimates rather than exact costs", across the quality spectrum, for the retailer\'s own stock. Natural and lab-grown shown separately.',
        ],
        'dp' => [
            'name' => 'Diamond Pro: Diamond prices (round brilliant chart)',
            'url' => 'https://www.diamonds.pro/diamond-prices',
            'dated' => 'Chart labelled "Updated January 2026"; page updated 24 March 2026',
            'currency' => 'USD ($)',
            'unit' => 'Price per carat, and total price of the stone',
            'basis' => 'An independent diamond-education site. Natural round brilliant diamonds, low to high across grades. The 1.5 carat row is left out because its per-carat and total figures do not match each other on the source.',
        ],
        'rapi' => [
            'name' => 'Rapaport: monthly RAPI press release (October 2026)',
            'url' => 'https://rapaport.com/press-releases/prices-of-smaller-diamonds-decline-as-inventories-grow/',
            'dated' => 'Published 3 November 2026',
            'currency' => 'Percentage change, not a price',
            'unit' => 'Change in the RAPI asking-price index',
            'basis' => 'RAPI tracks the average asking price of the lowest-priced 10% of round diamonds in the top quality categories listed on RapNet (Rapaport, press release of 6 May 2026).',
        ],
        'gia' => [
            'name' => 'GIA: Diamond quality factors',
            'url' => 'https://www.gia.edu/diamond-quality-factor',
            'dated' => 'No date shown',
            'currency' => 'None (explains value, gives no prices)',
            'unit' => 'n/a',
            'basis' => 'The grading laboratory\'s explanation of how carat, cut, clarity and colour together set a diamond\'s value.',
        ],
    ],

    /*
    | Natural round diamonds. Each cell is [low, high] exactly as published, or null where the source has no figure.
    | be_total: Brilliant Earth total price. dp_per_ct / dp_total: Diamond Pro per carat / total.
    */
    'natural' => [
        ['carat' => '0.50', 'be_total' => null,             'dp_per_ct' => [990, 5000],   'dp_total' => [495, 2500]],
        ['carat' => '1.00', 'be_total' => [700, 7500],      'dp_per_ct' => [2000, 14000], 'dp_total' => [2000, 14000]],
        ['carat' => '2.00', 'be_total' => [2500, 24500],    'dp_per_ct' => [4200, 29000], 'dp_total' => [8400, 58000]],
        ['carat' => '3.00', 'be_total' => [5000, 56500],    'dp_per_ct' => [7200, 51000], 'dp_total' => [21600, 153000]],
        ['carat' => '4.00', 'be_total' => [8500, 118500],   'dp_per_ct' => [8400, 71500], 'dp_total' => [33600, 286000]],
        ['carat' => '5.00', 'be_total' => [16500, 178000],  'dp_per_ct' => [9600, 67500], 'dp_total' => [48000, 337500]],
    ],

    // Lab-grown diamonds: Brilliant Earth total price only.
    'lab' => [
        ['carat' => '1.00', 'be_total' => [350, 2500]],
        ['carat' => '2.00', 'be_total' => [850, 6500]],
        ['carat' => '3.00', 'be_total' => [1500, 13000]],
        ['carat' => '4.00', 'be_total' => [2000, 19500]],
        ['carat' => '5.00', 'be_total' => [2500, 21000]],
    ],

    // Market direction: Rapaport RAPI, October 2026, as stated in the press release.
    'market' => [
        'period' => 'October 2026',
        'items' => [
            ['size' => '1 carat', 'change' => '-0.9%', 'words' => 'dropped'],
            ['size' => '3 carat', 'change' => '+0.9%', 'words' => 'rose'],
        ],
    ],

    // What is public and what is paid at the two main trade benchmarks.
    'benchmarks' => [
        ['name' => 'Rapaport Price List', 'url' => 'https://rapaport.com/prices/', 'note' => 'The full list of asking prices is a paid subscription. Free articles quote monthly index changes only.'],
        ['name' => 'IDEX Price Report', 'url' => 'https://www.idexonline.com/', 'note' => 'Public highlights only. The full report and real-time prices are for subscribers.'],
    ],
];
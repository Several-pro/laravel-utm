<?php

return [

    /*
    | Query string parameters that count as a "touch". UTM tags plus the click
    | IDs that Google Ads, Meta, Microsoft Ads and LinkedIn add to their links.
    */
    'parameters' => [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'utm_id',
        'gclid',
        'gbraid',
        'wbraid',
        'fbclid',
        'msclkid',
        'li_fat_id',
    ],

    /*
    | Cookie that keeps the first and the last touch between visits.
    | Lifetime is in minutes (default: 90 days).
    */
    'cookie' => [
        'name' => env('UTM_COOKIE', 'utm_touches'),
        'lifetime' => (int) env('UTM_COOKIE_LIFETIME', 60 * 24 * 90),
    ],

    /*
    | When a visitor arrives from another site without UTM tags, record the
    | visit as source = referring host and medium = "referral" (or "organic"
    | for the search engines below). Set to false to only track tagged links.
    */
    'capture_referrer' => true,

    'search_engines' => [
        'google.', 'bing.com', 'duckduckgo.com', 'yahoo.', 'ecosia.org', 'yandex.', 'baidu.com',
    ],

    /*
    | Prefix for the hidden inputs rendered by @utmFields, e.g. "utm_source"
    | stays "utm_source" with an empty prefix. First-touch fields always get
    | the "first_" prefix on top of this one.
    */
    'input_prefix' => '',

];

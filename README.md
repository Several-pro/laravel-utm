# Laravel UTM

[![Tests](https://github.com/Several-pro/laravel-utm/actions/workflows/tests.yml/badge.svg)](https://github.com/Several-pro/laravel-utm/actions/workflows/tests.yml)
[![Latest version](https://img.shields.io/packagist/v/several/laravel-utm.svg)](https://packagist.org/packages/several/laravel-utm)
[![License](https://img.shields.io/packagist/l/several/laravel-utm.svg)](LICENSE)

Know where every lead comes from. This package captures UTM parameters and ad click IDs (`gclid`, `gbraid`, `wbraid`, `fbclid`, `msclkid`, `li_fat_id`) when a visitor lands on your Laravel site, keeps the **first touch** and the **last touch** in a cookie, and gives them back to you when the visitor fills in a form.

No JavaScript, no database tables, no third-party service.

## Why

Google Analytics tells you how many people came from a campaign. It does not tell you which campaign brought *this* lead, the one sitting in your CRM. If the visitor arrived from an ad on Monday, browsed three pages, came back on Thursday from your newsletter and then sent the contact form, you want both answers: the ad (first touch) and the newsletter (last touch). This package stores both and puts them next to the lead.

## Installation

```bash
composer require several/laravel-utm
```

The service provider and the `Utm` facade are registered automatically.

Add the middleware to the routes where visitors land. In Laravel 11 and later, in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \Several\Utm\Http\Middleware\CaptureUtm::class,
    ]);
})
```

In Laravel 10, add it to the `web` group in `app/Http/Kernel.php`. You can also use the `utm` alias on single routes or groups.

Publish the config if you want to change it:

```bash
php artisan vendor:publish --tag=utm-config
```

## Usage

### In a form

```blade
<form method="POST" action="{{ route('contact.store') }}">
    @csrf
    @utmFields

    <input name="email" type="email">
    <button>Send</button>
</form>
```

`@utmFields` renders hidden inputs with every value we have, escaped: `utm_source`, `utm_medium`, `utm_campaign`, `gclid`, `landing_page`, `referrer`... plus the same fields with a `first_` prefix for the first touch.

### In a controller

```php
use Several\Utm\Facades\Utm;

Lead::create([
    'email' => $request->email,
    ...Utm::attributes(),
]);
```

`Utm::attributes()` returns a flat array with the same keys as the hidden inputs, which is handy when you would rather not trust values posted by the browser.

Other helpers:

```php
Utm::has();                   // true when we know where the visitor came from
Utm::get('utm_campaign');     // a value from the last touch
Utm::last()?->source();       // "google" for a gclid even without utm_source
Utm::last()?->medium();       // "cpc" for click IDs without utm_medium
Utm::first()?->landingPage;   // "/services/seo"
Utm::first()?->at;            // ISO 8601 date of the first visit
Utm::last()?->clickIdNetwork(); // "google", "facebook", "bing", "linkedin" or null
```

## How touches are recorded

- A visit with any tracked parameter in the URL is a new touch. It becomes the last touch, and the first touch too if there was none.
- A visit from another website without tags (a link in a blog post, a search result) is recorded as `utm_source = example.com` and `utm_medium = referral`, or `organic` for search engines, **only if we had nothing yet**. A plain referral never overrides a tagged campaign.
- Internal navigation, direct visits, AJAX requests, prefetches and non-GET requests are ignored.
- Values are trimmed, stripped of tags and limited to 255 characters. A cookie that does not have the expected shape is ignored.

The cookie lasts 90 days by default and is `HttpOnly`. It uses your session's path, domain, `secure` and `same_site` settings.

## Configuration

```php
return [
    'parameters' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
                     'gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid', 'li_fat_id'],
    'cookie' => ['name' => 'utm_touches', 'lifetime' => 60 * 24 * 90],
    'capture_referrer' => true,
    'search_engines' => ['google.', 'bing.com', 'duckduckgo.com', 'yahoo.', 'ecosia.org', 'yandex.', 'baidu.com'],
    'input_prefix' => '',
];
```

## Privacy

The cookie only holds campaign tags, the landing path, the referring URL and a date. It holds nothing that identifies a person by itself, but click IDs and attribution are marketing data: in the EU, set it only after the visitor accepts marketing or analytics cookies (for example, apply the middleware conditionally on your consent cookie).

## Testing

```bash
composer test
```

## Credits

Built and maintained by [Several](https://several.pro/?utm_source=github&utm_medium=referral&utm_campaign=laravel-utm), a digital agency in Barcelona that designs and builds custom websites and web apps with Laravel and grows them with SEO and Google Ads.

## License

MIT. See [LICENSE](LICENSE).

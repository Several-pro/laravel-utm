<?php

namespace Several\Utm\Tests;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use Several\Utm\Facades\Utm;
use Several\Utm\UtmServiceProvider;

class CaptureUtmTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [UtmServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }

    protected function defineRoutes($router): void
    {
        Route::middleware(['web', 'utm'])->group(function () {
            Route::get('/', fn () => response()->json(Utm::attributes()));
            Route::get('/form', fn () => view()->file(__DIR__.'/fixtures/form.blade.php'));
        });
    }

    public function test_it_records_utm_parameters_on_a_tagged_visit(): void
    {
        $this->get('/landing?utm_source=newsletter&utm_medium=email&utm_campaign=launch');

        $response = $this->get('/?utm_source=newsletter&utm_medium=email&utm_campaign=launch');

        $response->assertJson([
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'launch',
            'landing_page' => '/',
            'first_utm_source' => 'newsletter',
        ]);
        $response->assertCookie('utm_touches');
    }

    public function test_first_touch_is_kept_and_last_touch_is_replaced(): void
    {
        $first = $this->get('/?utm_source=google&utm_medium=cpc&gclid=abc123');
        $cookie = $first->getCookie('utm_touches', false)->getValue();

        $response = $this->withUnencryptedCookie('utm_touches', $cookie)
            ->get('/?utm_source=clutch&utm_medium=referral&utm_campaign=directories');

        $response->assertJson([
            'utm_source' => 'clutch',
            'utm_campaign' => 'directories',
            'gclid' => null,
            'first_utm_source' => 'google',
            'first_gclid' => 'abc123',
        ]);
    }

    public function test_an_external_referrer_counts_as_a_touch_only_when_there_is_none(): void
    {
        $response = $this->get('/', ['Referer' => 'https://www.google.com/search?q=agency']);

        $response->assertJson(['utm_source' => 'google.com', 'utm_medium' => 'organic']);

        $cookie = $response->getCookie('utm_touches', false)->getValue();

        $this->withUnencryptedCookie('utm_touches', $cookie)
            ->get('/', ['Referer' => 'https://example.org/post'])
            ->assertJson(['utm_source' => 'google.com', 'utm_medium' => 'organic'])
            ->assertCookieMissing('utm_touches');
    }

    public function test_internal_navigation_and_direct_visits_are_ignored(): void
    {
        $this->get('/', ['Referer' => 'http://localhost/about'])
            ->assertJson(['utm_source' => null])
            ->assertCookieMissing('utm_touches');
    }

    public function test_a_tampered_cookie_is_ignored(): void
    {
        $this->withUnencryptedCookie('utm_touches', '{"first":"nope","last":[1,2]}')
            ->get('/')
            ->assertJson(['utm_source' => null]);
    }

    public function test_blade_directive_renders_escaped_hidden_inputs(): void
    {
        $html = $this->get('/form?utm_source=%3Cb%3Ex%3C%2Fb%3E&utm_campaign=a%22b')->getContent();

        $this->assertStringContainsString('<input type="hidden" name="utm_source" value="x">', $html);
        $this->assertStringContainsString('<input type="hidden" name="utm_campaign" value="a&quot;b">', $html);
        $this->assertStringContainsString('name="first_utm_source"', $html);
    }
}

<?php

namespace Several\Utm;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Several\Utm\Http\Middleware\CaptureUtm;

class UtmServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/utm.php', 'utm');

        $this->app->scoped(UtmManager::class, fn ($app) => new UtmManager($app['config']->get('utm', [])));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/utm.php' => config_path('utm.php'),
            ], 'utm-config');
        }

        $this->app->make(Router::class)->aliasMiddleware('utm', CaptureUtm::class);

        // The cookie holds plain JSON that the middleware validates, so it
        // does not need Laravel's cookie encryption.
        $this->app->resolving(\Illuminate\Cookie\Middleware\EncryptCookies::class, function ($middleware) {
            $middleware->disableFor(config('utm.cookie.name'));
        });

        Blade::directive('utmFields', fn () => '<?php echo app(\Several\Utm\UtmManager::class)->hiddenInputs(); ?>');
    }
}

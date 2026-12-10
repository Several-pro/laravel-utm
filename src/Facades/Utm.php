<?php

namespace Several\Utm\Facades;

use Illuminate\Support\Facades\Facade;
use Several\Utm\UtmManager;

/**
 * @method static \Several\Utm\Touch|null first()
 * @method static \Several\Utm\Touch|null last()
 * @method static bool has()
 * @method static string|null get(string $name, ?string $default = null)
 * @method static array<string, string|null> attributes()
 * @method static \Illuminate\Support\HtmlString hiddenInputs()
 * @method static void record(\Several\Utm\Touch $touch)
 * @method static void forget()
 *
 * @see UtmManager
 */
class Utm extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return UtmManager::class;
    }
}

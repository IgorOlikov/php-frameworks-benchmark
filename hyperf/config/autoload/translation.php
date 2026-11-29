<?php

declare(strict_types=1);

use function Hyperf\Support\env;

return [
    'locale' => env('APP_LOCALE', 'en'),
    'fallback_locale' => 'en',
    'path' => BASE_PATH . '/storage/languages',
];

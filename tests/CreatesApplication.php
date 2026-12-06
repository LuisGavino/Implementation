<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        // Laravel 11 loads vendor/laravel/framework/config/database.php as base config,
        // which touches PDO::MYSQL_ATTR_SSL_CA (deprecated in PHP 8.5). Silence deprecations
        // only while the framework boots; error reporting is restored straight after.
        $previous = error_reporting(E_ALL & ~E_DEPRECATED);

        try {
            $app->make(Kernel::class)->bootstrap();
        } finally {
            error_reporting($previous);
        }

        return $app;
    }
}

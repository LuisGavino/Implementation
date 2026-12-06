<?php

namespace Tests;

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

/**
 * Laravel 11 merges vendor/laravel/framework/config/*.php under the app's config.
 * The framework's database.php still references PDO::MYSQL_ATTR_SSL_CA, which is
 * deprecated in PHP 8.5 and fires on every app boot. The app ships its own complete
 * config/database.php, so tests skip the framework copy of that one file.
 */
class TestLoadConfiguration extends LoadConfiguration
{
    protected function getBaseConfiguration(): array
    {
        $frameworkConfig = dirname((new ReflectionClass(LoadConfiguration::class))->getFileName(), 5).'/config';

        $config = [];

        foreach (Finder::create()->files()->name('*.php')->in($frameworkConfig) as $file) {
            $name = basename($file->getRealPath(), '.php');

            if ($name === 'database') {
                continue;
            }

            $config[$name] = require $file->getRealPath();
        }

        return $config;
    }
}

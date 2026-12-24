<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Stops every test before it can touch the main database. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        $database = $config->get('database.connections.'.$config->get('database.default').'.database');

        if ($database !== 'woordbank_testing') {
            throw new RuntimeException("Tests must use woordbank_testing, not {$database}. Run: php artisan config:clear");
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }
}

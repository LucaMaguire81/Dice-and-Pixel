<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /** Load the A6 schema and sample data once per test process. */
    private static bool $databasePrepared = false;

    /**
     * Load the Dice & Pixel schema before any per-test database transaction
     * starts, so the tables are not rolled back together with the test data.
     */
    protected function setUpTraits()
    {
        if (! self::$databasePrepared) {
            $database = (string) config('database.connections.pgsql.database');

            // The suite drops and recreates the schema, so it must never run
            // against the development database.
            if (! str_ends_with($database, '_test')) {
                throw new \RuntimeException(
                    "Refusing to run the test suite against the '{$database}' database. ".
                    'Copy .env.testing.example to .env.testing and point DB_DATABASE at a dedicated *_test database.'
                );
            }

            $schema = config('database.connections.pgsql.search_path', 'public');
            DB::statement("SET search_path TO {$schema}, public");

            DB::unprepared(file_get_contents(base_path('sql/a6_create.sql')));
            DB::unprepared(file_get_contents(base_path('sql/us47_checkout_refunds.sql')));
            DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));

            self::$databasePrepared = true;
        }

        return parent::setUpTraits();
    }
}

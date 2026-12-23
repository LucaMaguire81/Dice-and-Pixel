<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Rebuild the Dice & Pixel schema and load the demo dataset.
     *
     * The SQL scripts under sql/ are the single source of truth for the
     * database structure and sample data, so this seeder simply runs them
     * against the schema configured through DB_SCHEMA.
     *
     * This is destructive: any existing data in that schema is dropped.
     */
    public function run(): void
    {
        $schema = (string) config('database.connections.pgsql.search_path', 'public');

        // quote_ident() safely quotes the schema name as a PostgreSQL identifier.
        $quotedSchema = DB::selectOne('SELECT quote_ident(?) AS name', [$schema])->name;

        // Never drop PostgreSQL's system schemas.
        if (! in_array($schema, ['public', 'pg_catalog', 'information_schema'], true)) {
            DB::statement("DROP SCHEMA IF EXISTS {$quotedSchema} CASCADE");
            DB::statement("CREATE SCHEMA {$quotedSchema}");
        }

        DB::statement("SET search_path TO {$quotedSchema}, public");

        foreach (['sql/a6_create.sql', 'sql/us47_checkout_refunds.sql', 'sql/demo_populate.sql'] as $file) {
            $path = base_path($file);

            if (! is_file($path)) {
                throw new RuntimeException("Database SQL file not found: {$file}");
            }

            DB::unprepared(file_get_contents($path));
        }

        $this->command?->info("Dice & Pixel database seeded in schema: {$schema}");
    }
}

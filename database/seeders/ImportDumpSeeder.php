<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off: replaces the database with pka_careers.sql when IMPORT_DB_DUMP=true.
 * Remove the variable after the first successful run.
 */
class ImportDumpSeeder extends Seeder
{
    public function run(): void
    {
        $file = base_path('pka_careers.sql');
        if (! is_file($file)) {
            throw new \RuntimeException('pka_careers.sql not found');
        }

        Schema::disableForeignKeyConstraints();
        Schema::dropAllTables();
        DB::unprepared(file_get_contents($file));
        Schema::enableForeignKeyConstraints();

        $this->command?->info('IMPORT: dump imported, users='.DB::table('users')->count());
    }
}

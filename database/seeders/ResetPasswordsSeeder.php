<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One-off: sets every user's password to RESET_USER_PASSWORD when
 * RESET_USER_PASSWORDS=true. Remove both variables after the first run.
 */
class ResetPasswordsSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('RESET_USER_PASSWORD', '');
        if ($password === '') {
            throw new \RuntimeException('RESET_USER_PASSWORD is empty');
        }

        $count = DB::table('users')->update(['password' => Hash::make($password)]);
        $this->command?->info("RESET: updated passwords for {$count} users");
    }
}

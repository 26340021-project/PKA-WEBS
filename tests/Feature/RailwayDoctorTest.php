<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class RailwayDoctorTest extends TestCase
{
    public function test_railway_doctor_reports_required_settings_without_changing_database(): void
    {
        Config::set('database.default', 'sqlite');

        $this->artisan('railway:doctor')
            ->expectsOutputToContain('DB_CONNECTION=pgsql')
            ->expectsOutputToContain('read-only')
            ->assertFailed();
    }

    public function test_railway_doctor_strict_mode_fails_when_only_warnings_remain(): void
    {
        Config::set('database.default', 'sqlite');

        $this->artisan('railway:doctor', ['--strict' => true])
            ->assertFailed();
    }
}

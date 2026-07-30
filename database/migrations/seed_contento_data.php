<?php

use Illuminate\Database\Migrations\Migration;
use PictaStudio\Contento\Support\DefaultSettingsSeeder;

return new class extends Migration
{
    public function up(): void
    {
        app(DefaultSettingsSeeder::class)->seed();
    }

    public function down(): void
    {
        app(DefaultSettingsSeeder::class)->delete();
    }
};

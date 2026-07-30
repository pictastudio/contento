<?php

namespace PictaStudio\Contento\Commands;

use Illuminate\Console\Command;
use PictaStudio\Contento\Support\DefaultSettingsSeeder;

class SeedDefaultSettingsCommand extends Command
{
    protected $signature = 'contento:settings:seed';

    protected $description = 'Seed Contento default settings from configuration';

    public function handle(DefaultSettingsSeeder $seeder): int
    {
        $seeded = $seeder->seed();

        if ($seeded === 0) {
            $this->components->warn('No Contento default settings are configured.');

            return self::SUCCESS;
        }

        $label = $seeded === 1 ? 'setting' : 'settings';

        $this->components->info("Seeded {$seeded} Contento default {$label}.");

        return self::SUCCESS;
    }
}

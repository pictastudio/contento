<?php

use PictaStudio\Contento\Models\Setting;

use function Pest\Laravel\assertDatabaseHas;

it('seeds default settings from configuration', function () {
    config()->set('contento.settings.default_records', [
        [
            'group' => 'site',
            'name' => 'title',
            'value' => 'Contento',
        ],
        [
            'group' => 'company',
            'name' => 'email',
            'value' => null,
        ],
    ]);

    $this->artisan('contento:settings:seed')
        ->assertExitCode(0);

    assertDatabaseHas(config('contento.table_names.settings'), [
        'group' => 'site',
        'name' => 'title',
        'value' => 'Contento',
    ]);

    assertDatabaseHas(config('contento.table_names.settings'), [
        'group' => 'company',
        'name' => 'email',
        'value' => null,
    ]);
});

it('upserts default settings so it can run after the migration already ran', function () {
    $existing = Setting::factory()->create([
        'group' => 'site',
        'name' => 'title',
        'value' => 'Old title',
    ]);

    config()->set('contento.settings.default_records', [
        [
            'group' => 'site',
            'name' => 'title',
            'value' => 'New title',
        ],
        [
            'group' => 'site',
            'name' => 'tagline',
            'value' => 'A headless CMS',
        ],
    ]);

    $this->artisan('contento:settings:seed')
        ->assertExitCode(0);

    assertDatabaseHas(config('contento.table_names.settings'), [
        'id' => $existing->getKey(),
        'group' => 'site',
        'name' => 'title',
        'value' => 'New title',
    ]);

    assertDatabaseHas(config('contento.table_names.settings'), [
        'group' => 'site',
        'name' => 'tagline',
        'value' => 'A headless CMS',
    ]);

    expect(Setting::query()->count())->toBe(2);

    $this->artisan('contento:settings:seed')
        ->assertExitCode(0);

    expect(Setting::query()->count())->toBe(2);
});

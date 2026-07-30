<?php

namespace PictaStudio\Contento\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DefaultSettingsSeeder
{
    public function seed(): int
    {
        $defaultSettings = $this->defaultSettings();
        if ($defaultSettings === []) {
            return 0;
        }

        $timestamp = now();

        foreach ($defaultSettings as $setting) {
            DB::table($this->tableName())->updateOrInsert(
                [
                    'group' => $setting['group'],
                    'name' => $setting['name'],
                ],
                [
                    'value' => $setting['value'],
                    'updated_at' => $timestamp,
                    'created_at' => $timestamp,
                ]
            );
        }

        return count($defaultSettings);
    }

    public function delete(): int
    {
        $defaultSettings = $this->defaultSettings();
        if ($defaultSettings === []) {
            return 0;
        }

        $deleted = 0;

        foreach ($defaultSettings as $setting) {
            $deleted += DB::table($this->tableName())
                ->where('group', $setting['group'])
                ->where('name', $setting['name'])
                ->delete();
        }

        return $deleted;
    }

    /**
     * @return array<int, array{group: string, name: string, value: string|null}>
     */
    private function defaultSettings(): array
    {
        $defaultSettings = config('contento.settings.default_records', []);

        if (!is_array($defaultSettings)) {
            return [];
        }

        return collect($defaultSettings)
            ->map(fn (mixed $setting, int|string $index): array => $this->normalizeSetting($setting, $index))
            ->values()
            ->all();
    }

    /**
     * @return array{group: string, name: string, value: string|null}
     */
    private function normalizeSetting(mixed $setting, int|string $index): array
    {
        if (!is_array($setting)) {
            throw new InvalidArgumentException("Contento default setting [{$index}] must be an array.");
        }

        $group = $setting['group'] ?? null;
        $name = $setting['name'] ?? null;
        $value = $setting['value'] ?? null;

        if (!is_string($group) || $group === '') {
            throw new InvalidArgumentException("Contento default setting [{$index}] must define a non-empty string group.");
        }

        if (!is_string($name) || $name === '') {
            throw new InvalidArgumentException("Contento default setting [{$index}] must define a non-empty string name.");
        }

        if ($value !== null && !is_scalar($value)) {
            throw new InvalidArgumentException("Contento default setting [{$index}] value must be a scalar value or null.");
        }

        return [
            'group' => $group,
            'name' => $name,
            'value' => $value === null ? null : (string) $value,
        ];
    }

    private function tableName(): string
    {
        return (string) config('contento.table_names.settings', 'settings');
    }
}

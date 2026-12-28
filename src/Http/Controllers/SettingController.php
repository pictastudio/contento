<?php

namespace PictaStudio\Contento\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\{AnonymousResourceCollection, JsonResource};
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use PictaStudio\Contento\Http\Requests\{BulkUpdateSettingRequest, IndexSettingRequest, StoreSettingRequest};
use PictaStudio\Contento\Http\Resources\SettingResource;
use PictaStudio\Contento\Models\Setting;

use function PictaStudio\Contento\Helpers\Functions\{query, resolve_model};

class SettingController extends BaseController
{
    public function index(IndexSettingRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $settings = query('setting');
        $this->restrictToReadableSettings($settings);

        $this->applyArrayFilters($settings, $validated, [
            'id' => 'id',
        ]);
        $this->applyTextFilters($settings, $validated, [
            'group' => 'group',
            'name' => 'name',
        ]);
        $this->applySearchFilter($settings, $validated, ['name']);
        $this->applyDateRangeFilters($settings, $validated, [
            'created_at' => ['start' => 'created_at_start', 'end' => 'created_at_end'],
            'updated_at' => ['start' => 'updated_at_start', 'end' => 'updated_at_end'],
        ]);
        $this->applySorting($settings, $validated);

        return SettingResource::collection($settings->get());
    }

    public function store(StoreSettingRequest $request): JsonResource
    {
        $setting = DB::transaction(function () use ($request) {
            $validated = $request->validated();

            $existingSetting = query('setting')
                ->where('group', $validated['group'])
                ->where('name', $validated['name'])
                ->first();

            if ($existingSetting instanceof Setting) {
                $this->authorizeIfConfigured('update', $existingSetting);

                $existingSetting->update([
                    'value' => $validated['value'] ?? null,
                ]);

                return $existingSetting->refresh();
            }

            $this->authorizeIfConfigured('create', resolve_model('setting'));

            return query('setting')->create([
                'group' => $validated['group'],
                'name' => $validated['name'],
                'value' => $validated['value'] ?? null,
            ]);
        });

        return SettingResource::make($setting);
    }

    public function bulkUpdate(BulkUpdateSettingRequest $request): AnonymousResourceCollection
    {
        $settings = DB::transaction(function () use ($request) {
            return collect($request->validated('settings'))
                ->map(function (array $payload) {
                    if (array_key_exists('id', $payload) && $payload['id'] !== null) {
                        $setting = query('setting')->findOrFail($payload['id']);

                        $this->authorizeIfConfigured('update', $setting);

                        $setting->update([
                            'value' => $payload['value'],
                        ]);

                        return $setting->refresh();
                    }

                    $existingSetting = query('setting')
                        ->where('group', $payload['group'])
                        ->where('name', $payload['name'])
                        ->first();

                    if ($existingSetting instanceof Setting) {
                        $this->authorizeIfConfigured('update', $existingSetting);

                        $existingSetting->update([
                            'value' => $payload['value'],
                        ]);

                        return $existingSetting->refresh();
                    }

                    $this->authorizeIfConfigured('create', resolve_model('setting'));

                    return query('setting')->create([
                        'group' => $payload['group'],
                        'name' => $payload['name'],
                        'value' => $payload['value'],
                    ]);
                });
        });

        return SettingResource::collection($settings);
    }

    public function destroy(Setting $setting): Response
    {
        $this->authorizeIfConfigured('delete', $setting);

        $setting->delete();

        return response()->noContent();
    }

    /**
     * Without full access only the settings listed in `contento.settings.public_keys` are returned.
     */
    private function restrictToReadableSettings(Builder $query): void
    {
        $setting = resolve_model('setting');

        if ($this->access()->hasFullAccess('viewAny', $setting)) {
            return;
        }

        $publicKeys = array_filter((array) config('contento.settings.public_keys', []), is_string(...));

        if ($publicKeys === [] || !$this->access()->enforces()) {
            $this->access()->reject('viewAny', $setting);

            return;
        }

        $query->where(function (Builder $query) use ($publicKeys): void {
            foreach ($publicKeys as $key) {
                [$group, $name] = array_pad(explode('.', $key, 2), 2, '*');

                $query->orWhere(fn (Builder $query) => $query
                    ->where('group', $group)
                    ->when($name !== '*', fn (Builder $query) => $query->where('name', $name)));
            }
        });
    }
}

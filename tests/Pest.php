<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use PictaStudio\Contento\Tests\TestCase;

use function Pest\Laravel\actingAs;

// Requests are made by a content manager unless a test calls actingAsGuest() or logs in another user.
uses(TestCase::class, RefreshDatabase::class)
    ->beforeEach(function (): void {
        Gate::define('manage-contento', fn (Authenticatable $user): bool => (bool) ($user->manager ?? false));
        actingAs(contentManager());
    })
    ->in(__DIR__);

function contentManager(): GenericUser
{
    return new GenericUser(['id' => 1, 'manager' => true]);
}

function contentReader(): GenericUser
{
    return new GenericUser(['id' => 2, 'manager' => false]);
}

function actingAsGuest(): void
{
    app('auth')->forgetGuards();
}

function contentoResponsePath(?string $suffix = null, bool $alwaysWrap = false): ?string
{
    $prefix = $alwaysWrap || (bool) config('contento.routes.api.json_resource_enable_wrapping', false)
        ? 'data'
        : null;

    $segments = array_values(array_filter([$prefix, $suffix], fn (?string $segment): bool => filled($segment)));

    return $segments === [] ? null : implode('.', $segments);
}

function contentoResourcePath(?string $suffix = null): ?string
{
    return contentoResponsePath($suffix);
}

function contentoCollectionPath(?string $suffix = null): ?string
{
    return contentoResponsePath($suffix);
}

function contentoPaginatedPath(?string $suffix = null): string
{
    return contentoResponsePath($suffix, alwaysWrap: true) ?? 'data';
}

function contentoResourceJson(TestResponse $response): array
{
    /** @var array $payload */
    return $response->json(contentoResourcePath());
}

<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate, Log, Route};
use PictaStudio\Contento\Models\{CatalogImage, ContentTag, Faq, FaqCategory, Gallery, GalleryItem, MailForm, Menu, MenuItem, Metadata, Modal, Page, Setting};

use function Pest\Laravel\{actingAs, deleteJson, getJson, patchJson, postJson, putJson, withToken};

const CONTENTO_API = '/api/contento/v1';

dataset('public resources', [
    'pages' => ['pages', Page::class],
    'menus' => ['menus', Menu::class],
    'menu items' => ['menu-items', MenuItem::class],
    'faq categories' => ['faq-categories', FaqCategory::class],
    'faqs' => ['faqs', Faq::class],
    'modals' => ['modals', Modal::class],
    'content tags' => ['content-tags', ContentTag::class],
    'catalog images' => ['catalog-images', CatalogImage::class],
    'galleries' => ['galleries', Gallery::class],
    'gallery items' => ['gallery-items', GalleryItem::class],
    'metadata' => ['metadata', Metadata::class],
]);

dataset('visitors', [
    'guest' => [null],
    'user without the manage ability' => [fn (): GenericUser => contentReader()],
]);

beforeEach(function (): void {
    config()->set('contento.authorization.mode', 'enforce');
});

function visitAs(?GenericUser $user): void
{
    actingAsGuest();

    if ($user !== null) {
        actingAs($user);
    }
}

it('lets everyone read public content but not write it', function (?GenericUser $visitor, string $uri, string $model): void {
    $record = $model::factory()->create();
    visitAs($visitor);

    getJson(CONTENTO_API . "/{$uri}")->assertOk();
    getJson(CONTENTO_API . "/{$uri}/{$record->getKey()}")->assertOk();

    postJson(CONTENTO_API . "/{$uri}")->assertForbidden();
    putJson(CONTENTO_API . "/{$uri}/{$record->getKey()}")->assertForbidden();
    deleteJson(CONTENTO_API . "/{$uri}/{$record->getKey()}")->assertForbidden();

    expect($model::query()->withoutGlobalScopes()->whereKey($record->getKey())->exists())->toBeTrue();
})->with('visitors')->with('public resources');

it('reserves bulk endpoints to managers', function (?GenericUser $visitor): void {
    visitAs($visitor);

    postJson(CONTENTO_API . '/menu-items/bulk/upsert')->assertForbidden();
    postJson(CONTENTO_API . '/faqs/bulk/upsert')->assertForbidden();
    patchJson(CONTENTO_API . '/content-tags/bulk/update')->assertForbidden();
    postJson(CONTENTO_API . '/settings/bulk/update')->assertForbidden();
})->with('visitors');

it('reserves mail forms to managers', function (?GenericUser $visitor): void {
    $form = MailForm::factory()->create();
    getJson(CONTENTO_API . '/mail-forms')->assertOk();

    visitAs($visitor);

    getJson(CONTENTO_API . '/mail-forms')->assertForbidden();
    getJson(CONTENTO_API . "/mail-forms/{$form->getKey()}")->assertForbidden();
    postJson(CONTENTO_API . '/mail-forms')->assertForbidden();
})->with('visitors');

it('returns only the public settings to visitors', function (?GenericUser $visitor): void {
    foreach (['company' => 'iban', 'general' => 'website_name', 'social' => 'mastodon'] as $group => $name) {
        Setting::factory()->create(['group' => $group, 'name' => $name, 'value' => $name]);
    }
    $private = Setting::factory()->create(['group' => 'general', 'name' => 'smtp_password', 'value' => 'secret']);

    getJson(CONTENTO_API . '/settings')->assertOk()->assertJsonCount(4, contentoCollectionPath());

    visitAs($visitor);

    expect(getJson(CONTENTO_API . '/settings')->assertOk()->json(contentoCollectionPath()))
        ->toHaveCount(2)
        ->each(fn ($setting) => $setting->name->toBeIn(['website_name', 'mastodon']));
    getJson(CONTENTO_API . '/settings?group=company')->assertOk()->assertJsonCount(0, contentoCollectionPath());

    postJson(CONTENTO_API . '/settings', ['group' => 'general', 'name' => 'website_name', 'value' => 'x'])->assertForbidden();
    deleteJson(CONTENTO_API . "/settings/{$private->getKey()}")->assertForbidden();

    config()->set('contento.settings.public_keys', []);
    getJson(CONTENTO_API . '/settings')->assertForbidden();
})->with('visitors');

it('never shows hidden content to visitors', function (?GenericUser $visitor): void {
    $hidden = [
        Page::factory()->create(['active' => false]),
        Page::factory()->create(['active' => true, 'visible_date_from' => now()->addDay()]),
        Page::factory()->create(['active' => true, 'published_at' => now()->addDay()]),
    ];
    $menu = Menu::factory()->create(['active' => false]);
    $toggles = [
        'exclude_all_scopes=1',
        'exclude_active_scope=1',
        'exclude_date_range_scope=1',
        'exclude_published_scope=1',
        'active=0',
        'is_active=0',
        'visible_date_from_start=2000-01-01',
        'published_at_start=2000-01-01',
    ];

    foreach ([null, $visitor] as $index => $user) {
        $index === 0 ? actingAs(contentManager()) : visitAs($user);

        foreach ($hidden as $page) {
            getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertStatus($index === 0 ? 200 : 404);
            getJson(CONTENTO_API . "/pages/{$page->getKey()}?exclude_all_scopes=1")->assertStatus($index === 0 ? 200 : 404);
        }
    }

    foreach ($toggles as $toggle) {
        getJson(CONTENTO_API . "/pages?{$toggle}")->assertOk()->assertJsonCount(0, contentoPaginatedPath());
    }

    foreach (['all=1', 'filter=all', 'exclude_all_scopes=1'] as $toggle) {
        expect(getJson(CONTENTO_API . "/menus?{$toggle}")->assertOk()->getContent())->not->toContain($menu->slug);
    }
})->with('visitors');

it('applies registered policies to guests', function (): void {
    $page = Page::factory()->create();
    Gate::policy(Page::class, ContentoStaffOnlyPagePolicy::class);
    actingAsGuest();

    getJson(CONTENTO_API . '/pages')->assertForbidden();
    getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertForbidden();
    postJson(CONTENTO_API . '/pages')->assertForbidden();

    Gate::policy(Page::class, ContentoOpenPagePolicy::class);

    getJson(CONTENTO_API . '/pages')->assertOk();
    getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertOk();
});

it('lets a policy grant access without the manage ability', function (): void {
    Gate::policy(MailForm::class, ContentoStaffOnlyPagePolicy::class);
    actingAs(contentReader());

    getJson(CONTENTO_API . '/mail-forms')->assertOk();
});

it('recognizes users of the configured guards without an authentication middleware', function (): void {
    actingAsGuest();
    Auth::viaRequest('contento-token', fn (Request $request): ?GenericUser => match ($request->bearerToken()) {
        'manager' => contentManager(),
        'reader' => contentReader(),
        default => null,
    });
    config()->set('auth.guards.api', ['driver' => 'contento-token']);
    config()->set('contento.authorization.guards', ['missing', 'api']);

    getJson(CONTENTO_API . '/mail-forms')->assertForbidden();
    withToken('reader')->getJson(CONTENTO_API . '/mail-forms')->assertForbidden();
    app('auth')->forgetGuards();
    withToken('manager')->getJson(CONTENTO_API . '/mail-forms')->assertOk();
});

it('skips the checks but keeps content hidden when policies are disabled', function (): void {
    config()->set('contento.authorize_using_policies', false);
    $page = Page::factory()->create(['active' => false]);
    actingAsGuest();

    getJson(CONTENTO_API . '/mail-forms')->assertOk();
    getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertNotFound();
});

it('reports instead of rejecting in log mode, except for guests writing or reading hidden content', function (): void {
    config()->set('contento.authorization.mode', 'log');
    $page = Page::factory()->create(['active' => false]);
    Log::spy();

    actingAs(contentReader());
    getJson(CONTENTO_API . '/mail-forms')->assertOk();
    getJson(CONTENTO_API . '/settings')->assertOk();
    getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertOk();
    deleteJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertNoContent();
    Log::shouldHaveReceived('warning')->times(4);

    $page = Page::factory()->create(['active' => false]);
    actingAsGuest();
    getJson(CONTENTO_API . '/mail-forms')->assertOk();
    getJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertNotFound();
    getJson(CONTENTO_API . '/pages?active=0')->assertOk()->assertJsonCount(0, contentoPaginatedPath());
    deleteJson(CONTENTO_API . "/pages/{$page->getKey()}")->assertForbidden();
    postJson(CONTENTO_API . '/settings')->assertForbidden();
});

it('classifies every route as public or reserved', function (): void {
    actingAsGuest();
    $readable = ['pages', 'menus', 'menu-items', 'faq-categories', 'faqs', 'modals', 'content-tags', 'catalog-images', 'galleries', 'gallery-items', 'metadata', 'settings'];

    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/contento/v1/'));
    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        $path = str($route->uri())->after('api/contento/v1/');

        if (in_array('GET', $route->methods(), true) && in_array((string) $path->before('/'), $readable, true)) {
            continue;
        }

        if ($path->contains('{')) {
            continue; // Covered per resource above.
        }

        $this->json($route->methods()[0], '/' . $route->uri())->assertForbidden();
    }
});

class ContentoStaffOnlyPagePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function view(Authenticatable $user): bool
    {
        return true;
    }

    public function create(Authenticatable $user): bool
    {
        return true;
    }
}

class ContentoOpenPagePolicy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return true;
    }

    public function view(?Authenticatable $user): bool
    {
        return true;
    }
}

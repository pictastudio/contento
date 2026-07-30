<?php

use PictaStudio\Contento\Models\{Faq, FaqCategory, Menu, Metadata, Page};
use PictaStudio\Contento\Support\SlugConfiguration;
use PictaStudio\Translatable\Locales;

use function Pest\Laravel\{assertDatabaseHas, postJson, putJson};

it('preserves the legacy slug configuration defaults', function () {
    expect(SlugConfiguration::regenerateOnUpdate('page'))->toBeTrue()
        ->and(SlugConfiguration::regenerateOnUpdate('metadata'))->toBeFalse()
        ->and(SlugConfiguration::editableViaApi('page'))->toBeTrue()
        ->and(SlugConfiguration::editableViaApi('menu'))->toBeFalse()
        ->and(SlugConfiguration::editableViaApi('menu_item'))->toBeFalse();
});

it('resolves resource slug overrides before global values', function () {
    config()->set('contento.slugs.regenerate_on_update', false);
    config()->set('contento.slugs.editable_via_api', false);
    config()->set('contento.slugs.resources.page', [
        'regenerate_on_update' => true,
        'editable_via_api' => true,
    ]);

    expect(SlugConfiguration::regenerateOnUpdate('faq'))->toBeFalse()
        ->and(SlugConfiguration::editableViaApi('faq'))->toBeFalse()
        ->and(SlugConfiguration::regenerateOnUpdate('page'))->toBeTrue()
        ->and(SlugConfiguration::editableViaApi('page'))->toBeTrue();
});

it('keeps generated slugs stable when update regeneration is disabled', function () {
    config()->set('contento.slugs.regenerate_on_update', false);

    $page = Page::factory()->create(['title' => 'Original title']);
    $originalSlug = $page->slug;

    $page->update(['title' => 'Updated title']);

    expect($page->refresh()->slug)->toBe($originalSlug);

    $page->update([
        'title' => 'Another title',
        'slug' => 'manual-stable-slug',
    ]);

    expect($page->refresh()->slug)->toBe('manual-stable-slug');

    $page->update(['title' => 'Final title']);

    expect($page->refresh()->slug)->toBe('manual-stable-slug');
});

it('keeps translated slugs stable when update regeneration is disabled', function () {
    config()->set('contento.slugs.regenerate_on_update', false);
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'en' => ['title' => 'English title'],
        'it' => ['title' => 'Titolo italiano'],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'en' => ['title' => 'Updated English title'],
        'it' => ['title' => 'Titolo italiano aggiornato'],
    ])->assertOk();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'slug',
        'value' => 'english-title',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'titolo-italiano',
    ]);

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'it' => [
            'title' => 'Ancora aggiornato',
            'slug' => 'italiano-stabile',
        ],
    ])->assertOk();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'italiano-stabile',
    ]);
});

it('lets an explicit api slug win for one save before automatic regeneration resumes', function () {
    $page = Page::factory()->create([
        'title' => 'Original title',
        'slug' => 'stable-url',
    ]);

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'title' => 'Updated title',
        'slug' => 'stable-url',
    ])
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('slug'), 'stable-url');

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'title' => 'Regenerated title',
    ])
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('slug'), 'regenerated-title');
});

it('preserves explicit localized slugs while generating omitted locales', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'en' => [
            'title' => 'English title',
            'slug' => 'stable-english',
        ],
        'it' => [
            'title' => 'Titolo italiano',
            'slug' => 'italiano-manuale',
        ],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'en' => [
            'title' => 'English title updated',
            'slug' => 'stable-english',
        ],
        'it' => [
            'title' => 'Titolo italiano aggiornato',
        ],
    ])->assertOk();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'slug',
        'value' => 'stable-english',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'titolo-italiano-aggiornato',
    ]);
});

it('rejects api slug input when editability is disabled', function () {
    config()->set('contento.slugs.editable_via_api', false);

    $page = Page::factory()->create(['title' => 'Existing page']);

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'slug' => 'forbidden-update',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['slug']);

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'title' => 'Top-level slug',
        'slug' => 'forbidden',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['slug']);

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'translations' => [
            'en' => [
                'title' => 'Wrapped title',
                'slug' => 'forbidden',
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['en.slug']);

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'title:en' => 'Flat title',
        'slug:en' => 'forbidden',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['slug:en']);
});

it('rejects disabled slug input in faq bulk upserts', function () {
    config()->set('contento.slugs.editable_via_api', false);

    $category = FaqCategory::factory()->create();

    postJson(config('contento.routes.api.v1.prefix') . '/faqs/bulk/upsert', [
        'faqs' => [
            [
                'faq_category_id' => $category->getKey(),
                'title' => 'Bulk faq',
                'slug' => 'forbidden',
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['faqs.0.slug']);

    postJson(config('contento.routes.api.v1.prefix') . '/faqs/bulk/upsert', [
        'faqs' => [
            [
                'faq_category_id' => $category->getKey(),
                'en' => [
                    'title' => 'Localized bulk faq',
                    'slug' => 'localized-forbidden',
                ],
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['faqs.0.en.slug']);

    expect(Faq::query()->count())->toBe(0);
});

it('rejects menu slugs by default and accepts resource overrides including bulk menu items', function () {
    postJson(config('contento.routes.api.v1.prefix') . '/menus', [
        'title' => 'Default menu',
        'slug' => 'forbidden-by-default',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['slug']);

    $menu = Menu::factory()->create(['title' => 'Existing menu']);

    postJson(config('contento.routes.api.v1.prefix') . '/menu-items/bulk/upsert', [
        'menu_items' => [
            [
                'menu_id' => $menu->getKey(),
                'title' => 'Forbidden item',
                'slug' => 'forbidden-item',
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['menu_items.0.slug']);

    config()->set('contento.slugs.resources.menu.editable_via_api', true);
    config()->set('contento.slugs.resources.menu_item.editable_via_api', true);

    postJson(config('contento.routes.api.v1.prefix') . '/menus', [
        'title' => 'Custom menu',
        'slug' => 'custom-menu',
    ])
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('slug'), 'custom-menu');

    $customMenu = Menu::query()->where('slug', 'custom-menu')->firstOrFail();

    postJson(config('contento.routes.api.v1.prefix') . '/menu-items/bulk/upsert', [
        'menu_items' => [
            [
                'menu_id' => $customMenu->getKey(),
                'title' => 'Custom item',
                'slug' => 'custom-item',
            ],
        ],
    ])->assertOk();

    assertDatabaseHas(config('contento.table_names.menu_items'), [
        'menu_id' => $customMenu->getKey(),
        'slug' => 'custom-item',
    ]);
});

it('can enable metadata slug regeneration with a resource override', function () {
    $metadata = Metadata::factory()->create([
        'name' => 'Original metadata',
        'slug' => 'original-metadata',
    ]);

    $metadata->update(['name' => 'Stable metadata']);

    expect($metadata->refresh()->slug)->toBe('original-metadata');

    config()->set('contento.slugs.resources.metadata.regenerate_on_update', true);

    $metadata->update(['name' => 'Regenerated metadata']);

    expect($metadata->refresh()->slug)->toBe('regenerated-metadata');
});

it('keeps explicit slug values unique', function () {
    Page::factory()->create([
        'title' => 'First page',
        'slug' => 'shared-slug',
    ]);

    $secondPage = Page::factory()->create([
        'title' => 'Second page',
        'slug' => 'shared-slug',
    ]);

    expect($secondPage->slug)->toBe('shared-slug-1');
});

<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PictaStudio\Contento\Models\{ContentTag, Page};
use PictaStudio\Translatable\Locales;

use function Pest\Laravel\{assertDatabaseHas, assertDatabaseMissing, deleteJson, getJson, patch, patchJson, post, postJson, putJson};

it('can list pages', function () {
    Page::factory()->count(3)->create();

    getJson(config('contento.routes.api.v1.prefix') . '/pages')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('can filter, sort and paginate pages', function () {
    $first = Page::factory()->create(['active' => true, 'type' => 'news']);
    Page::factory()->create(['active' => false, 'type' => 'news']);
    $third = Page::factory()->create(['active' => true, 'type' => 'news']);

    $query = http_build_query([
        'id' => [$first->getKey(), $third->getKey()],
        'is_active' => 1,
        'sort_by' => 'id',
        'sort_dir' => 'desc',
        'per_page' => 1,
        'page' => 1,
    ]);

    getJson(config('contento.routes.api.v1.prefix') . '/pages?' . $query)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $third->getKey())
        ->assertJsonPath('meta.per_page', 1)
        ->assertJsonPath('meta.total', 2);
});

it('rejects unsupported page list query params', function () {
    getJson(config('contento.routes.api.v1.prefix') . '/pages?unknown=1')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unknown']);
});

it('can show a page by id', function () {
    $page = Page::factory()->create();

    getJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey())
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('title'), $page->title);
});

it('can show a page by slug', function () {
    $page = Page::factory()->create(['slug' => 'test-slug']);

    getJson(config('contento.routes.api.v1.prefix') . '/pages/test-slug')
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('id'), $page->getKey());
});

it('can include content tags on page responses', function () {
    $page = Page::factory()->create();
    $contentTag = ContentTag::factory()->create(['name' => 'Featured']);

    $page->contentTags()->sync([$contentTag->getKey()]);

    getJson(config('contento.routes.api.v1.prefix') . '/pages?include=content_tags')
        ->assertOk()
        ->assertJsonPath('data.0.id', $page->getKey())
        ->assertJsonPath('data.0.content_tags.0.id', $contentTag->getKey())
        ->assertJsonPath('data.0.content_tags.0.name', 'Featured');

    getJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey() . '?include=content_tags')
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('content_tags.0.id'), $contentTag->getKey())
        ->assertJsonPath(contentoResourcePath('content_tags.0.name'), 'Featured');
});

it('can create a page', function () {
    $data = [
        'title' => 'New Page',
        'content' => ['body' => 'Hello World'],
        'metadata' => ['seo' => ['title' => 'New Page']],
    ];

    postJson(config('contento.routes.api.v1.prefix') . '/pages', $data)
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('title'), 'New Page')
        ->assertJsonPath(contentoResourcePath('abstract'), null)
        ->assertJsonPath(contentoResourcePath('metadata.seo.title'), 'New Page');

    $page = Page::query()->firstOrFail();

    assertDatabaseHas(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
        'slug' => 'new-page',
        'abstract' => null,
        'metadata' => json_encode(['seo' => ['title' => 'New Page']]),
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'title',
        'value' => 'New Page',
    ]);
});

it('stores page images as a catalog images collection', function () {
    Storage::fake('public');

    $response = post(
        config('contento.routes.api.v1.prefix') . '/pages',
        [
            'title' => 'Visual page',
            'images' => [
                [
                    'file' => UploadedFile::fake()->image('thumb.jpg'),
                    'type' => 'thumb',
                    'alt' => 'Page thumb',
                ],
                [
                    'file' => UploadedFile::fake()->image('cover.jpg'),
                    'type' => 'cover',
                    'alt' => 'Page cover',
                ],
                [
                    'file' => UploadedFile::fake()->image('detail.jpg'),
                    'type' => null,
                    'alt' => 'Page detail',
                    'sort_order' => 10,
                ],
            ],
        ],
        ['Accept' => 'application/json']
    )->assertCreated()
        ->assertJsonCount(3, contentoResourcePath('images'))
        ->assertJsonPath(contentoResourcePath('images.0.type'), 'thumb')
        ->assertJsonPath(contentoResourcePath('images.0.alt'), 'Page thumb')
        ->assertJsonPath(contentoResourcePath('images.1.type'), 'cover')
        ->assertJsonPath(contentoResourcePath('images.2.type'), null);

    $page = Page::query()->findOrFail($response->json(contentoResourcePath('id')));
    $thumb = collect($page->images)->firstWhere('type', 'thumb');
    $cover = collect($page->images)->firstWhere('type', 'cover');
    $genericImage = collect($page->images)->firstWhere('type', null);
    $datePath = now()->format('Y/m/d');

    expect($page->images)->toHaveCount(3)
        ->and(data_get($thumb, 'id'))->not->toBeEmpty()
        ->and(data_get($cover, 'id'))->not->toBeEmpty()
        ->and(str_starts_with(
            (string) data_get($thumb, 'src'),
            'pages/' . $page->getKey() . '/thumb/' . $datePath . '/'
        ))->toBeTrue()
        ->and(str_starts_with(
            (string) data_get($cover, 'src'),
            'pages/' . $page->getKey() . '/cover/' . $datePath . '/'
        ))->toBeTrue()
        ->and(str_starts_with(
            (string) data_get($genericImage, 'src'),
            'pages/' . $page->getKey() . '/images/' . $datePath . '/'
        ))->toBeTrue();

    Storage::disk('public')->assertExists((string) data_get($thumb, 'src'));
    Storage::disk('public')->assertExists((string) data_get($cover, 'src'));
    Storage::disk('public')->assertExists((string) data_get($genericImage, 'src'));

    expect($response->json(contentoResourcePath('images.0.src')))
        ->toBe(asset('storage/' . data_get($thumb, 'src')));
});

it('updates page image metadata without requiring a new upload', function () {
    $page = Page::factory()->create([
        'images' => [
            [
                'id' => 'generic-image',
                'type' => null,
                'name' => 'Original name',
                'alt' => 'Old alt',
                'mimetype' => 'image/jpeg',
                'sort_order' => 10,
                'src' => 'pages/generic.jpg',
            ],
        ],
    ]);

    patchJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'images' => [
            [
                'id' => 'generic-image',
                'name' => 'Updated name',
                'alt' => 'Updated alt',
                'sort_order' => 2,
            ],
        ],
    ])->assertOk()
        ->assertJsonPath(contentoResourcePath('images.0.id'), 'generic-image')
        ->assertJsonPath(contentoResourcePath('images.0.type'), null)
        ->assertJsonPath(contentoResourcePath('images.0.name'), 'Updated name')
        ->assertJsonPath(contentoResourcePath('images.0.alt'), 'Updated alt')
        ->assertJsonPath(contentoResourcePath('images.0.sort_order'), 2);
});

it('replaces a typed page image while preserving its id', function () {
    Storage::fake('public');

    $page = Page::factory()->create([
        'images' => [
            [
                'id' => 'thumb-image',
                'type' => 'thumb',
                'alt' => 'Old thumb',
                'mimetype' => 'image/jpeg',
                'sort_order' => 0,
                'src' => 'pages/old-thumb.jpg',
            ],
        ],
    ]);

    patch(
        config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(),
        [
            'images' => [
                [
                    'file' => UploadedFile::fake()->image('new-thumb.jpg'),
                    'type' => 'thumb',
                    'alt' => 'New thumb',
                ],
            ],
        ],
        ['Accept' => 'application/json']
    )->assertOk()
        ->assertJsonCount(1, contentoResourcePath('images'))
        ->assertJsonPath(contentoResourcePath('images.0.id'), 'thumb-image')
        ->assertJsonPath(contentoResourcePath('images.0.type'), 'thumb')
        ->assertJsonPath(contentoResourcePath('images.0.alt'), 'New thumb');

    $page->refresh();
    $thumb = $page->images[0];

    expect(data_get($thumb, 'id'))->toBe('thumb-image')
        ->and(data_get($thumb, 'src'))->not->toBe('pages/old-thumb.jpg');

    Storage::disk('public')->assertExists((string) data_get($thumb, 'src'));
});

it('rejects duplicate typed page images', function () {
    Storage::fake('public');

    post(
        config('contento.routes.api.v1.prefix') . '/pages',
        [
            'title' => 'Duplicate image slots',
            'images' => [
                [
                    'file' => UploadedFile::fake()->image('cover-a.jpg'),
                    'type' => 'cover',
                ],
                [
                    'file' => UploadedFile::fake()->image('cover-b.jpg'),
                    'type' => 'cover',
                ],
            ],
        ],
        ['Accept' => 'application/json']
    )->assertUnprocessable()
        ->assertJsonValidationErrors(['images.1.type']);
});

it('rejects moving a page image to a typed slot already in use', function () {
    $page = Page::factory()->create([
        'images' => [
            [
                'id' => 'thumb-image',
                'type' => 'thumb',
                'src' => 'pages/thumb.jpg',
                'sort_order' => 0,
            ],
            [
                'id' => 'generic-image',
                'type' => null,
                'src' => 'pages/generic.jpg',
                'sort_order' => 1,
            ],
        ],
    ]);

    patchJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'images' => [
            [
                'id' => 'generic-image',
                'type' => 'thumb',
            ],
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['images.0.type']);
});

it('requires a file for new page images and rejects unknown ids', function () {
    $page = Page::factory()->create();

    patchJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'images' => [
            [
                'alt' => 'Missing file',
            ],
            [
                'id' => 'unknown-image',
                'alt' => 'Unknown image',
            ],
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors([
            'images.0.file',
            'images.1.file',
            'images.1.id',
        ]);
});

it('can create a page with a null abstract', function () {
    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'title' => 'Nullable Abstract',
        'abstract' => null,
    ])
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('abstract'), null);

    assertDatabaseHas(config('contento.table_names.pages'), [
        'slug' => 'nullable-abstract',
        'abstract' => null,
    ]);
});

it('can create a page with multiple locale payload', function () {
    config()->set('translatable.locales', ['en', 'it', 'de']);
    app(Locales::class)->load();

    $data = [
        'author' => 'Test page',
        'en' => ['title' => 'My first post', 'abstract' => 'English abstract', 'content' => ['body' => 'English body']],
        'it' => ['title' => 'Il mio primo post', 'abstract' => 'Sommario breve', 'content' => ['body' => 'Contenuto italiano']],
        'de' => ['title' => 'Mein erster Beitrag', 'abstract' => 'Kurzer Übersicht'],
    ];

    postJson(config('contento.routes.api.v1.prefix') . '/pages', $data)
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('title'), 'My first post');

    $page = Page::query()->firstOrFail();

    assertDatabaseHas(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
        'slug' => 'my-first-post',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'title',
        'value' => 'Il mio primo post',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'de',
        'attribute' => 'abstract',
        'value' => 'Kurzer Übersicht',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'content',
        'value' => json_encode(['body' => 'Contenuto italiano'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
});

it('returns translated page content for the requested locale', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'translations' => [
            'en' => ['title' => 'Home', 'content' => ['body' => 'English body']],
            'it' => ['title' => 'Casa', 'content' => ['body' => 'Corpo italiano']],
        ],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    getJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), ['Locale' => 'it'])
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('title'), 'Casa')
        ->assertJsonPath(contentoResourcePath('content.body'), 'Corpo italiano');
});

it('stores translated slugs and resolves pages by locale slug', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'en' => ['title' => 'Home Page'],
        'it' => ['title' => 'Pagina Casa'],
        'content' => ['body' => 'Localized body'],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'pagina-casa',
    ]);

    getJson(config('contento.routes.api.v1.prefix') . '/pages/pagina-casa', ['Locale' => 'it'])
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('id'), $page->getKey())
        ->assertJsonPath(contentoResourcePath('slug'), 'pagina-casa');
});

it('keeps translated slugs in sync on update for provided locale titles', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'en' => ['title' => 'Home Page'],
        'it' => ['title' => 'Pagina Casa'],
        'content' => ['body' => 'Localized body'],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'en' => ['title' => 'Home Updated'],
        'it' => ['title' => 'Pagina Aggiornata'],
    ])->assertOk();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'slug',
        'value' => 'home-updated',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'pagina-aggiornata',
    ]);
});

it('stores page title and slug translations on create and update across locales', function () {
    config()->set('translatable.locales', ['en', 'it', 'de']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'en' => ['title' => 'Landing Page'],
        'it' => ['title' => 'Pagina Atterraggio'],
        'content' => ['body' => 'Body content'],
    ])->assertCreated();

    $page = Page::query()->firstOrFail();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'title',
        'value' => 'Landing Page',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'slug',
        'value' => 'landing-page',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'title',
        'value' => 'Pagina Atterraggio',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'slug',
        'value' => 'pagina-atterraggio',
    ]);

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'de' => ['title' => 'Startseite'],
    ])->assertOk();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'de',
        'attribute' => 'title',
        'value' => 'Startseite',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'de',
        'attribute' => 'slug',
        'value' => 'startseite',
    ]);
});

it('generates page slug from translated titles when default locale title is missing', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(config('contento.routes.api.v1.prefix') . '/pages', [
        'it' => ['title' => 'Pagina Locale'],
        'content' => ['body' => 'Ciao'],
    ])
        ->assertCreated();

    $page = Page::query()->firstOrFail();

    assertDatabaseHas(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
        'slug' => 'pagina-locale',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'title',
        'value' => 'Pagina Locale',
    ]);
});

it('stores translations using the Locale header', function () {
    config()->set('translatable.locales', ['en', 'it']);
    app(Locales::class)->load();

    postJson(
        config('contento.routes.api.v1.prefix') . '/pages',
        [
            'title' => 'Titolo pagina',
            'content' => ['body' => 'Ciao'],
        ],
        ['Locale' => 'it']
    )
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('title'), 'Titolo pagina');

    $page = Page::query()->firstOrFail();

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'it',
        'attribute' => 'title',
        'value' => 'Titolo pagina',
    ]);
});

it('can update a page', function () {
    $page = Page::factory()->create([
        'metadata' => ['seo' => ['title' => 'Old Title']],
    ]);

    putJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey(), [
        'title' => 'Updated Title',
        'metadata' => ['seo' => ['title' => 'Updated Title']],
    ])
        ->assertOk()
        ->assertJsonPath(contentoResourcePath('title'), 'Updated Title')
        ->assertJsonPath(contentoResourcePath('metadata.seo.title'), 'Updated Title');

    assertDatabaseHas(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
        'slug' => 'updated-title',
        'metadata' => json_encode(['seo' => ['title' => 'Updated Title']]),
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'title',
        'value' => 'Updated Title',
    ]);
});

it('can delete a page', function () {
    $page = Page::factory()->create();

    deleteJson(config('contento.routes.api.v1.prefix') . '/pages/' . $page->getKey())
        ->assertNoContent();

    assertDatabaseMissing(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
    ]);
});

it('slug creates correctly', function () {
    $data = [
        'title' => 'New Page',
        'content' => ['body' => 'Hello World'],
    ];

    postJson(config('contento.routes.api.v1.prefix') . '/pages', $data)
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('title'), 'New Page');

    $data = [
        'title' => 'New Page',
        'content' => ['body' => 'Hello World'],
    ];

    postJson(config('contento.routes.api.v1.prefix') . '/pages', $data)
        ->assertCreated()
        ->assertJsonPath(contentoResourcePath('title'), 'New Page');

    $page = Page::query()
        ->where('slug', 'new-page-1')
        ->firstOrFail();

    assertDatabaseHas(config('contento.table_names.pages'), [
        'id' => $page->getKey(),
        'slug' => 'new-page-1',
    ]);

    assertDatabaseHas('translations', [
        'translatable_type' => $page->getMorphClass(),
        'translatable_id' => $page->getKey(),
        'locale' => 'en',
        'attribute' => 'title',
        'value' => 'New Page',
    ]);
});

<?php

use PictaStudio\Contento\Models\{CatalogImage, ContentTag, Faq, FaqCategory, Gallery, GalleryItem, MailForm, Menu, MenuItem, Metadata, Modal, Page, Setting};

use function Pest\Laravel\getJson;

dataset('searchable_list_resources', [
    'catalog images by name' => [CatalogImage::class, 'catalog-images', 'name', true],
    'catalog images by title' => [CatalogImage::class, 'catalog-images', 'title', true],
    'content tags' => [ContentTag::class, 'content-tags', 'name', true],
    'faq categories' => [FaqCategory::class, 'faq-categories', 'title', true],
    'faqs' => [Faq::class, 'faqs', 'title', true],
    'galleries' => [Gallery::class, 'galleries', 'title', true],
    'gallery items' => [GalleryItem::class, 'gallery-items', 'title', true],
    'mail forms' => [MailForm::class, 'mail-forms', 'name', true],
    'menus' => [Menu::class, 'menus', 'title', true],
    'menu items' => [MenuItem::class, 'menu-items', 'title', true],
    'metadata' => [Metadata::class, 'metadata', 'name', true],
    'modals' => [Modal::class, 'modals', 'title', true],
    'pages' => [Page::class, 'pages', 'title', true],
    'settings' => [Setting::class, 'settings', 'name', false],
]);

it('searches list resources by name or title with case-insensitive partial matching', function (
    string $modelClass,
    string $endpoint,
    string $column,
    bool $paginated,
) {
    $matching = $modelClass::factory()->create([
        $column => 'Alpha Search Needle',
    ]);
    $nonMatching = $modelClass::factory()->create([
        $column => 'Ordinary Resource',
    ]);

    $response = getJson(
        config('contento.routes.api.v1.prefix') . '/' . $endpoint . '?search=' . urlencode('  sEaRcH nEeD  ')
    )->assertOk();

    $items = $response->json($paginated ? contentoPaginatedPath() : contentoCollectionPath());
    $ids = collect($items)->pluck('id');

    expect($ids)
        ->toContain($matching->getKey())
        ->not->toContain($nonMatching->getKey());
})->with('searchable_list_resources');

it('combines search with legacy filters and all-record responses', function () {
    $matching = Gallery::factory()->create([
        'title' => 'Alpha Search Needle',
    ]);
    Gallery::factory()->create([
        'title' => 'Beta Search Needle',
    ]);
    Gallery::factory()->create([
        'title' => 'Alpha Ordinary Gallery',
    ]);

    $query = http_build_query([
        'search' => 'search',
        'title' => 'alpha',
        'all' => 1,
        'sort_by' => 'id',
        'sort_dir' => 'asc',
    ]);

    getJson(config('contento.routes.api.v1.prefix') . '/galleries?' . $query)
        ->assertOk()
        ->assertJsonCount(1, contentoCollectionPath())
        ->assertJsonPath(contentoResponsePath('0.id'), $matching->getKey())
        ->assertJsonMissingPath('meta');
});

it('preserves pagination sorting and implicit scopes while searching', function () {
    $first = Page::factory()->create([
        'title' => 'First Search Result',
        'active' => true,
    ]);
    $second = Page::factory()->create([
        'title' => 'Second Search Result',
        'active' => true,
    ]);
    Page::factory()->create([
        'title' => 'Hidden Search Result',
        'active' => false,
    ]);
    Page::factory()->create([
        'title' => 'Unrelated Page',
        'active' => true,
    ]);

    $query = http_build_query([
        'search' => 'search result',
        'per_page' => 1,
        'sort_by' => 'id',
        'sort_dir' => 'desc',
    ]);

    getJson(config('contento.routes.api.v1.prefix') . '/pages?' . $query)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $second->getKey())
        ->assertJsonPath('meta.per_page', 1)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonMissing(['id' => $first->getKey()]);
});

it('treats SQL wildcard characters in search as literal text', function () {
    $matching = CatalogImage::factory()->create([
        'name' => 'Hero 100%_Complete',
        'title' => 'Primary asset',
    ]);
    $nonMatching = CatalogImage::factory()->create([
        'name' => 'Hero 1000 Complete',
        'title' => 'Secondary asset',
    ]);

    $response = getJson(
        config('contento.routes.api.v1.prefix') . '/catalog-images?search=' . urlencode('%_')
    )->assertOk();

    $ids = collect($response->json('data'))->pluck('id');

    expect($ids)
        ->toContain($matching->getKey())
        ->not->toContain($nonMatching->getKey());
});

it('validates the common search query parameter', function () {
    getJson(config('contento.routes.api.v1.prefix') . '/pages?' . http_build_query([
        'search' => ['invalid'],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['search']);

    getJson(config('contento.routes.api.v1.prefix') . '/pages?search=' . str_repeat('a', 256))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['search']);
});

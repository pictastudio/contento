<?php

namespace PictaStudio\Contento\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PictaStudio\Contento\Events\{FaqCategoryCreated, FaqCategoryDeleted, FaqCategoryUpdated};
use PictaStudio\Contento\Models\Scopes\Active;
use PictaStudio\Contento\Traits\{ContentoTranslatable, EnsuresSlug, HasAuthors, HasContentTags, ResolvesRouteBindingByIdOrSlug, ResolvesSlugSource, SyncsTranslatedSlugs};
use PictaStudio\Translatable\Contracts\Translatable as TranslatableContract;
use Spatie\Sluggable\{HasSlug, SlugOptions};

use function PictaStudio\Contento\Helpers\Functions\resolve_model;

class FaqCategory extends Model implements TranslatableContract
{
    use ContentoTranslatable;
    use EnsuresSlug;
    use HasAuthors;
    use HasContentTags;
    use HasFactory;
    use HasSlug;
    use ResolvesRouteBindingByIdOrSlug;
    use ResolvesSlugSource;
    use SyncsTranslatedSlugs;

    public array $translatedAttributes = ['title', 'abstract', 'slug'];

    protected $guarded = ['id'];

    protected $dispatchesEvents = [
        'created' => FaqCategoryCreated::class,
        'updated' => FaqCategoryUpdated::class,
        'deleted' => FaqCategoryDeleted::class,
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(Active::class, new Active);
    }

    public function getSlugOptions(): SlugOptions
    {
        return $this->contentoSlugOptions(
            SlugOptions::create()
                ->generateSlugsFrom(fn (self $model): string => $model->resolveSlugSource('title'))
                ->saveSlugsTo('slug'),
            'faq_category',
        );
    }

    public function getTable(): string
    {
        return (string) config('contento.table_names.faq_categories', parent::getTable());
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(resolve_model('faq'))
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}

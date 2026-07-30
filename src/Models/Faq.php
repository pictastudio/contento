<?php

namespace PictaStudio\Contento\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PictaStudio\Contento\Events\{FaqCreated, FaqDeleted, FaqUpdated};
use PictaStudio\Contento\Models\Scopes\{Active, InDateRange};
use PictaStudio\Contento\Traits\{ContentoTranslatable, EnsuresSlug, HasAuthors, HasContentTags, ResolvesRouteBindingByIdOrSlug, ResolvesSlugSource, SyncsTranslatedSlugs};
use PictaStudio\Translatable\Contracts\Translatable as TranslatableContract;
use Spatie\Sluggable\{HasSlug, SlugOptions};

use function PictaStudio\Contento\Helpers\Functions\resolve_model;

class Faq extends Model implements TranslatableContract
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

    public array $translatedAttributes = ['title', 'content', 'slug'];

    protected $guarded = ['id'];

    protected $dispatchesEvents = [
        'created' => FaqCreated::class,
        'updated' => FaqUpdated::class,
        'deleted' => FaqDeleted::class,
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'sort_order' => 'integer',
            'visible_date_from' => 'datetime',
            'visible_date_to' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScopes([
            Active::class => new Active,
            'visible_date_range' => new InDateRange('visible_date_from', 'visible_date_to'),
        ]);
    }

    public function getSlugOptions(): SlugOptions
    {
        return $this->contentoSlugOptions(
            SlugOptions::create()
                ->generateSlugsFrom(fn (self $model): string => $model->resolveSlugSource('title'))
                ->saveSlugsTo('slug'),
            'faq',
        );
    }

    public function getTable(): string
    {
        return (string) config('contento.table_names.faqs', parent::getTable());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(resolve_model('faq_category'), 'faq_category_id');
    }
}

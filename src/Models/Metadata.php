<?php

namespace PictaStudio\Contento\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use PictaStudio\Contento\Events\{MetadataCreated, MetadataDeleted, MetadataUpdated};
use PictaStudio\Contento\Traits\{EnsuresSlug, ResolvesRouteBindingByIdOrSlug, TracksExplicitSlugInput};
use Spatie\Sluggable\{HasSlug, SlugOptions};

class Metadata extends Model
{
    use EnsuresSlug;
    use HasFactory;
    use HasSlug;
    use ResolvesRouteBindingByIdOrSlug;
    use TracksExplicitSlugInput;

    protected $guarded = ['id'];

    protected $dispatchesEvents = [
        'created' => MetadataCreated::class,
        'updated' => MetadataUpdated::class,
        'deleted' => MetadataDeleted::class,
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'json',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return $this->contentoSlugOptions(
            SlugOptions::create()
                ->generateSlugsFrom('name')
                ->saveSlugsTo('slug'),
            'metadata',
        );
    }

    public function fill(array $attributes)
    {
        $this->rememberExplicitSlugInput($attributes);

        return parent::fill($attributes);
    }

    public function getTable(): string
    {
        return (string) config('contento.table_names.metadata', parent::getTable());
    }
}

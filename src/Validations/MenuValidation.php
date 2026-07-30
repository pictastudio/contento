<?php

namespace PictaStudio\Contento\Validations;

use PictaStudio\Contento\Validations\Concerns\{InteractsWithSlugRules, InteractsWithTranslatableRules};
use PictaStudio\Contento\Validations\Contracts\MenuValidationRules;

class MenuValidation implements MenuValidationRules
{
    use InteractsWithSlugRules;
    use InteractsWithTranslatableRules;

    public function getStoreValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => $this->slugRules('menu'),
            'active' => ['sometimes', 'boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date', 'after_or_equal:visible_date_from'],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => $this->slugRules('menu'),
            ], ['title', 'slug']),
        ];
    }

    public function getUpdateValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => $this->slugRules('menu'),
            'active' => ['sometimes', 'boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date', 'after_or_equal:visible_date_from'],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => $this->slugRules('menu'),
            ], ['title', 'slug']),
        ];
    }
}

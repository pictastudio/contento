<?php

namespace PictaStudio\Contento\Validations;

use PictaStudio\Contento\Validations\Concerns\{InteractsWithSlugRules, InteractsWithTranslatableRules};
use PictaStudio\Contento\Validations\Contracts\ModalValidationRules;

class ModalValidation implements ModalValidationRules
{
    use InteractsWithSlugRules;
    use InteractsWithTranslatableRules;

    public function getStoreValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => $this->slugRules('modal'),
            'active' => ['boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date'],
            'template' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'cta_button_text' => ['sometimes', 'nullable', 'string'],
            'cta_button_url' => ['nullable', 'url'],
            'cta_button_color' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'timeout' => ['integer'],
            'popup_time' => ['nullable', 'string'],
            'show_on_all_pages' => ['boolean'],
            'tag_ids' => ['prohibited'],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => $this->slugRules('modal'),
                'content' => ['sometimes', 'nullable', 'string'],
                'cta_button_text' => ['sometimes', 'nullable', 'string'],
                'cta_button_url' => ['sometimes', 'nullable', 'url'],
            ], ['title', 'slug', 'content', 'cta_button_text', 'cta_button_url']),
        ];
    }

    public function getUpdateValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => $this->slugRules('modal'),
            'active' => ['boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date'],
            'template' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'cta_button_text' => ['nullable', 'string'],
            'cta_button_url' => ['nullable', 'url'],
            'cta_button_color' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'timeout' => ['integer'],
            'popup_time' => ['nullable', 'string'],
            'show_on_all_pages' => ['boolean'],
            'tag_ids' => ['prohibited'],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => $this->slugRules('modal'),
                'content' => ['sometimes', 'nullable', 'string'],
                'cta_button_text' => ['sometimes', 'nullable', 'string'],
                'cta_button_url' => ['sometimes', 'nullable', 'url'],
            ], ['title', 'slug', 'content', 'cta_button_text', 'cta_button_url']),
        ];
    }
}

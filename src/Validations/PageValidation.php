<?php

namespace PictaStudio\Contento\Validations;

use Illuminate\Validation\Rule;
use PictaStudio\Contento\Support\CatalogImage;
use PictaStudio\Contento\Validations\Concerns\{InteractsWithTranslatableRules, ValidatesSeoMetadata};
use PictaStudio\Contento\Validations\Contracts\PageValidationRules;

use function PictaStudio\Contento\Helpers\Functions\resolve_model;

class PageValidation implements PageValidationRules
{
    use InteractsWithTranslatableRules;
    use ValidatesSeoMetadata;

    public function getStoreValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'filled', 'string', 'max:255'],
            'type' => ['nullable', 'string'],
            'active' => ['boolean'],
            'important' => ['boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'author' => ['nullable', 'string'],
            'abstract' => ['sometimes', 'nullable', 'string'],
            'content' => ['nullable', 'array'],
            ...$this->seoMetadataValidationRules(),
            ...$this->imageValidationRules(),
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', Rule::exists($this->tableFor('content_tag'), 'id')],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => ['sometimes', 'filled', 'string', 'max:255'],
                'abstract' => ['sometimes', 'nullable', 'string'],
                'content' => ['sometimes', 'nullable', 'array'],
            ], ['title', 'slug', 'abstract', 'content']),
        ];
    }

    public function getUpdateValidationRules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'filled', 'string', 'max:255'],
            'type' => ['nullable', 'string'],
            'active' => ['boolean'],
            'important' => ['boolean'],
            'visible_date_from' => ['nullable', 'date'],
            'visible_date_to' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'author' => ['nullable', 'string'],
            'abstract' => ['nullable', 'string'],
            'content' => ['nullable', 'array'],
            ...$this->seoMetadataValidationRules(),
            ...$this->imageValidationRules(),
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', Rule::exists($this->tableFor('content_tag'), 'id')],
            ...$this->translatableLocaleRules([
                'title' => ['sometimes', 'string', 'max:255'],
                'slug' => ['sometimes', 'filled', 'string', 'max:255'],
                'abstract' => ['sometimes', 'nullable', 'string'],
                'content' => ['sometimes', 'nullable', 'array'],
            ], ['title', 'slug', 'abstract', 'content']),
        ];
    }

    private function tableFor(string $model): string
    {
        return (new (resolve_model($model)))->getTable();
    }

    private function imageValidationRules(): array
    {
        return [
            'images' => ['sometimes', 'nullable', 'array'],
            'images.*.id' => ['nullable', 'string', 'max:255'],
            'images.*.file' => ['sometimes', 'file', 'image'],
            'images.*.alt' => ['nullable', 'string', 'max:255'],
            'images.*.name' => ['nullable', 'string', 'max:255'],
            'images.*.mimetype' => ['nullable', 'string', 'max:255'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'images.*.type' => ['nullable', 'string', Rule::in(CatalogImage::TYPES)],
        ];
    }
}

<?php

namespace PictaStudio\Contento\Validations;

use Illuminate\Validation\Rule;
use PictaStudio\Contento\Validations\Concerns\{InteractsWithSlugRules, ValidatesSeoMetadata};
use PictaStudio\Contento\Validations\Contracts\MetadataValidationRules;

use function PictaStudio\Contento\Helpers\Functions\resolve_model;

class MetadataValidation implements MetadataValidationRules
{
    use InteractsWithSlugRules;
    use ValidatesSeoMetadata;

    public function getStoreValidationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules('metadata', [
                'sometimes',
                'filled',
                'string',
                'max:255',
                Rule::unique($this->tableFor('metadata'), 'slug'),
            ]),
            'uri' => ['required', 'string', 'max:255', Rule::unique($this->tableFor('metadata'), 'uri')],
            ...$this->seoMetadataValidationRules(['required', 'array']),
        ];
    }

    public function getUpdateValidationRules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => $this->slugRules('metadata'),
            'uri' => ['sometimes', 'string', 'max:255'],
            ...$this->seoMetadataValidationRules(['sometimes', 'array']),
        ];
    }

    private function tableFor(string $model): string
    {
        return (new (resolve_model($model)))->getTable();
    }
}

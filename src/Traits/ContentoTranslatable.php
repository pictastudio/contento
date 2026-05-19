<?php

namespace PictaStudio\Contento\Traits;

use PictaStudio\Translatable\Translatable;

trait ContentoTranslatable
{
    use Translatable {
        shouldOverrideBaseColumnValue as protected translatableShouldOverrideBaseColumnValue;
    }

    protected function shouldOverrideBaseColumnValue(string $attribute, string $locale): bool
    {
        if ($locale === $this->locale()) {
            return true;
        }

        return $this->translatableShouldOverrideBaseColumnValue($attribute, $locale);
    }
}

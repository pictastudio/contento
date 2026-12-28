<?php

namespace PictaStudio\Contento\Models\Scopes\Concerns;

use PictaStudio\Contento\Authorization\AccessManager;

trait CanBeExcludedByRequest
{
    protected function shouldExcludeScope(?string $specificToggle = null): bool
    {
        $request = request();
        $isRequested = $request->boolean('exclude_all_scopes')
            || ($specificToggle !== null && $request->boolean($specificToggle));

        return $isRequested && app(AccessManager::class)->canViewHiddenContent();
    }
}

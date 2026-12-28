<?php

namespace PictaStudio\Contento\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PictaStudio\Contento\Authorization\AccessManager;
use PictaStudio\Contento\Http\Controllers\{BaseController, SettingController};
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;

use function PictaStudio\Contento\Helpers\Functions\resolve_model;

/**
 * Authorizes the package endpoints before their payload is validated. Controllers replaced by
 * the host application are left alone, and the package controllers still run their own checks.
 */
class AuthorizeContentoRequest
{
    private const ABILITIES = [
        'index' => 'viewAny',
        'show' => 'view',
        'store' => 'create',
        'update' => 'update',
        'destroy' => 'delete',
    ];

    public function __construct(private readonly AccessManager $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $controller = $request->route()?->getController();
        $action = (string) $request->route()?->getActionMethod();

        if (!$controller instanceof BaseController || !method_exists($controller, $action)) {
            return $next($request);
        }

        $declaringClass = (new ReflectionMethod($controller, $action))->getDeclaringClass()->getName();

        if (!Str::startsWith($declaringClass, 'PictaStudio\\Contento\\')) {
            return $next($request);
        }

        $class = resolve_model(Str::snake(Str::beforeLast(class_basename($declaringClass), 'Controller')));
        $ability = self::ABILITIES[$action] ?? null;

        // Settings are read selectively, and written through endpoints that create or update records.
        if ($declaringClass === SettingController::class) {
            $ability = $action === 'destroy' ? 'delete' : null;

            if ($action === 'index') {
                return $next($request);
            }
        }

        if ($ability === null) {
            // The controller authorizes every record of a bulk request when a policy exists.
            if (!$this->access->hasDefinition('update', $class)) {
                $this->access->authorize('update', $class);
            }

            return $next($request);
        }

        $model = collect($request->route()->parameters())->first(fn (mixed $value): bool => $value instanceof Model);

        if (in_array($ability, ['viewAny', 'create'], true)) {
            $this->access->authorize($ability, $class);
        } elseif ($model instanceof Model) {
            $this->access->authorize($ability, $model);
        }

        return $next($request);
    }
}

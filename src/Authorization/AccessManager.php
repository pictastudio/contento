<?php

namespace PictaStudio\Contento\Authorization;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\{Auth, Gate, Log};
use WeakMap;

/**
 * Decides what the current request may do with the package API.
 *
 * Policies and gates registered by the host application always win. Without them, only the
 * resources listed in `contento.authorization.public_read` can be read, and everything else is
 * reserved to users holding the `contento.authorization.manage_ability` ability.
 */
class AccessManager
{
    private const READ_ABILITIES = ['viewAny', 'view'];

    /** @var WeakMap<Authenticatable, bool> */
    private WeakMap $managers;

    public function __construct()
    {
        $this->managers = new WeakMap;
    }

    /**
     * The authenticated user, looked up in the default guard first and then in the configured
     * ones. This also recognizes API tokens on routes without an authentication middleware.
     */
    public function user(): ?Authenticatable
    {
        $guard = $this->resolveGuard();

        return $guard === null ? null : Auth::guard($guard)->user();
    }

    /**
     * The name of the first guard holding a user.
     */
    public function resolveGuard(): ?string
    {
        $guards = [Auth::getDefaultDriver(), ...(array) config('contento.authorization.guards', [])];

        foreach (array_unique(array_filter($guards, is_string(...))) as $guard) {
            if (config("auth.guards.{$guard}") !== null && Auth::guard($guard)->user() !== null) {
                return $guard;
            }
        }

        return null;
    }

    public function isManager(): bool
    {
        $ability = config('contento.authorization.manage_ability');

        if (!is_string($ability) || $ability === '') {
            return false;
        }

        $user = $this->user();

        // Gates only run for guests when they explicitly accept a nullable user.
        if ($user === null) {
            return Gate::forUser(null)->allows($ability);
        }

        return $this->managers[$user] ??= Gate::forUser($user)->allows($ability);
    }

    /**
     * In `log` mode requests that would be rejected are only reported, except the ones that
     * a guest can never be allowed to make.
     */
    public function enforces(): bool
    {
        return config('contento.authorization.mode') !== 'log';
    }

    /**
     * Whether the request may see content hidden by the active, visibility and publication scopes.
     */
    public function canViewHiddenContent(): bool
    {
        if ($this->isManager()) {
            return true;
        }

        if ($this->enforces() || $this->user() === null) {
            return false;
        }

        $this->report('viewHidden', 'content');

        return true;
    }

    /**
     * @throws AuthorizationException
     */
    public function authorize(string $ability, mixed $arguments): void
    {
        if (!config('contento.authorize_using_policies')) {
            return;
        }

        if ($this->hasDefinition($ability, $arguments)) {
            $response = Gate::forUser($this->user())->inspect($ability, $arguments);

            if ($response->denied()) {
                $this->rejectUnlessLogging($ability, $arguments, fn () => $response->authorize());
            }

            return;
        }

        if ($this->isPubliclyReadable($ability, $arguments) || $this->isManager()) {
            return;
        }

        $this->reject($ability, $arguments);
    }

    /**
     * Whether the request passes the policy or, without a policy, belongs to a manager.
     */
    public function hasFullAccess(string $ability, mixed $arguments): bool
    {
        if (!config('contento.authorize_using_policies')) {
            return true;
        }

        return $this->hasDefinition($ability, $arguments)
            ? Gate::forUser($this->user())->allows($ability, $arguments)
            : $this->isManager();
    }

    public function hasDefinition(string $ability, mixed $arguments): bool
    {
        if (Gate::has($ability)) {
            return true;
        }

        return (is_object($arguments) || (is_string($arguments) && class_exists($arguments)))
            && Gate::getPolicyFor($arguments) !== null;
    }

    /**
     * @throws AuthorizationException
     */
    public function reject(string $ability, mixed $arguments): void
    {
        $this->rejectUnlessLogging($ability, $arguments, fn () => throw new AuthorizationException);
    }

    private function rejectUnlessLogging(string $ability, mixed $arguments, callable $reject): void
    {
        $user = $this->user();
        $isGuestWrite = $user === null && !in_array($ability, self::READ_ABILITIES, true);

        // Registered policies were already applied to authenticated users before this setting existed.
        $isDeniedByPolicy = $user !== null && $this->hasDefinition($ability, $arguments);

        if ($this->enforces() || $isGuestWrite || $isDeniedByPolicy) {
            $reject();
        }

        $this->report($ability, $this->modelName($arguments));
    }

    private function isPubliclyReadable(string $ability, mixed $arguments): bool
    {
        if (!in_array($ability, self::READ_ABILITIES, true)) {
            return false;
        }

        $class = is_object($arguments) ? $arguments::class : $arguments;

        foreach ((array) config('contento.authorization.public_read', []) as $key) {
            $model = config("contento.models.{$key}");

            if (is_string($class) && is_string($model) && is_a($class, $model, true)) {
                return true;
            }
        }

        return false;
    }

    private function report(string $ability, string $subject): void
    {
        $request = request();
        $reported = (array) $request->attributes->get('contento.reported', []);

        if (isset($reported["{$ability}:{$subject}"])) {
            return;
        }

        $request->attributes->set('contento.reported', [...$reported, "{$ability}:{$subject}" => true]);

        Log::warning('Contento request will be rejected once contento.authorization.mode is "enforce".', [
            'ability' => $ability,
            'subject' => $subject,
            'method' => $request->method(),
            'path' => $request->path(),
            'user_id' => $this->user()?->getAuthIdentifier(),
        ]);
    }

    private function modelName(mixed $arguments): string
    {
        return match (true) {
            $arguments instanceof Model => $arguments::class . '#' . $arguments->getKey(),
            is_object($arguments) => $arguments::class,
            default => (string) $arguments,
        };
    }
}

# Upgrade guide

## Upgrading to v1.0.0 from v0.x

Requests are now rejected with `403` unless a policy, the list of public resources, or the manage ability allows them. To see what would be rejected before enforcing it, install `v0.12.0` or set `CONTENTO_AUTHORIZATION_MODE=log`, and look for `Contento request will be rejected` in the logs.

1. **Define the `manage-contento` ability.** Without it nobody can write content, not even administrators. This also applies to routes already protected by middleware such as `auth:sanctum`:

    ```php
    // AppServiceProvider::boot()
    Gate::define('manage-contento', fn (User $user): bool => $user->isAdmin());
    ```

2. **Review your policies.** They are now applied to guests. If a resource with a policy is public, its `viewAny` and `view` methods must accept a nullable user:

    ```php
    public function viewAny(?User $user): bool
    ```

3. **List the settings your public pages read** in `contento.settings.public_keys`. The other settings, such as company and payment data, are returned only to users with the manage ability.

4. **Check the pages that show hidden content**, such as previews. `exclude_*`, `all`, `filter=all`, `active`, and date filters no longer widen the result without the manage ability, and detail endpoints return `404` for hidden records.

5. **Check the guards.** The package looks for the user in the default guard and then in `contento.authorization.guards` (`sanctum`). Add yours if it has another name.

6. **Update the version constraint.** Composer does not install this version with `^0`: require `^1.0`.

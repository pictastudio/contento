# Changelog

All notable changes to `contento` will be documented in this file.

## v1.0.0 - 2026-12-28

### What's Changed

This major release rejects unauthorized requests by default. Read the [upgrade guide](UPGRADE.md) before updating.

### Features

- **Breaking:** `contento.authorization.mode` is `enforce` by default. Without a policy, writes and mail forms require the `manage-contento` ability, and `GET /settings` returns only `contento.settings.public_keys` to other callers.
- **Breaking:** registered policies now reject guests on read endpoints too, unless their methods accept a nullable user.
- **Breaking:** authenticated users without the manage ability no longer see hidden content.

### Tooling

- Added an upgrade guide.

### Tests

- The test suite now runs in `enforce` mode by default.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.12.0...v1.0.0

## v0.12.0 - 2026-12-28

### What's Changed

This security release adds an authorization rule to every endpoint. Until now, requests from guests and requests without a registered policy were always accepted.

**Action required:** define the `manage-contento` ability for the users who manage the content. Guests can no longer write or see hidden content. The other requests that would be rejected still work, but log a warning and will be rejected in v1.0.0. Set `CONTENTO_AUTHORIZATION_MODE=enforce` to reject them now.

### Features

- Added `contento.authorization` with the enforcement mode, the manage ability, the guards used to recognize the user, and the resources anyone can read.
- Added `contento.settings.public_keys`, the settings returned to callers without the manage ability in `enforce` mode.
- Allowed `pictastudio/translatable` `^1.0`.

### Fixes

- Guests can no longer create, update, or delete records when no policy is registered.
- Registered policies are now applied to guests too. In `log` mode their read denials are only reported.
- `exclude_*`, `all`, `filter=all`, `active`, and date filters no longer show hidden records to guests.
- Detail endpoints return `404` to guests for inactive, unpublished, or out-of-range records.
- Authorization runs before validation, so rejected callers receive `403` instead of validation errors.
- Users authenticated through a guard other than the default one are recognized on routes without an authentication middleware.

### Tooling

- Documented the authorization rules in the README and in the Bruno collection.

### Tests

- Added an authorization matrix for guests, users, and managers over every endpoint, in both modes.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.11.1...v0.12.0

## v0.11.1 - 2026-08-03

### What's Changed

This patch release adds a consistent search query parameter across every Contento list endpoint while preserving all existing resource-specific filters, sorting, pagination, and scope behavior.

### Features

- Added case-insensitive partial `search` matching on each resource's `name` or `title`, including combined name-and-title matching for catalog images.

### Tooling

- Documented the shared search parameter in the README and added examples to all Bruno list requests.

### Tests

- Added coverage across all list resources for matching, validation, wildcard escaping, legacy filter composition, non-paginated responses, sorting, pagination, and implicit scopes.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.11.0...v0.11.1

## v0.11.0 - 2026-07-30

### What's Changed

This minor release adds project- and resource-level control over slug regeneration and API editability while preserving existing defaults and making explicit localized slugs reliable across normal and bulk writes.

### Features

- Added global slug regeneration and API editability settings with optional per-resource overrides for every slug-enabled Contento resource.
- Added configurable slug input support across create, update, localized payloads, and supported FAQ and menu-item bulk upserts, with `422` validation responses when editing is disabled.
- Made explicit API slugs take precedence for the current save while allowing later updates to resume automatic regeneration.

### Fixes

- Preserved explicitly supplied localized slugs during translated saves and kept automatic uniqueness suffixes for conflicting values.
- Kept metadata slugs stable by default and removed controller-specific regeneration so model and API writes follow the same configuration.

### Tooling

- Documented slug configuration, resource overrides, default behavior, and API semantics in the README.

### Tests

- Added feature coverage for configuration merging, global and resource overrides, base and translated regeneration, explicit slug precedence, uniqueness, and normal, localized, and bulk validation behavior.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.10.3...v0.11.0

## v0.10.3 - 2026-07-30

### What's Changed

This patch release adds reusable default settings seeding and gives pages the same managed catalog image collection already available to content tags, including thumbnail, cover, and generic images.

### Features

- Added the `contento:seed-default-settings` command and shared seeder for idempotently loading configured default settings independently from package migrations.
- Added a nullable page `images` collection with unique `thumb` and `cover` slots, generic images, multipart uploads, typed replacement, metadata updates, stable image IDs, and normalized public URLs.

### Tooling

- Documented default settings seeding and added Bruno page requests for image upload, replacement, and metadata updates.

### Tests

- Added feature coverage for default settings seeding and page image persistence, storage paths, replacement, metadata updates, validation, and resource contracts.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.10.2...v0.10.3

## v0.10.2 - 2026-05-19

### What's Changed

This patch release adds Laravel 13 compatibility, updates the Laravel package testing stack, and keeps Contento's default-locale slug and base-column behavior stable with the newer translatable release.

### Fixes

- Preserved Contento's default-locale base-column synchronization for translated fields while using `pictastudio/translatable` v0.2.2.
- Reworked menu item validation and tree path timing to avoid Laravel 13 model boot recursion with the tree package.
- Re-merged package config after deferred Testbench configuration so partial host overrides still inherit nested defaults.

### Tooling

- Added Laravel 13 support to the Illuminate contract constraint and updated the dev stack for Orchestra Testbench 11, Pest Laravel 4.1, and current Collision.
- Increased the package Pest scripts to a 1G PHP memory limit for the full Laravel 13 test suite.

### Tests

- Verified the package test suite against Laravel 13 with `composer test -- --colors=never`.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.10.1...v0.10.2

## v0.10.1 - 2026-05-14

### What's Changed

This patch release tightens the new gallery API by adding nested gallery item upserts, aligning include naming with the public endpoint, and organizing image uploads into dated storage paths.

### Fixes

- Added nested `gallery_items` upsert support to gallery updates, including validation for ownership, duplicate IDs, required titles on create, image payloads, translations, and policy hooks.
- Accepted `include=gallery_items` for gallery list and show responses while preserving the internal `items` relationship.
- Stored catalog images and content tag images under dated `Y/m/d` path segments for more organized upload directories.

### Tooling

- Updated Bruno gallery requests to use the public `gallery_items` include name.

### Tests

- Added feature coverage for nested gallery item create/update flows, nested image updates, nested validation and authorization, gallery include aliases, and dated image storage paths.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.10.0...v0.10.1

## v0.10.0 - 2026-05-14

### What's Changed

This release adds first-class gallery and gallery item APIs, expands page responses with optional content tag includes, and makes modal content nullable for API clients that publish lightweight modal records.

### Features

- Added configurable `galleries` and `gallery-items` package models, migrations, factories, validation contracts, API resources, REST routes, lifecycle events, and policy-aware CRUD controllers.
- Added gallery item support for translated title, subtitle, and description fields, ordered visibility-scoped listing, arbitrary links, and a managed inline `img` payload with upload and metadata update handling.
- Added `include=content_tags` support to page list and show endpoints.
- Allowed modal records to be created without `content`, with a publishable migration for existing installations.

### Tooling

- Added Bruno request collections for galleries and gallery items, and documented page content-tag includes in the README and page requests.

### Tests

- Added feature coverage for gallery and gallery item CRUD, filtering, pagination, includes, image handling, validation, policy hooks, lifecycle events, resource contracts, page content-tag includes, and nullable modal content.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.6...v0.10.0

## v0.9.6 - 2026-05-13

### What's Changed

This patch release tightens tree ordering for menu items and content tags, aligns nullable abstract persistence for pages and FAQ categories, and keeps migration publishing coverage complete.

### Fixes

- Ordered menu item and content tag indexes, tree responses, and bulk write responses by branch-scoped `sort_order` values with stable `id` fallbacks.
- Required menu item and content tag API `sort_order` values to start at `1`, matching branch-scoped ordering semantics.
- Preserved `null` abstracts for pages and FAQ categories instead of normalizing missing or null store payloads to empty strings.
- Added a publishable migration to make existing page and FAQ category `abstract` columns nullable.

### Tooling

- Documented branch-scoped tree ordering and minimum `sort_order` values in the README and Bruno requests.
- Updated content tag and menu item factories to generate valid default `sort_order` values.

### Tests

- Added feature coverage for branch-scoped tree ordering, ordered bulk responses, `sort_order` validation, nullable abstract persistence, and full migration publishing registration.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.5...v0.9.6

## v0.9.5 - 2026-05-11

### What's Changed

This patch release adds opt-in recursive tree deletion while preserving safer default promotion behavior for menu items and content tags.

### Features

- Added `delete_children=1` support for menu item and content tag delete endpoints to recursively remove the selected node and its descendants.

### Fixes

- Promoted direct children to the deleted node's parent by default and rebuilt descendant paths recursively for menu items and content tags.
- Cleared content tag associations for deleted content tag trees so recursive deletes do not leave stale polymorphic tag links.

### Tooling

- Documented tree delete behavior and the optional `delete_children` query parameter in the README and Bruno requests.
- Added the release-publisher skill and Cursor rule files to the repository.

### Tests

- Added feature coverage for default child promotion, recursive deletion, content tag association cleanup, and host config merge defaults.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.4...v0.9.5

## v0.9.4 - 2026-05-07

### What's Changed

This patch release preserves child tree nodes when deleting parent content tags or menu items and tightens nullable modal CTA text handling.

### Fixes

- Rebuilt descendant tree paths after content tag create and update operations so stored paths stay aligned with parent changes.
- Preserved direct child content tags and menu items when deleting a parent by clearing their `parent_id` and rebuilding descendant paths instead of deleting the subtree.
- Normalized `null` modal `cta_button_text` store payloads to an empty string to match the package's existing public response behavior.

### Tooling

- Documented delete behavior for content tags and menu items in the published Bruno requests.

### Tests

- Added feature coverage for parent deletion path rebuilding on content tags and menu items, plus nullable modal CTA text creation.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.3...v0.9.4

## v0.9.3 - 2026-05-06

### What's Changed

This patch release adds a bulk content-tag update endpoint and tightens request normalization for optional abstract and structured SEO metadata fields.

### Features

- Added `PATCH /content-tags/bulk/update` to update multiple content tags in a single request, including parent reassignment and sibling `sort_order` updates.

### Fixes

- Added bulk-update validation for missing content tags and circular parent references so invalid content-tag tree updates are rejected before persistence.
- Normalized empty-string SEO metadata values to `null` across pages, content tags, metadata records, and catalog images for more predictable JSON and multipart request handling.
- Normalized nullable page and FAQ category `abstract` inputs so `null` store payloads continue to persist as empty strings, matching the package’s existing public response behavior.
- Added shared structured SEO metadata validation rules for pages, content tags, and metadata records.

### Tooling

- Added a Bruno request for bulk content-tag updates and refreshed the published request examples for pages, content tags, metadata, and catalog images to use the current flattened SEO metadata shape.

### Tests

- Added feature coverage for bulk content-tag updates, circular-reference validation, metadata normalization across supported resources, structured SEO metadata validation failures, and nullable abstract handling for pages and FAQ categories.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.2...v0.9.3

## v0.9.2 - 2026-04-30

### What's Changed

This patch release tightens structured SEO metadata handling across Contento resources and aligns the published API examples with the accepted payload shape.

### Fixes

- Normalized empty-string values inside `metadata` payloads to `null` for pages, content tags, metadata records, and catalog images so multipart and JSON clients can clear SEO fields consistently.
- Added shared validation rules for structured SEO metadata fields on pages, content tags, and metadata records to reject invalid nested values before persistence.

### Tooling

- Updated the published Bruno requests for pages, content tags, metadata, and catalog images to use the current flattened SEO metadata keys and nullable example values.

### Tests

- Added feature coverage for metadata normalization across supported resources and regression coverage for structured SEO metadata validation failures.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.1...v0.9.2

## v0.9.1 - 2026-04-30

### What's Changed

This patch release publishes the missing Bruno request set for the catalog images API introduced in `v0.9.0`.

### Tooling

- Added Bruno requests for catalog image list, show, store, update, and delete operations, including query parameter examples for non-paginated list responses and multipart upload payloads.

### Tests

- No package runtime changes; existing test coverage remains unchanged for this release.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.9.0...v0.9.1

## v0.9.0 - 2026-04-30

### What's Changed

This release adds a first-class catalog images API to Contento and expands the opt-in non-paginated collection mode for scoped content indexes.

### Features

- Added `catalog-images` package support with configurable model and table bindings, dedicated migrations, validation contracts, upload and replacement actions, resource serialization, factory support, and REST API routes for listing, creating, updating, showing, and deleting catalog images.
- Added configurable catalog image storage defaults for disk, directory, allowed MIME types, upload size limits, and optional file deletion on destroy.
- Added opt-in `all=1` and `filter=all` collection support for menus, modals, and content tags so host applications can request every matching record as a non-paginated collection.

### Improvements

- Added stable catalog image response fields for SEO and asset metadata, including `title`, `alt`, `caption`, `url`, `mime_type`, dimensions, size, and arbitrary JSON metadata.
- Extended helper model resolution, validation bindings, service-provider publishing, and policy-aware member route handling so catalog images participate in the same swappable package architecture as the other Contento resources.

### Tooling

- Updated the README and published Bruno requests to document the `all` query parameter behavior for scoped list endpoints.

### Tests

- Added feature coverage for catalog image uploads, metadata-only updates, file replacement, deletion behavior, custom storage configuration, policy hooks, configured model routing, stable resource contracts, and lifecycle events.
- Added regression coverage for `all` collection responses on menus, modals, and content tags.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.8.0...v0.9.0

## v0.8.0 - 2026-04-29

### What's Changed

This release expands the page API with first-class structured metadata support and adds an opt-in collection mode for selected list endpoints that need every matching record without the package's implicit visibility filtering.

### Features

- Added nullable page `metadata` support across the package, including validation, model casting, API resource serialization, Bruno examples, README guidance, and an additive `update_pages_add_metadata` migration for existing installations.
- Added `filter=all` support to the menus, modals, and content tags index endpoints so host applications can request every matching record as a non-paginated collection.

### Improvements

- Made the `filter=all` collection mode remove implicit active and visibility date-range scopes for the affected endpoints while preserving explicit query filtering and sorting behavior.
- Extended the stable page resource contract with the new public `metadata` field.

### Tooling

- Refreshed the published Bruno requests and README docs for page metadata payloads and the new `filter=all` list behavior.

### Tests

- Added feature coverage for page metadata persistence and serialization, stable resource contract coverage for the new page field, and regression coverage for `filter=all` responses on menus, modals, and content tags.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.7.0...v0.8.0

## v0.7.0 - 2026-04-23

### What's Changed

This release adds a first-class metadata API to Contento, making metadata records configurable package models with stable JSON resources, slug-based routing, and the same headless package conventions used across the existing CMS endpoints.

### Features

- Added `metadata` package support with configurable model and table bindings, dedicated migrations, validation contracts, resource serialization, factory support, and REST API routes for listing, creating, updating, showing, and deleting metadata records.
- Added slug-based route model binding for metadata so host applications can address records by either ID or slug while keeping the public JSON response shape stable.
- Added created, updated, and deleted metadata events so host applications can extend metadata lifecycle behavior without hard dependencies.

### Improvements

- Extended helper model resolution and service-provider publishing so metadata participates in the same swappable architecture as the other Contento package resources.
- Added metadata list filtering, sorting, and date-range query validation for the public API surface.

### Tooling

- Added a published Bruno request set for metadata endpoints, including list, show, store, update, and delete examples.

### Tests

- Added feature coverage for metadata CRUD flows, exact and text filtering, pagination, unique slug and URI validation, slug route model binding, event dispatching, package architecture wiring, and stable resource contracts.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.6.0...v0.7.0

## v0.6.0 - 2026-04-23

### What's Changed

This release adds first-class image collections to content tags, expands the stable public API contract for those resources, and refreshes the published API tooling for the latest request shapes.

### Features

- Added content tag image collection support with upload handling, typed `thumb` and `cover` slots, generic gallery images, and metadata-only updates on existing images.
- Added an additive `update_content_tags_add_images` migration for existing installations and included the new `images` field in the stable content tag API resource contract.

### Improvements

- Normalized stored content tag image payloads so image IDs, ordering, and typed image uniqueness stay consistent across create and update flows.
- Returned absolute image asset URLs from Contento JSON resources while keeping resource wrapping behavior scoped to Contento resources.

### Tooling

- Refreshed the published Bruno collection with content tag image requests, raw-array bulk upsert examples, additional list filter docs, localized mail form examples, and updated slug and sort-order payload samples.
- Switched the GitHub Actions test workflow to manual `workflow_dispatch` runs only.

### Tests

- Added feature coverage for content tag image uploads, metadata updates without re-uploading, duplicate typed image validation, and resource contract coverage for the new `images` field.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.5.0...v0.6.0

## v0.5.0 - 2026-04-20

### What's Changed

This release expands bulk content workflows, adds more lifecycle extension points across the package, and makes the package friendlier to host applications by removing frontend-style response assumptions and default auth model assumptions.

### Features

- Added `POST /menu-items/bulk/upsert` to create and update menu items in a single request, including multilingual payload support and duplicate or missing target validation.
- Added `sort_order` migrations, validation, persistence, and default ordering for FAQs and menu items, including ordered FAQ category relations and bulk upsert handling.
- Added created, updated, and deleted events for FAQs, FAQ categories, mail forms, modals, and settings.

### Improvements

- Made JSON resource wrapping opt-in and scoped wrapping behavior to Contento resources, with unwrapped responses now enabled by default.
- Made author tracking opt-in and removed the default `User` model assumption so host apps can enable author persistence without hard-coded auth dependencies.
- Moved default settings seeding to an opt-in publishable migration and added configurable default settings records in package config.

### Tooling

- Updated CI, README, Bruno requests, and static analysis config for the latest API surface, including menu-item bulk upserts and default settings publishing.

### Tests

- Added coverage for model lifecycle events, stable resource contracts, slug route model binding, ordered FAQ and menu-item responses, and the unwrapped resource response default.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.4.1...v0.5.0

## v0.4.1 - 2026-03-23

### What's Changed

This patch release adds FAQ bulk upserts, aligns menu-item trees with the same package-backed behavior used in Venditio, and tightens API filtering and serialization consistency across the package.

### Features

- Added `POST /faqs/bulk/upsert` to create and update FAQs in a single request, including multilingual payload support and duplicate or missing target validation.

### Improvements

- Switched menu items to `nevadskiy/laravel-tree`, added persisted tree paths, and aligned `as_tree` responses and path serialization with the Venditio category tree behavior.
- Preserved nullable casted API fields like `parent_id` instead of coercing them to `0` or `false` in JSON resources.
- Normalized controller filtering so text fields use text matching while exact filters stay exact across FAQs, menus, menu items, content tags, mail forms, modals, pages, and settings.

### Tooling

- Updated the published Bruno requests and README for the latest list query parameters and the new FAQ bulk-upsert endpoint.

### Tests

- Added feature coverage for FAQ bulk upserts, menu-item tree paths, menu item path serialization, and the latest list filtering behavior.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.4.0...v0.4.1

## v0.4.0 - 2026-03-16

### What's Changed

This release adds first-class menu APIs to Contento and expands multilingual payload handling across existing CMS resources.

### Features

- Added configurable menu and menu-item models, migrations, validations, controllers, resources, events, and routes.
- Added menu and menu-item list filters for ids, visibility windows, active status, includes, and tree responses, with slug-based route model binding support.

### Improvements

- Added translatable request/model support for page content payloads, mail form localized fields, and modal localized CTA URLs.
- Extended translatable input handling to accept nested `translations` payload wrappers and serialized localized content structures.

### Tooling

- Added Bruno request sets for menus and menu items and refreshed API docs for the latest query parameters and response structure.
- Updated package configuration and helper resolution so host apps can swap menu and menu-item implementations like the other CMS models.

### Tests

- Added feature coverage for menus, menu items, expanded scope toggles, multilingual payload validation, and localized response behavior.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.3.0...v0.4.0

## v0.3.0 - 2026-03-10

### What's Changed

This release aligns Contento's public-content visibility behavior with the Venditio global-scope pattern and updates the Bruno collection to reflect the latest query surface.

### Features

- Added default public visibility scopes for pages, FAQs, modals, content tags, and FAQ categories.
- Added request-level scope toggles so API consumers can explicitly bypass active, date-range, or publication scopes when needed.
- Added controller-side filter handling so explicit API filters override matching implicit model scopes instead of being masked by them.

### Tooling

- Updated Bruno list requests for pages, content tags, FAQs, modals, FAQ categories, mail forms, and settings with current query params and inline docs.

### Tests

- Added regression coverage for scoped list endpoints and explicit-scope override behavior.
- Normalized content factories so default fixtures remain publicly visible under the new scope rules.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.2.2...v0.3.0

## v0.2.2 - 2026-03-09

### What's Changed

This patch release broadens the supported `pictastudio/translatable` package range to stay compatible with newer stable releases.

### Dependencies

- Relaxed the `pictastudio/translatable` Composer constraint from `^0.1` to `^0`.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.2.1...v0.2.2

## v0.2.1 - 2026-03-09

### What's Changed

This patch release improves package configuration merging and aligns the API tooling with the latest localized request expectations.

### Improvements

- Merge package configuration recursively so host applications can override nested config keys without replacing the whole tree.
- Added architecture coverage to verify recursive config merging in the service provider.

### Tooling

- Added `Locale` header support across the published Bruno API collection and local environment.

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.2.0...v0.2.1

## v0.2.0 - 2026-03-05

v0.2.0

Refactor Contento to a fully config-driven, swappable package architecture aligned with Venditio patterns.

- Added model/query helpers: resolve_model(), query(), get_fresh_model_instance().
- Introduced validation contracts + implementations for all CMS resources.
- Moved validation bindings to config-driven container mappings.
- Reworked service provider boot flow for optional/versioned API routes.
- Centralized route config under contento.routes.api.v1 (prefix, name, middleware, pagination).
- Refactored controllers/actions/models/traits to resolve models via configuration.
- Added architecture coverage tests and updated feature tests to the new config shape.
- Removed legacy compatibility paths; package now uses only the new architecture.

Test status: 97 passed.

## v0.1.2 - 2026-02-26

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.1.1...v0.1.2

## v0.1.1 - 2026-02-26

### What's Changed

- resolve route model binding by id or slug (multilingual)

**Full Changelog**: https://github.com/pictastudio/contento/compare/v0.1.0...v0.1.1

## v0.1.0 - 2026-02-25

### What's in this release

API-only Laravel CMS package for managing dynamic content

#### Features

- **API-only CMS** - Headless content APIs; no Blade views or frontend assets
- **Translations** - Multi-language content with `pictastudio/translatable`; create and update multiple translations in a single request
- **Slug support** - Automatic slug generation via `spatie/laravel-sluggable` with route model binding
- **Authorization** - Policy-based, overridable authorization for content operations
- **Bruno API collection** - Publishable Bruno API requests for testing and documenting the CMS APIs

#### Improvements

- **Request validation** - Form request classes with reusable, overridable validation rules
- **Route model binding** - Slug-based binding for pages and related resources
- **Configuration** - Configurable table names and API behaviour; sensible defaults
- **Migrations** - Consistent migration naming; table names configurable via config
- **Database factories** - Refactored factories for tests and local development
- **Dependencies** - Updated to the new translatable library and current Laravel/Composer stack

#### Fixes

- Slug generation and slug handling in models and tests
- Translations management and authorization logic
- Migration and config alignment

#### Developer experience

- **AGENTS.md** - Package rules and conventions for AI/agent-assisted development
- **Code style** - Laravel Pint formatting; GitHub CI tests disabled by default

**Full Changelog**: https://github.com/pictastudio/contento/commits/v0.1.0

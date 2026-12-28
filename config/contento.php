<?php

use PictaStudio\Contento\{Models, Validations};
use PictaStudio\Contento\Validations\Contracts;

return [
    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Policies and gates registered by the host application always win. Without
    | them, guests and users may only read the resources in `public_read`, and
    | every other request requires the `manage_ability` ability.
    |
    | Setting `authorize_using_policies` to false turns these checks off: do it
    | only when middleware already protects every route. Hidden content is still
    | shown to managers only.
    |
    */
    'authorize_using_policies' => env('CONTENTO_AUTHORIZE_USING_POLICIES', true),

    'authorization' => [
        // `log` reports the requests that would be rejected, `enforce` rejects them.
        // Writes and hidden content are always denied to guests.
        'mode' => env('CONTENTO_AUTHORIZATION_MODE', 'log'),

        // Ability that identifies the users who manage the content.
        'manage_ability' => 'manage-contento',

        // Guards used to find the user when the default one is empty. Undefined guards are skipped.
        'guards' => ['sanctum'],

        // Keys of `models` anyone can read.
        'public_read' => [
            'page',
            'menu',
            'menu_item',
            'faq_category',
            'faq',
            'modal',
            'content_tag',
            'metadata',
            'catalog_image',
            'gallery',
            'gallery_item',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Host applications can override any model class to extend behavior.
    |
    */
    'models' => [
        'page' => Models\Page::class,
        'menu' => Models\Menu::class,
        'menu_item' => Models\MenuItem::class,
        'faq_category' => Models\FaqCategory::class,
        'faq' => Models\Faq::class,
        'mail_form' => Models\MailForm::class,
        'modal' => Models\Modal::class,
        'content_tag' => Models\ContentTag::class,
        'metadata' => Models\Metadata::class,
        'setting' => Models\Setting::class,
        'catalog_image' => Models\CatalogImage::class,
        'gallery' => Models\Gallery::class,
        'gallery_item' => Models\GalleryItem::class,
        'user' => env('CONTENTO_USER_MODEL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authors
    |--------------------------------------------------------------------------
    |
    | Author tracking is opt-in so the package does not assume a host auth
    | model exists. When enabled, created_by and updated_by are populated with
    | the authenticated user's identifier.
    |
    */
    'authors' => [
        'track' => env('CONTENTO_TRACK_AUTHORS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Slugs
    |--------------------------------------------------------------------------
    |
    | Slugs are generated on create when they are not explicitly provided.
    | Host applications may configure update regeneration and API editability
    | globally, then override either behavior for individual resources.
    |
    */
    'slugs' => [
        'regenerate_on_update' => env('CONTENTO_SLUGS_REGENERATE_ON_UPDATE', true),
        'editable_via_api' => env('CONTENTO_SLUGS_EDITABLE_VIA_API', true),
        'resources' => [
            'metadata' => [
                'regenerate_on_update' => false,
            ],
            'menu' => [
                'editable_via_api' => false,
            ],
            'menu_item' => [
                'editable_via_api' => false,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    |
    | Map validation contract (interface) to implementation. The service provider
    | binds these into the container so Form Requests resolve the correct rules.
    |
    */
    'validations' => [
        Contracts\ContentTagValidationRules::class => Validations\ContentTagValidation::class,
        Contracts\FaqCategoryValidationRules::class => Validations\FaqCategoryValidation::class,
        Contracts\FaqValidationRules::class => Validations\FaqValidation::class,
        Contracts\MailFormValidationRules::class => Validations\MailFormValidation::class,
        Contracts\MetadataValidationRules::class => Validations\MetadataValidation::class,
        Contracts\MenuItemValidationRules::class => Validations\MenuItemValidation::class,
        Contracts\MenuValidationRules::class => Validations\MenuValidation::class,
        Contracts\ModalValidationRules::class => Validations\ModalValidation::class,
        Contracts\PageValidationRules::class => Validations\PageValidation::class,
        Contracts\SettingValidationRules::class => Validations\SettingValidation::class,
        Contracts\CatalogImageValidationRules::class => Validations\CatalogImageValidation::class,
        Contracts\GalleryValidationRules::class => Validations\GalleryValidation::class,
        Contracts\GalleryItemValidationRules::class => Validations\GalleryItemValidation::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may specify the table names for the package entities.
    |
    */
    'table_names' => [
        'pages' => 'pages',
        'menus' => 'menus',
        'menu_items' => 'menu_items',
        'faq_categories' => 'faq_categories',
        'faqs' => 'faqs',
        'mail_forms' => 'mail_forms',
        'modals' => 'modals',
        'content_tags' => 'content_tags',
        'content_taggables' => 'content_taggables',
        'metadata' => 'metadata',
        'settings' => 'settings',
        'catalog_images' => 'catalog_images',
        'galleries' => 'galleries',
        'gallery_items' => 'gallery_items',
    ],

    /*
    |--------------------------------------------------------------------------
    | Catalog Images
    |--------------------------------------------------------------------------
    |
    | Generic image archive storage defaults. The catalog is API-only and stores
    | file metadata plus first-class SEO title and alt fields.
    |
    */
    'catalog_images' => [
        'disk' => env('CONTENTO_CATALOG_IMAGES_DISK', 'public'),
        'directory' => env('CONTENTO_CATALOG_IMAGES_DIRECTORY', 'catalog_images'),
        'max_upload_kilobytes' => (int) env('CONTENTO_CATALOG_IMAGES_MAX_UPLOAD_KILOBYTES', 5120),
        'allowed_mimetypes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/svg+xml',
        ],
        'delete_file_on_destroy' => env('CONTENTO_CATALOG_IMAGES_DELETE_FILE_ON_DESTROY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    */
    'routes' => [
        'api' => [
            'v1' => [
                'prefix' => env('CONTENTO_API_V1_PREFIX', 'api/contento/v1'),
                'name' => env('CONTENTO_API_V1_NAME', 'api.contento.v1'),
                'middleware' => [
                    'api',
                    // 'auth:sanctum',
                ],
                'pagination' => [
                    'per_page' => 15,
                    'max_per_page' => 100,
                ],
            ],
            'enable' => env('CONTENTO_ROUTES_API_ENABLE', true),
            'json_resource_enable_wrapping' => env('CONTENTO_ROUTES_API_JSON_RESOURCE_ENABLE_WRAPPING', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Settings
    |--------------------------------------------------------------------------
    |
    | Settings readable by everyone, and optional default records used by the
    | console seeder and the publishable migration.
    |
    */
    'settings' => [
        // Settings returned to everyone as `group.name`, or `group.*` for a whole group.
        // The others are visible only to managers or to users allowed by a policy.
        'public_keys' => [
            'general.website_name',
            'general.website_footer',
            'general.bottom_text',
            'social.*',
            'analytics.facebook_pixel_id',
            'analytics.google_analytics_key',
            'analytics.google_analytics_snippet',
            'metadata.title',
            'metadata.author',
            'metadata.description',
        ],

        'default_records' => [
            [
                'group' => 'general',
                'name' => 'website_name',
                'value' => env('APP_NAME'),
            ],
            [
                'group' => 'general',
                'name' => 'website_footer',
                'value' => null,
            ],
            [
                'group' => 'general',
                'name' => 'bottom_text',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'email',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'address',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'city',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'zip',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'province',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'country',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'vat',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'pec',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'fiscal_code',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'sdi',
                'value' => null,
            ],
            [
                'group' => 'company',
                'name' => 'iban',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'facebook',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'instagram',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'linkedin',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'x',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'youtube',
                'value' => null,
            ],
            [
                'group' => 'social',
                'name' => 'tiktok',
                'value' => null,
            ],
            [
                'group' => 'analytics',
                'name' => 'facebook_pixel_id',
                'value' => null,
            ],
            [
                'group' => 'analytics',
                'name' => 'google_analytics_key',
                'value' => null,
            ],
            [
                'group' => 'analytics',
                'name' => 'google_analytics_snippet',
                'value' => null,
            ],
            [
                'group' => 'metadata',
                'name' => 'title',
                'value' => null,
            ],
            [
                'group' => 'metadata',
                'name' => 'author',
                'value' => null,
            ],
            [
                'group' => 'metadata',
                'name' => 'description',
                'value' => null,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Scopes
    |--------------------------------------------------------------------------
    |
    | Public content queries can opt out of these global scopes by request or
    | by route pattern. This keeps package defaults safe while remaining
    | host-application friendly.
    |
    */
    'scopes' => [
        'routes_to_exclude' => [],
        'in_date_range' => [
            'include_start_date' => true,
            'include_end_date' => true,
            'allow_null' => true,
        ],
        'published' => [
            'allow_null' => true,
        ],
    ],
];

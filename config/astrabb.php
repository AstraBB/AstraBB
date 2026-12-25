<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AstraBB Software Version (Code Version)
    |--------------------------------------------------------------------------
    | Single source of truth for the deployed application code version.
    | The successfully installed database/update state is stored separately
    | in the settings table ('installed_version') so code/DB drift is detected.
    */
    'version' => '1.0.3',
    'release_date' => '2026-12-25',

    /*
    |--------------------------------------------------------------------------
    | Official Repository & Update Channel
    |--------------------------------------------------------------------------
    | Official HTTPS metadata endpoint. No user-editable download URLs in ACP.
    | TLS verification is always enforced.
    */
    'repository_url' => 'https://github.com/AstraBB/AstraBB',
    'update_channel' => env('ASTRABB_UPDATE_CHANNEL', 'stable'),
    'update_base_url' => rtrim((string) env('ASTRABB_UPDATE_URL', 'https://raw.githubusercontent.com/AstraBB/AstraBB/tuf-metadata'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Local Signed Test Repository (Dev / Testing Only)
    |--------------------------------------------------------------------------
    | Allows full end-to-end verification of TUF signatures, downloads,
    | staging, backup, swap, and rollback without an external live server.
    */
    'update_local_repo' => env('ASTRABB_UPDATE_LOCAL_REPO', null),

    /*
    |--------------------------------------------------------------------------
    | Allowed Distribution Hosts (Metadata & Package Downloads + Redirects)
    |--------------------------------------------------------------------------
    */
    'allowed_hosts' => [
        'github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
        'raw.githubusercontent.com',
        'updates.astrabb.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | TUF-Model Root Trust Document
    |--------------------------------------------------------------------------
    */
    'trust_root_path' => base_path('config/updater-trust/root.json'),

    /*
    |--------------------------------------------------------------------------
    | Resource & Safety Limits
    |--------------------------------------------------------------------------
    */
    'max_package_bytes' => 100 * 1024 * 1024, // 100 MB
    'max_uncompressed_bytes' => 350 * 1024 * 1024, // 350 MB zip-bomb guard
    'min_free_disk_bytes' => 150 * 1024 * 1024, // 150 MB required free space
    'download_timeout' => 60, // seconds
    'backup_retention_count' => 3,
    'check_cache_ttl_minutes' => 360, // 6 hours
];

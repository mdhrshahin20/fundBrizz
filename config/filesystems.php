<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Tenant campaign cover images. Deliberately NOT tenant-suffixed (it's
        // excluded from config('tenancy.filesystem.disks')) so an uploaded image
        // is served from the shared public symlink at /storage/campaigns/... and
        // resolves on any tenant subdomain (and for anonymous donors). Files are
        // namespaced by tenant id within the disk for isolation.
        'campaigns' => [
            'driver' => 'local',
            'root' => storage_path('app/public/campaigns'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage/campaigns',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Platform blog media (central). Not tenant-suffixed; served from the
        // shared /storage symlink at /storage/blog/...
        'blog' => [
            'driver' => 'local',
            'root' => storage_path('app/public/blog'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage/blog',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Tenant branding assets (logo, banner, favicon, …). Not tenant-suffixed;
        // files are namespaced by tenant id and served from /storage/branding/...
        // so they resolve on any subdomain.
        'branding' => [
            'driver' => 'local',
            'root' => storage_path('app/public/branding'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage/branding',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];

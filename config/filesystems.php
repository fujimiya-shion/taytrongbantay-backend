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
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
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

        // File người dùng tải lên. Đổi AWS S3 / Cloudflare R2 / MinIO chỉ bằng biến MEDIA_DISK_*, không sửa code.
        // Use case dùng qua App\Shared\Storage\MediaStorageInterface.
        'media' => match (env('MEDIA_DISK_DRIVER', 's3')) {
            's3' => [
                'driver' => 's3',
                'key' => env('MEDIA_DISK_KEY'),
                'secret' => env('MEDIA_DISK_SECRET'),
                'region' => env('MEDIA_DISK_REGION') ?: 'us-east-1',
                'bucket' => env('MEDIA_DISK_BUCKET'),
                'endpoint' => env('MEDIA_DISK_ENDPOINT') ?: null,
                'use_path_style_endpoint' => (bool) env('MEDIA_DISK_USE_PATH_STYLE_ENDPOINT', false),
                'url' => env('MEDIA_DISK_URL') ?: null,
                'temporary_url_endpoint' => env('MEDIA_DISK_TEMPORARY_URL_ENDPOINT') ?: null,
                // Mặc định SDK mới luôn gửi checksum CRC, R2 / MinIO có thể từ chối
                'request_checksum_calculation' => 'when_required',
                'response_checksum_validation' => 'when_required',
                'visibility' => 'private',
                'throw' => true,
                'report' => false,
            ],
            // Không có storage S3 (test, máy không dùng Docker): lưu trong storage/, Laravel tự phục vụ file ở /media.
            // `local` luôn cần URL có chữ ký; `public` mở được url() trực tiếp.
            'local', 'public' => [
                'driver' => 'local',
                'root' => storage_path('app/media'),
                'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/media',
                'visibility' => env('MEDIA_DISK_DRIVER') === 'public' ? 'public' : 'private',
                'serve' => true,
                'throw' => true,
                'report' => false,
            ],
            default => throw new InvalidArgumentException('MEDIA_DISK_DRIVER chỉ nhận: s3, local, public.'),
        },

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

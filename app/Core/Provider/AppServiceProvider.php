<?php

namespace App\Core\Provider;

use App\Core\Storage\FilesystemMediaStorage;
use App\Shared\Storage\MediaStorageInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        MediaStorageInterface::class => FilesystemMediaStorage::class,
    ];

    /**
     * Register any application services.
     *
     * Không đăng ký provider của module ở đây: nwidart tự nạp provider khai báo
     * trong app/Module/<Module>/module.json, theo trạng thái bật/tắt ở modules_statuses.json.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

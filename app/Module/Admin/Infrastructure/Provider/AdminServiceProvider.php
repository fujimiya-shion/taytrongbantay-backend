<?php

namespace App\Module\Admin\Infrastructure\Provider;

use App\Module\Admin\Application\Policy\AdminPolicy;
use App\Module\Admin\Application\Policy\RolePolicy;
use App\Module\Admin\Application\Strategy\AdminAvatarStrategy;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Module\Admin\Infrastructure\Persistence\Implementation\AdminRepository;
use Gate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Spatie\Permission\Models\Role;

class AdminServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Admin';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'admin';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        RouteServiceProvider::class,
        FilamentAdminPanelProvider::class,
    ];

    public array $bindings = [
        AdminRepositoryInterface::class => AdminRepository::class,
    ];

    /**
     * Define module schedules.
     *
     * @param  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }

    public function register(): void
    {
        $this->mergeConfigFrom(module_path($this->name, 'Config/config.php'), $this->nameLower);
        parent::register();

        // Admin dùng chung use case ảnh đại diện của module Identity (US-02.14 #212).
        $this->app->tag([AdminAvatarStrategy::class], 'identity.avatar.strategies');
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Admin::class, AdminPolicy::class);

        // Tên ngắn cho cột `*_type` polymorphic (`model_has_roles.model_type`, `owner_type`...), xem IdentityServiceProvider.
        Relation::morphMap(['admin' => Admin::class]);
    }
}

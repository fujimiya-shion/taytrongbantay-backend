<?php

declare(strict_types=1);

namespace App\Module\Game\Infrastructure\Provider;

use App\Module\Game\Application\Policy\GamePolicy;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Domain\Port\Out\Persistence\GameRepositoryInterface;
use App\Module\Game\Infrastructure\Persistence\Implementation\GameRepository;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Support\ModuleServiceProvider;

class GameServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        GameRepositoryInterface::class => GameRepository::class,
    ];

    /**
     * The name of the module.
     */
    protected string $name = 'Game';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'game';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Game::class, GamePolicy::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

use App\Module\Identity\Application\Strategy\MentorAuthenticationStrategy;
use App\Module\Identity\Application\Strategy\MentorRegistrationStrategy;
use App\Module\Identity\Application\Strategy\YouthAuthenticationStrategy;
use App\Module\Identity\Application\Strategy\YouthRegistrationStrategy;
use App\Module\Identity\Application\UseCase\LoginAccountUseCase;
use App\Module\Identity\Application\UseCase\LogoutAccountUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Module\Identity\Infrastructure\Persistence\Implementation\MentorRepository;
use App\Module\Identity\Infrastructure\Persistence\Implementation\UserRepository;
use Illuminate\Cache\RateLimiter;
use Nwidart\Modules\Support\ModuleServiceProvider;

class IdentityServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Identity';

    protected string $nameLower = 'identity';

    /**
     * @var string[]
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public array $bindings = [
        UserRepositoryInterface::class => UserRepository::class,
        MentorRepositoryInterface::class => MentorRepository::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->tag([
            YouthRegistrationStrategy::class,
            MentorRegistrationStrategy::class,
        ], 'identity.registration.strategies');

        $this->app->bind(RegisterAccountUseCase::class, function ($app) {
            return new RegisterAccountUseCase(
                $app->tagged('identity.registration.strategies'),
            );
        });

        $this->app->tag([
            YouthAuthenticationStrategy::class,
            MentorAuthenticationStrategy::class,
        ], 'identity.authentication.strategies');

        $this->app->bind(LoginAccountUseCase::class, function ($app) {
            return new LoginAccountUseCase(
                $app->tagged('identity.authentication.strategies'),
                $app->make(RateLimiter::class),
            );
        });

        $this->app->bind(LogoutAccountUseCase::class, function ($app) {
            return new LogoutAccountUseCase(
                $app->tagged('identity.authentication.strategies'),
            );
        });
    }
}

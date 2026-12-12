<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

use App\Module\Identity\Application\Strategy\MentorProfileStrategy;
use App\Module\Identity\Application\Strategy\MentorRegistrationStrategy;
use App\Module\Identity\Application\Strategy\UserProfileStrategy;
use App\Module\Identity\Application\Strategy\YouthRegistrationStrategy;
use App\Module\Identity\Application\UseCase\ChangePasswordUseCase;
use App\Module\Identity\Application\UseCase\GetProfileUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Application\UseCase\UpdateProfileUseCase;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Module\Identity\Infrastructure\Persistence\Implementation\MentorRepository;
use App\Module\Identity\Infrastructure\Persistence\Implementation\UserRepository;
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
            UserProfileStrategy::class,
            MentorProfileStrategy::class,
        ], 'identity.profile.strategies');

        $this->app->bind(GetProfileUseCase::class, function ($app) {
            return new GetProfileUseCase(
                $app->tagged('identity.profile.strategies'),
            );
        });

        $this->app->bind(UpdateProfileUseCase::class, function ($app) {
            return new UpdateProfileUseCase(
                $app->tagged('identity.profile.strategies'),
            );
        });

        $this->app->bind(ChangePasswordUseCase::class, function ($app) {
            return new ChangePasswordUseCase(
                $app->tagged('identity.profile.strategies'),
            );
        });
    }
}

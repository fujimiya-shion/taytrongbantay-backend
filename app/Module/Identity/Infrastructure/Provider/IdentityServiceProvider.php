<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

use App\Module\Identity\Application\Strategy\MentorPasswordResetStrategy;
use App\Module\Identity\Application\Strategy\MentorRegistrationStrategy;
use App\Module\Identity\Application\Strategy\MentorReviewStrategy;
use App\Module\Identity\Application\Strategy\YouthRegistrationStrategy;
use App\Module\Identity\Application\Strategy\YouthReviewStrategy;
use App\Module\Identity\Application\UseCase\ApproveRegistrationUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Application\UseCase\RejectRegistrationUseCase;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Module\Identity\Infrastructure\Notification\MailRegistrationResultNotifier;
use App\Module\Identity\Application\Strategy\YouthPasswordResetStrategy;
use App\Module\Identity\Application\Strategy\YouthRegistrationStrategy;
use App\Module\Identity\Application\UseCase\ForgotPasswordUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Application\UseCase\ResetPasswordUseCase;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Module\Identity\Infrastructure\Notification\MailPasswordResetNotifier;
use App\Module\Identity\Infrastructure\Persistence\Implementation\MentorRepository;
use App\Module\Identity\Infrastructure\Persistence\Implementation\UserRepository;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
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
        RegistrationResultNotifierInterface::class => MailRegistrationResultNotifier::class,
        PasswordResetNotifierInterface::class => MailPasswordResetNotifier::class,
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
            YouthReviewStrategy::class,
            MentorReviewStrategy::class,
        ], 'identity.review.strategies');

        $this->app->bind(ApproveRegistrationUseCase::class, function ($app) {
            return new ApproveRegistrationUseCase(
                $app->tagged('identity.review.strategies'),
                $app->make(RegistrationResultNotifierInterface::class),
            );
        });

        $this->app->bind(RejectRegistrationUseCase::class, function ($app) {
            return new RejectRegistrationUseCase(
                $app->tagged('identity.review.strategies'),
                $app->make(RegistrationResultNotifierInterface::class),
            YouthPasswordResetStrategy::class,
            MentorPasswordResetStrategy::class,
        ], 'identity.password_reset.strategies');

        $this->app->bind(ForgotPasswordUseCase::class, function ($app) {
            return new ForgotPasswordUseCase(
                $app->tagged('identity.password_reset.strategies'),
                $app->make(PasswordBrokerFactory::class),
                $app->make(PasswordResetNotifierInterface::class),
            );
        });

        $this->app->bind(ResetPasswordUseCase::class, function ($app) {
            return new ResetPasswordUseCase(
                $app->tagged('identity.password_reset.strategies'),
                $app->make(PasswordBrokerFactory::class),
            );
        });
    }
}

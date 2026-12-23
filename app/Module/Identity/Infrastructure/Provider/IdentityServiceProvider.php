<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

use App\Module\Identity\Application\Strategy\MentorAuthenticationStrategy;
use App\Module\Identity\Application\Strategy\MentorAvatarStrategy;
use App\Module\Identity\Application\Strategy\MentorEmailVerificationStrategy;
use App\Module\Identity\Application\Strategy\MentorPasswordResetStrategy;
use App\Module\Identity\Application\Strategy\MentorProfileStrategy;
use App\Module\Identity\Application\Strategy\MentorRegistrationStrategy;
use App\Module\Identity\Application\Strategy\MentorReviewStrategy;
use App\Module\Identity\Application\Strategy\UserAvatarStrategy;
use App\Module\Identity\Application\Strategy\UserProfileStrategy;
use App\Module\Identity\Application\Strategy\YouthAuthenticationStrategy;
use App\Module\Identity\Application\Strategy\YouthEmailVerificationStrategy;
use App\Module\Identity\Application\Strategy\YouthPasswordResetStrategy;
use App\Module\Identity\Application\Strategy\YouthRegistrationStrategy;
use App\Module\Identity\Application\Strategy\YouthReviewStrategy;
use App\Module\Identity\Application\UseCase\ApproveRegistrationUseCase;
use App\Module\Identity\Application\UseCase\ChangePasswordUseCase;
use App\Module\Identity\Application\UseCase\ForgotPasswordUseCase;
use App\Module\Identity\Application\UseCase\GetProfileUseCase;
use App\Module\Identity\Application\UseCase\LoginAccountUseCase;
use App\Module\Identity\Application\UseCase\LogoutAccountUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Application\UseCase\RejectRegistrationUseCase;
use App\Module\Identity\Application\UseCase\RemoveAvatarUseCase;
use App\Module\Identity\Application\UseCase\ResendVerificationEmailUseCase;
use App\Module\Identity\Application\UseCase\ResetPasswordUseCase;
use App\Module\Identity\Application\UseCase\UpdateAvatarUseCase;
use App\Module\Identity\Application\UseCase\UpdateProfileUseCase;
use App\Module\Identity\Application\UseCase\VerifyEmailUseCase;
use App\Module\Identity\Domain\Event\MentorRegistered;
use App\Module\Identity\Domain\Event\UserRegistered;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Image\AvatarImageProcessorInterface;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\PendingRegistrationRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Module\Identity\Infrastructure\Image\GdAvatarImageProcessor;
use App\Module\Identity\Infrastructure\Messaging\Listener\SendEmailVerificationNotification;
use App\Module\Identity\Infrastructure\Notification\MailEmailVerificationNotifier;
use App\Module\Identity\Infrastructure\Notification\MailPasswordResetNotifier;
use App\Module\Identity\Infrastructure\Notification\MailRegistrationResultNotifier;
use App\Module\Identity\Infrastructure\Persistence\Implementation\MentorRepository;
use App\Module\Identity\Infrastructure\Persistence\Implementation\PendingRegistrationRepository;
use App\Module\Identity\Infrastructure\Persistence\Implementation\UserRepository;
use App\Shared\Storage\MediaStorageInterface;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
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
        FilamentMentorPanelProvider::class,
    ];

    public array $bindings = [
        UserRepositoryInterface::class => UserRepository::class,
        MentorRepositoryInterface::class => MentorRepository::class,
        PendingRegistrationRepositoryInterface::class => PendingRegistrationRepository::class,
        EmailVerificationNotifierInterface::class => MailEmailVerificationNotifier::class,
        RegistrationResultNotifierInterface::class => MailRegistrationResultNotifier::class,
        PasswordResetNotifierInterface::class => MailPasswordResetNotifier::class,
        AvatarImageProcessorInterface::class => GdAvatarImageProcessor::class,
    ];

    public function register(): void
    {
        // Nạp config trước khi đăng ký FilamentMentorPanelProvider (panel đọc identity.mentor_panel.path),
        // ModuleServiceProvider chỉ nạp config ở boot.
        $this->mergeConfigFrom(module_path($this->name, 'Config/config.php'), $this->nameLower);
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

        // Module Admin gắn thêm AdminAvatarStrategy vào tag này (AdminServiceProvider).
        $this->app->tag([
            UserAvatarStrategy::class,
            MentorAvatarStrategy::class,
        ], 'identity.avatar.strategies');

        $this->app->bind(UpdateAvatarUseCase::class, function ($app) {
            return new UpdateAvatarUseCase(
                $app->tagged('identity.avatar.strategies'),
                $app->make(AvatarImageProcessorInterface::class),
                $app->make(MediaStorageInterface::class),
            );
        });

        $this->app->bind(RemoveAvatarUseCase::class, function ($app) {
            return new RemoveAvatarUseCase(
                $app->tagged('identity.avatar.strategies'),
                $app->make(MediaStorageInterface::class),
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

        $this->app->tag([
            YouthEmailVerificationStrategy::class,
            MentorEmailVerificationStrategy::class,
        ], 'identity.email_verification.strategies');

        $this->app->bind(VerifyEmailUseCase::class, function ($app) {
            return new VerifyEmailUseCase(
                $app->tagged('identity.email_verification.strategies'),
            );
        });

        $this->app->bind(ResendVerificationEmailUseCase::class, function ($app) {
            return new ResendVerificationEmailUseCase(
                $app->tagged('identity.email_verification.strategies'),
                $app->make(RateLimiter::class),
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
            );
        });

        $this->app->tag([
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

    public function boot(): void
    {
        parent::boot();

        // Tên ngắn lưu vào cột `*_type` của quan hệ polymorphic (`personal_access_tokens.tokenable_type`, `owner_type`...)
        // thay cho tên class đầy đủ, để đổi namespace không làm hỏng dữ liệu. Admin khai báo `admin` ở AdminServiceProvider.
        // Không dùng enforceMorphMap: model của package (Role của Shield...) vẫn đi qua Livewire / quan hệ polymorphic.
        Relation::morphMap([
            'user' => User::class,
            'mentor' => Mentor::class,
        ]);

        // Đăng ký xong thì gửi email xác thực (#98). Laravel chỉ gọi listener theo đúng class event
        // (không theo lớp cha), nên khai báo từng event con của AccountRegistered.
        Event::listen(UserRegistered::class, SendEmailVerificationNotification::class);
        Event::listen(MentorRegistered::class, SendEmailVerificationNotification::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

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
}

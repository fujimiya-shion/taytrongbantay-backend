<?php

declare(strict_types=1);

namespace App\Module\Catalog\Infrastructure\Provider;

use App\Module\Catalog\Application\Policy\ChurchPolicy;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\File\ChurchFileReaderInterface;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Module\Catalog\Domain\Port\Out\Queue\ChurchImportQueueInterface;
use App\Module\Catalog\Inbound\Console\ImportChurchesFromFile;
use App\Module\Catalog\Infrastructure\File\SpreadsheetChurchFileReader;
use App\Module\Catalog\Infrastructure\Messaging\ChurchImportQueue;
use App\Module\Catalog\Infrastructure\Persistence\Implementation\ChurchRepository;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CatalogServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ChurchRepositoryInterface::class => ChurchRepository::class,
        ChurchFileReaderInterface::class => SpreadsheetChurchFileReader::class,
        ChurchImportQueueInterface::class => ChurchImportQueue::class,
    ];

    /**
     * The name of the module.
     */
    protected string $name = 'Catalog';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'catalog';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        ImportChurchesFromFile::class,
    ];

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

        Gate::policy(Church::class, ChurchPolicy::class);
    }
}

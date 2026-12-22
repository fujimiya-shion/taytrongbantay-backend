<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\GetPendingRegistrationListCommand;
use App\Module\Identity\Application\Output\GetPendingRegistrationListOutput;
use App\Module\Identity\Domain\Port\Out\Persistence\PendingRegistrationRepositoryInterface;
use App\Shared\UseCase\UseCase;

/**
 * Danh sách đăng ký đang chờ duyệt của cả Thiếu niên và ACHD (US-02.03 #35, task #101).
 */
final class GetPendingRegistrationListUseCase implements UseCase
{
    public function __construct(
        private readonly PendingRegistrationRepositoryInterface $registrationRepository,
    ) {}

    public function execute(GetPendingRegistrationListCommand $command): GetPendingRegistrationListOutput
    {
        return new GetPendingRegistrationListOutput($this->registrationRepository->paginate($command->criteria));
    }
}

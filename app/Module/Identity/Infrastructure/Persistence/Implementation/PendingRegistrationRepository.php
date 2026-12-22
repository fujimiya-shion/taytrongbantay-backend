<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\PendingRegistration;
use App\Module\Identity\Domain\Port\Out\Persistence\PendingRegistrationRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class PendingRegistrationRepository extends BasePersistenceRepository implements PendingRegistrationRepositoryInterface
{
    public function __construct(PendingRegistration $model)
    {
        parent::__construct($model);
    }

    /**
     * Nguồn dữ liệu là `UNION ALL` tài khoản Pending của hai bảng, đặt alias `pending_registrations` (tên bảng
     * của model) để `QueryCriteria` lọc / sắp xếp như một bảng thường.
     */
    public function query(?QueryCriteria $criteria = null): Builder
    {
        $union = $this->pendingFrom('users', AccountType::Youth)
            ->unionAll($this->pendingFrom('mentors', AccountType::Mentor));

        $query = $this->model->newQuery()->fromSub($union, $this->model->getTable());

        return $criteria === null ? $query : $criteria->applyTo($query, $this->model);
    }

    private function pendingFrom(string $table, AccountType $type): QueryBuilder
    {
        return DB::table($table)
            ->where('status', AccountStatus::Pending->value)
            ->selectRaw("CONCAT(?::text, '-', id) AS key", [$type->value])
            ->selectRaw('?::text AS account_type', [$type->value])
            ->selectRaw("CONCAT_WS(' ', full_name, email) AS search_text")
            ->addSelect([
                'id AS account_id',
                'full_name',
                'email',
                'church_id',
                'church_other',
                'birth_date',
                'email_verified_at',
                'created_at',
            ]);
    }
}

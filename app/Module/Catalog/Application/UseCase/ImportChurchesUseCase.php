<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Catalog\Application\Command\ImportChurchesCommand;
use App\Module\Catalog\Application\Output\ImportChurchesOutput;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\File\ChurchFileReaderInterface;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Import danh sách Hội thánh, đối chiếu theo source_ref nên chạy lại cùng file không tạo trùng.
 * Dòng hợp lệ vẫn được import khi file có dòng lỗi. Hội thánh không còn trong file thì giữ nguyên.
 */
final class ImportChurchesUseCase implements UseCase
{
    private const array REQUIRED_COLUMNS = ['source_ref', 'name', 'level', 'province'];

    /** Theo độ dài cột của bảng churches; form của ChurchResource dùng chung. */
    public const array MAX_LENGTHS = ['source_ref' => 100, 'name' => 255, 'province' => 100, 'ward' => 100];

    public function __construct(
        private readonly ChurchFileReaderInterface $reader,
        private readonly ChurchRepositoryInterface $churches,
    ) {}

    public function execute(ImportChurchesCommand $command): ImportChurchesOutput
    {
        $rows = [];
        $errors = [];
        $firstRowNumbers = [];

        foreach ($this->reader->read($command->path) as $rowNumber => $row) {
            $row['level'] = Str::slug($row['level'], '_');
            $errors[$rowNumber] = $this->validate($row);

            if (isset($firstRowNumbers[$row['source_ref']])) {
                $errors[$rowNumber][] = $this->message('duplicate_source_ref', ['row' => $firstRowNumbers[$row['source_ref']]]);
            } elseif ($row['source_ref'] !== '') {
                $firstRowNumbers[$row['source_ref']] = $rowNumber;
            }

            if ($errors[$rowNumber] === []) {
                unset($errors[$rowNumber]);
                $rows[$rowNumber] = $row;
            }
        }

        return DB::transaction(fn (): ImportChurchesOutput => $this->import($rows, $errors));
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @param  array<int, list<string>>  $errors
     */
    private function import(array $rows, array $errors): ImportChurchesOutput
    {
        $existing = $this->importedChurches();

        // Cấp sau khi import: dòng hợp lệ trong file được ưu tiên hơn dữ liệu đang có.
        $levels = $existing->map(fn (Church $church): string => $church->level->value)->all();
        foreach ($rows as $row) {
            $levels[$row['source_ref']] = $row['level'];
        }

        foreach ($rows as $rowNumber => $row) {
            if ($row['parent_source_ref'] === '') {
                continue;
            }

            $level = $levels[$row['parent_source_ref']] ?? null;
            if ($level !== ChurchLevel::ChiHoi->value) {
                $errors[$rowNumber] = [$this->message(
                    $level === null ? 'unknown_parent' : 'parent_not_congregation',
                    ['parent' => $row['parent_source_ref']],
                )];
                unset($rows[$rowNumber]);
            }
        }

        // Ghi chi hội trước để có id gán cho hội nhánh / điểm nhóm.
        [$congregations, $others] = collect($rows)
            ->partition(fn (array $row): bool => $row['level'] === ChurchLevel::ChiHoi->value);

        $changes = $this->save($congregations, $existing, $existing);
        $changes += $this->save($others, $existing, $this->importedChurches());

        ksort($errors);
        $changes = array_count_values($changes);

        return new ImportChurchesOutput(
            created: $changes['created'] ?? 0,
            updated: $changes['updated'] ?? 0,
            unchanged: $changes['unchanged'] ?? 0,
            errors: $errors,
        );
    }

    /**
     * Mọi Hội thánh có mã nguồn, kể cả đang ẩn.
     *
     * @return Collection<array-key, Church> key là source_ref
     */
    private function importedChurches(): Collection
    {
        return $this->churches->get(QueryCriteria::make()->whereNotNull('source_ref'))->keyBy('source_ref');
    }

    /**
     * Chỉ ghi những dòng mới hoặc có thay đổi.
     *
     * @param  Collection<int, array<string, string>>  $rows
     * @param  Collection<array-key, Church>  $existing
     * @param  Collection<array-key, Church>  $parents
     * @return array<int, 'created'|'updated'|'unchanged'> theo số dòng
     */
    private function save(Collection $rows, Collection $existing, Collection $parents): array
    {
        $changes = [];
        $records = [];

        foreach ($rows as $rowNumber => $row) {
            $record = [
                'source_ref' => $row['source_ref'],
                'name' => $row['name'],
                'level' => $row['level'],
                'parent_id' => $row['parent_source_ref'] === '' ? null : $parents[$row['parent_source_ref']]->id,
                'province' => $row['province'],
                'ward' => $row['ward'] === '' ? null : $row['ward'],
            ];

            $church = $existing->get($row['source_ref']);
            $changes[$rowNumber] = match (true) {
                $church === null => 'created',
                $church->fill($record)->isDirty() => 'updated',
                default => 'unchanged',
            };

            if ($changes[$rowNumber] !== 'unchanged') {
                $records[] = $record;
            }
        }

        $this->churches->upsertBySourceRef($records);

        return $changes;
    }

    /**
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private function validate(array $row): array
    {
        $errors = [];

        foreach (self::REQUIRED_COLUMNS as $column) {
            if ($row[$column] === '') {
                $errors[] = $this->message('required', ['column' => $column]);
            }
        }

        foreach (self::MAX_LENGTHS as $column => $max) {
            if (mb_strlen($row[$column]) > $max) {
                $errors[] = $this->message('too_long', ['column' => $column, 'max' => $max]);
            }
        }

        $level = ChurchLevel::tryFrom($row['level']);
        if ($row['level'] !== '' && $level === null) {
            $errors[] = $this->message('invalid_level');
        }

        if ($level === ChurchLevel::ChiHoi && $row['parent_source_ref'] !== '') {
            $errors[] = $this->message('congregation_has_parent');
        }

        return $errors;
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private function message(string $key, array $replace = []): string
    {
        return __("catalog::church_import.row.{$key}", $replace);
    }
}

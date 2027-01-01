<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Console;

use App\Module\Catalog\Application\Command\ImportChurchesCommand;
use App\Module\Catalog\Application\UseCase\ImportChurchesUseCase;
use App\Module\Catalog\Domain\Exception\InvalidChurchFileException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalog:import-churches {file : Đường dẫn file .csv hoặc .xlsx}')]
#[Description('Import danh sách Hội thánh (chạy lại cùng file không tạo trùng)')]
class ImportChurchesFromFile extends Command
{
    public function handle(ImportChurchesUseCase $useCase): int
    {
        try {
            $output = $useCase->execute(new ImportChurchesCommand($this->argument('file')));
        } catch (InvalidChurchFileException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('catalog::church_import.summary', [
            'created' => $output->created,
            'updated' => $output->updated,
            'unchanged' => $output->unchanged,
            'invalid' => count($output->errors),
        ]));

        if ($output->errors !== []) {
            $this->table(
                [__('catalog::church_import.columns.row'), __('catalog::church_import.columns.error')],
                array_map(
                    fn (int $row, array $errors): array => [$row, implode(' ', $errors)],
                    array_keys($output->errors),
                    $output->errors,
                ),
            );
        }

        return self::SUCCESS;
    }
}

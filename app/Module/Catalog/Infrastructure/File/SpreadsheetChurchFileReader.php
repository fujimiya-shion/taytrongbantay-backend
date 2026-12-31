<?php

declare(strict_types=1);

namespace App\Module\Catalog\Infrastructure\File;

use App\Module\Catalog\Domain\Exception\InvalidChurchFileException;
use App\Module\Catalog\Domain\Port\Out\File\ChurchFileReaderInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Đọc CSV (UTF-8, phân cách bằng "," hoặc ";") và sheet đầu tiên của file XLSX. Dòng 1 là tên cột.
 */
final class SpreadsheetChurchFileReader implements ChurchFileReaderInterface
{
    public function read(string $path): iterable
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw InvalidChurchFileException::unreadable();
        }

        $reader = $this->readerFor($path);

        try {
            $reader->open($path);

            yield from $this->rows($reader);
        } catch (OpenSpoutException) {
            throw InvalidChurchFileException::unreadable();
        } finally {
            $reader->close();
        }
    }

    /**
     * @return iterable<int, array<string, string>>
     */
    private function rows(ReaderInterface $reader): iterable
    {
        $columns = null;
        $rowNumber = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rowNumber++;
                $values = $this->values($row);

                if ($columns === null) {
                    $columns = $this->columns($values);

                    continue;
                }

                if (implode('', $values) === '') {
                    continue;
                }

                $record = [];
                foreach ($columns as $index => $column) {
                    $record[$column] = $values[$index] ?? '';
                }

                yield $rowNumber => $record;
            }

            break;
        }

        if ($columns === null) {
            throw InvalidChurchFileException::missingColumns(self::COLUMNS);
        }
    }

    /**
     * @param  array<int, string>  $header
     * @return array<int, string> vị trí cột => tên cột
     */
    private function columns(array $header): array
    {
        $columns = array_intersect(array_map(strtolower(...), $header), self::COLUMNS);
        $missing = array_diff(self::COLUMNS, $columns);

        if ($missing !== []) {
            throw InvalidChurchFileException::missingColumns(array_values($missing));
        }

        return $columns;
    }

    /**
     * @return array<int, string>
     */
    private function values(Row $row): array
    {
        return array_map(function (Cell $cell): string {
            $value = $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue();
            $value = is_scalar($value) ? trim((string) $value) : '';

            if (! mb_check_encoding($value, 'UTF-8')) {
                throw InvalidChurchFileException::notUtf8();
            }

            return $value;
        }, $row->getCells());
    }

    /**
     * Giữ dòng trống khi đọc để số dòng báo lỗi khớp với số dòng người dùng thấy trong file.
     */
    private function readerFor(string $path): ReaderInterface
    {
        switch (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            case 'csv':
                $options = new CsvOptions;
                $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
                $options->FIELD_DELIMITER = $this->csvDelimiter($path);

                return new CsvReader($options);
            case 'xlsx':
                $options = new XlsxOptions;
                $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

                return new XlsxReader($options);
            default:
                throw InvalidChurchFileException::unsupportedType();
        }
    }

    /**
     * Excel bản tiếng Việt lưu CSV bằng dấu ";".
     */
    private function csvDelimiter(string $path): string
    {
        $header = (string) file_get_contents($path, length: 1024);
        $header = strtok($header, "\r\n") ?: '';

        return substr_count($header, ';') > substr_count($header, ',') ? ';' : ',';
    }
}

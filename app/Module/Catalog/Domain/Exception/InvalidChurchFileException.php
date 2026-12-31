<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Cả file không dùng được, không import dòng nào. Lỗi của từng dòng nằm trong ImportChurchesOutput::$errors.
 */
final class InvalidChurchFileException extends BusinessException
{
    private function __construct(string $message)
    {
        parent::__construct(message: $message, errors: ['file' => [$message]]);
    }

    public static function unreadable(): self
    {
        return new self(__('catalog::church_import.file.unreadable'));
    }

    public static function unsupportedType(): self
    {
        return new self(__('catalog::church_import.file.unsupported_type'));
    }

    public static function notUtf8(): self
    {
        return new self(__('catalog::church_import.file.not_utf8'));
    }

    /**
     * @param  list<string>  $columns
     */
    public static function missingColumns(array $columns): self
    {
        return new self(__('catalog::church_import.file.missing_columns', ['columns' => implode(', ', $columns)]));
    }
}

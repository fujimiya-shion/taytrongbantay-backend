<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Exception;

use App\Core\Exception\BusinessException;

/** Quan hệ chi hội cha không hợp lệ khi Admin thêm / sửa Hội thánh. */
final class InvalidParentChurchException extends BusinessException
{
    private function __construct(string $message, string $field = 'parent_id')
    {
        parent::__construct(message: $message, errors: [$field => [$message]]);
    }

    public static function congregationHasParent(): self
    {
        return new self(__('catalog::church_import.row.congregation_has_parent'));
    }

    public static function notCongregation(string $parent): self
    {
        return new self(__('catalog::church_import.row.parent_not_congregation', ['parent' => $parent]));
    }

    public static function isItself(): self
    {
        return new self(__('catalog::church.errors.parent_is_itself'));
    }

    public static function hasChildren(): self
    {
        return new self(__('catalog::church.errors.has_children'), 'level');
    }
}

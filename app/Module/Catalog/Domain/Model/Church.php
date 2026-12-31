<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Model;

use App\Core\Model\BaseModel;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Church extends BaseModel
{
    protected $table = 'churches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'level',
        'parent_id',
        'province',
        'ward',
        'source_ref',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => ChurchLevel::class,
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}

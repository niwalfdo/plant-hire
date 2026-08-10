<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'asset_tag',
    'name',
    'category',
    'make',
    'model',
    'year',
    'serial_number',
    'status',
    'daily_rate',
    'notes',
])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'equipment';

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
            'daily_rate' => 'decimal:2',
            'year' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }

    public function complianceDocuments(): MorphMany
    {
        return $this->morphMany(ComplianceDocument::class, 'documentable');
    }
}

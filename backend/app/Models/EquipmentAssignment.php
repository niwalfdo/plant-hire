<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Database\Factories\EquipmentAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'hire_job_id',
    'equipment_id',
    'operator_id',
    'assigned_from',
    'assigned_to',
    'daily_rate',
    'status',
    'notes',
])]
class EquipmentAssignment extends Model
{
    /** @use HasFactory<EquipmentAssignmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
            'assigned_from' => 'datetime',
            'assigned_to' => 'datetime',
            'daily_rate' => 'decimal:2',
        ];
    }

    public function hireJob(): BelongsTo
    {
        return $this->belongsTo(HireJob::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}

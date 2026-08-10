<?php

namespace App\Models;

use App\Enums\OperatorStatus;
use Database\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'employee_code',
    'first_name',
    'last_name',
    'email',
    'phone',
    'licence_number',
    'status',
    'hired_on',
    'notes',
])]
class Operator extends Model
{
    /** @use HasFactory<OperatorFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => OperatorStatus::class,
            'hired_on' => 'date',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(
            fn (): string => trim("{$this->first_name} {$this->last_name}"),
        );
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

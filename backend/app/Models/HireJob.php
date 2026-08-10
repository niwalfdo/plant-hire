<?php

namespace App\Models;

use App\Enums\HireJobStatus;
use Database\Factories\HireJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'reference',
    'customer_id',
    'site_name',
    'site_address_line1',
    'site_address_line2',
    'site_city',
    'site_state',
    'site_postcode',
    'site_country',
    'planned_start_date',
    'planned_end_date',
    'actual_start_at',
    'actual_end_at',
    'status',
    'quoted_amount',
    'created_by',
    'notes',
])]
class HireJob extends Model
{
    /** @use HasFactory<HireJobFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => HireJobStatus::class,
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'actual_start_at' => 'datetime',
            'actual_end_at' => 'datetime',
            'quoted_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(HireJobStatusHistory::class)->latest('created_at');
    }

    public function complianceDocuments(): MorphMany
    {
        return $this->morphMany(ComplianceDocument::class, 'documentable');
    }
}

<?php

namespace App\Models;

use App\Enums\HireJobStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'hire_job_id',
    'from_status',
    'to_status',
    'changed_by',
    'notes',
])]
class HireJobStatusHistory extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'from_status' => HireJobStatus::class,
            'to_status' => HireJobStatus::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HireJobStatusHistory $history): void {
            if ($history->created_at === null) {
                $history->created_at = now();
            }
        });
    }

    public function hireJob(): BelongsTo
    {
        return $this->belongsTo(HireJob::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

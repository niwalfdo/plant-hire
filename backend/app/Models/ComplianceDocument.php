<?php

namespace App\Models;

use App\Enums\ComplianceDocumentStatus;
use App\Enums\ComplianceDocumentType;
use Database\Factories\ComplianceDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'documentable_type',
    'documentable_id',
    'type',
    'title',
    'disk',
    'path',
    'original_filename',
    'mime_type',
    'size_bytes',
    'issued_on',
    'expires_on',
    'status',
    'uploaded_by',
    'notes',
])]
class ComplianceDocument extends Model
{
    /** @use HasFactory<ComplianceDocumentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => ComplianceDocumentType::class,
            'status' => ComplianceDocumentStatus::class,
            'issued_on' => 'date',
            'expires_on' => 'date',
            'size_bytes' => 'integer',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

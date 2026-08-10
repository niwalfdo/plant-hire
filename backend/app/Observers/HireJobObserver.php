<?php

namespace App\Observers;

use App\Models\HireJob;
use App\Models\HireJobStatusHistory;

class HireJobObserver
{
    public function created(HireJob $hireJob): void
    {
        HireJobStatusHistory::query()->create([
            'hire_job_id' => $hireJob->id,
            'from_status' => null,
            'to_status' => $hireJob->status,
            'changed_by' => $hireJob->created_by,
            'notes' => 'Hire job created',
        ]);
    }

    public function updated(HireJob $hireJob): void
    {
        if (! $hireJob->wasChanged('status')) {
            return;
        }

        HireJobStatusHistory::query()->create([
            'hire_job_id' => $hireJob->id,
            'from_status' => $hireJob->getOriginal('status'),
            'to_status' => $hireJob->status,
            'changed_by' => auth()->id(),
            'notes' => null,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Enums\EquipmentStatus;
use App\Enums\HireJobStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\HireJobResource;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\HireJob;
use App\Models\Operator;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $activeStatuses = [
            HireJobStatus::Quoted,
            HireJobStatus::Confirmed,
            HireJobStatus::InProgress,
        ];

        $recentJobs = HireJob::query()
            ->with(['customer:id,code,name'])
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'counts' => [
                    'customers' => Customer::query()->count(),
                    'equipment' => Equipment::query()->count(),
                    'operators' => Operator::query()->count(),
                    'hire_jobs' => HireJob::query()->count(),
                    'equipment_available' => Equipment::query()->where('status', EquipmentStatus::Available)->count(),
                    'equipment_on_hire' => Equipment::query()->where('status', EquipmentStatus::OnHire)->count(),
                    'hire_jobs_active' => HireJob::query()->whereIn('status', $activeStatuses)->count(),
                ],
                'recent_hire_jobs' => HireJobResource::collection($recentJobs)->resolve(),
            ],
        ]);
    }
}

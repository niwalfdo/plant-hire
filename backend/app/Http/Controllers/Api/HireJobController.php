<?php

namespace App\Http\Controllers\Api;

use App\Enums\AssignmentStatus;
use App\Enums\EquipmentStatus;
use App\Enums\HireJobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\HireJob\StoreAssignmentRequest;
use App\Http\Requests\HireJob\StoreHireJobRequest;
use App\Http\Requests\HireJob\TransitionHireJobStatusRequest;
use App\Http\Requests\HireJob\UpdateHireJobRequest;
use App\Http\Resources\EquipmentAssignmentResource;
use App\Http\Resources\HireJobResource;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\HireJob;
use App\Support\HireJobStatusTransition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class HireJobController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $hireJobs = HireJob::query()
            ->with(['customer:id,code,name'])
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('reference', 'like', "%{$search}%")
                        ->orWhere('site_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->integer('customer_id')))
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return HireJobResource::collection($hireJobs);
    }

    public function store(StoreHireJobRequest $request): JsonResponse
    {
        $hireJob = HireJob::query()->create([
            ...$request->validated(),
            'status' => $request->validated('status') ?? HireJobStatus::Draft->value,
            'created_by' => $request->user()->id,
        ]);

        return (new HireJobResource(
            $hireJob->load(['customer', 'creator', 'assignments.equipment', 'assignments.operator', 'statusHistories.changer']),
        ))->response()->setStatusCode(201);
    }

    public function show(HireJob $hireJob): HireJobResource
    {
        return new HireJobResource(
            $hireJob->load(['customer', 'creator', 'assignments.equipment', 'assignments.operator', 'statusHistories.changer']),
        );
    }

    public function update(UpdateHireJobRequest $request, HireJob $hireJob): HireJobResource
    {
        $hireJob->update($request->validated());

        return new HireJobResource(
            $hireJob->fresh()->load(['customer', 'creator', 'assignments.equipment', 'assignments.operator', 'statusHistories.changer']),
        );
    }

    public function destroy(HireJob $hireJob): Response
    {
        $hireJob->delete();

        return response()->noContent();
    }

    public function transition(TransitionHireJobStatusRequest $request, HireJob $hireJob): HireJobResource|JsonResponse
    {
        $to = HireJobStatus::from($request->validated('status'));

        try {
            HireJobStatusTransition::assertCanTransition($hireJob->status, $to);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'status' => [$exception->getMessage()],
            ]);
        }

        $attributes = ['status' => $to];

        if ($to === HireJobStatus::InProgress && $hireJob->actual_start_at === null) {
            $attributes['actual_start_at'] = now();
        }

        if ($to === HireJobStatus::Completed && $hireJob->actual_end_at === null) {
            $attributes['actual_end_at'] = now();
        }

        $hireJob->update($attributes);

        if ($notes = $request->validated('notes')) {
            $hireJob->statusHistories()
                ->latest('created_at')
                ->first()
                ?->update(['notes' => $notes]);
        }

        return new HireJobResource(
            $hireJob->fresh()->load(['customer', 'creator', 'assignments.equipment', 'assignments.operator', 'statusHistories.changer']),
        );
    }

    public function storeAssignment(StoreAssignmentRequest $request, HireJob $hireJob): JsonResponse
    {
        $data = $request->validated();
        $status = AssignmentStatus::from($data['status'] ?? AssignmentStatus::Scheduled->value);

        $assignment = $hireJob->assignments()->create([
            ...$data,
            'status' => $status,
        ]);

        if (in_array($status, [AssignmentStatus::Active, AssignmentStatus::Scheduled], true)) {
            Equipment::query()
                ->whereKey($assignment->equipment_id)
                ->update(['status' => EquipmentStatus::OnHire]);
        }

        return (new EquipmentAssignmentResource(
            $assignment->load(['equipment', 'operator']),
        ))->response()->setStatusCode(201);
    }

    public function destroyAssignment(HireJob $hireJob, EquipmentAssignment $assignment): Response
    {
        abort_unless($assignment->hire_job_id === $hireJob->id, 404);

        $equipmentId = $assignment->equipment_id;
        $assignment->delete();

        $stillAssigned = EquipmentAssignment::query()
            ->where('equipment_id', $equipmentId)
            ->whereIn('status', [AssignmentStatus::Active, AssignmentStatus::Scheduled])
            ->exists();

        if (! $stillAssigned) {
            Equipment::query()
                ->whereKey($equipmentId)
                ->update(['status' => EquipmentStatus::Available]);
        }

        return response()->noContent();
    }
}

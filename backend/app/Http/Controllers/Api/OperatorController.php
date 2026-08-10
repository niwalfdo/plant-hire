<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreOperatorRequest;
use App\Http\Requests\Operator\UpdateOperatorRequest;
use App\Http\Resources\OperatorResource;
use App\Models\Operator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OperatorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $operators = Operator::query()
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(min($request->integer('per_page', 15), 50));

        return OperatorResource::collection($operators);
    }

    public function store(StoreOperatorRequest $request): JsonResponse
    {
        $operator = Operator::query()->create($request->validated());

        return (new OperatorResource($operator))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Operator $operator): OperatorResource
    {
        return new OperatorResource($operator);
    }

    public function update(UpdateOperatorRequest $request, Operator $operator): OperatorResource
    {
        $operator->update($request->validated());

        return new OperatorResource($operator->fresh());
    }

    public function destroy(Operator $operator): Response
    {
        $operator->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReadyController extends Controller
{
    /**
     * Readiness probe for deployment and orchestration.
     * Reports dependency status without exposing infrastructure details.
     */
    public function __invoke(): JsonResponse
    {
        $database = $this->databaseStatus();
        $ready = $database === 'ok';

        return response()->json([
            'status' => $ready ? 'ready' : 'not_ready',
            'service' => 'plant-hire-api',
            'checks' => [
                'database' => $database,
            ],
        ], $ready ? 200 : 503);
    }

    private function databaseStatus(): string
    {
        try {
            DB::connection()->getPdo();

            return 'ok';
        } catch (Throwable) {
            return 'unavailable';
        }
    }
}

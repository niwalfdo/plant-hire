<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Application health status for local development and monitoring probes.
     */
    public function __invoke(): JsonResponse
    {
        $database = $this->databaseStatus();
        $status = $database === 'ok' ? 'ok' : 'degraded';

        return response()->json([
            'status' => $status,
            'service' => 'plant-hire-api',
            'checks' => [
                'database' => $database,
            ],
        ], $status === 'ok' ? 200 : 503);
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

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => config('app.name'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function database(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1 as ok');

            return response()->json([
                'status' => 'ok',
                'connection' => config('database.default'),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    public function redis(): JsonResponse
    {
        try {
            $pong = Redis::connection()->ping();

            return response()->json([
                'status' => 'ok',
                'response' => $pong,
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    public function queue(): JsonResponse
    {
        try {
            $connection = config('queue.default');
            $size = Queue::size();

            return response()->json([
                'status' => 'ok',
                'connection' => $connection,
                'pending_jobs' => $size,
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }
}

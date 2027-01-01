<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PublicStatsService;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

class PublicStatsController extends Controller
{
    public function __invoke(PublicStatsService $stats): JsonResponse
    {
        try {
            $payload = $stats->get();

            if (! is_array($payload) || $payload === []) {
                throw new RuntimeException('The public statistics payload is empty.');
            }

            return response()->json(
                $payload,
                200,
                ['Content-Type' => 'application/json; charset=utf-8'],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(
                [
                    'error' => 'stats_unavailable',
                    'message' => 'Statistics are temporarily unavailable.',
                ],
                500,
                ['Content-Type' => 'application/json; charset=utf-8'],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        }
    }
}

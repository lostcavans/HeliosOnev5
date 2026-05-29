<?php

namespace App\Http\Controllers;

use App\Services\HeliosApi\HeliosApiClient;
use App\Services\HeliosApi\HeliosApiSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ApiIntegrationController extends Controller
{
    public function index(HeliosApiClient $client): View
    {
        $health = null;
        $error = null;

        try {
            $health = $client->health();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        return view('integrations.api', [
            'enabled' => $client->enabled(),
            'baseUrl' => config('helios.api.base_url'),
            'hasKey' => config('helios.api.key') !== '',
            'health' => $health,
            'error' => $error,
        ]);
    }

    public function health(HeliosApiClient $client): JsonResponse
    {
        return response()->json($client->health());
    }

    public function schema(HeliosApiClient $client): JsonResponse
    {
        return response()->json($client->schema());
    }

    public function stats(HeliosApiClient $client): JsonResponse
    {
        return response()->json($client->stats());
    }

    public function table(Request $request, HeliosApiClient $client, string $table): JsonResponse
    {
        return response()->json($client->list($table, $request->query()));
    }

    public function show(HeliosApiClient $client, string $table, int|string $id): JsonResponse
    {
        return response()->json($client->find($table, $id));
    }

    public function dashboard(HeliosApiSyncService $sync): JsonResponse
    {
        return response()->json($sync->dashboardSnapshot());
    }

    public function userHealth(HeliosApiSyncService $sync, int $userId): JsonResponse
    {
        return response()->json($sync->userHealthSnapshot($userId));
    }
}

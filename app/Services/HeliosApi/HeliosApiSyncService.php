<?php

namespace App\Services\HeliosApi;

class HeliosApiSyncService
{
    public function __construct(private readonly HeliosApiClient $client)
    {
    }

    public function dashboardSnapshot(): array
    {
        return [
            'health' => $this->safe(fn () => $this->client->health()),
            'stats' => $this->safe(fn () => $this->client->stats()),
            'active_missions' => $this->safe(fn () => $this->client->list('mision', ['stat_mis' => 1, 'per_page' => 20])),
            'critical_predictions' => $this->safe(fn () => $this->client->list('ai_predictions', ['sort' => '-created_at', 'per_page' => 20])),
        ];
    }

    public function userHealthSnapshot(int $userId): array
    {
        return [
            'user_id' => $userId,
            'bpm' => $this->safe(fn () => $this->client->list('bpm_data', ['filter[id_user]' => $userId, 'sort' => '-timestamp', 'per_page' => 5])),
            'gas' => $this->safe(fn () => $this->client->list('gas_data', ['filter[id_user]' => $userId, 'sort' => '-timestamp', 'per_page' => 5])),
            'gps' => $this->safe(fn () => $this->client->list('gps_data', ['filter[id_user]' => $userId, 'sort' => '-timestamp', 'per_page' => 5])),
            'prediction' => $this->safe(fn () => $this->client->list('ai_predictions', ['filter[id_user]' => $userId, 'sort' => '-created_at', 'per_page' => 5])),
        ];
    }

    private function safe(callable $callback): array
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}

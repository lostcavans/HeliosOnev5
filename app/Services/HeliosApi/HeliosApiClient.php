<?php

namespace App\Services\HeliosApi;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class HeliosApiClient
{
    public function enabled(): bool
    {
        return (bool) config('helios.api.enabled', env('HELIOS_API_ENABLED', false));
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('helios.api.base_url', env('HELIOS_API_BASE_URL', '')), '/');
    }

    public function key(): string
    {
        return (string) config('helios.api.key', env('HELIOS_API_KEY', ''));
    }

    public function health(): array
    {
        return $this->request('get', '/health', [], false);
    }

    public function schema(): array
    {
        return $this->request('get', '/schema');
    }

    public function stats(): array
    {
        return $this->request('get', '/stats');
    }

    public function list(string $table, array $query = []): array
    {
        return $this->request('get', '/' . ltrim($table, '/'), $query);
    }

    public function find(string $table, int|string $id): array
    {
        return $this->request('get', '/' . trim($table, '/') . '/' . $id);
    }

    public function create(string $table, array $payload): array
    {
        return $this->request('post', '/' . ltrim($table, '/'), $payload);
    }

    public function update(string $table, int|string $id, array $payload): array
    {
        return $this->request('patch', '/' . trim($table, '/') . '/' . $id, $payload);
    }

    public function delete(string $table, int|string $id): array
    {
        return $this->request('delete', '/' . trim($table, '/') . '/' . $id);
    }

    private function request(string $method, string $uri, array $data = [], bool $auth = true): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Integração com API desativada.');
        }

        $baseUrl = $this->baseUrl();

        if ($baseUrl === '') {
            throw new RuntimeException('HELIOS_API_BASE_URL não configurada.');
        }

        $timeout = (int) config('helios.api.timeout', env('HELIOS_API_TIMEOUT', 12));
        $connectTimeout = (int) config('helios.api.connect_timeout', env('HELIOS_API_CONNECT_TIMEOUT', 5));
        $verify = filter_var(config('helios.api.verify_ssl', env('HELIOS_API_VERIFY_SSL', true)), FILTER_VALIDATE_BOOLEAN);

        $http = Http::timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->acceptJson()
            ->asJson()
            ->withOptions(['verify' => $verify]);

        if ($auth) {
            $key = $this->key();

            if ($key === '') {
                throw new RuntimeException('HELIOS_API_KEY não configurada.');
            }

            $http = $http->withHeaders(['X-API-Key' => $key]);
        }

        $url = $baseUrl . '/' . ltrim($uri, '/');

        $response = in_array(strtolower($method), ['get', 'delete'], true)
            ? $http->{$method}($url, $data)
            : $http->{$method}($url, $data);

        if (! $response->successful()) {
            throw new RuntimeException('Erro API Helios: HTTP ' . $response->status() . ' - ' . $response->body());
        }

        return $response->json() ?? [];
    }
}

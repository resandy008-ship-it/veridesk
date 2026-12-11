<?php

namespace App\Agent;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** HTTP client for the University Registrar API (a separate service, see registrar-api/). */
class Registrar
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.registrar.url'))
            ->withHeaders(['X-Api-Key' => config('services.registrar.key')])
            ->acceptJson()
            ->timeout(8);
    }

    /** The record, or null when the registry has no graduate with this number. */
    public function lookup(string $country, string $number): ?array
    {
        $response = $this->call(fn () => $this->http()->get('/records/'.rawurlencode(strtoupper($country)).'/'.rawurlencode($number)));

        return $response->status() === 404 ? null : $response->json('record');
    }

    public function search(string $country, string $name): array
    {
        return $this->call(fn () => $this->http()->get('/search', ['country' => strtoupper($country), 'name' => $name]))->json('candidates') ?? [];
    }

    /** @return int|null unix time when the simulated outage ends, null when the registry is up */
    public function setOutage(bool $on, int $minutes = 5): ?int
    {
        return $this->call(fn () => $this->http()->post('/outage', ['on' => $on, 'minutes' => $minutes]))->json('until');
    }

    public function outageUntil(): ?int
    {
        return $this->call(fn () => $this->http()->get('/outage'))->json('until');
    }

    private function call(callable $request)
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new RegistryUnavailable('The registrar did not answer in time.');
        }

        if ($response->status() === 404 || $response->successful()) {
            return $response;
        }

        throw new RegistryUnavailable($response->status() === 503
            ? 'The registrar is down for maintenance.'
            : "The registrar answered with an error (HTTP {$response->status()}).");
    }
}

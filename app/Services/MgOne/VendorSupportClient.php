<?php

namespace App\Services\MgOne;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class VendorSupportClient
{
    protected ?bool $usesCentralWorkspace = null;

    public function vendorSiteUrl(): string
    {
        return rtrim((string) config('mgone.vendor_url'), '/') ?: 'https://madhumaglobal.com';
    }

    public function portalLoginUrl(): string
    {
        return $this->vendorSiteUrl().($this->usesCentralWorkspace() ? '/login' : '/portal/login');
    }

    public function portalTicketsUrl(): string
    {
        return $this->vendorSiteUrl().($this->usesCentralWorkspace() ? '/central/tickets' : '/portal/tickets');
    }

    /**
     * Live madhumaglobal.com currently serves the customer workspace at /portal.
     * After MG One is updated, /central is available and /login is the customer sign-in.
     */
    public function usesCentralWorkspace(): bool
    {
        if ($this->usesCentralWorkspace !== null) {
            return $this->usesCentralWorkspace;
        }

        if (app()->runningUnitTests() && ! config('mgone.detect_browser_urls')) {
            return $this->usesCentralWorkspace = true;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->withoutRedirecting()
                ->get($this->vendorSiteUrl().'/central');

            return $this->usesCentralWorkspace = $response->status() !== 404;
        } catch (ConnectionException) {
            return $this->usesCentralWorkspace = true;
        }
    }

    public function connectUrl(string $returnUrl, string $state, string $siteName): string
    {
        return $this->vendorSiteUrl().'/central/connect?'.http_build_query([
            'return' => $returnUrl,
            'state' => $state,
            'site' => $siteName,
            'product' => config('mgone.product_code'),
        ]);
    }

    public function portalApiReady(): bool
    {
        try {
            $this->request('GET', '/portal/tickets');

            return true;
        } catch (VendorSupportException $e) {
            return $e->httpStatus() === 401;
        }
    }

    /**
     * @return array{token: string, user: array{id: string, name: string, email: string|null}}
     */
    public function login(string $email, string $password, string $deviceName = 'MGV Commerce'): array
    {
        return $this->sessionFromPayload($this->request('POST', '/portal/login', [
            'email' => $email,
            'password' => $password,
            'device_name' => $deviceName,
        ]));
    }

    /**
     * @return array{token: string, user: array{id: string, name: string, email: string|null}}
     */
    public function exchangeConnectCode(string $code, string $deviceName = 'MGV Commerce'): array
    {
        return $this->sessionFromPayload($this->request('POST', '/portal/connect', [
            'code' => $code,
            'device_name' => $deviceName,
        ]));
    }

    public function logout(string $token): void
    {
        try {
            $this->request('POST', '/portal/logout', [], $token);
        } catch (VendorSupportException $e) {
            if (! $e->isUnauthorized()) {
                throw $e;
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tickets(string $token): array
    {
        $payload = $this->request('GET', '/portal/tickets', [], $token);
        $rows = $payload['data'] ?? [];

        if (! is_array($rows)) {
            throw new VendorSupportException('The support service returned an unexpected ticket list.');
        }

        return array_values(array_filter($rows, fn ($row): bool => is_array($row)));
    }

    /**
     * @return array<string, mixed>
     */
    public function ticket(string $token, string $ticketId): array
    {
        $payload = $this->request('GET', '/portal/tickets/'.rawurlencode($ticketId), [], $token);
        $ticket = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        if (! is_array($ticket) || ($ticket['id'] ?? '') === '') {
            throw new VendorSupportException('That ticket could not be loaded.');
        }

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createTicket(string $token, array $data): array
    {
        $payload = $this->request('POST', '/portal/tickets', $data, $token);
        $ticket = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        if (! is_array($ticket) || ($ticket['id'] ?? '') === '') {
            throw new VendorSupportException('The ticket was created, but the support service did not return it.');
        }

        return $ticket;
    }

    /**
     * @return array<string, mixed>
     */
    public function reply(string $token, string $ticketId, string $body): array
    {
        $payload = $this->request('POST', '/portal/tickets/'.rawurlencode($ticketId).'/reply', [
            'body' => $body,
        ], $token);
        $ticket = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        if (! is_array($ticket) || ($ticket['id'] ?? '') === '') {
            throw new VendorSupportException('The reply was sent, but the ticket could not be reloaded.');
        }

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{token: string, user: array{id: string, name: string, email: string|null}}
     */
    protected function sessionFromPayload(array $payload): array
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $token = isset($data['token']) && is_string($data['token']) ? $data['token'] : '';
        $user = is_array($data['user'] ?? null) ? $data['user'] : [];

        if ($token === '') {
            throw new VendorSupportException('The support service did not return a sign-in token.');
        }

        return [
            'token' => $token,
            'user' => [
                'id' => isset($user['id']) && is_string($user['id']) ? $user['id'] : '',
                'name' => isset($user['name']) && is_string($user['name']) ? $user['name'] : 'Support account',
                'email' => isset($user['email']) && is_string($user['email']) ? $user['email'] : null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function request(string $method, string $path, array $body = [], ?string $token = null): array
    {
        $base = rtrim((string) config('mgone.api_url'), '/');

        if ($base === '') {
            throw new VendorSupportException('The support API URL is not configured.');
        }

        try {
            $pending = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout((int) config('mgone.timeout', 15))
                ->withHeaders(['User-Agent' => 'MGV-Commerce-Support']);

            if ($token) {
                $pending = $pending->withToken($token);
            }

            $response = $method === 'GET'
                ? $pending->get($base.'/'.ltrim($path, '/'))
                : $pending->send($method, $base.'/'.ltrim($path, '/'), ['json' => $body]);
        } catch (ConnectionException $e) {
            throw new VendorSupportException('The support service could not be reached. Please try again.', 0, $e);
        }

        $decoded = $response->json();

        if ($response->status() >= 400) {
            throw new VendorSupportException($this->errorMessage($decoded, $response->status()), $response->status());
        }

        if (! is_array($decoded)) {
            throw new VendorSupportException('The support service returned an invalid response.', $response->status());
        }

        return $decoded;
    }

    protected function errorMessage(mixed $decoded, int $status): string
    {
        if (is_array($decoded)) {
            $error = $decoded['error'] ?? null;
            if (is_array($error) && isset($error['message']) && is_string($error['message']) && $error['message'] !== '') {
                $details = $error['details']['errors'] ?? null;
                if (is_array($details)) {
                    foreach ($details as $messages) {
                        if (is_array($messages) && isset($messages[0]) && is_string($messages[0]) && $messages[0] !== '') {
                            return $messages[0];
                        }
                    }
                }

                return $error['message'];
            }
        }

        return match ($status) {
            401 => 'Sign in with your support account to continue.',
            404 => 'Support account tickets are not available from this site yet.',
            429 => 'Too many attempts. Please try again later.',
            default => 'The support request failed ('.$status.').',
        };
    }
}

<?php

namespace App\Services\MgOne;

class VendorSupportAccount
{
    public const SESSION_TOKEN = 'mgone.portal_token';

    public const SESSION_USER = 'mgone.portal_user';

    public const SESSION_STATE = 'mgone.connect_state';

    public function __construct(
        protected VendorSupportClient $client,
    ) {}

    public function isConnected(): bool
    {
        return $this->token() !== '';
    }

    public function token(): string
    {
        $token = session(self::SESSION_TOKEN);

        return is_string($token) ? $token : '';
    }

    /**
     * @return array{id: string, name: string, email: string|null}|null
     */
    public function user(): ?array
    {
        $user = session(self::SESSION_USER);

        return is_array($user) ? $user : null;
    }

    public function login(string $email, string $password): void
    {
        $session = $this->client->login($email, $password);
        session([
            self::SESSION_TOKEN => $session['token'],
            self::SESSION_USER => $session['user'],
        ]);
    }

    public function startConnect(): string
    {
        $state = bin2hex(random_bytes(16));
        session([self::SESSION_STATE => $state]);

        return $this->client->connectUrl(
            route('admin.support.callback'),
            $state,
            (string) config('mgv.store.name', config('mgv.name', 'MGV Commerce')),
        );
    }

    public function completeConnect(string $code, string $state): void
    {
        $expected = (string) session(self::SESSION_STATE);
        session()->forget(self::SESSION_STATE);

        if ($expected === '' || ! hash_equals($expected, $state)) {
            throw new VendorSupportException('This sign-in request expired. Please connect your support account again.');
        }

        $session = $this->client->exchangeConnectCode($code);
        session([
            self::SESSION_TOKEN => $session['token'],
            self::SESSION_USER => $session['user'],
        ]);
    }

    public function disconnect(): void
    {
        $token = $this->token();

        if ($token !== '') {
            try {
                $this->client->logout($token);
            } catch (VendorSupportException) {
                // Local sign-out still succeeds if the remote token is already gone.
            }
        }

        session()->forget([self::SESSION_TOKEN, self::SESSION_USER, self::SESSION_STATE]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tickets(): array
    {
        return $this->withToken(fn (string $token): array => $this->client->tickets($token));
    }

    /**
     * @return array<string, mixed>
     */
    public function ticket(string $ticketId): array
    {
        return $this->withToken(fn (string $token): array => $this->client->ticket($token, $ticketId));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createTicket(array $data): array
    {
        return $this->withToken(fn (string $token): array => $this->client->createTicket($token, $data));
    }

    /**
     * @return array<string, mixed>
     */
    public function reply(string $ticketId, string $body): array
    {
        return $this->withToken(fn (string $token): array => $this->client->reply($token, $ticketId, $body));
    }

    /**
     * @template T
     *
     * @param  callable(string): T  $callback
     * @return T
     */
    protected function withToken(callable $callback): mixed
    {
        $token = $this->token();

        if ($token === '') {
            throw new VendorSupportException('Sign in with your support account to continue.', 401);
        }

        try {
            return $callback($token);
        } catch (VendorSupportException $e) {
            if ($e->isUnauthorized()) {
                session()->forget([self::SESSION_TOKEN, self::SESSION_USER]);
            }

            throw $e;
        }
    }
}

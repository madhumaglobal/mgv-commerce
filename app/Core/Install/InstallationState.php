<?php

namespace App\Core\Install;

use Illuminate\Contracts\Session\Session;

/**
 * Secure, session-backed installer progress. Database credentials are stored
 * only in the encrypted session and never returned to views/JSON responses.
 */
class InstallationState
{
    private const SESSION_KEY = 'mgv.install.state';

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        /** @var array<string, mixed> $state */
        $state = $this->session->get(self::SESSION_KEY, []);

        return is_array($state) ? $state : [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    public function put(string $key, mixed $value): void
    {
        $state = $this->all();
        data_set($state, $key, $value);
        $this->session->put(self::SESSION_KEY, $state);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function merge(array $values): void
    {
        $this->session->put(self::SESSION_KEY, array_replace_recursive($this->all(), $values));
    }

    public function currentStep(): string
    {
        return (string) $this->get('current_step', InstallSteps::WELCOME);
    }

    public function setStep(string $step): void
    {
        $this->put('current_step', $step);
    }

    public function markCompleted(string $step): void
    {
        $completed = $this->get('completed', []);
        $completed = is_array($completed) ? $completed : [];
        $completed[$step] = true;
        $this->put('completed', $completed);
    }

    public function isCompleted(string $step): bool
    {
        return (bool) $this->get("completed.{$step}", false);
    }

    public function canAccess(string $step): bool
    {
        if ($step === InstallSteps::WELCOME) {
            return true;
        }

        $previous = InstallSteps::previous($step);

        return $previous !== null && $this->isCompleted($previous);
    }

    /**
     * Safe snapshot for views/API — excludes secrets.
     *
     * @return array<string, mixed>
     */
    public function publicSnapshot(): array
    {
        $state = $this->all();

        unset(
            $state['database']['password'],
            $state['database']['username'],
        );

        if (isset($state['database']) && is_array($state['database'])) {
            $state['database']['password_set'] = filled($this->get('database.password'));
            $state['database']['username_set'] = filled($this->get('database.username'));
        }

        return $state;
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }
}

<?php

namespace App\Core\Configuration;

class StoreConfiguration
{
    public function __construct(
        private readonly ConfigurationManager $configuration,
    ) {}

    public function name(): string
    {
        return (string) $this->configuration->get('store.name', 'MGV Store');
    }

    public function email(): string
    {
        return (string) $this->configuration->get('store.email', 'store@example.com');
    }

    public function currency(): string
    {
        return (string) $this->configuration->get('store.currency', 'USD');
    }

    public function currencySymbol(): string
    {
        return (string) $this->configuration->get('store.currency_symbol', '$');
    }

    public function locale(): string
    {
        return (string) $this->configuration->get('store.locale', 'en');
    }

    public function timezone(): string
    {
        return (string) $this->configuration->get('store.timezone', 'UTC');
    }

    public function country(): string
    {
        return (string) $this->configuration->get('store.country', 'US');
    }

    public function url(): string
    {
        return (string) $this->configuration->get('store.url', config('app.url'));
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name(),
            'email' => $this->email(),
            'currency' => $this->currency(),
            'currency_symbol' => $this->currencySymbol(),
            'locale' => $this->locale(),
            'timezone' => $this->timezone(),
            'country' => $this->country(),
            'url' => $this->url(),
        ];
    }

    public function set(string $key, mixed $value): void
    {
        $this->configuration->set('store.'.$key, $value);
    }
}

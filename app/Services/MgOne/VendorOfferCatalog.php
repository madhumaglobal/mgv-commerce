<?php

namespace App\Services\MgOne;

class VendorOfferCatalog
{
    public function __construct(
        protected VendorSupportClient $client,
    ) {}

    /**
     * @return array{name: string, services_url: string, product_url: string, pro_url: string, login_url: string, tickets_url: string}
     */
    public function vendor(): array
    {
        $base = $this->client->vendorSiteUrl();
        $product = (string) config('mgone.product_code', 'mgv-commerce');

        return [
            'name' => (string) config('mgone.vendor_name', 'Madhuma Global'),
            'services_url' => $base.'/services',
            'product_url' => $base.'/products/'.$product,
            'pro_url' => $base.'/products/'.$product,
            'login_url' => $this->client->portalLoginUrl(),
            'tickets_url' => $this->client->portalTicketsUrl(),
        ];
    }

    /**
     * Whether a displayed name refers to the vendor, so the vendor icon can stand in for it.
     */
    public static function isVendorName(mixed $name): bool
    {
        if (! is_string($name) || trim($name) === '') {
            return false;
        }

        $normalized = strtolower(trim($name));

        return str_starts_with($normalized, 'madhuma global')
            || in_array($normalized, array_map(strtolower(...), [(string) config('mgv.vendor'), (string) config('mgone.vendor_name')]), true);
    }

    /**
     * @return list<array{slug: string, name: string, summary: string, action: string, href: string, icon: string}>
     */
    public function planRequests(): array
    {
        $vendor = $this->vendor();

        return [
            [
                'slug' => 'upgrade-pro',
                'name' => 'Upgrade to Pro',
                'summary' => 'Ask for the annual Pro license for this MGV Commerce site. Price is quoted.',
                'action' => 'Upgrade',
                'href' => $vendor['pro_url'],
                'icon' => 'award',
            ],
            [
                'slug' => 'managed-setup',
                'name' => 'Request Setup',
                'summary' => 'Ask for Managed Cloud or done-for-you setup of this store.',
                'action' => 'Request',
                'href' => '',
                'icon' => 'cloud',
            ],
            [
                'slug' => 'custom-quote',
                'name' => 'Request Quote',
                'summary' => 'Ask for a custom quote for work beyond Pro and setup.',
                'action' => 'Request',
                'href' => '',
                'icon' => 'quote',
            ],
        ];
    }

    /**
     * @return list<array{slug: string, name: string, summary: string}>
     */
    public function services(): array
    {
        return [
            [
                'slug' => 'managed-setup',
                'name' => 'Request Setup',
                'summary' => 'Managed Cloud or done-for-you setup of this MGV Commerce store.',
            ],
            [
                'slug' => 'custom-quote',
                'name' => 'Request Quote',
                'summary' => 'A custom quote for work beyond the Pro license and setup.',
            ],
            [
                'slug' => 'commerce-setup',
                'name' => 'MGV Commerce setup',
                'summary' => 'Help installing, configuring, or hosting this store.',
            ],
            [
                'slug' => 'custom-apps',
                'name' => 'Custom Apps',
                'summary' => 'A custom app for this store: extra features, integrations, or workflows.',
            ],
            [
                'slug' => 'custom-themes',
                'name' => 'Custom Themes',
                'summary' => 'A custom look for the storefront and checkout.',
            ],
            [
                'slug' => 'ai-chatbots',
                'name' => 'AI chatbots and agents',
                'summary' => 'An assistant on your website or WhatsApp that answers approved FAQs and captures leads.',
            ],
            [
                'slug' => 'workflow-automation',
                'name' => 'AI workflow automation',
                'summary' => 'Connect the tools you already use and automate everyday follow-up.',
            ],
            [
                'slug' => 'websites',
                'name' => 'Websites and landing pages',
                'summary' => 'A compact company website or campaign page, with accounts in your name.',
            ],
            [
                'slug' => 'software',
                'name' => 'Software and web apps',
                'summary' => 'Custom web applications, dashboards, APIs, and internal tools.',
            ],
        ];
    }

    /**
     * @return array{slug: string, name: string, summary: string}|null
     */
    public function findService(string $slug): ?array
    {
        foreach ($this->services() as $service) {
            if ($service['slug'] === $slug) {
                return $service;
            }
        }

        return null;
    }
}

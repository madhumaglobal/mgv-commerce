<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Support\Str;

/**
 * Configurable order number formatting.
 *
 * Tokens in `order_number_format`:
 * - {prefix}  store prefix (order_number_prefix)
 * - {date}    Ymd
 * - {ymd}     ymd
 * - {seq}     zero-padded daily sequence (order_number_sequence_padding, default 4)
 * - {rand}    random uppercase alphanumeric (order_number_random_length, default 6)
 * - {ulid}    ULID
 */
class OrderNumberGenerator
{
    public function next(): string
    {
        $settings = $this->settings();
        $format = (string) ($settings['order_number_format'] ?? '{prefix}{ymd}-{rand}');

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $number = $this->render($format, $settings, $attempt);

            if (! Order::query()->where('number', $number)->exists()) {
                return $number;
            }
        }

        $prefix = $this->prefix($settings);

        return $prefix.Str::upper((string) Str::ulid());
    }

    public function nextInvoiceNumber(Order $order): string
    {
        $settings = $this->settings();
        $prefix = (string) ($settings['invoice_number_prefix'] ?? 'INV-');
        $format = (string) ($settings['invoice_number_format'] ?? '{prefix}{ymd}-{rand}');

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $number = $this->render($format, array_merge($settings, [
                'order_number_prefix' => $prefix !== '' ? $prefix : 'INV-',
            ]), $attempt);

            if (! Order::query()->where('invoice_number', $number)->exists()) {
                return $number;
            }
        }

        return ($prefix !== '' ? $prefix : 'INV-').Str::upper((string) Str::ulid());
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function render(string $format, array $settings, int $attempt): string
    {
        $prefix = $this->prefix($settings);
        $randLength = max(4, (int) ($settings['order_number_random_length'] ?? 6));
        $seqPadding = max(1, (int) ($settings['order_number_sequence_padding'] ?? 4));
        $sequence = (string) (Order::query()->whereDate('created_at', today())->count() + 1 + $attempt);

        $replacements = [
            '{prefix}' => $prefix,
            '{date}' => now()->format('Ymd'),
            '{ymd}' => now()->format('ymd'),
            '{seq}' => str_pad($sequence, $seqPadding, '0', STR_PAD_LEFT),
            '{rand}' => Str::upper(Str::random($randLength)),
            '{ulid}' => Str::upper((string) Str::ulid()),
        ];

        $rendered = str_replace(array_keys($replacements), array_values($replacements), $format);

        return $rendered !== '' ? $rendered : $prefix.Str::upper(Str::random(8));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function prefix(array $settings): string
    {
        $prefix = (string) ($settings['order_number_prefix'] ?? 'MGV-');

        return $prefix !== '' ? $prefix : 'MGV-';
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        try {
            return app(StoreSettingsContract::class)->current()->orders ?? [];
        } catch (\Throwable) {
            return [];
        }
    }
}

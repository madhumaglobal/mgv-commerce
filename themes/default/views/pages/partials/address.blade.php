@if (is_array($address ?? null))
{{ $address['name'] ?? '' }}
{{ $address['line1'] ?? '' }}
@if (! empty($address['line2']))
{{ $address['line2'] }}
@endif
{{ trim(($address['city'] ?? '').', '.($address['state'] ?? '').' '.($address['postal_code'] ?? '')) }}
{{ $address['country_code'] ?? '' }}
@endif

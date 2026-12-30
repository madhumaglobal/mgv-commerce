@props(['amount' => null])
{{ \App\Core\Support\Money::format($amount) }}

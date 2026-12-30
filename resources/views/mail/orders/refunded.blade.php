<x-mail::message>
# Refund issued

A refund of **{{ $order->currency }} {{ \App\Core\Support\Money::format($amount) }}** was issued for order **{{ $order->number }}**.

@if ($reason)
**Reason:** {{ $reason }}
@endif

**Payment status:** {{ $order->payment_status->label() }}  
**Order status:** {{ $order->status->label() }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

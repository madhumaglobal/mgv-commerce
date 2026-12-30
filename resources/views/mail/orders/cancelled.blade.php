<x-mail::message>
# Order cancelled

Order **{{ $order->number }}** has been cancelled.

@if ($reason)
**Reason:** {{ $reason }}
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

<x-mail::message>
# Order status update

Order **{{ $order->number }}** is now **{{ $order->status->label() }}**.

**Payment:** {{ $order->payment_status->label() }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

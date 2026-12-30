<x-mail::message>
# Order received

Thanks{{ $order->customer_name ? ', '.$order->customer_name : '' }}. We received order **{{ $order->number }}**.

**Total:** {{ $order->currency }} {{ \App\Core\Support\Money::format($order->grand_total) }}  
**Status:** {{ $order->status->label() }}  
**Payment:** {{ $order->payment_status->label() }}

@if ($order->items->isNotEmpty())
## Items
@foreach ($order->items as $item)
- {{ $item->name }} × {{ $item->formattedQuantity() }} — {{ $order->currency }} {{ \App\Core\Support\Money::format($item->line_total) }}
@endforeach
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

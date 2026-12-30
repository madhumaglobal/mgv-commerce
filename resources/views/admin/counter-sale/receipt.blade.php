@php
    $money = fn (string $amount) => $store->currencySymbol.\App\Core\Support\Money::format($amount);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $order->number }}</title>
    <style>
        body { margin: 1.5rem auto; background: #fff; }
        [data-receipt] { font-family: ui-sans-serif, system-ui, sans-serif; color: #111; max-width: 80mm; margin: 0 auto; padding: 1rem .75rem; font-size: 13px; background: #fff; }
        h1 { font-size: 1.1rem; margin: 0; text-align: center; }
        .center { text-align: center; margin: .25rem 0; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; margin: .75rem 0; border-block: 1px dashed #999; }
        td { padding: .3rem 0; vertical-align: top; }
        td:last-child { text-align: right; white-space: nowrap; padding-left: .5rem; }
        .row { overflow: hidden; margin: .2rem 0; }
        .row span:last-child { float: right; }
        .total { font-size: 1.1rem; font-weight: 700; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; margin-bottom: 1.25rem; }
        .actions[hidden] { display: none; }
        .actions a, .actions button { border: 1px solid #cbd5e1; border-radius: .5rem; background: #fff; color: #0f172a; font: inherit; font-weight: 600; padding: .5rem .85rem; text-decoration: none; cursor: pointer; }
        .actions .primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        @if (session('status'))
            <p class="center" role="status"><strong>{{ session('status') }}</strong></p>
        @endif
        <div class="actions">
            <a class="primary" href="{{ route('admin.counter-sale.create') }}">New sale</a>
            <button type="button" onclick="window.print()">Print receipt</button>
            <button type="button" data-receipt-download>Download</button>
            <button type="button" data-receipt-share>Share</button>
            <a href="{{ route('admin.orders.show', $order) }}">View order</a>
        </div>
        <div class="actions" data-receipt-share-fallback hidden>
            <button type="button" data-receipt-copy-image>Copy image</button>
            <button type="button" data-receipt-download>Download image</button>
        </div>
        <p class="center muted" data-receipt-share-status hidden></p>
    </div>

    <article data-receipt>
        <h1>{{ $store->name }}</h1>
        @if ($store->addressLine1)
            <p class="center muted">{{ collect([$store->addressLine1, $store->addressLine2, $store->city, $store->postalCode])->filter()->implode(', ') }}</p>
        @endif
        @if ($store->contactPhone)
            <p class="center muted">{{ $store->contactPhone }}</p>
        @endif
        <p class="center muted">{{ $order->number }} · {{ $order->placed_at->timezone($store->timezone)->format($store->dateFormat.' H:i') }}</p>
        <p class="center">{{ $order->customer_name }}{{ $order->phone ? ' · '.$order->phone : '' }}</p>

        <table>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        {{ $item->name }}{{ $item->variant_name && $item->variant_name !== $item->name ? ' — '.$item->variant_name : '' }}<br>
                        <span class="muted">{{ $item->formattedQuantity() }} × {{ $money($item->unit_price) }}</span>
                    </td>
                    <td>{{ $money($item->line_total) }}</td>
                </tr>
            @endforeach
        </table>

        <div class="row"><span>Subtotal</span><span>{{ $money($order->subtotal) }}</span></div>
        @if ((float) $order->discount_total > 0)
            <div class="row"><span>Discount</span><span>−{{ $money($order->discount_total) }}</span></div>
        @endif
        @if ((float) $order->snapshottedTaxTotal() > 0)
            <div class="row"><span>{{ $order->tax_breakdown['label'] ?? 'Tax' }}{{ $order->prices_include_tax ? ' (included)' : '' }}</span><span>{{ $money($order->snapshottedTaxTotal()) }}</span></div>
        @endif
        <div class="row total"><span>Total</span><span>{{ $money($order->grand_total) }}</span></div>
        <div class="row"><span>Paid by</span><span>{{ $order->payment_method->label() }}</span></div>
        <p class="center muted">Thank you!</p>
    </article>

    <script type="application/json" data-receipt-share-payload>@json($sharePayload)</script>
    <script>
        (() => {
            const downloadButtons = document.querySelectorAll('[data-receipt-download]');
            const shareButton = document.querySelector('[data-receipt-share]');
            const fallback = document.querySelector('[data-receipt-share-fallback]');
            const copyButton = document.querySelector('[data-receipt-copy-image]');
            const status = document.querySelector('[data-receipt-share-status]');
            const payload = JSON.parse(document.querySelector('[data-receipt-share-payload]')?.textContent || '{}');
            let imageBlob = null;

            const showStatus = (message) => {
                if (! status) {
                    return;
                }

                status.hidden = ! message;
                status.textContent = message || '';
            };

            const captureReceiptImage = async () => {
                if (imageBlob) {
                    return imageBlob;
                }

                const receipt = document.querySelector('[data-receipt]');
                const clone = receipt.cloneNode(true);
                clone.setAttribute('xmlns', 'http://www.w3.org/1999/xhtml');

                const width = Math.ceil(receipt.getBoundingClientRect().width);
                const height = Math.ceil(receipt.getBoundingClientRect().height);
                const scale = Math.max(window.devicePixelRatio || 1, 2);
                const styles = (document.querySelector('style')?.textContent || '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;');
                const markup = new XMLSerializer().serializeToString(clone);
                const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><foreignObject width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml"><style>${styles}</style>${markup}</div></foreignObject></svg>`;
                const image = new Image();

                image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
                await image.decode();

                const canvas = document.createElement('canvas');
                canvas.width = width * scale;
                canvas.height = height * scale;
                const context = canvas.getContext('2d');
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.scale(scale, scale);
                context.drawImage(image, 0, 0, width, height);

                imageBlob = await new Promise((resolve, reject) => {
                    canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error('Could not create the receipt image.')), 'image/png');
                });

                return imageBlob;
            };

            const downloadImage = async () => {
                const blob = await captureReceiptImage();
                const link = document.createElement('a');
                const url = URL.createObjectURL(blob);
                link.href = url;
                link.download = payload.filename;
                link.click();
                URL.revokeObjectURL(url);
            };

            downloadButtons.forEach((button) => {
                button.addEventListener('click', async () => {
                    showStatus('');

                    try {
                        await downloadImage();
                        showStatus('Receipt image downloaded.');
                    } catch (error) {
                        showStatus('The receipt image could not be downloaded.');
                    }
                });
            });

            shareButton?.addEventListener('click', async () => {
                showStatus('');

                try {
                    const blob = await captureReceiptImage();
                    const file = new File([blob], payload.filename, { type: 'image/png' });

                    if (typeof navigator.share === 'function') {
                        const shareData = { title: payload.title, files: [file] };

                        if (! navigator.canShare || navigator.canShare(shareData)) {
                            await navigator.share(shareData);
                            return;
                        }
                    }
                } catch (error) {
                    if (error?.name === 'AbortError') {
                        return;
                    }
                }

                fallback?.removeAttribute('hidden');
                showStatus('Copy or download the receipt image to share it.');
            });

            copyButton?.addEventListener('click', async () => {
                try {
                    const blob = await captureReceiptImage();
                    await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                    showStatus('Receipt image copied. Paste it to share.');
                } catch (error) {
                    showStatus('Download the receipt image to share it.');
                }
            });
        })();
    </script>
</body>
</html>

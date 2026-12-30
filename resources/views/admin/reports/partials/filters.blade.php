@php
    $period = $period ?? ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString(), 'granularity' => 'day'];
    $export = $export ?? null;
@endphp
<x-admin.card class="mb-6">
    <form method="get" class="flex flex-wrap items-end gap-3">
        <x-admin.input label="From" name="from" type="date" :value="$period['from']" required />
        <x-admin.input label="To" name="to" type="date" :value="$period['to']" required />
        <div>
            <label class="mb-1 block text-sm font-medium" for="granularity">Summary</label>
            <select id="granularity" name="granularity" class="admin-input">
                <option value="day" @selected(($period['granularity'] ?? '') === 'day')>Daily</option>
                <option value="week" @selected(($period['granularity'] ?? '') === 'week')>Weekly</option>
                <option value="month" @selected(($period['granularity'] ?? '') === 'month')>Monthly</option>
            </select>
        </div>
        <x-admin.button type="submit">Apply</x-admin.button>
        @if ($export)
            <x-admin.button variant="secondary" href="{{ route('admin.reports.export', ['report' => $export, 'from' => $period['from'], 'to' => $period['to'], 'granularity' => $period['granularity']]) }}">Export CSV</x-admin.button>
        @endif
    </form>
    <p class="mt-3 text-xs text-mgv-muted">
        Gross sales exclude cancelled orders. Refunds are subtracted for net revenue. Partial refunds on completed orders are included in refunds.
    </p>
</x-admin.card>

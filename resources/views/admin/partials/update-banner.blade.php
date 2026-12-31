@php
    try {
        $availableUpdate = app(\App\Services\MgOne\UpdateCheck::class)->available();
        $installedVersion = app(\App\Core\Version\ApplicationVersion::class)->current();
    } catch (\Throwable) {
        $availableUpdate = null;
        $installedVersion = null;
    }
@endphp

@if (is_array($availableUpdate))
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950" role="status">
        <p class="m-0 text-sm font-medium">
            MGV Commerce {{ $availableUpdate['version'] }} is available. This store is currently on version {{ $installedVersion }}.
        </p>
        <a href="{{ route('admin.updates.index') }}" class="admin-btn-primary">Review update</a>
    </div>
@endif

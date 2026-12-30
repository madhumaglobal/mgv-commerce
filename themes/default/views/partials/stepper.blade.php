<div class="sf-stepper inline-flex h-12 items-center rounded-sf border border-sf-line bg-sf-panel {{ $stepperClass ?? '' }}" data-stepper>
    <button type="button" class="flex h-full w-10 cursor-pointer items-center justify-center text-sf-muted hover:text-sf-ink" data-step="-1" aria-label="Decrease quantity">@include('theme::partials.icon', ['icon' => 'minus', 'size' => 'size-4'])</button>
    <input id="{{ $stepperId }}" type="number" name="quantity" value="{{ $stepperValue }}" min="{{ $stepperMin }}" step="{{ $stepperStep }}" max="999" inputmode="decimal" class="h-full w-14 bg-transparent text-center text-base font-medium outline-none sm:text-sm" aria-label="Quantity">
    <button type="button" class="flex h-full w-10 cursor-pointer items-center justify-center text-sf-muted hover:text-sf-ink" data-step="1" aria-label="Increase quantity">@include('theme::partials.icon', ['icon' => 'plus', 'size' => 'size-4'])</button>
</div>

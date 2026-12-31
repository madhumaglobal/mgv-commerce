<ul class="flex items-center gap-1 text-sm font-medium">
    @foreach ($headerLinks as $item)
        @if ($item['dropdown'] && $headerCategories->isNotEmpty())
            <li class="group relative" data-dropdown>
                <div class="flex items-center">
                    <a href="{{ $item['url'] }}" @class(['rounded-sf py-2 pl-3 pr-1 transition hover:text-sf-accent', 'text-sf-accent' => $item['current']]) @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['label'] }}</a>
                    <button type="button" class="cursor-pointer rounded-sf p-1.5 hover:text-sf-accent" data-dropdown-toggle aria-expanded="false" aria-controls="category-menu" aria-label="Show categories">
                        @include('theme::partials.icon', ['icon' => 'down', 'size' => 'size-3.5'])
                    </button>
                </div>
                <div id="category-menu" class="absolute top-full left-0 z-50 hidden pt-2 group-focus-within:block group-hover:block group-data-open:block group-data-closed:hidden!" data-dropdown-panel>
                    <div class="grid max-h-[65vh] w-[min(36rem,90vw)] grid-cols-2 gap-x-6 gap-y-4 overflow-y-auto rounded-sf-lg border border-sf-line bg-sf-panel p-5 text-sf-ink shadow-xl">
                        @foreach ($headerCategories as $headerCategory)
                            <div>
                                <a href="{{ route('storefront.categories.show', $headerCategory->slug) }}" class="font-semibold hover:text-sf-accent">{{ $headerCategory->name }}</a>
                                @if ($headerCategory->children->isNotEmpty())
                                    <ul class="mt-1.5 flex flex-col gap-1 font-normal">
                                        @foreach ($headerCategory->children->take(4) as $headerChild)
                                            <li><a href="{{ route('storefront.categories.show', $headerChild->slug) }}" class="text-sf-muted hover:text-sf-accent">{{ $headerChild->name }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </li>
        @else
            <li>
                <a href="{{ $item['url'] }}" @class(['rounded-sf px-3 py-2 transition hover:text-sf-accent', 'text-sf-accent' => $item['current']]) @if ($item['current']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['label'] }}</a>
            </li>
        @endif
    @endforeach
</ul>

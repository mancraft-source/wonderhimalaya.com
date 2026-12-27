{{-- Links inside the mobile drawer. Items with children fold open, to any depth the menu allows. --}}
<ul class="{{ $level === 1 ? 'pb-4' : 'mb-2 border-l border-stone-300 pl-4' }}">
    @foreach ($items as $item)
        <li>
            @if ($item['children'])
                <div x-data="{ on: false }">
                    <button type="button" class="flex min-h-11 w-full items-center justify-between gap-3 py-2 text-left text-base font-semibold text-navy-800" x-on:click="on = ! on" x-bind:aria-expanded="on">
                        <span>{{ $item['label'] }}@if ($item['meta'])<span class="ml-1.5 text-xs font-medium text-ink-soft">{{ $item['meta'] }}</span>@endif</span>
                        <x-heroicon-m-chevron-down class="size-5 shrink-0 text-terracotta-500 transition-transform duration-300" x-bind:class="on && 'rotate-180'" />
                    </button>
                    <div x-show="on" x-collapse x-cloak>
                        @include('partials.nav.mobile-items', ['items' => [
                            ...($item['url'] ? [['label' => 'All '.$item['label'], 'children' => [], 'meta' => null] + $item] : []),
                            ...$item['children'],
                        ], 'level' => $level + 1])
                    </div>
                </div>
            @elseif ($item['url'])
                <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif class="flex min-h-11 items-center justify-between gap-3 py-2 text-[0.95rem] leading-snug text-ink-soft hover:text-terracotta-600">
                    <span>{{ $item['label'] }}</span>
                    @if ($item['meta'])<span class="shrink-0 text-xs">{{ $item['meta'] }}</span>@endif
                </a>
            @else
                <span class="block py-2 text-[0.95rem] text-ink-soft">{{ $item['label'] }}</span>
            @endif
        </li>
    @endforeach
</ul>

{{-- Desktop dropdowns: one white panel per top-level item. Content comes from the Header menu (admin → Content → Menus). --}}
<div class="pointer-events-none absolute inset-x-0 top-full hidden pt-4 lg:block" x-show="mega !== null" x-cloak
     x-transition:enter="transition ease-(--ease-mountain) duration-300" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
    <div class="container-page">
        @foreach ($headerMenu as $i => $item)
            @continue(! $item['children'])
            @php
                $hasTabs = collect($item['children'])->contains(fn (array $child): bool => collect($child['children'])->contains(fn (array $link): bool => $link['children'] !== []));
                $firstTab = $hasTabs ? collect($item['children'])->search(fn (array $child): bool => $child['children'] !== []) : null;
            @endphp
            <div id="mega-{{ $i }}" x-show="mega === {{ $i }}" x-on:mouseenter="stay()" x-on:mouseleave="leave()" x-on:click="$event.target.closest('a') && close()"
                 class="mega-panel pointer-events-auto overflow-hidden rounded-3xl bg-white shadow-[0_40px_80px_-30px_rgba(1,9,30,0.45)] ring-1 ring-navy-900/5">
                <div class="mega-scroll overflow-y-auto overscroll-contain">
                    @if ($hasTabs)
                        @php $tabBase = 'flex w-full items-center justify-between gap-3 rounded-2xl px-4 py-3.5 text-left transition duration-300 xl:px-5'; @endphp
                        <div class="grid grid-cols-[14rem_minmax(0,1fr)] xl:grid-cols-[18rem_minmax(0,1fr)]" x-data="{ tab: {{ $firstTab }} }">
                            <div class="border-r border-stone-300/50 bg-stone-100 p-4 xl:p-6">
                                <ul class="sticky top-4 space-y-1.5 xl:top-6">
                                    @foreach ($item['children'] as $t => $tab)
                                        <li>
                                            @if ($tab['children'])
                                                <button type="button" class="{{ $tabBase }}"
                                                        x-bind:class="tab === {{ $t }} ? 'bg-white shadow-[0_14px_30px_-18px_rgba(1,9,30,0.45)] ring-1 ring-stone-300/60' : 'hover:bg-white/60'"
                                                        x-on:click="tab = {{ $t }}" x-on:mouseenter="tab = {{ $t }}" x-bind:aria-expanded="tab === {{ $t }}" aria-controls="mega-{{ $i }}-{{ $t }}">
                                                    <span class="min-w-0">
                                                        <span class="block font-display text-[1.35rem] leading-tight text-navy-800">{{ $tab['label'] }}</span>
                                                        @if ($tab['meta'])<span class="mt-1 block text-xs text-ink-soft">{{ $tab['meta'] }}</span>@endif
                                                    </span>
                                                    <x-heroicon-m-chevron-right class="size-5 shrink-0 text-terracotta-500 transition duration-300" x-bind:class="tab === {{ $t }} ? '' : '-translate-x-1 opacity-0'" />
                                                </button>
                                            @elseif ($tab['url'])
                                                <a href="{{ $tab['url'] }}" @if ($tab['new_tab']) target="_blank" rel="noopener" @endif class="{{ $tabBase }} font-display text-[1.35rem] leading-tight text-navy-800 hover:bg-white/60">{{ $tab['label'] }}</a>
                                            @else
                                                <span class="block px-4 py-3.5 font-display text-[1.35rem] leading-tight text-ink-soft xl:px-5">{{ $tab['label'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="min-h-72 min-w-0 px-7 pt-7 pb-2 xl:px-10 xl:pt-9 xl:pb-4">
                                @foreach ($item['children'] as $t => $tab)
                                    @continue(! $tab['children'])
                                    <div id="mega-{{ $i }}-{{ $t }}" x-show="tab === {{ $t }}" @if ($t !== $firstTab) x-cloak @endif>
                                        @include('partials.nav.columns', ['items' => $tab['children'], 'max' => 3])
                                        @if ($tab['url'])
                                            <p class="mb-6 border-t border-stone-300/60 pt-5"><a href="{{ $tab['url'] }}" class="link-arrow text-sm">All {{ $tab['label'] }} journeys <x-heroicon-m-arrow-right class="size-4" /></a></p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="px-7 pt-7 pb-5 xl:px-10 xl:pt-9 xl:pb-7">
                            @include('partials.nav.columns', ['items' => $item['children'], 'max' => 4])
                        </div>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-6 border-t border-stone-300/60 bg-stone-50 px-7 py-5 text-sm xl:px-10">
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" class="link-arrow">Explore {{ $item['label'] }} <x-heroicon-m-arrow-right class="size-4" /></a>
                    @endif
                    <a href="{{ route('tailor-made') }}" class="ml-auto text-ink-soft transition-colors hover:text-terracotta-600">Not sure where? <span class="font-semibold text-navy-800">Let us shape a route around you</span></a>
                </div>
            </div>
        @endforeach
    </div>
</div>

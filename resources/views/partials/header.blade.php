{{-- Site header: transparent over heroes, solid on scroll (data-scrolled set by app.js). --}}
@php $phone = $company['phone'] ?? '+977-01-5928066'; @endphp
<header
    data-site-header
    x-data="{
        open: false, mega: null, timer: null, openedAt: 0, openedY: 0,
        show(i) { if (this.mega !== i) { this.mega = i; this.openedAt = Date.now(); this.openedY = window.scrollY } },
        close() { clearTimeout(this.timer); this.mega = null },
        stay() { clearTimeout(this.timer) },
        hover(i) { clearTimeout(this.timer); this.timer = setTimeout(() => this.show(i), 120) },
        leave() { clearTimeout(this.timer); this.timer = setTimeout(() => this.mega = null, 300) },
        toggle(i) { clearTimeout(this.timer); if (this.mega !== i) { this.show(i) } else if (Date.now() - this.openedAt > 400) { this.mega = null } },
        escape() { if (this.mega !== null) { this.$root.querySelector(`[data-mega='${this.mega}']`)?.focus() } this.open = false; this.close() },
    }"
    x-on:keydown.escape.window="escape()"
    x-on:scroll.window.passive="mega !== null && Math.abs(window.scrollY - openedY) > 40 && close()"
    x-on:pageshow.window="$event.persisted && close()"
    x-on:click.outside="close()"
    x-on:focusout="$event.relatedTarget && ! $root.contains($event.relatedTarget) && close()"
    @class([
        'group/header fixed inset-x-0 top-0 z-50 transition-all duration-500 ease-(--ease-mountain)',
        'data-[scrolled]:bg-stone-100/92 data-[scrolled]:backdrop-blur-xl' => $transparent,
        'bg-stone-100/92 backdrop-blur-xl' => ! $transparent,
    ])
    x-bind:class="{ '!bg-stone-100': open || mega !== null, 'is-menu-open': open }"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
>
    <div class="container-page flex h-20 items-center gap-4 lg:h-auto xl:gap-6">
        <a href="{{ route('home') }}" class="relative z-10 flex shrink-0" aria-label="Wonder Himalaya — home" data-logo>
            <x-site.logo :light="$transparent" />
        </a>

        @php
            $linkBase = 'relative inline-flex items-center gap-1 whitespace-nowrap py-2 text-sm font-medium transition-colors xl:text-[0.95rem] after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:origin-left after:scale-x-0 after:bg-terracotta-500 after:transition-transform after:duration-300 hover:after:scale-x-100';
            $linkColor = $transparent ? 'text-white group-data-[scrolled]/header:text-navy-800' : 'text-navy-800';
            $logos = \App\Support\HeaderLogos::all();
        @endphp

        <div class="min-w-0 flex-1">
            {{-- Top row (desktop): one white capsule with certification logos, phone and the main button, shaped like the homepage
                 search bar. Folds away on scroll; the button then shows in the nav row. --}}
            <div class="hidden h-[4.5rem] items-end justify-end transition-all duration-500 ease-(--ease-mountain) group-data-[scrolled]/header:invisible group-data-[scrolled]/header:h-0 group-data-[scrolled]/header:overflow-hidden group-data-[scrolled]/header:opacity-0 lg:flex" data-header-top>
                <div class="flex h-14 items-center rounded-full bg-white p-1 pl-6 text-navy-800 shadow-[0_16px_36px_-24px_rgba(1,9,30,0.55)] ring-1 ring-stone-300/60">
                    @if ($logos)
                        @include('partials.nav.logos', ['tiled' => false])
                        <span class="mx-5 h-7 w-px bg-stone-300/80" aria-hidden="true"></span>
                    @endif
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mr-5 inline-flex items-center gap-2.5 whitespace-nowrap transition-colors duration-300 hover:text-terracotta-600">
                        <x-heroicon-o-phone class="size-5 text-terracotta-500" />
                        <span class="flex flex-col gap-1 leading-none">
                            <span class="text-xs text-ink-soft">Need help?</span>
                            <span class="text-[0.95rem] font-semibold">{{ $phone }}</span>
                        </span>
                    </a>
                    <a href="{{ route('tailor-made') }}" class="btn-primary h-12 whitespace-nowrap !px-6 !py-0 !shadow-none hover:!translate-y-0">Plan your journey</a>
                </div>
            </div>

            <div class="flex h-20 items-center justify-end gap-3 transition-[height] duration-500 ease-(--ease-mountain) lg:h-16 lg:group-data-[scrolled]/header:h-24">
                <nav class="mx-auto hidden items-center gap-4 lg:flex xl:gap-8" aria-label="Main" x-on:mouseleave="leave()">
                    @foreach ($headerMenu as $i => $item)
                        @if ($item['children'])
                            <button type="button" data-mega="{{ $i }}" class="{{ $linkBase }} {{ $linkColor }}" x-bind:class="{ '!text-navy-800': mega !== null, 'after:scale-x-100': mega === {{ $i }} }"
                                    x-on:click="toggle({{ $i }})" x-on:mouseenter="hover({{ $i }})" x-bind:aria-expanded="mega === {{ $i }}" aria-controls="mega-{{ $i }}">
                                {{ $item['label'] }} <x-heroicon-m-chevron-down class="size-4 transition-transform duration-300" x-bind:class="mega === {{ $i }} && 'rotate-180'" />
                            </button>
                        @elseif ($item['url'])
                            <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif class="{{ $linkBase }} {{ $linkColor }}" x-on:mouseenter="leave()" x-bind:class="mega !== null && '!text-navy-800'">{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </nav>

                @if ($logos)
                    <div class="lg:hidden">@include('partials.nav.logos')</div>
                @endif
                {{-- On desktop this keeps its space while hidden, so the nav does not jump when it appears. --}}
                <a href="{{ route('tailor-made') }}" class="btn-primary hidden whitespace-nowrap !px-5 !py-3 sm:inline-flex lg:h-12 lg:invisible lg:opacity-0 lg:group-data-[scrolled]/header:visible lg:group-data-[scrolled]/header:opacity-100">Plan your journey</a>
                <a href="{{ route('search') }}" aria-label="Search" x-bind:class="mega !== null && '!bg-navy-800 !text-white'"
                   @class([
                       'hidden size-11 shrink-0 items-center justify-center rounded-full transition duration-300 hover:!bg-terracotta-500 hover:!text-white lg:inline-flex',
                       'bg-white text-navy-800 group-data-[scrolled]/header:bg-navy-800 group-data-[scrolled]/header:text-white' => $transparent,
                       'bg-navy-800 text-white' => ! $transparent,
                   ])><x-heroicon-o-magnifying-glass class="size-5" /></a>
                    <button type="button" class="relative z-10 inline-flex size-11 items-center justify-center rounded-full lg:hidden {{ $transparent ? 'text-white group-data-[scrolled]/header:text-navy-800' : 'text-navy-800' }}" x-bind:class="open && '!text-navy-800'" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="mobile-menu">
                        <span class="sr-only">Menu</span>
                        <x-heroicon-o-bars-2 class="size-7" x-show="!open" />
                        <x-heroicon-o-x-mark class="size-7" x-show="open" x-cloak />
                    </button>
            </div>
        </div>
    </div>

    @include('partials.nav.desktop-panels')

    {{-- Page dimmer under an open mega menu; a click on it closes the menu (absolute: the blurred header is the containing block). --}}
    <div class="absolute inset-x-0 top-full -z-10 hidden h-screen bg-navy-950/30 backdrop-blur-[2px] lg:block" x-show="mega !== null" x-cloak x-on:click="close()"
         x-transition:enter="transition-opacity duration-500" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    {{-- Mobile drawer: scrolls on its own (page scroll is locked), items rise in staggered, any link tap closes it. --}}
    @php
        $email = $company['email'] ?? 'info@wonderhimalaya.com';
        $wa = preg_replace('/\D/', '', $company['whatsapp'] ?? '');
        $drawerHead = 'flex w-full items-center justify-between py-4 text-left font-display text-[1.65rem] leading-tight text-navy-800';
        $drawerLink = 'block py-4 font-display text-[1.65rem] leading-tight text-navy-800';
    @endphp
    <div id="mobile-menu" class="fixed inset-0 top-20 z-40 overflow-y-auto overscroll-contain bg-stone-100 lg:hidden" x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-on:click="$event.target.closest('a') && (open = false)">
        <nav class="container-page flex flex-col pt-4 pb-[max(2rem,env(safe-area-inset-bottom))]" aria-label="Mobile">
            <div x-data="{ s: null }" class="divide-y divide-stone-300/70">
                @foreach ($headerMenu as $i => $item)
                    @if ($item['children'])
                        <div class="drawer-item" style="--i: {{ $i }}">
                            <button type="button" class="{{ $drawerHead }}" x-on:click="s = s === {{ $i }} ? null : {{ $i }}" x-bind:aria-expanded="s === {{ $i }}">{{ $item['label'] }} <x-heroicon-m-plus class="size-5 shrink-0 transition-transform duration-300" x-bind:class="s === {{ $i }} && 'rotate-45'" /></button>
                            <div x-show="s === {{ $i }}" x-collapse x-cloak>
                                @include('partials.nav.mobile-items', ['items' => [
                                    ...($item['url'] ? [['label' => 'Explore '.$item['label'], 'children' => [], 'meta' => null] + $item] : []),
                                    ...$item['children'],
                                ], 'level' => 1])
                            </div>
                        </div>
                    @elseif ($item['url'])
                        <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif class="drawer-item {{ $drawerLink }}" style="--i: {{ $i }}">{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </div>
            <div class="drawer-item mt-6" style="--i: 6">
                <a href="{{ route('tailor-made') }}" class="btn-primary w-full">Plan your journey <x-heroicon-m-arrow-right class="size-4" /></a>
            </div>
            <div @class(['drawer-item mt-3 grid gap-2', 'grid-cols-3' => $wa, 'grid-cols-2' => ! $wa]) style="--i: 7">
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl bg-stone-50 px-2 py-2.5 text-xs font-semibold text-navy-800 ring-1 ring-stone-300/70" aria-label="Call {{ $phone }}"><x-heroicon-o-phone class="size-5 text-terracotta-500" /> Call</a>
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl bg-stone-50 px-2 py-2.5 text-xs font-semibold text-navy-800 ring-1 ring-stone-300/70" aria-label="Chat on WhatsApp"><svg viewBox="0 0 24 24" class="size-5 text-[#1fa855]" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 0 1-1.44-5.01c0-5.19 4.23-9.42 9.43-9.42 2.52 0 4.88.98 6.66 2.76a9.36 9.36 0 0 1 2.76 6.67c0 5.2-4.23 9.42-9.43 9.42M20.07 3.9A11.3 11.3 0 0 0 12.05.57C5.8.57.72 5.65.72 11.9c0 2 .52 3.95 1.52 5.66L.62 23.43l6.01-1.58a11.3 11.3 0 0 0 5.41 1.38h.01c6.25 0 11.33-5.08 11.33-11.33 0-3.03-1.18-5.87-3.31-8.01"/></svg> WhatsApp</a>
                @endif
                <a href="mailto:{{ $email }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl bg-stone-50 px-2 py-2.5 text-xs font-semibold text-navy-800 ring-1 ring-stone-300/70" aria-label="Email {{ $email }}"><x-heroicon-o-envelope class="size-5 text-terracotta-500" /> Email</a>
            </div>
            <p class="drawer-item mt-4 text-center text-sm text-ink-soft" style="--i: 8"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="py-1 hover:text-navy-800">{{ $phone }}</a> <span class="text-stone-400">·</span> <a href="mailto:{{ $email }}" class="py-1 hover:text-navy-800">{{ $email }}</a></p>
        </nav>
    </div>
    {{-- Ridge-line edge: the solid header ends in a mountain skyline; the terracotta line traces reading progress. --}}
    <svg viewBox="0 0 1600 12" preserveAspectRatio="none" aria-hidden="true" @class([
        'header-ridge pointer-events-none absolute inset-x-0 top-full h-3 w-full transition-opacity duration-500',
        'opacity-0 group-data-[scrolled]/header:opacity-100' => $transparent,
    ]) x-bind:class="(open || mega !== null) && '!opacity-0'">
        <path d="M0,7.3 L16,7.9 L32,8.9 L48,8.5 L64,8.0 L80,8.1 L96,8.5 L112,7.8 L128,7.5 L144,6.5 L160,7.5 L176,7.6 L192,8.1 L208,8.6 L224,9.3 L240,10.9 L256,10.4 L272,9.6 L288,8.5 L304,5.9 L320,4.6 L336,3.9 L352,3.0 L368,2.6 L384,2.4 L400,1.0 L416,2.6 L432,3.5 L448,4.0 L464,4.0 L480,5.0 L496,4.4 L512,5.8 L528,5.3 L544,4.1 L560,3.1 L576,4.1 L592,3.5 L608,4.5 L624,5.3 L640,5.9 L656,7.0 L672,8.8 L688,9.7 L704,10.0 L720,10.7 L736,11 L752,9.6 L768,8.8 L784,8.9 L800,7.2 L816,6.9 L832,6.1 L848,5.6 L864,7.0 L880,5.7 L896,6.6 L912,6.6 L928,7.6 L944,6.7 L960,6.4 L976,6.3 L992,4.3 L1008,3.6 L1024,3.1 L1040,1 L1056,1 L1072,1 L1088,1.5 L1104,2.1 L1120,2.4 L1136,3.9 L1152,4.8 L1168,6.3 L1184,6.2 L1200,7.8 L1216,8.1 L1232,7.9 L1248,7.0 L1264,7.1 L1280,5.0 L1296,5.7 L1312,7.5 L1328,7.8 L1344,8.1 L1360,10.2 L1376,10.5 L1392,11 L1408,10.7 L1424,10.3 L1440,10.1 L1456,8.4 L1472,7.5 L1488,7.3 L1504,4.7 L1520,3.1 L1536,2.5 L1552,2.5 L1568,3.9 L1584,3.5 L1600,3.9 L1600,0 L0,0 Z" fill="#f4efe6" fill-opacity=".92" />
        <path d="M0,7.3 L16,7.9 L32,8.9 L48,8.5 L64,8.0 L80,8.1 L96,8.5 L112,7.8 L128,7.5 L144,6.5 L160,7.5 L176,7.6 L192,8.1 L208,8.6 L224,9.3 L240,10.9 L256,10.4 L272,9.6 L288,8.5 L304,5.9 L320,4.6 L336,3.9 L352,3.0 L368,2.6 L384,2.4 L400,1.0 L416,2.6 L432,3.5 L448,4.0 L464,4.0 L480,5.0 L496,4.4 L512,5.8 L528,5.3 L544,4.1 L560,3.1 L576,4.1 L592,3.5 L608,4.5 L624,5.3 L640,5.9 L656,7.0 L672,8.8 L688,9.7 L704,10.0 L720,10.7 L736,11 L752,9.6 L768,8.8 L784,8.9 L800,7.2 L816,6.9 L832,6.1 L848,5.6 L864,7.0 L880,5.7 L896,6.6 L912,6.6 L928,7.6 L944,6.7 L960,6.4 L976,6.3 L992,4.3 L1008,3.6 L1024,3.1 L1040,1 L1056,1 L1072,1 L1088,1.5 L1104,2.1 L1120,2.4 L1136,3.9 L1152,4.8 L1168,6.3 L1184,6.2 L1200,7.8 L1216,8.1 L1232,7.9 L1248,7.0 L1264,7.1 L1280,5.0 L1296,5.7 L1312,7.5 L1328,7.8 L1344,8.1 L1360,10.2 L1376,10.5 L1392,11 L1408,10.7 L1424,10.3 L1440,10.1 L1456,8.4 L1472,7.5 L1488,7.3 L1504,4.7 L1520,3.1 L1536,2.5 L1552,2.5 L1568,3.9 L1584,3.5 L1600,3.9" fill="none" stroke="#082047" stroke-opacity=".12" vector-effect="non-scaling-stroke" />
        <path class="header-ridge__progress" d="M0,7.3 L16,7.9 L32,8.9 L48,8.5 L64,8.0 L80,8.1 L96,8.5 L112,7.8 L128,7.5 L144,6.5 L160,7.5 L176,7.6 L192,8.1 L208,8.6 L224,9.3 L240,10.9 L256,10.4 L272,9.6 L288,8.5 L304,5.9 L320,4.6 L336,3.9 L352,3.0 L368,2.6 L384,2.4 L400,1.0 L416,2.6 L432,3.5 L448,4.0 L464,4.0 L480,5.0 L496,4.4 L512,5.8 L528,5.3 L544,4.1 L560,3.1 L576,4.1 L592,3.5 L608,4.5 L624,5.3 L640,5.9 L656,7.0 L672,8.8 L688,9.7 L704,10.0 L720,10.7 L736,11 L752,9.6 L768,8.8 L784,8.9 L800,7.2 L816,6.9 L832,6.1 L848,5.6 L864,7.0 L880,5.7 L896,6.6 L912,6.6 L928,7.6 L944,6.7 L960,6.4 L976,6.3 L992,4.3 L1008,3.6 L1024,3.1 L1040,1 L1056,1 L1072,1 L1088,1.5 L1104,2.1 L1120,2.4 L1136,3.9 L1152,4.8 L1168,6.3 L1184,6.2 L1200,7.8 L1216,8.1 L1232,7.9 L1248,7.0 L1264,7.1 L1280,5.0 L1296,5.7 L1312,7.5 L1328,7.8 L1344,8.1 L1360,10.2 L1376,10.5 L1392,11 L1408,10.7 L1424,10.3 L1440,10.1 L1456,8.4 L1472,7.5 L1488,7.3 L1504,4.7 L1520,3.1 L1536,2.5 L1552,2.5 L1568,3.9 L1584,3.5 L1600,3.9" pathLength="1" fill="none" stroke="#b5532e" stroke-width="1.5" vector-effect="non-scaling-stroke" />
    </svg>
</header>

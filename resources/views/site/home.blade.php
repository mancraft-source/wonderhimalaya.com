@php
    $headline = collect(preg_split('/\s+/', trim($home['hero_title'])))->filter()->map(fn ($w) => [$w, false])
        ->merge(collect(preg_split('/\s+/', trim((string) $home['hero_title_em'])))->filter()->map(fn ($w) => [$w, true]))->values();
    $tickerItems = $home['ticker'] ?: array_merge(
        collect($regions)->map(fn ($r) => str_replace(' Region', '', $r->name))->all(),
        $countries->where('slug', '!=', 'nepal')->where('trips_count', '>', 0)->pluck('name')->all(),
    );
@endphp
<x-layouts.site :seo="$seo" transparent>

    {{-- ============================== HERO ============================== --}}
    <section @if ($heroVideo) data-hero-video @else data-hero data-interval="7000" @endif class="relative isolate flex h-[100svh] min-h-[42rem] max-h-[68rem] flex-col overflow-hidden bg-navy-950 text-white">
        <div class="absolute inset-0 -z-10">
            @if ($heroVideo)
                {{-- The still shows at once; app.js loads the video over it, unless the visitor prefers less motion or saves data. --}}
                @if ($heroVideo['poster'])
                    <picture>
                        @if ($heroVideo['small_poster'])<source media="(max-width: 639px)" srcset="{{ $heroVideo['small_poster'] }}">@endif
                        <img src="{{ $heroVideo['poster'] }}" alt="" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                    </picture>
                @else
                    <x-site.picture :media="$heroSlides[0]['media'] ?? null" :src="$heroSlides[0]['src'] ?? null" alt="" sizes="100vw" eager class="absolute inset-0 h-full w-full" />
                @endif
                <video class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-700" muted loop playsinline preload="none" disablepictureinpicture tabindex="-1" aria-hidden="true">
                    <source data-src="{{ $heroVideo['src'] }}" @if ($heroVideo['small']) data-src-small="{{ $heroVideo['small'] }}" @endif type="{{ $heroVideo['type'] }}">
                </video>
                <div class="absolute inset-0 bg-navy-950/25"></div>
            @else
                @forelse ($heroSlides as $k => $slide)
                    <div @class(['hero-slide absolute inset-0', 'is-active' => $k === 0])>
                        <x-site.picture :media="$slide['media']" :src="$slide['src'] ?? null" :alt="$slide['title']" sizes="100vw" :eager="$k === 0" class="h-full w-full" />
                    </div>
                @empty
                    <x-site.picture class="h-full w-full" alt="The Himalaya" />
                @endforelse
            @endif
        </div>
        <div class="scrim-hero-center absolute inset-0 -z-10"></div>

        <div class="hero-copy container-page relative z-20 flex flex-1 flex-col items-center justify-center pt-24 sm:pt-28 lg:pt-36 text-center">
            <p class="eyebrow eyebrow-light animate-reveal justify-center">{{ $home['hero_eyebrow'] }}</p>
            <h1 class="split mt-6 font-display text-[clamp(3rem,1.5rem+8vw,10rem)] sm:text-[clamp(3.5rem,2rem+8vw,10rem)] leading-[0.92] font-light tracking-[-0.03em] text-white">
                @foreach ($headline as $i => [$word, $em])
                    <span class="w"><span style="--i: {{ $i }}" @class(['italic text-saffron-300' => $em])>{{ $word }}</span></span>
                @endforeach
            </h1>
            <p class="mt-6 max-w-xl text-[1.0625rem] text-white/85 sm:mt-7 animate-reveal [animation-delay:600ms] sm:text-xl">
                {{ $home['hero_subtitle'] }}
            </p>

            <form action="{{ route('trips.index') }}" method="get" role="search"
                  class="mt-9 grid w-full max-w-3xl grid-cols-1 gap-1 rounded-[2rem] border border-white/20 bg-white/10 p-1.5 text-left shadow-[0_30px_80px_-20px_rgba(0,0,0,0.6)] backdrop-blur-xl animate-reveal [animation-delay:800ms] sm:mt-12 sm:grid-cols-[1fr_1fr_auto] sm:rounded-full">
                <label class="group flex flex-col rounded-[1.6rem] px-6 py-3 transition hover:bg-white/10 sm:rounded-full">
                    <span class="text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-white/60">Where to</span>
                    <select name="destination" class="-ml-1 border-0 bg-transparent p-0 pr-8 font-display text-lg text-white focus:ring-0 [&>option]:text-ink">
                        <option value="">Anywhere in the Himalaya</option>
                        @foreach ($nav['destinations'] as $country)
                            <option value="{{ basename($country['url']) }}">{{ $country['name'] }}</option>
                            @foreach ($country['children'] as $region)<option value="{{ basename($region['url']) }}">&nbsp;&nbsp;{{ $region['name'] }}</option>@endforeach
                        @endforeach
                    </select>
                </label>
                <label class="group flex flex-col rounded-[1.6rem] px-6 py-3 transition hover:bg-white/10 sm:rounded-full sm:border-l sm:border-white/15">
                    <span class="text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-white/60">Travel style</span>
                    <select name="activity" class="-ml-1 border-0 bg-transparent p-0 pr-8 font-display text-lg text-white focus:ring-0 [&>option]:text-ink">
                        <option value="">Any kind of journey</option>
                        @foreach ($nav['activities'] as $activity)<option value="{{ basename($activity['url']) }}">{{ $activity['name'] }}</option>@endforeach
                    </select>
                </label>
                <button type="submit" class="btn-primary !rounded-full !px-8 !py-4"><x-heroicon-m-magnifying-glass class="size-5" /> Explore</button>
            </form>
        </div>

        {{-- Foreground Himalaya: snow-capped silhouettes drift over the photo and become the ticker below. --}}
        <x-site.ridge variant="peaks" overlay size="xl" to="#021131" back="#01091e" />

        {{-- Slide captions + progress --}}
        {{-- Right padding keeps the caption and dots clear of the floating WhatsApp button; on phones the dots sit above the caption. --}}
        <div class="hero-copy container-page relative z-20 flex flex-col-reverse items-start gap-3 !pr-20 pb-5 sm:flex-row sm:items-end sm:justify-between sm:gap-8 sm:!pr-24 lg:pb-8">
            <div class="w-full min-w-0 sm:w-auto">
                @foreach ($heroVideo ? [] : $heroSlides as $k => $slide)
                    <a href="{{ $slide['url'] }}" data-hero-caption @if ($k > 0) hidden @endif class="group block text-left">
                        <span class="block truncate text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-saffron-300 sm:tracking-[0.22em]">{{ $slide['eyebrow'] }}</span>
                        <span class="mt-1 block font-display text-lg leading-snug text-white sm:text-xl">{{ $slide['title'] }}<x-heroicon-m-arrow-up-right class="ml-1.5 inline size-4 align-[-0.1em] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" /></span>
                    </a>
                @endforeach
            </div>
            <a href="#intro" class="scroll-cue absolute left-1/2 hidden h-12 w-px -translate-x-1/2 overflow-hidden bg-white/20 md:block" aria-label="Scroll down"><span class="block h-1/2 w-px bg-white"></span></a>
            @if ($heroVideo)
                <button type="button" data-hero-video-toggle hidden class="flex size-11 shrink-0 items-center justify-center rounded-full border border-white/30 bg-navy-950/40 text-white backdrop-blur-md transition hover:border-white hover:bg-white hover:text-navy-900" aria-label="Pause background video">
                    <x-heroicon-m-pause class="size-5" data-icon-pause /><x-heroicon-m-play class="size-5" data-icon-play hidden />
                </button>
            @elseif (count($heroSlides) > 1)
                <div class="flex shrink-0 gap-2" role="tablist" aria-label="Slides">
                    @foreach ($heroSlides as $k => $slide)
                        <button type="button" @class(['hero-progress h-[3px] w-10 overflow-hidden rounded-full bg-white/25 sm:w-16', 'is-active' => $k === 0]) aria-label="Show {{ $slide['title'] }}">
                            <span class="block h-full w-full rounded-full bg-white"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ============================== TICKER ============================== --}}
    <div class="bg-navy-900 pt-3 pb-5 text-stone-200">
        <div class="marquee" style="--speed: 55s; --gap: 2.5rem">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="marquee__track items-center" @if ($copy) aria-hidden="true" @endif>
                    <span class="flex items-center gap-3 font-display text-2xl whitespace-nowrap text-white"><x-heroicon-s-trophy class="size-5 text-saffron-300" /> Tripadvisor {{ $reviews['tripadvisor_award'] ?? "Travellers' Choice" }}</span>
                    <span class="text-saffron-500">✦</span>
                    @foreach ($tickerItems as $item)
                        <span class="font-display text-2xl whitespace-nowrap italic">{{ $item }}</span>
                        <span class="text-saffron-500">✦</span>
                    @endforeach
                    <span class="flex items-center gap-3 font-display text-2xl whitespace-nowrap text-white"><x-heroicon-s-star class="size-5 text-saffron-300" /> {{ $reviews['google_label'] ?? 'Excellent' }} on Google · {{ $reviews['google_count'] ?? 78 }} reviews</span>
                    <span class="text-saffron-500">✦</span>
                    <span class="font-display text-2xl whitespace-nowrap">Locally owned in Thamel, Kathmandu</span>
                    <span class="text-saffron-500">✦</span>
                </div>
            @endfor
        </div>
    </div>

    <x-site.ridge variant="peaks" from="#021131" to="#f4efe6" back="#9db8c2" />

    {{-- ============================== INTRO + STATS ============================== --}}
    <section id="intro" class="grain relative scroll-mt-20 overflow-hidden pt-8 pb-14 sm:pt-12 sm:pb-20 lg:pt-20 lg:pb-28">
        <div class="topo pointer-events-none absolute -top-40 -right-40 size-[60rem] opacity-60" aria-hidden="true"></div>
        <x-site.gear icon="compass" class="gear-float absolute top-6 right-[4%] hidden w-24 text-navy-800/20 lg:block" style="--r: -14deg" data-parallax="-0.1" />
        <x-site.gear icon="map" class="gear-float absolute bottom-[42%] left-[2%] hidden w-20 text-terracotta-500/25 xl:block" style="--r: 8deg" data-parallax="0.08" />
        <div class="container-page relative grid items-center gap-10 sm:gap-16 lg:grid-cols-12 lg:gap-10">
            {{-- Collage (shorter on phones so the copy is reached sooner) --}}
            <div class="relative mx-auto h-[19rem] w-full max-w-xl min-[400px]:h-[21rem] sm:h-[36rem] lg:col-span-6 lg:max-w-none">
                @if ($collage->count() >= 1)
                    <div class="absolute top-0 left-0 h-[78%] w-[62%] overflow-hidden rounded-[2rem] shadow-[0_40px_80px_-30px_rgba(1,9,30,0.5)]" data-clip>
                        <x-site.picture :model="$collage[0]" collection="hero" sizes="(min-width: 1024px) 30vw, 60vw" class="h-full w-full" />
                    </div>
                @endif
                @if ($collage->count() >= 2)
                    <div class="absolute right-0 bottom-0 h-[62%] w-[52%] overflow-hidden rounded-[2rem] border-[6px] border-stone-100 shadow-[0_40px_80px_-30px_rgba(1,9,30,0.55)]" data-parallax="-0.06">
                        <x-site.picture :model="$collage[1]" collection="hero" sizes="(min-width: 1024px) 25vw, 50vw" class="h-full w-full" />
                    </div>
                @endif
                {{-- Rotating badge --}}
                <div class="absolute top-[58%] left-[52%] flex size-26 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-terracotta-500 text-white shadow-xl sm:size-36">
                    <svg viewBox="0 0 120 120" class="spin-slow absolute inset-0 h-full w-full" aria-hidden="true">
                        <defs><path id="badge-circle" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0" /></defs>
                        <text font-size="10.5" letter-spacing="3.2" fill="currentColor" font-family="var(--font-inter)" font-weight="600"><textPath href="#badge-circle">{{ str($home['intro_badge'])->upper()->limit(34, '') }}</textPath></text>
                    </svg>
                    <img src="{{ asset('images/brand/logo-badge-64.webp') }}" alt="" class="size-11 rounded-full bg-white p-0.5 sm:size-16">
                </div>
            </div>

            {{-- Copy --}}
            <div class="lg:col-span-5 lg:col-start-8" data-stagger>
                <p class="eyebrow">{{ $home['intro_eyebrow'] }}</p>
                <h2 class="mt-5 font-display text-display-md sm:mt-6">{{ $home['intro_title'] }}</h2>
                <p class="mt-5 text-lg text-ink-soft sm:mt-6">{{ $home['intro_lead'] }}</p>
                @if ($home['intro_body'])<p class="mt-4 text-ink-soft">{{ $home['intro_body'] }}</p>@endif
                <div class="mt-8 flex flex-wrap items-center gap-6 sm:mt-10">
                    <a href="{{ url('/about-us') }}" class="btn-dark">Our story <x-heroicon-m-arrow-right class="size-4" /></a>
                    <a href="{{ route('team.index') }}" class="link-arrow">Meet the team</a>
                </div>
            </div>
        </div>

        @if ($stats)
            @php
                // Elevation profile: each stat is a summit, every one higher than the last.
                $stats = array_values($stats);
                $statCount = count($stats);
                $summits = collect($stats)->keys()->map(fn ($i) => [($i + 0.5) / $statCount * 1200, 112 - $i * (88 / max(1, $statCount - 1))]);
                $profile = [[0, 152], [40, 146]];
                foreach ($summits as $i => [$x, $y]) {
                    $half = 600 / $statCount;
                    $profile[] = [$x - $half * 0.62, $y + 34 + ($i % 2) * 6];
                    $profile[] = [$x - $half * 0.35, $y + 22];
                    $profile[] = [$x - $half * 0.12, $y + 7];
                    $profile[] = [$x, $y];
                    $profile[] = [$x + $half * 0.18, $y + 12];
                    $profile[] = [$x + $half * 0.42, $y + 18];
                }
                $profile[] = [1200, $summits->last()[1] + 30];
                $line = 'M'.collect($profile)->map(fn ($p) => round($p[0], 1).','.round($p[1], 1))->implode(' L');
            @endphp
            <div class="container-page relative mt-14 sm:mt-20 lg:mt-24" data-draw style="--n: {{ $statCount }}">
                <div class="relative hidden h-40 lg:block" aria-hidden="true">
                    <svg viewBox="0 0 1200 160" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible">
                        <defs>
                            <linearGradient id="profile-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a549b" stop-opacity=".18" /><stop offset="1" stop-color="#2a549b" stop-opacity="0" /></linearGradient>
                        </defs>
                        <path class="draw-fade" d="{{ $line }} L1200,160 L0,160 Z" fill="url(#profile-fill)" />
                        <path class="draw" d="{{ $line }}" pathLength="1" fill="none" stroke="#082047" stroke-width="1.6" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                        <path d="M0,159.5 H1200" stroke="#b9ad97" stroke-dasharray="2 6" vector-effect="non-scaling-stroke" />
                    </svg>
                    @foreach ($summits as $i => [$x, $y])
                        <span class="summit-flag absolute -translate-x-1/2 -translate-y-full" style="left: {{ round($x / 12, 3) }}%; top: {{ round($y / 1.6, 3) }}%; --d: {{ $i }}">
                            <svg viewBox="0 0 30 40" class="h-10 w-auto overflow-visible">
                                <path d="M15 40V4" stroke="#082047" stroke-width="1.5" />
                                <path class="summit-flag__cloth" d="M15 4h13l-3.5 5L28 14H15Z" fill="{{ ['#b5532e', '#d9a441', '#3f6b5e', '#9db8c2', '#b5532e'][$i % 5] }}" />
                                <circle cx="15" cy="40" r="3.5" fill="#f4efe6" stroke="#082047" stroke-width="1.5" />
                            </svg>
                        </span>
                    @endforeach
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-9 border-t border-stone-300/70 pt-10 sm:gap-y-12 sm:pt-12 lg:mt-4 lg:grid-cols-[repeat(var(--n),minmax(0,1fr))] lg:border-t-0 lg:pt-0 lg:text-center" data-stagger>
                    @foreach ($stats as $stat)
                        <div class="min-w-0 lg:px-2">
                            <dd class="font-display text-[2.5rem] sm:text-[clamp(3rem,2rem+3vw,4.5rem)] leading-none text-navy-800" data-count="{{ $stat['value'] }}">{{ $stat['value'] }}</dd>
                            <dt class="mt-2 text-xs font-medium uppercase tracking-[0.14em] text-stone-500 sm:mt-3 sm:text-sm sm:tracking-[0.16em]">{{ $stat['label'] }}</dt>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
    </section>

    {{-- ============================== WHAT WE OFFER ============================== --}}
    @if ($home['offers'])
        <section class="pb-14 sm:pb-20 lg:pb-28">
            <div class="container-page">
                <div class="grid gap-8 rounded-[2rem] bg-navy-900 px-6 py-8 text-stone-100 sm:gap-10 sm:rounded-[2.5rem] sm:p-12 lg:grid-cols-12 lg:p-16">
                    <div class="lg:col-span-4">
                        <p class="eyebrow eyebrow-light">{{ $home['offer_eyebrow'] }}</p>
                        <h2 class="mt-5 font-display text-display-sm text-white">{{ $home['offer_title'] }}</h2>
                    </div>
                    <div class="grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:col-span-8" data-stagger>
                        @foreach ($home['offers'] as $offer)
                            <a href="{{ url($offer['url'] ?? route('trips.index')) }}" class="group flex gap-4 sm:gap-5">
                                <span class="flex size-11 shrink-0 sm:size-12 items-center justify-center rounded-full bg-white/10 text-saffron-300 transition group-hover:bg-terracotta-500 group-hover:text-white"><x-dynamic-component :component="'heroicon-o-'.($offer['icon'] ?? 'check-badge')" class="size-6" /></span>
                                <span>
                                    <span class="flex items-center gap-2 font-display text-xl text-white sm:text-2xl">{{ $offer['title'] ?? '' }} <x-heroicon-m-arrow-up-right class="size-4 opacity-0 transition group-hover:opacity-100" /></span>
                                    <span class="mt-1 block text-stone-300">{{ $offer['text'] ?? '' }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================== TRAVEL BY FEELING ============================== --}}
    @if ($moods)
        <section class="relative pb-14 lg:pb-20">
            <x-site.gear icon="ice-axe" class="gear-float absolute -top-4 left-[52%] hidden w-24 text-navy-800/15 lg:block" style="--r: 24deg" data-parallax="-0.12" />
            <div class="container-page flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <x-site.section-heading :eyebrow="$home['moods_eyebrow']" :title="str(e($home['moods_title']))->replace('feel', '<em class=\'text-terracotta-500\'>feel</em>')" />
                <a href="{{ route('trips.index') }}" class="link-arrow shrink-0" data-reveal>Every journey <x-heroicon-m-arrow-right class="size-4" /></a>
            </div>
            <div class="container-page mt-10 sm:mt-14">
                <div class="panels no-scrollbar -mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-2 sm:-mx-8 sm:px-8 lg:mx-0 lg:overflow-visible lg:px-0 lg:pb-0" data-reveal>
                    @foreach ($moods as $k => $mood)
                        <a href="{{ $mood['url'] }}" class="group relative flex aspect-[3/4] w-[76vw] shrink-0 snap-start flex-col justify-end overflow-hidden rounded-[2rem] bg-navy-900 text-white sm:w-[22rem] lg:aspect-auto lg:w-auto lg:shrink">
                            <x-site.picture :media="$mood['media']" :src="$mood['src'] ?? null" :alt="$mood['title']" sizes="(min-width: 1024px) 40vw, 76vw" class="absolute inset-0 h-full w-full transition duration-[1.6s] ease-(--ease-mountain) group-hover:scale-105" />
                            <div class="absolute inset-0 bg-gradient-to-t from-navy-950/90 via-navy-950/25 to-navy-950/10"></div>
                            <span class="data absolute top-5 right-5 rounded-full bg-white/15 px-3 py-1 backdrop-blur-md">{{ $mood['count'] }} {{ str('trip')->plural($mood['count']) }}</span>
                            {{-- Collapsed (desktop): vertical title --}}
                            <span class="panel-title-v absolute bottom-8 left-7 hidden rotate-180 font-display text-2xl whitespace-nowrap [writing-mode:vertical-rl] lg:block">{{ $mood['title'] }}</span>
                            <div class="panel-copy relative p-6 sm:p-7 lg:p-9">
                                <span class="data text-saffron-300">0{{ $k + 1 }}</span>
                                <h3 class="mt-2 font-display text-3xl text-white sm:text-4xl lg:text-5xl">{{ $mood['title'] }}</h3>
                                <p class="mt-2 max-w-xs text-white/80">{{ $mood['line'] }}</p>
                                <span class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-navy-900">Explore <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" /></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================== SIGNATURE JOURNEYS (carousel) ============================== --}}
    @if ($signature->isNotEmpty())
        <x-site.ridge variant="hills" from="#f4efe6" to="#eee8dc" back="#e2d9c8" />
        <section class="overflow-hidden bg-stone-200/50 pt-8 pb-14 sm:pb-20 lg:pt-12 lg:pb-28" data-carousel>
            <div class="container-page flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                <x-site.section-heading :eyebrow="$home['signature_eyebrow']" :title="e($home['signature_title'])" :intro="$home['signature_intro']" />
                <div class="flex shrink-0 items-center gap-3" data-reveal>
                    <button type="button" data-prev class="flex size-14 items-center justify-center rounded-full border border-navy-800/20 text-navy-800 transition hover:bg-navy-800 hover:text-white disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-navy-800" aria-label="Previous journeys"><x-heroicon-m-arrow-left class="size-5" /></button>
                    <button type="button" data-next class="flex size-14 items-center justify-center rounded-full border border-navy-800/20 text-navy-800 transition hover:bg-navy-800 hover:text-white disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-navy-800" aria-label="Next journeys"><x-heroicon-m-arrow-right class="size-5" /></button>
                </div>
            </div>

            <div data-track class="rail no-scrollbar mt-10 flex cursor-grab snap-x snap-mandatory gap-6 overflow-x-auto scroll-smooth pb-4 select-none active:cursor-grabbing" data-stagger>
                @foreach ($signature as $trip)
                    @php $price = $trip->displayPrice(); @endphp
                    <a href="{{ url($trip->publicPath()) }}" class="group relative flex aspect-[3/4] w-[80vw] shrink-0 snap-start flex-col justify-end overflow-hidden rounded-[2rem] bg-navy-900 text-white sm:w-[24rem] lg:w-[26rem]" draggable="false">
                        <x-site.picture :model="$trip" collection="hero" sizes="(min-width: 1024px) 26rem, 80vw" class="pointer-events-none absolute inset-0 h-full w-full transition duration-[1.6s] ease-(--ease-mountain) group-hover:scale-[1.06]" />
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-950/95 via-navy-950/30 to-transparent"></div>
                        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-5">
                            <div class="flex flex-wrap gap-2">
                                @if ($trip->is_fixed_departure)<span class="chip-light">Group departure</span>@endif
                                @if ($trip->difficulty)<span class="chip-light">{{ $trip->difficulty->name }}</span>@endif
                            </div>
                            <span class="flex size-11 items-center justify-center rounded-full bg-white/15 backdrop-blur-md transition group-hover:bg-terracotta-500"><x-heroicon-m-arrow-up-right class="size-5" /></span>
                        </div>
                        <div class="relative p-6 sm:p-7">
                            <p class="flex flex-wrap items-center gap-x-3 text-[0.7rem] font-semibold uppercase tracking-[0.18em] text-white/70">
                                @if ($trip->destination)<span>{{ str_replace(' Region', '', $trip->destination->name) }}</span>@endif
                                @if ($trip->duration_days)<span class="size-1 rounded-full bg-saffron-300"></span><span>{{ $trip->durationLabel() }}</span>@endif
                                @if ($trip->max_altitude_m)<span class="size-1 rounded-full bg-saffron-300"></span><span>{{ number_format($trip->max_altitude_m) }} m</span>@endif
                            </p>
                            <h3 class="mt-3 font-display text-[1.75rem] leading-[1.1] text-white sm:text-3xl">{{ $trip->title }}</h3>
                            <div class="mt-5 flex items-end justify-between border-t border-white/15 pt-4">
                                <span class="text-sm text-white/70">{{ $price ? 'From' : 'Price' }}</span>
                                <span class="font-display text-2xl">{{ $price ? 'US$'.number_format($price) : 'On request' }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
                <a href="{{ route('trips.index') }}" class="flex aspect-[3/4] w-[80vw] shrink-0 snap-start flex-col items-center justify-center gap-5 rounded-[2rem] border-2 border-dashed border-navy-800/25 text-center text-navy-800 transition hover:border-terracotta-500 hover:text-terracotta-500 sm:w-[24rem] lg:w-[26rem]">
                    <span class="flex size-20 items-center justify-center rounded-full bg-navy-800 text-white"><x-heroicon-m-arrow-right class="size-7" /></span>
                    <span class="font-display text-3xl">All journeys</span>
                    <span class="text-sm text-ink-soft">{{ $nav['activities'] ? collect($nav['activities'])->sum('count') : '' }} ways into the mountains</span>
                </a>
            </div>

            <div class="container-page mt-10">
                <div class="h-px w-full overflow-hidden bg-navy-800/15"><div data-progress class="h-full origin-left bg-navy-800 transition-transform duration-300" style="transform: scaleX(0.1)"></div></div>
            </div>
        </section>
    @endif

    {{-- ============================== FEATURE TRIP (tea at high camp) ============================== --}}
    @if ($featureTrip)
        <section class="relative overflow-hidden bg-gradient-to-b from-[#eee8dc] to-glacier-100 pt-12 sm:pt-16 lg:pt-24">
            <div class="container-page relative z-10 grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-6" data-stagger>
                    <p class="eyebrow">{{ $isTripOfMonth ? 'Trip of the month' : 'Our top-selling trek' }}</p>
                    <h2 class="mt-4 font-display text-display-md">{{ $featureTrip->title }}</h2>
                    <p class="mt-5 max-w-xl text-ink-soft">{{ str($featureTrip->excerpt)->limit(220, preserveWords: true) }}</p>
                    <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-4">
                        <a href="{{ url($featureTrip->publicPath()) }}" class="btn-primary">Discover the journey <x-heroicon-m-arrow-right class="size-4" /></a>
                        @if ($featureTrip->displayPrice())<span class="text-ink-soft">from <span class="font-display text-2xl text-navy-800">US${{ number_format($featureTrip->displayPrice()) }}</span></span>@endif
                    </div>
                </div>
                <a href="{{ url($featureTrip->publicPath()) }}" class="group block lg:col-span-6" tabindex="-1" aria-hidden="true" data-reveal>
                    <span class="img-organic block aspect-[16/9] overflow-hidden bg-navy-900 shadow-[0_40px_70px_-40px_rgba(1,9,30,0.6)]">
                        <x-site.picture :model="$featureTrip" collection="hero" sizes="(min-width: 1024px) 45vw, 92vw" class="h-full w-full transition duration-[1.4s] ease-(--ease-mountain) group-hover:scale-105" />
                    </span>
                </a>
            </div>
            <x-site.trek-camp class="-mt-2 sm:-mt-10 lg:-mt-24" />
        </section>
        <div class="relative -mt-px bg-navy-900 pb-6 text-white">
            <dl class="container-page grid grid-cols-3 divide-x divide-white/15 text-center">
                @foreach ([
                    ['Days', $featureTrip->duration_days ?? '—', ''],
                    ['High point', $featureTrip->max_altitude_m ? number_format($featureTrip->max_altitude_m) : '—', $featureTrip->max_altitude_m ? ' m' : ''],
                    ['Grade', $featureTrip->difficulty?->name ?? '—', ''],
                ] as [$label, $value, $unit])
                    <div class="px-2 py-2">
                        <dt class="text-[0.7rem] font-medium tracking-[0.18em] text-white/70 uppercase">{{ $label }}</dt>
                        <dd class="mt-1 font-display text-2xl sm:text-4xl">{{ $value }}<span class="text-sm sm:text-lg">{{ $unit }}</span></dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <x-site.ridge variant="hills" from="#021131" to="#f4efe6" back="#547cbd" />
    @endif

    {{-- ============================== REGIONS ============================== --}}
    @if ($regions->isNotEmpty())
        <section class="pt-10 pb-14 lg:pt-14 lg:pb-20" x-data="{ r: 0 }">
            <div class="container-page grid gap-10 sm:gap-14 lg:grid-cols-12 lg:gap-10">
                <div class="min-w-0 lg:col-span-5">
                    <x-site.section-heading :eyebrow="$home['regions_eyebrow']" :title="e($home['regions_title'])" :intro="$home['regions_intro']" />
                    <ol class="mt-8 border-t border-stone-300/70 sm:mt-12">
                        @foreach ($regions as $k => $region)
                            <li class="border-b border-stone-300/70">
                                <a href="{{ url($region->publicPath()) }}" class="group flex items-center gap-4 py-4 sm:gap-6 sm:py-5" x-on:mouseenter="r = {{ $k }}" x-on:focus="r = {{ $k }}">
                                    <span class="data w-6 text-stone-400 sm:w-8 transition" x-bind:class="r === {{ $k }} && '!text-terracotta-500'">{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="flex-1">
                                        <span class="block font-display text-[1.75rem] leading-tight text-navy-800 transition-transform sm:text-3xl duration-500 ease-(--ease-mountain) lg:text-[2.6rem]" x-bind:class="r === {{ $k }} && 'translate-x-2 italic'">{{ str_replace(' Region', '', $region->name) }}</span>
                                        <span class="grid transition-[grid-template-rows] duration-500 ease-(--ease-mountain)" x-bind:class="r === {{ $k }} ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                                            <span class="overflow-hidden"><span class="block pt-1 text-sm text-ink-soft">{{ $region->tagline }}</span></span>
                                        </span>
                                    </span>
                                    <span class="hidden text-right text-sm text-ink-soft sm:block">@php $rp = $region->trips->map->displayPrice()->filter()->min(); @endphp @if ($rp)<span class="block text-[0.65rem] uppercase tracking-[0.14em] text-stone-400">from</span><span class="font-display text-lg text-navy-800">US${{ number_format($rp) }}</span>@else{{ $region->trips_count }} trips @endif</span>
                                    <span class="flex size-10 items-center justify-center rounded-full border border-stone-300 transition group-hover:border-terracotta-500 group-hover:bg-terracotta-500 group-hover:text-white"><x-heroicon-m-arrow-up-right class="size-4" /></span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="relative hidden lg:col-span-6 lg:col-start-7 lg:block">
                    <div class="sticky top-32 aspect-[4/5] overflow-hidden img-organic bg-navy-900">
                        @foreach ($regions as $k => $region)
                            @php $media = $regionMedia[$region->id] ?? null; @endphp
                            <div class="absolute inset-0 transition-[opacity,clip-path] duration-[1.1s] ease-(--ease-mountain)"
                                 x-bind:style="r === {{ $k }} ? 'opacity:1; clip-path: inset(0 0 0 0)' : 'opacity:0; clip-path: inset(0 0 100% 0)'" @if ($k > 0) style="opacity:0" @endif>
                                <x-site.picture :media="$media" :alt="$region->name" sizes="45vw" class="h-full w-full" />
                                <div class="scrim-bottom absolute inset-0"></div>
                                <div class="absolute inset-x-0 bottom-0 p-6 sm:p-10 text-white">
                                    <p class="max-w-md text-white/90">{{ str($region->intro ?? strip_tags((string) $region->description))->limit(180) }}</p>
                                    @if ($region->highlights)
                                        <ul class="mt-5 flex flex-wrap gap-2">@foreach ($region->highlights as $h)<li class="chip-light">{{ $h }}</li>@endforeach</ul>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @php $abroad = $countries->where('slug', '!=', 'nepal')->where('trips_count', '>', 0)->values(); @endphp
            @if ($abroad->isNotEmpty())
                <div class="container-page relative mt-14 sm:mt-20">
                    <x-site.gear icon="backpack" class="gear-float absolute -top-16 right-[8%] hidden w-24 text-navy-800/15 lg:block" style="--r: -10deg" data-parallax="-0.1" />
                    <p class="eyebrow">Beyond Nepal</p>
                    <div @class(['mt-6 grid gap-4', 'md:grid-cols-2' => $abroad->count() === 2, 'md:grid-cols-3' => $abroad->count() >= 3]) data-stagger>
                        @foreach ($abroad as $country)
                            @php $cm = $country->getFirstMedia('hero') ?? $country->trips()->published()->whereHas('media')->with('media')->first()?->getFirstMedia('hero'); @endphp
                            <a href="{{ url($country->publicPath()) }}" class="group relative flex h-48 items-end overflow-hidden rounded-[1.75rem] bg-navy-900 p-6 text-white sm:h-56 sm:p-7">
                                <x-site.picture :media="$cm" :alt="$country->name" sizes="33vw" class="absolute inset-0 h-full w-full transition duration-[1.4s] group-hover:scale-105" />
                                <div class="absolute inset-0 bg-gradient-to-t from-navy-950/85 to-navy-950/10"></div>
                                <span class="relative">
                                    <span class="block font-display text-3xl sm:text-4xl">{{ $country->name }}</span>
                                    <span class="mt-1 block text-sm text-white/75">{{ $country->tagline ?? $country->trips_count.' journeys' }}</span>
                                </span>
                                <x-heroicon-m-arrow-up-right class="relative ml-auto size-6 shrink-0 transition group-hover:translate-x-1 group-hover:-translate-y-1" />
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- ============================== GROUP DEPARTURES ============================== --}}
    @if ($departures->isNotEmpty() || $fixedTrips->isNotEmpty())
        <x-site.ridge variant="terraces" from="#f4efe6" to="#082047" back="#5e8796" lines="#173e7e" />
        <section class="relative overflow-hidden bg-navy-800 pt-10 pb-14 text-stone-100 lg:pt-14 lg:pb-20">
            <div class="topo pointer-events-none absolute inset-0 opacity-20 invert"></div>
            <x-site.gear icon="flags" class="absolute top-6 right-[5%] hidden w-40 text-saffron-300/40 lg:block" data-parallax="-0.06" />
            <div class="container-page relative">
                <div class="flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                    <x-site.section-heading light :eyebrow="$home['departures_eyebrow']" :title="str(e($home['departures_title']))->replace(', ', ', <em class=\'text-saffron-300\'>')->append(str_contains($home['departures_title'], ', ') ? '</em>' : '')" :intro="$home['departures_intro']" />
                    <a href="{{ route('departures') }}" class="btn-ghost-light shrink-0" data-reveal>All departure dates</a>
                </div>

                <div class="mt-10 grid gap-4 sm:mt-14 sm:gap-5 md:grid-cols-2 xl:grid-cols-3" data-stagger>
                    @if ($departures->isNotEmpty())
                        @foreach ($departures as $d)
                            <a href="{{ url($d->trip->publicPath()) }}?departure={{ $d->id }}#enquire" class="ticket group relative flex overflow-hidden rounded-[1.75rem] bg-stone-100 text-ink outline-none">
                                <div class="ticket__stub flex w-22 shrink-0 flex-col items-center justify-center border-r-2 border-dashed border-stone-300 bg-saffron-300/30 px-2 py-5 text-center sm:w-28 sm:px-3 sm:py-6">
                                    <span class="text-xs font-semibold uppercase tracking-[0.2em] text-terracotta-600">{{ $d->start_date->format('M') }}</span>
                                    <span class="ticket__day font-display text-4xl leading-none sm:text-5xl text-navy-800">{{ $d->start_date->format('d') }}</span>
                                    <span class="mt-1 text-xs text-stone-500">{{ $d->start_date->format('Y') }}</span>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col p-5 sm:p-6">
                                    <p class="text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-stone-500 sm:text-[0.7rem] sm:tracking-[0.16em]">{{ $d->trip->destination?->name }} · {{ $d->trip->durationLabel() }}</p>
                                    <h3 class="mt-2 font-display text-xl leading-snug text-navy-800"><span class="ticket__title">{{ $d->trip->title }}</span></h3>
                                    <div class="mt-auto flex items-end justify-between gap-3 pt-4 sm:pt-5">
                                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-saffron-300/60 text-ink' => $d->seatsLeft() <= 3, 'bg-navy-100 text-navy-800' => $d->seatsLeft() > 3, 'whitespace-nowrap' => true])>{{ $d->seatsLeft() }} seats left</span>
                                        <span class="ticket__price font-display text-xl whitespace-nowrap text-navy-800 sm:text-2xl">{{ $d->effectivePrice() ? 'US$'.number_format($d->effectivePrice()) : 'On request' }}<span class="ticket__arrow" aria-hidden="true"><x-heroicon-m-arrow-right class="size-4 text-terracotta-600" /></span></span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    @else
                        @foreach ($fixedTrips as $trip)
                            <a href="{{ url($trip->publicPath()) }}#departures" class="ticket group relative flex overflow-hidden rounded-[1.75rem] bg-stone-100 text-ink outline-none">
                                <div class="ticket__stub flex w-22 shrink-0 flex-col items-center justify-center border-r-2 border-dashed border-stone-300 bg-saffron-300/30 px-2 py-5 text-center sm:w-28 sm:px-3 sm:py-6">
                                    <x-heroicon-o-calendar-days class="size-7 text-terracotta-600" />
                                    <span class="mt-2 text-xs font-semibold uppercase tracking-[0.2em] text-terracotta-600">Daily</span>
                                    <span class="mt-1 text-[0.7rem] text-stone-500">from {{ $trip->earliestStartDate()->format('j M') }}</span>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col p-5 sm:p-6">
                                    <p class="text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-stone-500 sm:text-[0.7rem] sm:tracking-[0.16em]">{{ $trip->destination?->name }} · {{ $trip->durationLabel() }}</p>
                                    <h3 class="mt-2 font-display text-xl leading-snug text-navy-800"><span class="ticket__title">{{ $trip->title }}</span></h3>
                                    <div class="mt-auto flex items-end justify-between gap-3 pt-4 sm:pt-5">
                                        <span class="rounded-full bg-navy-100 px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-navy-800">Join any day</span>
                                        <span class="ticket__price font-display text-xl whitespace-nowrap text-navy-800 sm:text-2xl">{{ $trip->displayPrice() ? 'US$'.number_format($trip->displayPrice()) : 'On request' }}<span class="ticket__arrow" aria-hidden="true"><x-heroicon-m-arrow-right class="size-4 text-terracotta-600" /></span></span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ============================== WHY US (bento) ============================== --}}
    <x-site.ridge variant="snow" :from="$departures->isNotEmpty() || $fixedTrips->isNotEmpty() ? '#082047' : '#f4efe6'" to="#f4efe6" back="#9db8c2" snow="#dde7ea" />
    <section class="relative pt-10 pb-12 lg:pt-14 lg:pb-16">
        <x-site.gear icon="tent" class="gear-float absolute top-2 left-[7%] hidden w-28 text-navy-800/15 lg:block" style="--r: -6deg" data-parallax="-0.08" />
        <x-site.gear icon="boot" class="gear-float absolute top-6 right-[7%] hidden w-24 text-terracotta-500/25 lg:block" style="--r: 10deg" data-parallax="-0.12" />
        <div class="container-page">
            <x-site.section-heading :eyebrow="$home['why_eyebrow']" :title="e($home['why_title'])" align="center" />
            <div class="mt-10 grid gap-3 sm:mt-16 sm:gap-4 md:grid-cols-2 lg:grid-cols-12 lg:grid-rows-2" data-stagger>
                <div class="relative flex min-h-[20rem] flex-col justify-end overflow-hidden rounded-[1.75rem] bg-navy-900 p-6 text-white sm:min-h-[24rem] sm:rounded-[2rem] sm:p-8 md:col-span-2 lg:col-span-6 lg:row-span-2 lg:p-12">
                    @if ($collage->count() >= 3)
                        <x-site.picture :model="$collage[2]" collection="hero" sizes="50vw" class="absolute inset-0 h-full w-full opacity-70" />
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-navy-950 via-navy-950/40 to-transparent"></div>
                    <div class="relative">
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#34E0A1] px-3 py-1.5 text-xs font-bold text-ink"><x-heroicon-s-trophy class="size-4" /> Tripadvisor</span>
                        <p class="mt-5 font-display text-3xl leading-tight sm:text-4xl lg:text-5xl">{{ $reviews['tripadvisor_award'] ?? "Travellers' Choice" }}</p>
                        <p class="mt-3 max-w-md text-white/80">{{ $home['why_award_text'] }}</p>
                    </div>
                </div>
                @php $tones = ['bg-stone-200/70', 'bg-saffron-300/35', 'bg-glacier-100', 'bg-terracotta-500 text-white']; @endphp
                @foreach (collect($home['why_tiles'])->take(4)->values()->map(fn ($t, $i) => [$t['title'] ?? '', $t['text'] ?? '', $t['icon'] ?? 'check-badge', $tones[$i % 4]]) as [$title, $text, $icon, $tone])
                    <div class="flex flex-col rounded-[1.75rem] p-6 sm:min-h-[15rem] sm:rounded-[2rem] sm:p-8 lg:col-span-3 {{ $tone }}">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-8 sm:size-9 {{ str_contains($tone, 'text-white') ? 'text-white' : 'text-terracotta-500' }}" />
                        <h3 class="mt-auto pt-6 font-display text-[1.375rem] sm:pt-10 sm:text-2xl {{ str_contains($tone, 'text-white') ? '!text-white' : '' }}">{{ $title }}</h3>
                        <p class="mt-2 {{ str_contains($tone, 'text-white') ? 'text-white/85' : 'text-ink-soft' }}">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================== REVIEWS (double marquee) ============================== --}}
    @if ($testimonials->isNotEmpty())
        @php $rows = $testimonials->count() >= 6 ? $testimonials->split(2) : collect([$testimonials]); @endphp
        <x-site.ridge variant="terraces" from="#f4efe6" to="#eee8dc" back="#e2d9c8" lines="#ddd3c0" />
        <section class="overflow-hidden bg-stone-200/50 pt-8 pb-14 lg:pt-12 lg:pb-20">
            <div class="container-page flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                <x-site.section-heading :eyebrow="$home['reviews_eyebrow']" :title="e($home['reviews_title'])" />
                <a href="{{ route('reviews') }}" class="flex items-center gap-4 rounded-full bg-stone-50 py-2 pr-6 pl-2 ring-1 ring-stone-300/60 transition hover:ring-navy-500" data-reveal>
                    <span class="flex size-11 items-center justify-center rounded-full bg-white shadow-sm">
                        <svg viewBox="0 0 24 24" class="size-6" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.7z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 7.9-2.9l-3.9-3c-1.1.7-2.4 1.2-4 1.2-3.1 0-5.7-2.1-6.6-4.9H1.4v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.4 14.4a7.2 7.2 0 0 1 0-4.7V6.6h-4a12 12 0 0 0 0 10.8z"/><path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.4 6.6l4 3.1C6.3 6.9 8.9 4.8 12 4.8z"/></svg>
                    </span>
                    <span><span class="block font-display text-xl leading-none text-navy-800">{{ $reviews['google_label'] ?? 'Excellent' }}</span><span class="text-xs text-ink-soft">{{ $reviews['google_count'] ?? 78 }} Google reviews · read all</span></span>
                </a>
            </div>
            <div class="mt-10 space-y-4 sm:mt-14 sm:space-y-5">
                @foreach ($rows as $r => $row)
                    <div @class(['marquee', 'marquee--reverse' => $r === 1]) style="--speed: {{ 70 + $r * 15 }}s; --gap: 1.25rem">
                        @for ($copy = 0; $copy < 2; $copy++)
                            <div class="marquee__track" @if ($copy) aria-hidden="true" @endif>
                                @foreach ($row as $t)
                                    <figure class="flex w-[18.5rem] shrink-0 flex-col rounded-[1.75rem] bg-stone-50 p-6 ring-1 ring-stone-300/60 sm:w-[26rem] sm:p-7">
                                        <div class="flex gap-0.5 text-saffron-500">@for ($i = 0; $i < $t->rating; $i++)<x-heroicon-s-star class="size-4" />@endfor</div>
                                        <blockquote class="mt-4 line-clamp-5 text-ink-soft">“{{ $t->body }}”</blockquote>
                                        <figcaption class="mt-auto flex items-center gap-3 pt-6">
                                            <span class="flex size-10 items-center justify-center rounded-full bg-navy-800 font-display text-stone-100">{{ str($t->author_name)->substr(0, 1)->upper() }}</span>
                                            <span><span class="block text-sm font-semibold text-navy-800">{{ $t->author_name }}</span><span class="block text-xs text-stone-500">{{ $t->author_country ?? ucfirst($t->source).' review' }}</span></span>
                                        </figcaption>
                                    </figure>
                                @endforeach
                            </div>
                        @endfor
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================== JOURNAL ============================== --}}
    @if ($posts->isNotEmpty())
        @if ($testimonials->isNotEmpty())<x-site.ridge variant="peaks" from="#eee8dc" to="#f4efe6" back="#e2d9c8" />@endif
        <section class="relative pt-10 pb-6 lg:pt-14 lg:pb-10">
            <x-site.gear icon="poles" class="gear-float absolute top-0 left-[44%] hidden w-20 text-navy-800/15 lg:block" style="--r: -8deg" data-parallax="-0.1" />
            <div class="container-page">
                <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                    <x-site.section-heading :eyebrow="$home['journal_eyebrow']" :title="e($home['journal_title'])" />
                    <a href="{{ route('blog.index') }}" class="link-arrow shrink-0" data-reveal>All stories <x-heroicon-m-arrow-right class="size-4" /></a>
                </div>
                <div class="mt-10 grid gap-10 sm:mt-14 lg:grid-cols-12 lg:gap-12">
                    <x-site.post-card :post="$posts[0]" large class="lg:col-span-7" data-reveal />
                    <div class="grid content-start gap-8 sm:grid-cols-2 lg:col-span-5 lg:flex lg:flex-col" data-stagger>
                        @foreach ($posts->slice(1) as $post)
                            <article class="group grid grid-cols-[6rem_1fr] items-center gap-4 sm:grid-cols-1 sm:gap-5 lg:grid-cols-[9.5rem_1fr] lg:border-b lg:border-stone-300/70 lg:pb-8">
                                <a href="{{ url($post->publicPath()) }}" class="block aspect-square overflow-hidden rounded-[1.5rem] sm:aspect-[4/3] lg:aspect-square">
                                    <x-site.picture :model="$post" collection="hero" sizes="(min-width: 1024px) 10rem, (min-width: 640px) 45vw, 7rem" class="h-full w-full transition duration-[1.4s] group-hover:scale-105" />
                                </a>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-x-3 text-[0.7rem] font-semibold uppercase tracking-[0.18em] text-stone-500">
                                        @if ($post->category)<span class="text-terracotta-500">{{ $post->category->name }}</span>@endif
                                        @if ($post->reading_minutes)<span>{{ $post->reading_minutes }} min read</span>@endif
                                    </p>
                                    <h3 class="mt-2 font-display text-xl leading-snug text-navy-800 lg:text-2xl"><a href="{{ url($post->publicPath()) }}" class="decoration-terracotta-500/40 decoration-1 underline-offset-4 group-hover:underline">{{ $post->title }}</a></h3>
                                </div>
                            </article>
                        @endforeach

                        {{-- Field-notes card: points planners to the travel guide. --}}
                        <a href="{{ url('/travel-guide') }}" class="group relative flex min-h-[13rem] flex-col justify-end overflow-hidden rounded-[1.75rem] bg-navy-900 p-6 sm:rounded-[2rem] sm:p-8 text-stone-100 sm:col-span-2 lg:mt-auto">
                            <div class="topo pointer-events-none absolute inset-0 opacity-15 invert"></div>
                            <x-site.gear icon="map" class="absolute -top-3 -right-3 w-36 rotate-12 text-saffron-300/30 transition duration-700 group-hover:rotate-0" />
                            <p class="eyebrow eyebrow-light relative">Field notes</p>
                            <p class="relative mt-4 max-w-sm font-display text-2xl leading-snug text-white">Permits, seasons, kit lists and altitude: everything to know before you go.</p>
                            <span class="relative mt-5 inline-flex items-center gap-2 text-sm font-semibold text-saffron-300">Read the travel guide <x-heroicon-m-arrow-right class="size-4 transition group-hover:translate-x-1" /></span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <x-site.altitude-meter />
</x-layouts.site>

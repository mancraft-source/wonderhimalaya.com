{{-- Certification logos. `$logos` from App\Support\HeaderLogos. `$tiled` puts each on its own white tile (phones, tablets);
     inside the white desktop capsule they need none. --}}
@php $tiled ??= true; @endphp
<ul @class(['flex items-center', 'gap-2' => $tiled, 'gap-4' => ! $tiled]) aria-label="Certifications and memberships">
    @foreach ($logos as $logo)
        <li @class(['hidden sm:block' => $loop->index > 1])>
            <{{ $logo['url'] ? 'a' : 'span' }} @if ($logo['url']) href="{{ $logo['url'] }}" target="_blank" rel="noopener" @endif
                @class(['flex items-center justify-center', 'h-11 rounded-xl bg-white px-2 py-1 shadow-[0_6px_18px_-10px_rgba(1,9,30,0.5)] ring-1 ring-stone-300/60' => $tiled, 'h-10' => ! $tiled])>
                <img src="{{ $logo['src'] }}" alt="{{ $logo['name'] }}" title="{{ $logo['name'] }}" class="h-full w-auto max-w-20 object-contain">
            </{{ $logo['url'] ? 'a' : 'span' }}>
        </li>
    @endforeach
</ul>

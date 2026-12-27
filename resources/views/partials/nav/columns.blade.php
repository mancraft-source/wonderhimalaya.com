{{-- Text columns of a desktop dropdown. `$items`: resolved menu links; an item with children becomes a headed column,
     links without children are collected into one list. --}}
@php
    $groups = [];
    foreach ($items as $item) {
        if ($item['children']) {
            $groups[] = ['heading' => $item, 'links' => $item['children']];
        } elseif ($groups && $groups[array_key_last($groups)]['heading'] === null) {
            $groups[array_key_last($groups)]['links'][] = $item;
        } else {
            $groups[] = ['heading' => null, 'links' => [$item]];
        }
    }
    $columns = min(count($groups), $max ?? 3);
@endphp
<div @class(['gap-x-8 xl:gap-x-14', 'columns-2' => $columns === 2, 'columns-3' => $columns === 3, 'columns-3 xl:columns-4' => $columns >= 4])>
    @foreach ($groups as $group)
        <div class="mega-item mb-8 break-inside-avoid" style="--i: {{ $loop->index }}">
            @if ($group['heading'])
                <p class="mb-2.5 font-display text-xl leading-snug text-navy-800">
                    @if ($group['heading']['url'])
                        <a href="{{ $group['heading']['url'] }}" @if ($group['heading']['new_tab']) target="_blank" rel="noopener" @endif class="transition-colors hover:text-terracotta-500">{{ $group['heading']['label'] }}</a>
                    @else
                        {{ $group['heading']['label'] }}
                    @endif
                    @if ($group['heading']['meta'])<span class="ml-1.5 font-sans text-xs whitespace-nowrap text-ink-soft">{{ $group['heading']['meta'] }}</span>@endif
                </p>
            @endif
            <ul>
                @foreach ($group['links'] as $link)
                    <li>
                        @if ($link['url'])
                            <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif class="group/link block py-1.5 text-sm leading-snug text-ink-soft transition-colors hover:text-terracotta-600">
                                <span class="mega-underline">{{ $link['label'] }}</span>@if ($link['meta'])<span class="whitespace-nowrap text-ink-soft/80"> – {{ $link['meta'] }}</span>@endif
                            </a>
                        @else
                            <span class="block py-1.5 text-sm leading-snug text-ink-soft">{{ $link['label'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>

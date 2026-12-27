{{-- One level of the menu tree; calls itself for the items below. --}}
@php
    $icons = [
        'trip' => 'heroicon-m-map', 'destination' => 'heroicon-m-map-pin', 'activity' => 'heroicon-m-flag', 'page' => 'heroicon-m-document-text',
        'post_category' => 'heroicon-m-tag', 'latest_posts' => 'heroicon-m-newspaper', 'url' => 'heroicon-m-link', 'heading' => 'heroicon-m-bars-3-bottom-left',
    ];
@endphp
<ul class="menu-tree-list" data-menu-list="{{ $parent }}">
    @foreach ($items as $item)
        @php
            $label = $resolver->label($item) ?: 'Untitled item';
            $problem = $resolver->problem($item);
            $detail = $item['type'] === 'url' ? $item['url'] : ($item['show_meta'] ? $resolver->meta($item) : null);
            $nests = $depth < \App\Support\Navigation\MenuTree::MAX_DEPTH && $item['type'] !== 'latest_posts';
        @endphp
        <li data-menu-item="{{ $item['id'] }}" wire:key="menu-item-{{ $item['id'] }}" x-data="{ on: false }" x-on:menu-open.self="on = true" x-on:menu-close.self="on = false">
            <div @class(['menu-tree-row', 'is-hidden' => $item['hidden'], 'is-top' => $depth === 1])>
                @unless ($disabled)
                    <button type="button" data-menu-handle class="menu-tree-handle" x-on:keydown="nudge($event, @js($item['id']))" aria-label="Move {{ $label }} (arrow keys)"><x-heroicon-m-bars-3 /></button>
                @endunless
                @if ($item['children'])
                    <button type="button" class="menu-tree-fold" x-on:click="on = ! on" x-bind:aria-expanded="on" aria-label="Show items under {{ $label }}"><x-heroicon-m-chevron-right x-bind:class="on && 'is-open'" /></button>
                @else
                    <span class="menu-tree-fold"></span>
                @endif
                <span class="menu-tree-type" title="{{ \App\Support\Navigation\MenuResolver::TYPES[$item['type']] }}"><x-dynamic-component :component="$icons[$item['type']]" /></span>
                <span class="menu-tree-label">
                    <span>{{ $label }}</span>
                    @if ($detail)<small>{{ $detail }}</small>@endif
                </span>
                @if ($item['children'])<span class="menu-tree-count">{{ count($item['children']) }}</span>@endif
                @if ($problem)<x-filament::badge color="warning" size="sm">{{ $problem }}</x-filament::badge>@endif
                @if ($item['hidden'])<x-filament::badge color="gray" size="sm">Hidden</x-filament::badge>@endif
                @unless ($disabled)
                    <span class="menu-tree-actions">
                        @if ($nests)
                            <button type="button" title="Add item under this" aria-label="Add item under {{ $label }}" x-on:click="on = true" wire:click="mountAction('addItem', { parent: '{{ $item['id'] }}' }, { schemaComponent: '{{ $key }}' })"><x-heroicon-m-plus /></button>
                        @endif
                        <button type="button" title="Edit" aria-label="Edit {{ $label }}" wire:click="mountAction('editItem', { id: '{{ $item['id'] }}' }, { schemaComponent: '{{ $key }}' })"><x-heroicon-m-pencil-square /></button>
                        <button type="button" title="{{ $item['hidden'] ? 'Show' : 'Hide' }}" aria-label="{{ $item['hidden'] ? 'Show' : 'Hide' }} {{ $label }}" x-on:click="call('toggleItem', { id: @js($item['id']) })">@if ($item['hidden'])<x-heroicon-m-eye-slash />@else<x-heroicon-m-eye />@endif</button>
                        <button type="button" title="Duplicate" aria-label="Duplicate {{ $label }}" x-on:click="call('duplicateItem', { id: @js($item['id']) })"><x-heroicon-m-square-2-stack /></button>
                        <button type="button" class="is-danger" title="Remove" aria-label="Remove {{ $label }}" wire:click="mountAction('deleteItem', { id: '{{ $item['id'] }}' }, { schemaComponent: '{{ $key }}' })"><x-heroicon-m-trash /></button>
                    </span>
                @endunless
            </div>
            @if ($nests)
                <div @class(['menu-tree-children', 'is-empty' => $item['children'] === []]) @if ($item['children']) x-show="on" x-cloak @endif>
                    @include('filament.forms.menu-tree-items', ['items' => $item['children'], 'parent' => $item['id'], 'depth' => $depth + 1])
                </div>
            @endif
        </li>
    @endforeach
</ul>

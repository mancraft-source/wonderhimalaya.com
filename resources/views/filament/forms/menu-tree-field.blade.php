@php
    $key = $getKey();
    $items = $getItems();
    $disabled = $isDisabled();
    $resolver = new \App\Support\Navigation\MenuResolver($items);
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="menu-tree"
        x-data="{
            dragging: false,
            hoverItem: null,
            hoverTimer: null,
            {{-- While dragging, resting on a folded item opens it, so you can drop inside. --}}
            trackDrag(x, y) { if (this.dragging) { this.hoverOpen(document.elementFromPoint(x, y)?.closest('.menu-tree-row')?.parentElement ?? null) } },
            hoverOpen(item) {
                if (item === this.hoverItem) { return }
                clearTimeout(this.hoverTimer)
                this.hoverItem = item
                this.hoverTimer = item && ! item.classList.contains('menu-tree-ghost') ? setTimeout(() => item.dispatchEvent(new CustomEvent('menu-open')), 450) : null
            },
            init() { this.$nextTick(() => this.boot()); this.off = Livewire.hook('morphed', () => this.$nextTick(() => this.boot())) },
            destroy() { this.off?.() },
            call(method, args) { return $wire.callSchemaComponentMethod(@js($key), method, args) },
            boot() {
                if (@js($disabled)) { return }
                this.$root.querySelectorAll('[data-menu-list]').forEach((list) => {
                    if (list._sortable) { return }
                    list._sortable = window.Sortable.create(list, {
                        group: 'menu-items',
                        handle: '[data-menu-handle]',
                        draggable: '[data-menu-item]',
                        animation: 120,
                        fallbackOnBody: true,
                        {{-- Only the edges of a row reorder; its middle is for opening folded items. --}}
                        invertSwap: true,
                        swapThreshold: 0.5,
                        ghostClass: 'menu-tree-ghost',
                        onStart: () => this.dragging = true,
                        onEnd: (evt) => {
                            this.dragging = false
                            this.hoverOpen(null)
                            const args = { id: evt.item.dataset.menuItem, parentId: evt.to.dataset.menuList || null, index: evt.newDraggableIndex }
                            const moved = evt.from !== evt.to || evt.oldIndex !== evt.newIndex
                            {{-- Put the row back: Livewire redraws the list from the new order. --}}
                            evt.item.remove()
                            evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] ?? null)
                            if (moved) { this.call('moveItem', args) }
                        },
                    })
                })
            },
            nudge(event, id) {
                const direction = { ArrowUp: 'up', ArrowDown: 'down', ArrowRight: 'in', ArrowLeft: 'out' }[event.key]
                if (! direction) { return }
                event.preventDefault()
                this.call('nudgeItem', { id, direction }).then(() => this.$nextTick(() => {
                    for (let row = this.$root.querySelector(`[data-menu-item='${id}']`)?.parentElement?.closest('[data-menu-item]'); row; row = row.parentElement.closest('[data-menu-item]')) { row.dispatchEvent(new CustomEvent('menu-open')) }
                    this.$nextTick(() => this.$root.querySelector(`[data-menu-item='${id}'] [data-menu-handle]`)?.focus())
                }))
            },
        }"
        x-on:dragover.capture="trackDrag($event.clientX, $event.clientY)"
        x-on:touchmove.passive.capture="trackDrag($event.touches[0].clientX, $event.touches[0].clientY)"
        x-bind:class="dragging && 'is-dragging'"
    >
        @unless ($disabled)
            <div class="menu-tree-bar">
                <p>Drag <x-heroicon-m-bars-3 class="menu-tree-inline-icon" /> to reorder, or drop an item inside another to nest it. With the keyboard: focus the handle and use the arrow keys.</p>
                <div class="menu-tree-bar-actions">
                    <x-filament::link tag="button" type="button" color="gray" size="sm" x-on:click="$root.querySelectorAll('[data-menu-item]').forEach((el) => el.dispatchEvent(new CustomEvent('menu-open')))">Open all</x-filament::link>
                    <x-filament::link tag="button" type="button" color="gray" size="sm" x-on:click="$root.querySelectorAll('[data-menu-item]').forEach((el) => el.dispatchEvent(new CustomEvent('menu-close')))">Close all</x-filament::link>
                </div>
            </div>
        @endunless

        @include('filament.forms.menu-tree-items', ['items' => $items, 'parent' => null, 'depth' => 1])

        @if ($items === [])
            <p class="menu-tree-empty">This menu is empty.</p>
        @endif

        @unless ($disabled)
            <x-filament::button type="button" color="gray" icon="heroicon-m-plus" wire:click="mountAction('addItem', {}, { schemaComponent: '{{ $key }}' })">Add top-level item</x-filament::button>
        @endunless
    </div>
</x-dynamic-component>

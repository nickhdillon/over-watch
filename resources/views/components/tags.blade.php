@props(['project_tags', 'project_id', 'model' => 'tags'])

<flux:field
    wire:key="ticket-tags-{{ $project_id ?? 'none' }}"
    x-data="{
        selected: $wire.entangle(@js($model)),

        init() {
            this.selected = this.normalize(this.selected);

            this.$watch('selected', (value) => {
                const normalized = this.normalize(value);

                if (JSON.stringify(normalized) !== JSON.stringify(value)) {
                    this.selected = normalized;
                }
            });
        },

        normalize(value) {
            return [...new Set((Array.isArray(value) ? value : []).filter(Boolean))].sort();
        },

        has(tag) {
            return this.selected.includes(tag);
        },

        remove(tag) {
            this.selected = this.selected.filter((value) => value !== tag);
        },
    }"
>
    <flux:label>
        Tags
    </flux:label>

    <flux:select
        variant="listbox"
        searchable
        multiple
        placeholder="Select tags"
        clearable
        x-model="selected"
    >
        <x-slot name="search">
            <flux:select.search form class="px-4" placeholder="Search tags..." />
        </x-slot>

        @foreach ($project_tags as $tag)
            <flux:select.option value="{{ $tag['name'] }}">
                {{ $tag['name'] }}
            </flux:select.option>
        @endforeach
    </flux:select>

    <flux:error :name="$model" />

    <div x-cloak x-show="selected.length" class="flex flex-wrap gap-1.5">
        @foreach ($project_tags as $tag)
            <flux:badge
                size="sm"
                :color="$tag['color'] ?? 'emerald'"
                x-show="has({{ Js::from($tag['name']) }})"
            >
                {{ $tag['name'] }}

                <flux:badge.close x-on:click="remove({{ Js::from($tag['name']) }})" />
            </flux:badge>
        @endforeach
    </div>
</flux:field>

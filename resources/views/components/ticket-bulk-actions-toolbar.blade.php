@use('App\Enums\Priority', 'Priority')
@use('App\Enums\Status', 'Status')

@props(['releases', 'release' => null])

<div
    x-cloak
    x-show="selectedTickets.length"
    x-transition
    class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 items-center gap-2 rounded-xl border border-neutral-200 bg-white pl-4 pr-2 py-1.5 shadow-lg sm:flex dark:border-neutral-700 dark:bg-neutral-900"
>
    <p class="flex items-center gap-1.5 text-sm font-medium text-neutral-700 dark:text-neutral-200">
        <span
            x-text="selectedTickets.length"
            class="inline-flex size-5 items-center justify-center rounded-full bg-neutral-200/75 text-xs dark:bg-neutral-700"
        ></span>

        selected
    </p>

    <flux:button
        type="button"
        variant="ghost"
        size="sm"
        x-on:click="selectAll()"
    >
        Select all
    </flux:button>

    <flux:separator vertical class="my-1.5" />

    <div class="flex items-center">
        <flux:dropdown position="top">
            <flux:button size="sm" variant="ghost" icon="check-circle">
                Status
            </flux:button>

            <flux:menu>
                @foreach (Status::cases() as $status)
                    <flux:menu.item
                        x-on:click="runBulkAction('updateTicketsStatus', '{{ $status->value }}')"
                        class="gap-2"
                    >
                        <span class="{{ $status->indicatorColors() }} size-3.5 rounded-sm"></span>

                        {{ $status->label() }}
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>

        <flux:dropdown position="top">
            <flux:button size="sm" variant="ghost" icon="chevron-double-up">
                Priority
            </flux:button>

            <flux:menu>
                @foreach (Priority::cases() as $priority)
                    <flux:menu.item
                        x-on:click="runBulkAction('updateTicketsPriority', '{{ $priority->value }}')"
                        class="gap-2"
                    >
                        <flux:icon :icon="$priority->icon()" class="size-4 {{ $priority->color() }} stroke-[2.5px]" />

                        {{ $priority->label() }}
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>

        @if ($release || $releases->isNotEmpty())
            <div
                @unless ($release)
                    x-show="@js($releases->pluck('project_id')->unique()->values()).includes(selectedProjectId())"
                @endunless
            >
                <flux:dropdown position="top">
                    <flux:button size="sm" variant="ghost" icon="flag">
                        Release
                    </flux:button>

                    <flux:menu class="max-h-80 overflow-y-auto">
                        @if ($releases->isNotEmpty())
                            <flux:menu.heading>{{ $release ? 'Move to' : 'Add to' }}</flux:menu.heading>
                        @endif

                        @foreach ($releases as $option)
                            {{-- Removed rather than hidden, as the menu's arrow keys would still stop on hidden items. --}}
                            <template x-if="selectedProjectId() === {{ $option->project_id }}">
                                <flux:menu.item
                                    x-on:click="runBulkAction('addTicketsToRelease', {{ $option->id }})"
                                    class="gap-2"
                                >
                                    <flux:badge :color="$option->project->color?->value" size="sm">
                                        {{ $option->project->key }}
                                    </flux:badge>

                                    {{ $option->name }}
                                </flux:menu.item>
                            </template>
                        @endforeach

                        <template x-if="anySelectedInRelease()">
                            <div>
                                @if ($releases->isNotEmpty())
                                    <flux:menu.separator />
                                @endif

                                <flux:menu.item icon="x-mark" x-on:click="runBulkAction('removeTicketsFromRelease')">
                                    {{ $release ? 'Remove from this release' : 'Remove from release' }}
                                </flux:menu.item>
                            </div>
                        </template>
                    </flux:menu>
                </flux:dropdown>
            </div>
        @endif
    </div>

    <flux:separator vertical class="my-1.5" />

    <div class="flex items-center">
        <flux:button
            type="button"
            variant="ghost"
            size="sm"
            icon="trash"
            x-on:click="$flux.modal('delete-selected-tickets').show()"
        >
            Delete
        </flux:button>

        <flux:button
            type="button"
            variant="ghost"
            size="sm"
            icon="x-mark"
            aria-label="Clear selection"
            x-on:click="clearSelection()"
        />
    </div>
</div>

<flux:modal name="delete-selected-tickets" class="w-90! sm:w-120!">
    <div class="space-y-6 text-left">
        <div class="space-y-4!">
            <flux:heading size="lg" class="font-semibold -mt-1.5!">
                Delete Tickets?
            </flux:heading>

            <flux:subheading>
                Are you sure you want to delete the selected tickets (<span x-text="selectedTickets.length"></span>)?
                This can't be undone.
            </flux:subheading>
        </div>

        <div class="flex gap-2">
            <flux:spacer />

            <flux:modal.close>
                <flux:button variant="ghost" size="sm">
                    Cancel
                </flux:button>
            </flux:modal.close>

            <flux:button
                type="button"
                variant="danger"
                size="sm"
                x-on:click="
                    $flux.modal('delete-selected-tickets').close();
                    runBulkAction('deleteTickets');
                "
            >
                Confirm
            </flux:button>
        </div>
    </div>
</flux:modal>

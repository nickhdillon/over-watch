@use('App\Enums\Status', 'Status')

@props(['ticket', 'compact' => false])

@if ($ticket->due_date)
    @php
        $due_date = $ticket->due_date;
        $is_done = $ticket->status === Status::DONE;

        [$prefix, $colors] = match (true) {
            $is_done => ['Due', 'text-neutral-500 dark:text-neutral-400'],
            $due_date->lt(today()) => ['Overdue', 'text-red-600 dark:text-red-400'],
            $due_date->isToday() => ['Due today', 'text-amber-600 dark:text-amber-400'],
            $due_date->isTomorrow() => ['Due tomorrow', 'text-amber-600 dark:text-amber-400'],
            default => ['Due', 'text-neutral-500 dark:text-neutral-400'],
        };

        $is_nearby = $due_date->between(today()->subMonths(6), today()->addMonths(6));
        $label = "{$prefix} · {$due_date->format('M j, Y')}";
    @endphp

    <span {{ $attributes->class('pointer-events-auto relative z-20 flex shrink-0') }}>
        <flux:tooltip :content="$label">
            <span class="flex items-center gap-1 whitespace-nowrap text-xs font-medium {{ $colors }}">
                <flux:icon.calendar variant="outline" class="size-3.5 shrink-0 stroke-2" aria-hidden="true" />

                <span class="sr-only">{{ $label }}</span>

                <span aria-hidden="true" @class(['hidden sm:inline' => $compact])>
                    {{ $due_date->format($is_nearby ? 'M j' : 'M j, Y') }}
                </span>
            </span>
        </flux:tooltip>
    </span>
@endif

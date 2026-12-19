<?php

declare(strict_types=1);

namespace App\CommandPalette;

use App\Enums\Priority;
use App\Enums\Status;

/**
 * The built-in commands. Order here is the order inside each group.
 */
final class DefaultCommands
{
    public static function register(CommandRegistry $registry): void
    {
        $registry->register(...self::ticket(), ...self::project(), ...self::actions(), ...self::navigation());
    }

    /**
     * Commands for the ticket that's open in the ticket modal.
     *
     * @return list<Command>
     */
    private static function ticket(): array
    {
        $group = fn (CommandContext $ctx): string => "This ticket · {$ctx->ticket->issue_key}";
        $canEdit = fn (CommandContext $ctx): bool => $ctx->ticket !== null && $ctx->can('update', $ctx->ticket);

        return [
            Command::make('ticket.status', 'Change status…')
                ->group($group)
                ->sub(fn (CommandContext $ctx): ?string => $ctx->ticket->status?->label())
                ->icon('arrows-right-left')
                ->keywords('move', 'open', 'progress', 'review', 'done', 'close')
                ->when($canEdit)
                ->options(fn (CommandContext $ctx): array => collect(Status::cases())
                    ->map(fn (Status $status): array => [
                        'value' => $status->value,
                        'label' => $status->label(),
                        'dotClass' => $status->indicatorColors(),
                        'current' => $ctx->ticket->status === $status,
                    ])
                    ->all())
                ->handle(function (CommandContext $ctx, ?string $value): CommandResult {
                    $status = Status::from($value);

                    $ctx->ticket->update([
                        'status' => $status,
                        'completed_at' => $status === Status::DONE ? now() : null,
                    ]);

                    return CommandResult::toast("{$ctx->ticket->issue_key} moved to {$status->label()}")->refresh();
                }),

            Command::make('ticket.priority', 'Set priority…')
                ->group($group)
                ->sub(fn (CommandContext $ctx): ?string => $ctx->ticket->priority?->label())
                ->icon('flag')
                ->keywords('high', 'medium', 'low', 'urgent')
                ->when($canEdit)
                ->options(fn (CommandContext $ctx): array => collect(Priority::cases())
                    ->map(fn (Priority $priority): array => [
                        'value' => $priority->value,
                        'label' => $priority->label(),
                        'icon' => $priority->icon(),
                        'iconClass' => $priority->color(),
                        'current' => $ctx->ticket->priority === $priority,
                    ])
                    ->all())
                ->handle(function (CommandContext $ctx, ?string $value): CommandResult {
                    $priority = Priority::from($value);

                    $ctx->ticket->update(['priority' => $priority]);

                    return CommandResult::toast("{$ctx->ticket->issue_key} priority set to {$priority->label()}")->refresh();
                }),

            Command::make('ticket.assign', fn (CommandContext $ctx): string => $ctx->ticket->user_id === $ctx->user->id ? 'Unassign me' : 'Assign to me')
                ->group($group)
                ->icon('user')
                ->keywords('assignee', 'mine', 'take')
                ->when($canEdit)
                ->handle(function (CommandContext $ctx): CommandResult {
                    $mine = $ctx->ticket->user_id === $ctx->user->id;

                    $ctx->ticket->update(['user_id' => $mine ? null : $ctx->user->id]);

                    return CommandResult::toast($mine
                        ? "Unassigned you from {$ctx->ticket->issue_key}"
                        : "{$ctx->ticket->issue_key} assigned to you")->refresh();
                }),
        ];
    }

    /**
     * Commands for the project in the URL (or the open ticket's project).
     *
     * @return list<Command>
     */
    private static function project(): array
    {
        $group = fn (CommandContext $ctx): string => "Project · {$ctx->project->name}";
        $hasProject = fn (CommandContext $ctx): bool => $ctx->project !== null;

        return [
            Command::make('project.tickets', 'Go to project tickets')
                ->group($group)
                ->icon('ticket')
                ->keywords('board', 'list')
                ->when(fn (CommandContext $ctx): bool => $ctx->project !== null && ! $ctx->routeIs('project.tickets'))
                ->handle(fn (CommandContext $ctx): CommandResult => CommandResult::navigate(route('project.tickets', $ctx->project))),

            Command::make('project.releases', 'Go to project releases')
                ->group($group)
                ->icon('rocket-launch')
                ->when(fn (CommandContext $ctx): bool => $ctx->project !== null && ! $ctx->routeIs('project.releases'))
                ->handle(fn (CommandContext $ctx): CommandResult => CommandResult::navigate(route('project.releases', $ctx->project))),

            Command::make('project.tags', 'Manage tags')
                ->group($group)
                ->icon('tag')
                ->keywords('labels')
                ->when($hasProject)
                ->handle(fn (CommandContext $ctx): CommandResult => CommandResult::navigate(route('project.tags', $ctx->project))),

            Command::make('project.settings', 'Project settings')
                ->group($group)
                ->icon('cog-6-tooth')
                ->when(fn (CommandContext $ctx): bool => $ctx->project !== null && $ctx->can('update', $ctx->project))
                ->handle(fn (CommandContext $ctx): CommandResult => CommandResult::navigate(route('project.edit', $ctx->project))),
        ];
    }

    /**
     * @return list<Command>
     */
    private static function actions(): array
    {
        return [
            Command::make('ticket.create', 'New ticket')
                ->icon('plus')
                ->keywords('create', 'add', 'issue')
                // The ticket form modal only exists on these pages.
                ->when(fn (CommandContext $ctx): bool => $ctx->routeIs('dashboard', 'tickets', 'project.tickets', 'project.view', 'project.release.view'))
                ->handle(fn (): CommandResult => CommandResult::modal('ticket-form')),

            Command::make('appearance.toggle', 'Toggle dark mode')
                ->icon('moon')
                ->keywords('theme', 'light', 'appearance')
                ->handle(fn (): CommandResult => CommandResult::client('toggle-appearance')),
        ];
    }

    /**
     * @return list<Command>
     */
    private static function navigation(): array
    {
        $go = fn (string $id, string $label, string $route, string $icon): Command => Command::make($id, $label)
            ->group('Go to')
            ->icon($icon)
            ->when(fn (CommandContext $ctx): bool => ! $ctx->routeIs($route))
            ->handle(fn (): CommandResult => CommandResult::navigate(route($route)));

        return [
            $go('nav.dashboard', 'Overview', 'dashboard', 'home'),
            $go('nav.projects', 'Projects', 'projects', 'folder'),
            $go('nav.releases', 'Releases', 'releases', 'rocket-launch'),
            $go('nav.tickets', 'Tickets', 'tickets', 'ticket'),
            $go('nav.settings', 'Settings', 'profile.edit', 'cog-6-tooth'),
        ];
    }
}

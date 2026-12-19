<?php

declare(strict_types=1);

namespace App\CommandPalette;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;

/**
 * What the palette knows about where the user is right now.
 *
 * Only ever holds a project or ticket the user is allowed to view;
 * CommandPalette::context() is responsible for that check.
 */
final readonly class CommandContext
{
    public function __construct(
        public User $user,
        public ?string $route = null,
        public ?Project $project = null,
        public ?Ticket $ticket = null,
    ) {}

    public function routeIs(string ...$patterns): bool
    {
        if ($this->route === null) {
            return false;
        }

        foreach ($patterns as $pattern) {
            if (str($this->route)->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    public function can(string $ability, mixed $arguments): bool
    {
        return $this->user->can($ability, $arguments);
    }
}

<?php

declare(strict_types=1);

namespace App\CommandPalette;

use Illuminate\Support\Collection;

/**
 * Holds every command the palette knows about.
 *
 * Register new commands from a service provider:
 *
 *     app(CommandRegistry::class)->register(
 *         Command::make('release.ship', 'Mark release as shipped')->when(...)->handle(...)
 *     );
 */
final class CommandRegistry
{
    /** @var array<string, Command> */
    private array $commands = [];

    public function register(Command ...$commands): self
    {
        foreach ($commands as $command) {
            $this->commands[$command->id] = $command;
        }

        return $this;
    }

    /**
     * @return Collection<int, Command>
     */
    public function available(CommandContext $context): Collection
    {
        return collect($this->commands)
            ->filter(fn (Command $command): bool => $command->isAvailable($context))
            ->values();
    }

    public function find(string $id, CommandContext $context): ?Command
    {
        $command = $this->commands[$id] ?? null;

        return $command?->isAvailable($context) ? $command : null;
    }
}

<?php

declare(strict_types=1);

namespace App\CommandPalette;

use Closure;
use Illuminate\Support\Facades\Blade;

/**
 * A single entry in the command palette.
 *
 * Commands are defined once (see DefaultCommands) and filtered per request
 * against a CommandContext, so the palette only ever shows what makes sense
 * on the current page for the current user.
 */
final class Command
{
    private string|Closure $label;

    private string|Closure $group = 'Actions';

    private string|Closure|null $sub = null;

    private string $icon = 'command-line';

    /** @var list<string> */
    private array $keywords = [];

    /** @var list<string> */
    private array $shortcut = [];

    private ?Closure $when = null;

    private ?Closure $options = null;

    private ?Closure $handler = null;

    private bool $ai = false;

    private function __construct(public readonly string $id, string|Closure $label)
    {
        $this->label = $label;
    }

    public static function make(string $id, string|Closure $label): self
    {
        return new self($id, $label);
    }

    public function group(string|Closure $group): self
    {
        $this->group = $group;

        return $this;
    }

    public function sub(string|Closure $sub): self
    {
        $this->sub = $sub;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function keywords(string ...$keywords): self
    {
        $this->keywords = array_values($keywords);

        return $this;
    }

    public function shortcut(string ...$keys): self
    {
        $this->shortcut = array_values($keys);

        return $this;
    }

    /**
     * Only show the command when the closure returns true.
     *
     * @param  Closure(CommandContext): bool  $when
     */
    public function when(Closure $when): self
    {
        $this->when = $when;

        return $this;
    }

    /**
     * Give the command a second step. The closure returns a list of
     * ['value' => string, 'label' => string, 'icon' => ?string, 'current' => bool].
     *
     * @param  Closure(CommandContext): array<int, array<string, mixed>>  $options
     */
    public function options(Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * @param  Closure(CommandContext, ?string): CommandResult  $handler
     */
    public function handle(Closure $handler): self
    {
        $this->handler = $handler;

        return $this;
    }

    public function ai(bool $ai = true): self
    {
        $this->ai = $ai;

        return $this;
    }

    public function isAvailable(CommandContext $context): bool
    {
        return $this->when === null || (bool) ($this->when)($context);
    }

    public function hasOptions(): bool
    {
        return $this->options !== null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolveOptions(CommandContext $context): array
    {
        if ($this->options === null) {
            return [];
        }

        return collect(($this->options)($context))
            ->map(fn (array $option): array => [
                'value' => (string) $option['value'],
                'label' => $option['label'],
                'iconHtml' => isset($option['icon']) ? self::renderIcon($option['icon'], $option['iconClass'] ?? '') : null,
                'dotClass' => $option['dotClass'] ?? null,
                'current' => (bool) ($option['current'] ?? false),
            ])
            ->values()
            ->all();
    }

    public function run(CommandContext $context, ?string $option = null): CommandResult
    {
        if ($this->handler === null) {
            return CommandResult::none();
        }

        if ($this->options !== null) {
            $allowed = array_column($this->resolveOptions($context), 'value');

            abort_unless($option !== null && in_array($option, $allowed, true), 422);
        }

        return ($this->handler)($context, $option);
    }

    /**
     * The shape the Alpine component works with.
     *
     * @return array<string, mixed>
     */
    public function toArray(CommandContext $context): array
    {
        return [
            'kind' => 'command',
            'id' => $this->id,
            'label' => $this->resolve($this->label, $context),
            'group' => $this->resolve($this->group, $context),
            'sub' => $this->resolve($this->sub, $context),
            'keywords' => $this->keywords,
            'shortcut' => $this->shortcut,
            'hasOptions' => $this->hasOptions(),
            'ai' => $this->ai,
            'iconHtml' => self::renderIcon($this->icon, $this->ai ? 'text-violet-600 dark:text-violet-400' : ''),
        ];
    }

    public static function renderIcon(string $icon, string $class = ''): string
    {
        return Blade::render(
            '<flux:icon :$icon variant="micro" class="size-4 {{ $class }}" />',
            ['icon' => $icon, 'class' => $class],
        );
    }

    private function resolve(string|Closure|null $value, CommandContext $context): ?string
    {
        return $value instanceof Closure ? $value($context) : $value;
    }
}

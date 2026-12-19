<?php

declare(strict_types=1);

namespace App\CommandPalette;

/**
 * Tells the palette what to do after a command runs on the server.
 */
final class CommandResult
{
    /** @var array<string, mixed> */
    private array $payload = [];

    public static function none(): self
    {
        return new self;
    }

    public static function toast(string $text, string $variant = 'success'): self
    {
        return (new self)->withToast($text, $variant);
    }

    public static function navigate(string $url): self
    {
        $result = new self;
        $result->payload['navigate'] = $url;

        return $result;
    }

    public static function modal(string $name): self
    {
        $result = new self;
        $result->payload['modal'] = $name;

        return $result;
    }

    /**
     * A client-side action handled in resources/js/command-palette.js.
     */
    public static function client(string $action): self
    {
        $result = new self;
        $result->payload['client'] = $action;

        return $result;
    }

    public function withToast(string $text, string $variant = 'success'): self
    {
        $this->payload['toast'] = ['text' => $text, 'variant' => $variant];

        return $this;
    }

    /**
     * Reload the current page with wire:navigate so boards and lists pick up the change.
     */
    public function refresh(): self
    {
        $this->payload['refresh'] = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->payload;
    }
}

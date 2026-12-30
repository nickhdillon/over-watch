@props(['value'])

<div
    x-data="{
        copied: false,
        async copy() {
            try {
                await navigator.clipboard.writeText($refs.code.textContent);
                this.copied = true;
                setTimeout(() => this.copied = false, 1500);
            } catch (e) {
                console.warn('Could not copy to clipboard');
            }
        }
    }"
    {{ $attributes->class('flex items-start gap-2 rounded-lg bg-zinc-100 p-2 ps-3 dark:bg-zinc-800') }}
>
    <code x-ref="code" class="min-w-0 flex-1 py-1 font-mono text-xs leading-5 whitespace-pre-wrap wrap-anywhere text-zinc-800 dark:text-zinc-100">{{ $value }}</code>

    <button
        type="button"
        x-on:click="copy()"
        x-bind:aria-label="copied ? '{{ __('Copied') }}' : '{{ __('Copy') }}'"
        aria-label="{{ __('Copy') }}"
        class="shrink-0 cursor-pointer rounded-md p-1.5 text-zinc-500 hover:bg-zinc-200 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-700 dark:hover:text-white"
    >
        <flux:icon.document-duplicate x-show="! copied" variant="outline" class="size-4" />
        <flux:icon.check x-show="copied" x-cloak variant="outline" class="size-4 text-green-500" />
    </button>
</div>

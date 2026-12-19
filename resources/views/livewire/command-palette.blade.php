<div
    x-data="commandPalette"
    x-on:keydown.window.meta.k.prevent="toggle()"
    x-on:keydown.window.ctrl.k.prevent="toggle()"
    x-on:open-command-palette.window="show()"
    x-on:load-ticket.window="ticketId = $event.detail.ticket_id ?? null"
    x-on:ticket-form-closed.window="ticketId = null"
>
    <dialog
        x-ref="dialog"
        x-on:cancel.prevent="back()"
        x-on:click.self="hide()"
        aria-label="Command palette"
        class="m-0 h-dvh max-h-none w-full max-w-none overflow-hidden border-0 bg-transparent p-0 backdrop:bg-zinc-900/30 backdrop:backdrop-blur-[2px] dark:backdrop:bg-black/50"
    >
        <div
            x-on:click.self="hide()"
            class="flex h-full w-full items-start justify-center px-3 pt-[12vh]"
        >
            <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl shadow-zinc-900/15 dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Input --}}
                <div class="flex h-14 items-center gap-2.5 border-b border-zinc-100 px-4 dark:border-zinc-800">
                    <flux:icon.magnifying-glass variant="mini" class="size-5 shrink-0 text-zinc-400" />

                    <template x-for="crumb in crumbs" :key="crumb">
                        <span class="inline-flex h-6 shrink-0 items-center rounded-md bg-zinc-100 px-2 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300" x-text="crumb"></span>
                    </template>

                    <input
                        x-ref="input"
                        x-model="query"
                        x-on:keydown.down.prevent="move(1)"
                        x-on:keydown.up.prevent="move(-1)"
                        x-on:keydown.enter.prevent="select(flat[selected])"
                        x-on:keydown.backspace="query === '' && page && back()"
                        type="text"
                        autocomplete="off"
                        spellcheck="false"
                        aria-label="Search or type a command"
                        :placeholder="page ? page.label : 'Search or type a command…'"
                        class="h-full min-w-0 flex-1 border-0 bg-transparent text-[15px] text-zinc-900 placeholder:text-zinc-400 focus:ring-0 focus:outline-none dark:text-zinc-100"
                    />

                    <flux:icon.loading x-show="loading" x-cloak class="size-4 text-zinc-400" />

                    <kbd class="hidden sm:inline-flex h-5 items-center rounded border border-b-2 border-zinc-200 bg-white px-1.5 font-mono text-[11px] text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">esc</kbd>
                </div>

                {{-- Results --}}
                <div x-ref="list" class="max-h-[min(400px,60vh)] overflow-y-auto overscroll-contain p-2" role="listbox">
                    <template x-for="section in sections" :key="section.title">
                        <div>
                            <div class="px-2.5 pt-3 pb-1.5 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400" x-text="section.title"></div>

                            <template x-for="item in section.items" :key="item.id">
                                <button
                                    type="button"
                                    role="option"
                                    :aria-selected="item.index === selected"
                                    :data-index="item.index"
                                    x-on:click="select(item)"
                                    x-on:mousemove="selected = item.index"
                                    :class="item.index === selected ? 'bg-zinc-100 dark:bg-zinc-800' : ''"
                                    class="flex h-10 w-full items-center gap-3 rounded-lg px-2.5 text-left outline-none"
                                >
                                    <span class="flex size-5 shrink-0 items-center justify-center text-zinc-400 dark:text-zinc-500">
                                        <template x-if="item.dotClass">
                                            <span class="size-2.5 rounded-full" :class="item.dotClass"></span>
                                        </template>
                                        <template x-if="! item.dotClass && item.iconHtml">
                                            <span class="contents" x-html="item.iconHtml"></span>
                                        </template>
                                    </span>

                                    <span class="truncate text-sm text-zinc-800 dark:text-zinc-200" x-text="item.label"></span>
                                    <span class="truncate text-[13px] text-zinc-500 dark:text-zinc-400" x-show="item.sub" x-text="item.sub"></span>

                                    <span class="flex-1"></span>

                                    <span x-show="item.ai" class="rounded bg-violet-100 px-1.5 py-0.5 text-[10px] font-bold tracking-wide text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">AI</span>

                                    <flux:icon.check x-show="item.current" variant="micro" class="size-4 text-violet-600 dark:text-violet-400" />

                                    <span class="hidden shrink-0 gap-1 sm:flex">
                                        <template x-for="key in item.shortcut ?? []" :key="key">
                                            <kbd class="inline-flex h-5 min-w-5 items-center justify-center rounded border border-b-2 border-zinc-200 bg-white px-1 font-mono text-[11px] text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400" x-text="key"></kbd>
                                        </template>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <div x-show="! loading && flat.length === 0" x-cloak class="px-3 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                        No matches.
                    </div>
                </div>

                {{-- Footer --}}
                <div class="hidden h-10 items-center justify-between border-t border-zinc-100 bg-zinc-50 px-3.5 text-xs text-zinc-500 sm:flex dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-400">
                    <div class="flex items-center gap-3.5">
                        <span class="flex items-center gap-1"><kbd class="font-mono">↑↓</kbd> Navigate</span>
                        <span class="flex items-center gap-1"><kbd class="font-mono">↵</kbd> Select</span>
                        <span class="flex items-center gap-1"><kbd class="font-mono">esc</kbd> <span x-text="page ? 'Back' : 'Close'"></span></span>
                    </div>

                    <span><span class="font-mono text-zinc-700 dark:text-zinc-300">&gt; # /</span> commands · tickets · projects</span>
                </div>
            </div>
        </div>
    </dialog>
</div>

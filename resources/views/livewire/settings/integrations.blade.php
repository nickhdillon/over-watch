<section class="p-4 sm:py-12 mx-auto sm:w-11/12 max-w-5xl">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Integrations settings') }}</flux:heading>

    <x-settings.layout :heading="__('Integrations')" :subheading="__('Connect an AI app to Overwatch and it can manage your work for you, right from a chat or your editor')">
        <section>
            <flux:heading>{{ __('What apps can do') }}</flux:heading>

            <dl class="mt-4 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                @foreach ($this->abilities as $ability)
                    <div class="flex gap-3">
                        <flux:icon :name="$ability['icon']" class="mt-0.5 size-5 text-violet-700 dark:text-violet-300" />

                        <div>
                            <dt class="text-sm font-medium text-zinc-800 dark:text-white">{{ $ability['name'] }}</dt>
                            <dd class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $ability['description'] }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>

            <flux:text class="mt-5">
                {{ __('Apps act as you, so they only see projects you own or belong to. They can also permanently delete things you could delete yourself.') }}
            </flux:text>
        </section>

        <section class="mt-12" x-data="{ app: '{{ array_key_first($this->providers) }}' }">
            <flux:heading id="connect-heading">{{ __('Connect an app') }}</flux:heading>
            <flux:subheading>{{ __('Pick your app to see how. You will approve access in your browser.') }}</flux:subheading>

            <flux:radio.group
                variant="cards"
                x-model="app"
                aria-labelledby="connect-heading"
                class="mt-6 grid! grid-cols-2 gap-2! sm:grid-cols-4"
            >
                @foreach ($this->providers as $key => $provider)
                    <flux:radio
                        wire:key="provider-{{ $key }}"
                        :value="$key"
                        :aria-label="$provider['name']"
                        :indicator="false"
                        class="cursor-pointer flex-col! items-center! gap-2! px-2! py-4!"
                    >
                        <flux:icon :name="$provider['icon']" class="size-6 text-zinc-800 dark:text-white" />
                        <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $provider['name'] }}</span>
                    </flux:radio>
                @endforeach
            </flux:radio.group>

            @foreach ($this->providers as $key => $provider)
                <div
                    wire:key="steps-{{ $key }}"
                    x-show="app === '{{ $key }}'"
                    @if (! $loop->first) x-cloak @endif
                    class="mt-2 space-y-4 rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700"
                >
                    <ol class="list-decimal space-y-1.5 ps-5 text-zinc-600 dark:text-zinc-300">
                        @foreach ($provider['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>

                    @isset($provider['copy'])
                        <x-copyable-code :value="$provider['copy']" />
                    @endisset

                    @isset($provider['link'])
                        <flux:button
                            :href="$provider['link']['url']"
                            :target="str_starts_with($provider['link']['url'], 'https://') ? '_blank' : null"
                            rel="noreferrer"
                            variant="primary"
                            icon:trailing="arrow-up-right"
                            size="sm"
                        >
                            {{ $provider['link']['label'] }}
                        </flux:button>
                    @endisset

                    @isset($provider['config'])
                        <div class="space-y-2">
                            <flux:text>{{ $provider['config']['intro'] }}</flux:text>

                            <x-copyable-code :value="$provider['config']['json']" />

                            <flux:text size="sm">
                                {{ __('Already have other servers in the file? Add just the "overwatch" entry to "mcpServers".') }}
                            </flux:text>
                        </div>
                    @endisset
                </div>
            @endforeach
        </section>

        <section class="mt-12">
            <flux:heading>{{ __('Connected apps') }}</flux:heading>
            <flux:subheading>{{ __('Apps that can act as you in Overwatch') }}</flux:subheading>

            <div class="mt-6 divide-y divide-zinc-200 rounded-lg border border-zinc-200 text-sm dark:divide-zinc-700 dark:border-zinc-700">
                @forelse ($this->connections as $connection)
                    <div wire:key="connection-{{ $connection->client_id }}" class="flex items-center justify-between gap-4 p-4">
                        <div class="min-w-0 space-y-1">
                            <p class="truncate font-medium tracking-tight">{{ $connection->client->name }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('Connected :time', ['time' => $connection->created_at->diffForHumans()]) }}
                            </p>
                        </div>

                        <flux:button
                            variant="ghost"
                            size="sm"
                            wire:click="confirmDisconnect('{{ $connection->client_id }}')"
                            :aria-label="__('Disconnect :name', ['name' => $connection->client->name])"
                            class="text-red-500! hover:bg-red-50! hover:text-red-600! dark:hover:bg-red-950/50!"
                        >
                            {{ __('Disconnect') }}
                        </flux:button>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <p class="font-medium">{{ __('No connected apps') }}</p>
                        <flux:text class="mt-1">{{ __('Apps appear here once you approve access') }}</flux:text>
                    </div>
                @endforelse
            </div>
        </section>
    </x-settings.layout>

    <flux:modal
        name="disconnect-app-modal"
        class="max-w-md md:min-w-md"
        @close="closeDisconnectModal"
        wire:model="show_disconnect_modal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('Disconnect app') }}</flux:heading>
                <flux:text>
                    {{ __('Are you sure you want to disconnect ":name"? It will lose access to Overwatch until you approve it again.', ['name' => $client_name]) }}
                </flux:text>
            </div>

            <div class="flex justify-end gap-3">
                <flux:button variant="outline" wire:click="closeDisconnectModal" size="sm">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="disconnect" size="sm">
                    {{ __('Disconnect') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>

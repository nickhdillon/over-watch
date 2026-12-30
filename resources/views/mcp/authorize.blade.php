@php
    $redirect_uri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null);
@endphp

<x-layouts::auth :title="__('Authorize :name', ['name' => $client->name])">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Connect :name to Overwatch', ['name' => $client->name])" />

        <flux:text class="text-center">
            {{ __('It will be able to view, change and delete the projects, tickets, releases and tags you have access to.') }}
        </flux:text>

        <div class="flex flex-col gap-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <div>
                <flux:text size="sm">{{ __('Logged in as') }}</flux:text>
                <flux:heading class="break-all">{{ $user->email }}</flux:heading>
            </div>

            @if ($redirect_uri)
                <div>
                    <flux:text size="sm">{{ __('You will be sent to') }}</flux:text>
                    <flux:heading class="break-all">{{ $redirect_uri }}</flux:heading>
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-3">
            <form method="POST" action="{{ route('passport.authorizations.approve') }}">
                @csrf
                <input type="hidden" name="auth_token" value="{{ $authToken }}">

                <flux:button variant="primary" type="submit" class="w-full" data-test="authorize-button">
                    {{ __('Authorize') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="auth_token" value="{{ $authToken }}">

                <flux:button type="submit" class="w-full" data-test="cancel-button">
                    {{ __('Cancel') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>

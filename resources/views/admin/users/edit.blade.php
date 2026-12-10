<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Modifier le compte</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">{{ $user->name }} ({{ $user->email }})</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        @if (session('error'))
            <div class="rounded-xl bg-destructive/10 border border-destructive/30 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        <x-ui.card class="bg-background">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @include('admin.users._identity-fields', ['user' => $user, 'selectedRole' => $selectedRole])

                <div class="pt-4 border-t border-border flex items-center justify-end gap-3">
                    <x-ui.button :href="route('admin.users.index')" variant="outline" size="md">
                        Annuler
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="md">
                        Enregistrer
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-admin-layout>

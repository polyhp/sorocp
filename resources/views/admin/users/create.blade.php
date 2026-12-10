<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Créer un compte</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">Création d'un compte secrétaire ou administrateur</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="rounded-2xl bg-primary-soft border border-brand/20 px-5 py-4 text-xs sm:text-sm text-primary">
            Un <strong>mot de passe temporaire fort</strong> sera généré automatiquement et affiché une seule fois après création. L'utilisateur devra le modifier dès sa première connexion.
        </div>

        <x-ui.card class="bg-background">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
                @csrf

                @include('admin.users._identity-fields')

                <div class="pt-4 border-t border-border flex items-center justify-end gap-3">
                    <x-ui.button :href="route('admin.users.index')" variant="outline" size="md">
                        Annuler
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="md">
                        Créer le compte
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-admin-layout>

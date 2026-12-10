<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-foreground">Tableau de bord</h1>
    </x-slot>

    @php
        $roleEnum = \App\Enums\UserRole::tryFrom($role);
        $roleLabel = $roleEnum?->label() ?? ucfirst($role);
        $roleDesc = $roleEnum?->description() ?? 'Utilisez le menu latéral à gauche pour accéder aux écrans autorisés.';

        $queueHeading = match ($role) {
            'accueil' => 'Dossiers en brouillon ou refusés (Accueil)',
            'visite' => 'Dossiers en brouillon à visiter à domicile',
            'validation' => 'Dossiers soumis en attente de validation',
            'retrait' => 'Dossiers validés prêts pour le retrait moto Thermique',
            'livraison' => 'Dossiers prêts pour livraison moto électrique / clôture',
            'secretariat' => 'Dossiers récents pour impression & export PDF',
            default => 'Suivi global des dossiers SOROC-P',
        };
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-primary-soft border border-brand/20 px-4 py-3 text-sm font-medium text-primary">
                {{ session('status') }}
            </div>
        @endif

        @if (($unreadNotifications ?? collect())->isNotEmpty())
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                <p class="text-xs font-bold uppercase text-amber-950">Notifications récentes ({{ $unreadNotifications->count() }})</p>
                <div class="space-y-2">
                    @foreach ($unreadNotifications as $notif)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-background/80 px-3 py-2 text-xs">
                            <span class="font-medium text-foreground">{{ $notif->data['message'] ?? 'Notification dossier' }}</span>
                            <div class="flex items-center gap-2">
                                @if (! empty($notif->data['url']))
                                    <a href="{{ $notif->data['url'] }}" class="font-semibold text-primary hover:underline">Ouvrir</a>
                                @endif
                                <form method="POST" action="{{ route('admin.notifications.read', $notif->id) }}">
                                    @csrf
                                    <button type="submit" class="text-muted-foreground hover:text-foreground underline">Marquer lu</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <x-ui.card class="bg-background">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <x-ui.badge variant="soft">SOROC-P • Rôle {{ $roleLabel }}</x-ui.badge>
                    <h2 class="mt-2 text-xl font-bold text-foreground">
                        Bienvenue, {{ auth()->user()->name }}
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $roleDesc }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('clients.creer')
                        <x-ui.button :href="route('admin.clients.inscription')" variant="primary" size="md" :loader="true" loadingText="Ouverture...">
                            + Nouvelle inscription
                        </x-ui.button>
                    @endcan

                    @can('clients.voir')
                        <x-ui.button :href="route('admin.dossiers.index')" variant="outline" size="md" :loader="true" loadingText="Chargement...">
                            Consulter les dossiers &rarr;
                        </x-ui.button>
                    @endcan

                    @can('dossiers.visite.soumettre')
                        <x-ui.button :href="route('admin.visites.index')" variant="primary" size="md" :loader="true" loadingText="Chargement...">
                            Module Visite terrain &rarr;
                        </x-ui.button>
                    @endcan

                    @can('clients.valider')
                        <x-ui.button :href="route('admin.validation.index')" variant="primary" size="md" :loader="true" loadingText="Chargement...">
                            Module Validation &rarr;
                        </x-ui.button>
                    @endcan

                    @can('dossiers.retrait.effectuer')
                        <x-ui.button :href="route('admin.retrait.index')" variant="primary" size="md" :loader="true" loadingText="Chargement...">
                            Module Retrait Thermique &rarr;
                        </x-ui.button>
                    @endcan

                    @can('dossiers.livraison.effectuer')
                        <x-ui.button :href="route('admin.livraison.index')" variant="primary" size="md" :loader="true" loadingText="Chargement...">
                            Module Livraison &rarr;
                        </x-ui.button>
                    @endcan

                    @can('motos_electriques.voir')
                        <x-ui.button :href="route('admin.motos-electriques.index')" variant="secondary" size="md" :loader="true" loadingText="Chargement...">
                            Stock motos électriques ({{ $availableMotosCount }})
                        </x-ui.button>
                    @endcan

                    @canany(['exports.pdf', 'documents.imprimer'])
                        <x-ui.button :href="route('admin.exports.index')" variant="outline" size="md">
                            Exports PDF / Excel
                        </x-ui.button>
                    @endcanany
                </div>
            </div>
        </x-ui.card>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.stat-card
                title="Brouillons / À visiter"
                :value="(string) ($statutCounts['brouillon'] ?? 0)"
                subtitle="En attente de visite à domicile"
            />
            <x-ui.stat-card
                title="Soumis"
                :value="(string) ($statutCounts['soumis'] ?? 0)"
                subtitle="En attente de validation"
            />
            <x-ui.stat-card
                title="Validés / Retraits"
                :value="(string) (($statutCounts['valide'] ?? 0) + ($statutCounts['retrait_fait'] ?? 0))"
                subtitle="Retrait Thermique ou livraison à faire"
            />
            <x-ui.stat-card
                title="Motos électriques libres"
                :value="(string) $availableMotosCount"
                subtitle="Unités disponibles en stock"
            />
        </div>

        <!-- Entonnoir des statuts & Alertes SLA (> X jours en attente) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-base font-bold text-foreground">Entonnoir des statuts</h2>
                </x-slot:header>
                <div class="space-y-2.5 text-xs">
                    @foreach (($funnelStages ?? []) as $stage)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between font-semibold">
                                <span class="text-foreground">{{ $stage['label'] }}</span>
                                <span class="font-mono text-primary">{{ $stage['count'] }} ({{ $stage['percent'] }}%)</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-surface overflow-hidden border border-border">
                                <div class="h-full bg-primary transition-all" style="width: {{ max(3, $stage['percent']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card>
                <x-slot:header>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-foreground">Alertes SLA (&gt; {{ $slaDays ?? 3 }} jours en attente)</h2>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ ($slaOverdueDossiers ?? collect())->isNotEmpty() ? 'bg-destructive/10 text-destructive' : 'bg-primary-soft text-primary' }}">
                            {{ ($slaOverdueDossiers ?? collect())->count() }}
                        </span>
                    </div>
                </x-slot:header>

                @if (($slaOverdueDossiers ?? collect())->isEmpty())
                    <p class="text-xs text-muted-foreground py-4">Aucun dossier en dépassement de délai SLA.</p>
                @else
                    <div class="divide-y divide-border text-xs">
                        @foreach ($slaOverdueDossiers as $overdue)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <a href="{{ route('admin.dossiers.show', $overdue) }}" class="font-bold text-primary hover:underline">{{ $overdue->numero }}</a>
                                    <span class="text-muted-foreground">• {{ $overdue->client?->nom_complet ?? 'Client' }} ({{ $overdue->statut->shortLabel() }})</span>
                                </div>
                                <span class="font-mono text-destructive font-semibold">
                                    {{ $overdue->updated_at?->diffForHumans() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        @can('clients.voir')
            <x-ui.card>
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-foreground">{{ $queueHeading }}</h2>
                            <p class="text-xs text-muted-foreground">Cliquez sur un dossier pour traiter l'étape correspondante</p>
                        </div>

                        @canany(['exports.pdf', 'documents.imprimer'])
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.button :href="route('admin.exports.dossiers')" variant="outline" size="sm" target="_blank">
                                    PDF Clients
                                </x-ui.button>
                                <x-ui.button :href="route('admin.exports.motos-thermiq')" variant="outline" size="sm" target="_blank">
                                    PDF Motos Thermique
                                </x-ui.button>
                            </div>
                        @endcanany
                    </div>
                </x-slot:header>

                @if ($actionQueue->isEmpty())
                    <p class="text-sm text-muted-foreground py-6 text-center">
                        Aucun dossier en attente sur votre file d'action pour le moment.
                    </p>
                @else
                    <div class="divide-y divide-border">
                        @foreach ($actionQueue as $dossier)
                            <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-admin.profile-photo :dossier="$dossier" size="md" :enlargeable="false" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-foreground truncate">
                                            {{ $dossier->numero }} — {{ $dossier->client?->nom_complet ?? 'Brouillon sans client' }}
                                        </p>
                                        <p class="text-xs text-muted-foreground truncate">
                                            {{ $dossier->client?->adresse ?? 'Adresse non renseignée' }}
                                            @if ($dossier->motoThermiq?->immatriculation)
                                                • Thermique {{ $dossier->motoThermiq->immatriculation }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $dossier->statut->badgeClasses() }}">
                                        {{ $dossier->statut->shortLabel() }}
                                    </span>
                                    @if ($dossier->statut === \App\Enums\DossierStatut::Brouillon)
                                        @can('dossiers.visite.soumettre')
                                            <x-ui.button :href="route('admin.visites.show', $dossier)" variant="primary" size="sm" :loader="true" loadingText="Ouverture...">
                                                Fiche de visite
                                            </x-ui.button>
                                        @endcan
                                    @endif
                                    <x-ui.button :href="route('admin.dossiers.show', $dossier)" variant="outline" size="sm" :loader="true" loadingText="Ouverture...">
                                        Ouvrir
                                    </x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        @endcan
    </div>
</x-admin-layout>

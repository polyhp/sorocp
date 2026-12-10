<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Journal d'audit</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">Traçabilité en lecture seule de toutes les actions et tentatives d'accès</p>
        </div>
    </x-slot>

    <div
        x-data="{
            detailOpen: false,
            detailTitle: '',
            detailOld: {},
            detailNew: {},
            detailMeta: {},
            openDetail(title, oldData, newData, meta) {
                this.detailTitle = title;
                this.detailOld = oldData || {};
                this.detailNew = newData || {};
                this.detailMeta = meta || {};
                this.detailOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Filtres -->
        <x-ui.card class="bg-background relative overflow-hidden" padding="p-4 sm:p-5">
            <div data-live-progress class="absolute inset-x-0 top-0 hidden h-0.5 animate-pulse bg-brand" aria-hidden="true"></div>
            <form method="GET" action="{{ route('admin.audit.index') }}" data-live-form data-live-target="#audit-results" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <x-ui.select
                    name="user_id"
                    label="Utilisateur"
                    placeholder="Tous les utilisateurs"
                    :options="$users->pluck('name', 'id')->all()"
                    :selected="$filters['user_id']"
                />

                <x-ui.select
                    name="action"
                    label="Action"
                    placeholder="Toutes les actions"
                    :options="$eventLabels"
                    :selected="$filters['action']"
                />

                <x-ui.select
                    name="objet"
                    label="Objet"
                    placeholder="Tous les objets"
                    :options="$subjectLabels"
                    :selected="$filters['objet']"
                />

                <x-ui.input
                    name="date_debut"
                    type="date"
                    label="Du"
                    :value="$filters['date_debut']"
                />

                <x-ui.input
                    name="date_fin"
                    type="date"
                    label="Au"
                    :value="$filters['date_fin']"
                />

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" size="md" class="flex-1">
                        Filtrer
                    </x-ui.button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <a href="{{ route('admin.audit.index') }}" data-reset class="text-xs font-semibold text-muted-foreground hover:text-foreground px-2">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </x-ui.card>

        <!-- Tableau paginé en lecture seule -->
        @fragment('results')
        <div id="audit-results" aria-live="polite" class="transition-opacity duration-200">
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Date &amp; heure</th>
                    <th class="px-5 py-3.5">Utilisateur</th>
                    <th class="px-5 py-3.5">Action</th>
                    <th class="px-5 py-3.5">Objet concerné</th>
                    <th class="px-5 py-3.5">IP &amp; Navigateur</th>
                    <th class="px-5 py-3.5 text-right">Détail</th>
                </tr>
            </x-slot:head>

            @forelse ($activities as $activity)
                @php
                    $props = $activity->properties?->toArray() ?? [];
                    $presented = $presentedEntries[$activity->id] ?? \App\Support\AuditPresenter::present($activity);
                    $extraMeta = collect($props)->except(['old', 'attributes'])->mapWithKeys(function ($val, $key) {
                        $label = match ($key) {
                            'ip' => 'Adresse IP',
                            'user_agent' => 'Navigateur',
                            'dossier' => 'Dossier',
                            'type' => 'Type de document',
                            'mode' => 'Mode d\'ouverture',
                            default => ucfirst(str_replace('_', ' ', (string) $key)),
                        };

                        return [$label => is_scalar($val) ? (string) $val : json_encode($val)];
                    })->all();
                    $eventKey = $activity->event ?? 'info';
                    $badgeVariant = $presented['badgeVariant'];
                    $subjectLabel = $activity->subject_type
                        ? ($subjectLabels[$activity->subject_type] ?? class_basename($activity->subject_type)) . ' #' . $activity->subject_id
                        : 'Sécurité / Système';
                    $userAgent = (string) ($props['user_agent'] ?? '—');
                @endphp

                <tr class="cv-row hover:bg-surface/70 transition">
                    <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-foreground">
                        {{ $activity->created_at?->format('d/m/Y H:i:s') }}
                    </td>

                    <td class="px-5 py-4">
                        @if ($activity->causer)
                            <p class="text-xs font-semibold text-foreground">{{ $activity->causer->name }}</p>
                            <p class="text-[11px] text-muted-foreground">{{ $activity->causer->email }}</p>
                        @else
                            <span class="text-xs text-muted-foreground">Système / Anonyme</span>
                        @endif
                    </td>

                    <td class="px-5 py-4">
                        <div class="space-y-1">
                            <x-ui.badge :variant="$badgeVariant">
                                {{ $eventLabels[$eventKey] ?? $presented['badgeLabel'] }}
                            </x-ui.badge>
                            <p class="text-xs text-foreground">{{ $presented['headline'] }}</p>
                        </div>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-foreground">
                        {{ $subjectLabel }}
                    </td>

                    <td class="px-5 py-4 max-w-xs">
                        <p class="text-xs font-mono text-foreground">{{ $props['ip'] ?? '—' }}</p>
                        <p class="text-[11px] text-muted-foreground truncate" title="{{ $userAgent }}">
                            {{ \Illuminate\Support\Str::limit($userAgent, 42) }}
                        </p>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-right">
                        <x-ui.button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openDetail(
                                @js($presented['headline']),
                                @js($presented['humanOld']),
                                @js($presented['humanNew']),
                                @js($extraMeta)
                            )"
                        >
                            Avant / Après
                        </x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-sm text-muted-foreground">
                        Aucune entrée d'audit enregistrée pour ces critères.
                    </td>
                </tr>
            @endforelse

            @if ($activities->hasPages())
                <x-slot:pagination>
                    {{ $activities->links() }}
                </x-slot:pagination>
            @endif
        </x-ui.table>
        </div>
        @endfragment

        <!-- Modale Détail Avant / Après -->
        <x-ui.dialog model="detailOpen" title="Détail de l'enregistrement d'audit" maxWidth="max-w-2xl">
            <div class="space-y-5">
                <p class="text-sm font-bold text-foreground" x-text="detailTitle"></p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-surface border border-border p-4 space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Anciennes valeurs</h4>
                        <template x-if="Object.keys(detailOld).length">
                            <dl class="space-y-1.5 text-xs">
                                <template x-for="[label, val] in Object.entries(detailOld)" :key="label">
                                    <div class="flex justify-between gap-2 border-b border-border/60 pb-1">
                                        <dt class="text-muted-foreground" x-text="label"></dt>
                                        <dd class="font-semibold text-foreground text-right" x-text="val"></dd>
                                    </div>
                                </template>
                            </dl>
                        </template>
                        <p x-show="!Object.keys(detailOld).length" class="text-xs text-muted-foreground">Aucune</p>
                    </div>

                    <div class="rounded-xl bg-primary-soft/50 border border-brand/20 p-4 space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-brand">Nouvelles valeurs</h4>
                        <template x-if="Object.keys(detailNew).length">
                            <dl class="space-y-1.5 text-xs">
                                <template x-for="[label, val] in Object.entries(detailNew)" :key="label">
                                    <div class="flex justify-between gap-2 border-b border-brand/15 pb-1">
                                        <dt class="text-muted-foreground" x-text="label"></dt>
                                        <dd class="font-semibold text-foreground text-right" x-text="val"></dd>
                                    </div>
                                </template>
                            </dl>
                        </template>
                        <p x-show="!Object.keys(detailNew).length" class="text-xs text-muted-foreground">Aucune</p>
                    </div>
                </div>

                <div class="rounded-xl bg-surface border border-border p-4 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Informations complémentaires</h4>
                    <template x-if="Object.keys(detailMeta).length">
                        <dl class="space-y-1 text-xs">
                            <template x-for="[label, val] in Object.entries(detailMeta)" :key="label">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground" x-text="label"></dt>
                                    <dd class="font-medium text-foreground text-right break-all" x-text="val"></dd>
                                </div>
                            </template>
                        </dl>
                    </template>
                    <p x-show="!Object.keys(detailMeta).length" class="text-xs text-muted-foreground">Aucune information supplémentaire</p>
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button type="button" variant="outline" size="sm" @click="detailOpen = false">
                    Fermer
                </x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    </div>

    @push('scripts')
        @vite('resources/js/pages/live-search.js')
    @endpush
</x-admin-layout>

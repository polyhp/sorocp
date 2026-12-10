<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Timeline complète • {{ $dossier->numero }}</h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Chronologie de toutes les actions, avis et dates
                </p>
            </div>
            <x-ui.button :href="route('admin.dossiers.show', $dossier)" variant="outline" size="sm">
                &larr; Retour à la fiche dossier
            </x-ui.button>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <x-ui.card>
            @if ($timeline->isEmpty())
                <p class="text-sm text-muted-foreground text-center py-8">
                    Aucun événement enregistré sur la timeline de ce dossier.
                </p>
            @else
                <ol class="relative border-s border-border ml-3 space-y-6">
                    @foreach ($timeline as $item)
                        <li class="ms-6">
                            <span class="absolute -start-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-primary-soft ring-4 ring-background">
                                <span class="h-2 w-2 rounded-full bg-primary"></span>
                            </span>

                            <div class="rounded-xl border border-border bg-surface p-4 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex rounded-full bg-primary-soft px-2.5 py-0.5 text-[11px] font-bold text-primary uppercase">
                                            {{ $item['kind'] }}
                                        </span>
                                        <h3 class="text-sm font-bold text-foreground">{{ $item['title'] }}</h3>
                                    </div>
                                    <time class="text-xs font-mono text-muted-foreground">
                                        {{ $item['timestamp']?->format('d/m/Y à H:i:s') ?? '—' }}
                                    </time>
                                </div>

                                @if ($item['description'])
                                    <p class="text-sm text-foreground">{{ $item['description'] }}</p>
                                @endif

                                <p class="text-xs text-muted-foreground">
                                    Auteur : <strong class="text-foreground">{{ $item['author'] }}</strong>
                                </p>

                                @if (! empty($item['details']))
                                    <div class="pt-2 border-t border-border grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        @foreach ($item['details'] as $detail)
                                            <div class="rounded-lg bg-background px-2.5 py-1.5 border border-border">
                                                <span class="font-semibold text-muted-foreground">{{ $detail['label'] }} :</span>
                                                <span class="text-foreground">{{ $detail['new'] ?? '—' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>
    </div>
</x-admin-layout>

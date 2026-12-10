<div data-tab-panel="historique" class="{{ $activeTab === 'historique' ? '' : 'hidden' }} space-y-6">
    <x-ui.card>
        <x-slot name="header">
            <div>
                <h2 class="text-base font-bold text-foreground">Historique d'audit du dossier</h2>
                <p class="text-xs text-muted-foreground">Suivi chronologique lisible de toutes les étapes, modifications et consultations</p>
            </div>
        </x-slot>

        <div class="space-y-3">
            @forelse ($presentedAuditLogs as $entry)
                @php
                    /** @var \Spatie\Activitylog\Models\Activity $activity */
                    $activity = $entry['activity'];
                    $presented = $entry['presented'];
                    $isCreationOrView = in_array($activity->event, ['created', 'viewed'], true);
                @endphp

                <div class="rounded-2xl border border-border bg-surface p-4 text-xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :variant="$presented['badgeVariant']">{{ $presented['badgeLabel'] }}</x-ui.badge>
                            <span class="text-sm font-semibold text-foreground">{{ $presented['headline'] }}</span>
                        </div>
                        <span class="text-muted-foreground">
                            Le {{ $activity->created_at?->format('d/m/Y à H:i') }}
                            par <strong class="text-foreground">{{ $activity->causer?->name ?? 'Système' }}</strong>
                        </span>
                    </div>

                    @if (! empty($presented['changes']))
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 pt-3 border-t border-border/70">
                            @foreach ($presented['changes'] as $change)
                                <div class="rounded-xl bg-background border border-border/70 px-3 py-2 space-y-0.5">
                                    <p class="text-[11px] font-medium text-muted-foreground">{{ $change['label'] }}</p>

                                    @if (! $isCreationOrView && $change['before'] !== null && $change['after'] !== null && $change['before'] !== $change['after'])
                                        <p class="text-xs text-foreground">
                                            <span class="line-through text-muted-foreground">{{ $change['before'] }}</span>
                                            <span class="mx-1 text-primary font-bold">&rarr;</span>
                                            <span class="font-semibold text-foreground">{{ $change['after'] }}</span>
                                        </p>
                                    @else
                                        <p class="text-xs font-semibold text-foreground">
                                            {{ $change['after'] ?? $change['before'] }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-muted-foreground">Aucun événement enregistré pour ce dossier.</p>
            @endforelse
        </div>
    </x-ui.card>
</div>

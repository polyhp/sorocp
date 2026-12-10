@php
    $showContractEdit = $errors->any() && $activeTab === 'contrat';
@endphp

<div data-tab-panel="contrat" class="{{ $activeTab === 'contrat' ? '' : 'hidden' }} space-y-6">
    <x-ui.card>
        <x-slot name="header">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-foreground">Contrat de leasing</h2>
                    <p class="text-xs text-muted-foreground">Formule choisie, tarif journalier figé et calendrier de paiement</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($hasPayments)
                        <x-ui.badge variant="info">Date de début verrouillée (paiements enregistrés)</x-ui.badge>
                    @endif

                    @can('clients.modifier')
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            data-toggle-target="edit-contrat-form"
                            data-label-closed="Modifier"
                            data-label-open="Fermer l'édition"
                        >
                            {{ $showContractEdit ? "Fermer l'édition" : 'Modifier' }}
                        </x-ui.button>
                    @endcan
                </div>
            </div>
        </x-slot>

        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Formule</dt>
                <dd class="mt-1 font-bold text-foreground">{{ $dossier->contractType?->libelle ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Prix journalier figé</dt>
                <dd class="mt-1 font-bold text-primary">{{ number_format((int) $dossier->prix_journalier_fige, 0, ',', ' ') }} FCFA</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Montant total</dt>
                <dd class="mt-1 font-bold text-foreground">{{ number_format((int) $dossier->montant_total, 0, ',', ' ') }} FCFA</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Acompte versé</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ number_format((int) ($dossier->acompte ?? 0), 0, ',', ' ') }} FCFA</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Date de signature</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->date_signature?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Date de début</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->date_debut?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Premier jour payant</dt>
                <dd class="mt-1 font-semibold text-primary">{{ $firstPayingDay?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Fin estimée</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->date_fin_estimee?->format('d/m/Y') ?? '—' }}</dd>
            </div>
        </dl>

        @can('clients.modifier')
            <div id="edit-contrat-form" class="{{ $showContractEdit ? '' : 'hidden' }} mt-6 pt-6 border-t border-border">
                <form
                    method="POST"
                    action="{{ route('admin.dossiers.update-contrat', $dossier) }}"
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('admin.clients.partials._step5_contract', [
                        'dossier' => $dossier,
                        'contractTypes' => $contractTypes,
                        'defaultSignatureDate' => $defaultSignatureDate,
                        'defaultStartDate' => $defaultStartDate,
                        'hasPayments' => $hasPayments,
                    ])

                    <div class="flex justify-end pt-4 border-t border-border">
                        <x-ui.button type="submit" loadingText="Enregistrement...">
                            Enregistrer les modifications du contrat
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endcan
    </x-ui.card>
</div>

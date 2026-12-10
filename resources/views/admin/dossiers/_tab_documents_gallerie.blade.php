{{--
    Galerie des pièces du dossier, classées par section, avec miniatures et ouverture dans la visionneuse.
    À INCLURE à l'intérieur de votre onglet Documents existant (au-dessus de vos formulaires d'envoi / de conformité) :
        @include('admin.dossiers.partials._tab_documents_galerie')
--}}
@php
    $valeur = fn ($d) => (string) $d->type?->value;

    $sections = [
        'Client'              => fn ($d) => str_contains($valeur($d), 'client') && ! str_contains($valeur($d), 'ancien'),
        'Garant'              => fn ($d) => str_contains($valeur($d), 'garant'),
        'Moto Thermique'          => fn ($d) => str_contains($valeur($d), 'carte_grise') || str_contains($valeur($d), 'convention') || str_contains($valeur($d), 'moto'),
        'Ancien propriétaire' => fn ($d) => str_contains($valeur($d), 'ancien'),
    ];

    $dejaClasses = collect();
@endphp

<div class="space-y-8">
    @foreach ($sections as $titre => $filtre)
        @php
            $docs = $dossier->activeDocuments->filter($filtre);
            $dejaClasses = $dejaClasses->merge($docs->pluck('id'));
        @endphp

        @if ($docs->isNotEmpty())
            <section>
                <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-foreground">
                    {{ $titre }}
                    <span class="rounded-full bg-primary-soft px-2 py-0.5 text-[11px] font-semibold text-primary">{{ $docs->count() }}</span>
                </h3>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($docs as $doc)
                        @include('admin.dossiers.document-card', ['doc' => $doc, 'dossier' => $dossier])
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    @php $autres = $dossier->activeDocuments->reject(fn ($d) => $dejaClasses->contains($d->id)); @endphp
    @if ($autres->isNotEmpty())
        <section>
            <h3 class="mb-3 text-sm font-bold text-foreground">Autres documents</h3>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($autres as $doc)
                    @include('admin.dossiers.document-card', ['doc' => $doc, 'dossier' => $dossier])
                @endforeach
            </div>
        </section>
    @endif

    @if ($dossier->activeDocuments->isEmpty())
        <p class="rounded-xl bg-surface p-6 text-center text-sm text-muted-foreground">Aucun document enregistré pour ce dossier.</p>
    @endif
</div>
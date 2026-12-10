<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de contrat SOROC-P</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface text-foreground antialiased py-10 px-4">
    <div class="max-w-xl mx-auto rounded-2xl border border-border bg-background p-6 sm:p-8 shadow-soft space-y-6">
        <div class="flex items-center justify-between gap-3 border-b border-border pb-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-primary">SOROC-P • Contrôle d'authenticité</p>
                <h1 class="mt-1 text-xl font-bold text-foreground">
                    Contrat {{ $dossier->numero_contrat ?? $dossier->numero }}
                </h1>
            </div>
            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                Authentique ✓
            </span>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Numéro de contrat</dt>
                <dd class="mt-1 font-mono font-bold text-primary">{{ $dossier->numero_contrat ?? '—' }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Dossier associé</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $dossier->numero }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Bénéficiaire</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->client?->nom_complet ?? '—' }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Statut actuel</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->statut->label() }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Moto Thermique reprise</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Validé le</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->valide_at?->format('d/m/Y à H:i') ?? '—' }}</dd>
            </div>
        </dl>

        @if ($contratDoc)
            <div class="rounded-xl border border-border bg-surface p-4 space-y-1 text-xs">
                <p class="font-bold text-foreground">Empreinte numérique du document PDF (v{{ $contratDoc->version }})</p>
                <p class="font-mono break-all text-muted-foreground">SHA-256 : {{ $contratDoc->sha256 }}</p>
            </div>
        @endif

        <p class="text-[11px] text-muted-foreground text-center">
            Document officiel vérifié via QR Code • SOROC-P Bénin
        </p>
    </div>
</body>
</html>

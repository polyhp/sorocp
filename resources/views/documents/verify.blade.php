<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de document SOROC-P</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface text-foreground antialiased py-10 px-4">
    <div class="max-w-xl mx-auto rounded-2xl border border-border bg-background p-6 sm:p-8 shadow-soft space-y-6">
        <div class="flex items-center justify-between gap-3 border-b border-border pb-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-primary">SOROC-P • Contrôle d'authenticité</p>
                <h1 class="mt-1 text-xl font-bold text-foreground">{{ $document->type->label() }}</h1>
            </div>
            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $isAuthentic ? 'bg-emerald-100 text-emerald-800' : 'bg-destructive/10 text-destructive' }}">
                {{ $isAuthentic ? 'Authentique ✓' : 'Document non authentifié ✗' }}
            </span>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Dossier associé</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $document->dossier?->numero ?? '—' }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5">
                <dt class="text-xs text-muted-foreground">Version du document</dt>
                <dd class="mt-1 font-semibold text-foreground">v{{ $document->version }}</dd>
            </div>
            <div class="rounded-xl border border-border bg-surface p-3.5 sm:col-span-2">
                <dt class="text-xs text-muted-foreground">Empreinte numérique SHA-256</dt>
                <dd class="mt-1 break-all font-mono text-xs text-foreground">{{ $document->sha256 ?? 'Indisponible' }}</dd>
            </div>
        </dl>

        <p class="text-[11px] text-muted-foreground text-center">
            Le fichier est authentique uniquement si son empreinte correspond à celle enregistrée par SOROC-P.
        </p>
    </div>
</body>
</html>

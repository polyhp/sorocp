@php
    $selectedTypeId = (string) old('contract_type_id', $dossier?->contract_type_id ?? $contractTypes->first()?->id ?? '');
    $signatureValue = old('date_signature', $dossier?->date_signature?->toDateString() ?? $defaultSignatureDate);
    $startValue = old('date_debut', $dossier?->date_debut?->toDateString() ?? $defaultStartDate);
    $acompteValue = old('acompte', $dossier?->acompte ?? 0);
    $startLocked = $hasPayments ?? false;

    $contractTypesPayload = $contractTypes->mapWithKeys(fn ($type) => [
        (string) $type->id => [
            'id' => $type->id,
            'libelle' => $type->libelle,
            'duree_mois' => $type->duree_mois,
            'jours_payants' => $type->jours_payants,
            'prix_journalier' => (int) ($dossier?->contract_type_id === $type->id && $dossier?->prix_journalier_fige ? $dossier->prix_journalier_fige : $type->prix_journalier_actuel),
        ],
    ])->all();
@endphp

<div
    x-data="{
        types: @js($contractTypesPayload),
        selectedTypeId: @js($selectedTypeId),
        acompte: Number(@js($acompteValue) || 0),
        dateSignature: @js($signatureValue),
        dateDebut: @js($startValue),
        startManuallyEdited: false,
        startLocked: @js($startLocked),

        get currentType() {
            return this.types[this.selectedTypeId] || null;
        },
        get totalAmount() {
            if (!this.currentType) return 0;
            return this.currentType.prix_journalier * this.currentType.jours_payants;
        },
        get remainingAfterDeposit() {
            return Math.max(0, this.totalAmount - Math.max(0, Number(this.acompte || 0)));
        },
        get firstPayingDayInfo() {
            if (!this.dateDebut) return { date: '—', sundaySkipped: false };
            const parts = this.dateDebut.split('-').map(Number);
            if (parts.length !== 3) return { date: '—', sundaySkipped: false };
            const date = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
            let sundaySkipped = false;
            if (date.getUTCDay() === 0) {
                date.setUTCDate(date.getUTCDate() + 1);
                sundaySkipped = true;
            }
            const formatted = date.toLocaleDateString('fr-FR', {
                weekday: 'long',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                timeZone: 'UTC',
            });
            return { date: formatted, sundaySkipped };
        },
        onSignatureChange() {
            if (this.startLocked || this.startManuallyEdited || !this.dateSignature) return;
            const parts = this.dateSignature.split('-').map(Number);
            if (parts.length !== 3) return;
            const d = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + 1));
            this.dateDebut = d.toISOString().slice(0, 10);
        },
        formatMoney(val) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(val)) + ' FCFA';
        }
    }"
    class="space-y-6"
>
    <div class="space-y-2">
        <label class="block text-sm font-medium text-foreground">
            Durée et type de contrat
        </label>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @foreach ($contractTypes as $contractType)
                @php
                    $effectiveDailyPrice = ($dossier?->contract_type_id === $contractType->id && $dossier?->prix_journalier_fige)
                        ? (int) $dossier->prix_journalier_fige
                        : (int) $contractType->prix_journalier_actuel;
                    $typeTotal = $effectiveDailyPrice * $contractType->jours_payants;
                @endphp
                <label
                    class="flex flex-col justify-between rounded-2xl border p-4 cursor-pointer transition"
                    :class="selectedTypeId === '{{ $contractType->id }}' ? 'border-primary bg-primary-soft/60 ring-1 ring-primary' : 'border-border bg-background hover:border-brand'"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-foreground">{{ $contractType->libelle }}</p>
                            <p class="text-xs text-muted-foreground">{{ $contractType->jours_payants }} jours payants (dimanches exclus)</p>
                        </div>
                        <input
                            type="radio"
                            name="contract_type_id"
                            value="{{ $contractType->id }}"
                            x-model="selectedTypeId"
                            class="mt-0.5 text-primary focus:ring-brand"
                        >
                    </div>

                    <div class="mt-3 pt-3 border-t border-border/70 flex items-baseline justify-between">
                        <span class="text-xs text-muted-foreground">
                            {{ number_format($effectiveDailyPrice, 0, ',', ' ') }} FCFA / j
                        </span>
                        <span class="text-sm font-bold text-primary">
                            {{ number_format($typeTotal, 0, ',', ' ') }} FCFA
                        </span>
                    </div>
                </label>
            @endforeach
        </div>
        @error('contract_type_id')
            <p class="text-xs font-medium text-destructive">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="space-y-1.5">
            <label for="acompte" class="block text-sm font-medium text-foreground">
                Acompte initial (FCFA)
            </label>
            <input
                id="acompte"
                name="acompte"
                type="number"
                min="0"
                step="1"
                x-model.number="acompte"
                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
            >
            <p class="text-xs text-muted-foreground">0 FCFA autorisé.</p>
            @error('acompte')
                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="date_signature" class="block text-sm font-medium text-foreground">
                Date de signature
            </label>
            <input
                id="date_signature"
                name="date_signature"
                type="date"
                x-model="dateSignature"
                @change="onSignatureChange()"
                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
            >
            @error('date_signature')
                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="date_debut" class="block text-sm font-medium text-foreground">
                Date de début
            </label>
            <input
                id="date_debut"
                name="date_debut"
                type="date"
                x-model="dateDebut"
                @input="startManuallyEdited = true"
                @if ($startLocked) readonly @endif
                class="w-full rounded-xl border-border text-sm text-foreground focus:border-brand focus:ring-brand {{ $startLocked ? 'bg-surface cursor-not-allowed opacity-75' : 'bg-background' }}"
            >
            <p class="text-xs text-muted-foreground">
                @if ($startLocked)
                    Verrouillée car des paiements existent déjà sur ce contrat.
                @else
                    Par défaut le lendemain de la signature (modifiable).
                @endif
            </p>
            @error('date_debut')
                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="rounded-2xl border border-primary/20 bg-primary-soft/50 p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <p class="text-xs font-medium text-muted-foreground">Montant total du contrat</p>
            <p class="text-base font-bold text-foreground" x-text="formatMoney(totalAmount)"></p>
        </div>

        <div>
            <p class="text-xs font-medium text-muted-foreground">Reste à rembourser (après acompte)</p>
            <p class="text-base font-bold text-primary" x-text="formatMoney(remainingAfterDeposit)"></p>
        </div>

        <div>
            <p class="text-xs font-medium text-muted-foreground">Premier jour payant</p>
            <p class="text-sm font-semibold text-foreground capitalize" x-text="firstPayingDayInfo.date"></p>
            <p
                x-show="firstPayingDayInfo.sundaySkipped"
                x-cloak
                class="text-xs font-medium text-info"
            >
                Dimanche non facturé : report automatique au lundi.
            </p>
        </div>
    </div>
</div>

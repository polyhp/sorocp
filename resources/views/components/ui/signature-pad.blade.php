@props([
    'name' => 'signature_client',
    'label' => 'Signature numérique',
    'required' => false,
])

<div data-signature-pad data-required="{{ $required ? '1' : '0' }}" class="rounded-2xl border border-border bg-surface p-4 space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="text-xs font-semibold text-foreground">{{ $label }}</label>
        <button
            type="button"
            data-signature-clear
            class="text-xs font-semibold text-primary hover:underline"
        >
            Effacer la signature
        </button>
    </div>

    <canvas
        data-signature-canvas
        width="420"
        height="130"
        class="w-full max-w-md h-32 rounded-xl border border-border bg-white touch-none cursor-crosshair"
    ></canvas>

    <input type="hidden" name="{{ $name }}" value="" data-signature-input>
    <p data-signature-status class="text-[11px] text-muted-foreground">
        {{ $required ? 'Signature obligatoire sur l’écran (téléphone, tablette ou souris)' : 'Signature optionnelle sur l’écran (téléphone, tablette ou souris)' }}
    </p>
</div>

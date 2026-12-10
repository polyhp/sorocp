@props([
    'model' => 'open',
    'title' => null,
    'maxWidth' => 'max-w-lg',
])

<div
    x-show="{{ $model }}"
    x-transition.opacity
    x-cloak
    @keydown.escape.window="{{ $model }} = false"
    @click.self="{{ $model }} = false"
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-foreground/60 backdrop-blur-sm p-4']) }}
    role="dialog"
    aria-modal="true"
>
    <div class="w-full {{ $maxWidth }} rounded-2xl bg-background border border-border shadow-xl overflow-hidden">
        @if ($title)
            <div class="flex items-center justify-between px-6 py-4 border-b border-border">
                <h3 class="text-base font-bold text-foreground">{{ $title }}</h3>
                <button
                    type="button"
                    @click="{{ $model }} = false"
                    class="p-1.5 rounded-full text-muted-foreground hover:bg-primary-soft hover:text-primary transition"
                    aria-label="Fermer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-6">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-6 py-4 bg-surface border-t border-border flex items-center justify-end gap-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>

@props([
    'variant' => 'soft',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-primary text-background',
        'brand' => 'bg-brand text-background',
        'warning' => 'bg-warning/15 text-foreground border border-warning/40',
        'destructive' => 'bg-destructive/10 text-destructive border border-destructive/30',
        'info' => 'bg-info/10 text-info border border-info/30',
        'outline' => 'bg-background text-foreground border border-border',
        default => 'bg-primary-soft text-brand',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {$variantClasses}"]) }}>
    {{ $slot }}
</span>

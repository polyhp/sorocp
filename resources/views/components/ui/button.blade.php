@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'loadingText' => null,
    'loader' => false,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all duration-150 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:opacity-60 disabled:pointer-events-none';

    $variantClasses = match ($variant) {
        'secondary' => 'bg-primary-soft text-primary hover:bg-primary hover:text-background',
        'outline' => 'bg-background text-foreground border border-border hover:border-brand hover:text-brand shadow-sm',
        'destructive' => 'bg-destructive text-background hover:opacity-90 shadow-sm',
        'ghost' => 'bg-transparent text-foreground hover:bg-primary-soft hover:text-primary',
        default => 'bg-primary text-background hover:bg-primary-dark shadow-md',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-4 py-1.5 text-xs',
        'lg' => 'px-7 py-3.5 text-sm sm:text-base',
        default => 'px-5 py-2.5 text-sm',
    };

    $classes = "{$baseClasses} {$variantClasses} {$sizeClasses}";
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        @if ($loader) data-nav-loader="true" @endif
        @if ($loadingText) data-loading-text="{{ $loadingText }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($loadingText) data-loading-text="{{ $loadingText }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        {{ $slot }}
    </button>
@endif

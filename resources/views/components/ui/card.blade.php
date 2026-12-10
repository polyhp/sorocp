@props([
    'surface' => false,
    'padding' => 'p-6',
])

@php
    $bgClass = $surface ? 'bg-surface' : 'bg-background';
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl {$bgClass} border border-border shadow-sm {$padding}"]) }}>
    @isset($header)
        <div class="pb-4 mb-4 border-b border-border">
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="pt-4 mt-4 border-t border-border">
            {{ $footer }}
        </div>
    @endisset
</div>

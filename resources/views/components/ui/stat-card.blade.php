@props([
    'title',
    'value',
    'subtitle' => null,
    'trend' => null,
    'trendPositive' => true,
])

<div {{ $attributes->merge(['class' => 'rounded-2xl bg-surface border border-border p-5 shadow-sm hover:shadow-md transition flex items-start gap-4']) }}>
    @isset($icon)
        <div class="w-12 h-12 rounded-full bg-primary-soft text-brand flex items-center justify-center shrink-0">
            {{ $icon }}
        </div>
    @endisset

    <div class="min-w-0 flex-1">
        <p class="text-xs font-medium text-muted-foreground truncate">{{ $title }}</p>
        <div class="mt-1 flex items-baseline gap-2">
            <p class="text-2xl font-bold text-foreground tracking-tight">{{ $value }}</p>
            @if ($trend)
                <span class="text-xs font-semibold {{ $trendPositive ? 'text-brand' : 'text-destructive' }}">
                    {{ $trend }}
                </span>
            @endif
        </div>
        @if ($subtitle)
            <p class="mt-1 text-xs text-muted-foreground">{{ $subtitle }}</p>
        @endif
    </div>
</div>

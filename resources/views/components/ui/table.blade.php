<div {{ $attributes->merge(['class' => 'rounded-2xl bg-background border border-border shadow-sm overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border text-sm">
            @isset($head)
                <thead class="bg-surface text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    {{ $head }}
                </thead>
            @endisset
            <tbody class="divide-y divide-border bg-background text-foreground">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($pagination)
        <div class="px-6 py-4 border-t border-border bg-surface">
            {{ $pagination }}
        </div>
    @endisset
</div>

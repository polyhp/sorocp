<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-foreground">{{ $title }}</h1>
    </x-slot>

    <x-ui.card class="max-w-3xl bg-background">
        <div class="space-y-3">
            <x-ui.badge variant="soft">{{ $badge ?? 'Module en préparation' }}</x-ui.badge>
            <h2 class="text-xl font-bold text-foreground">{{ $title }}</h2>
            <p class="text-sm text-muted-foreground leading-relaxed">
                {{ $description }}
            </p>
        </div>
    </x-ui.card>
</x-admin-layout>

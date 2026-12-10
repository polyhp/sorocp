@php $isAuth = auth()->check(); @endphp

@if ($isAuth)
<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-foreground">Accès indisponible</h1>
    </x-slot>
    @include('errors.partials.acces-indisponible')
</x-admin-layout>
@else
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès indisponible — SOROC-P</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-surface font-sans antialiased">
    <div class="min-h-dvh flex items-center justify-center p-6">
        @include('errors.partials.acces-indisponible')
    </div>
</body>
</html>
@endif
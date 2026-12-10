@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'error' => null,
    'required' => false,
])

@php
    $selectId = $id ?? $name;
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if ($selectId) for="{{ $selectId }}" @endif class="block text-sm font-medium text-foreground">
            {{ $label }}
            @if ($required)
                <span class="text-destructive">*</span>
            @endif
        </label>
    @endif

    <select
        @if ($selectId) id="{{ $selectId }}" @endif
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand']) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($errorMessage)
        <p class="text-xs font-medium text-destructive">{{ $errorMessage }}</p>
    @endif
</div>

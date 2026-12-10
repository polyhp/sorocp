<a
    href="{{ $href }}"
    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $isActive ? 'bg-primary text-white shadow-md' : 'text-secondary hover:bg-primary-50 hover:text-primary' }}"
>
    <svg class="w-5 h-5 shrink-0 {{ $isActive ? 'text-white' : 'text-primary' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
    </svg>
    <span>{{ $item['label'] }}</span>
</a>

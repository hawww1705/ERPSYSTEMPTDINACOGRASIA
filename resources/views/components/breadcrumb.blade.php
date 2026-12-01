@props([
    'items' => [], // [['label' => 'Master', 'url' => '/...'], ['label' => 'Produk']]
])

<nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-1.5 text-xs mb-3" style="color: var(--text-secondary);">
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 hover:text-pink-500 transition-colors">
        <i data-lucide="home" class="w-3.5 h-3.5"></i>
        <span>Beranda</span>
    </a>

    @foreach($items as $item)
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 opacity-60"></i>
        @if(! empty($item['url']) && ! $loop->last)
            <a href="{{ $item['url'] }}" class="hover:text-pink-500 transition-colors font-medium">
                {{ $item['label'] }}
            </a>
        @else
            <span class="font-semibold" style="color: var(--text-primary);">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>

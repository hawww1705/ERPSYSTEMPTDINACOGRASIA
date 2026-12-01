@props([
    'items' => [], // [['label' => '...', 'url' => '...', 'active' => bool, 'icon' => '...', 'badge' => null]]
])

<div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl glass-surface mb-6">
    @foreach($items as $tab)
        <a
            href="{{ $tab['url'] }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition-all duration-200 {{ !empty($tab['active']) ? 'text-white shadow-sm' : 'hover:bg-pink-100/40 dark:hover:bg-pink-500/15' }}"
            style="{{ !empty($tab['active']) ? 'background: linear-gradient(135deg, #F472B6, #C084FC);' : 'color: var(--text-secondary);' }}"
        >
            @if(! empty($tab['icon']))
                <i data-lucide="{{ $tab['icon'] }}" class="w-3.5 h-3.5"></i>
            @endif
            <span>{{ $tab['label'] }}</span>
            @if(isset($tab['badge']))
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ !empty($tab['active']) ? 'bg-white/25 text-white' : 'bg-pink-100/80 text-pink-700 dark:bg-pink-500/20 dark:text-pink-200' }}">
                    {{ $tab['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</div>

@props([
    'action' => null,
    'searchPlaceholder' => 'Cari data...',
    'searchName' => 'search',
    'paginator' => null,
    'showSearch' => true,
])

<div class="glass-card overflow-hidden">
    @if($showSearch || isset($filters) || isset($toolbarActions))
        <div class="p-5 border-b flex flex-col lg:flex-row lg:items-center justify-between gap-3" style="border-color: var(--table-divider);">
            <form method="GET" action="{{ $action ?? url()->current() }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                @if($showSearch)
                    <div class="relative flex-1 min-w-[210px] max-w-sm">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" style="color: var(--text-soft);"></i>
                        <input
                            type="text"
                            name="{{ $searchName }}"
                            value="{{ request($searchName) }}"
                            placeholder="{{ $searchPlaceholder }}"
                            class="glass-input pl-10"
                        />
                    </div>
                @endif

                @isset($filters)
                    {{ $filters }}
                @endisset

                <button type="submit" class="btn-glass text-xs px-4 py-2.5">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span>Terapkan</span>
                </button>

                @if(request()->query())
                    <a href="{{ $action ?? url()->current() }}" class="text-xs font-semibold px-2.5 py-2 rounded-xl hover:bg-pink-100/50 transition-colors" style="color: var(--text-secondary);">
                        Reset
                    </a>
                @endif
            </form>

            @isset($toolbarActions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $toolbarActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="overflow-x-auto">
        {{ $slot }}
    </div>

    @if($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages())
        <div class="px-5 py-4 border-t" style="border-color: var(--table-divider);">
            {{ $paginator->links() }}
        </div>
    @endif
</div>

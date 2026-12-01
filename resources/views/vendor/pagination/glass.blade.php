@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <p class="text-xs" style="color: var(--text-secondary);">
            Menampilkan <span class="font-bold" style="color: var(--text-primary);">{{ $paginator->firstItem() }}</span>
            – <span class="font-bold" style="color: var(--text-primary);">{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold" style="color: var(--text-primary);">{{ $paginator->total() }}</span> data
        </p>

        <div class="inline-flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1.5 rounded-xl text-xs opacity-45 glass-surface">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold glass-surface hover:border-pink-400/50 transition-colors">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs" style="color: var(--text-soft);">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-white shadow-sm" style="background: linear-gradient(135deg, #F472B6, #C084FC);">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold glass-surface hover:border-pink-400/50 transition-colors">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold glass-surface hover:border-pink-400/50 transition-colors">›</a>
            @else
                <span class="px-3 py-1.5 rounded-xl text-xs opacity-45 glass-surface">›</span>
            @endif
        </div>
    </nav>
@endif

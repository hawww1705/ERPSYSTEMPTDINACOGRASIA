@props([
    'padding' => 'p-6',
    'hover' => false,
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'glass-card ' . ($hover ? 'glass-card-hover ' : '') . $padding]) }}>
    @if($title || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
            <div>
                @if($title)
                    <h3 class="text-base font-bold tracking-tight" style="color: var(--text-primary);">{{ $title }}</h3>
                @endif
                @if($subtitle)
                    <p class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif
    {{ $slot }}
</div>

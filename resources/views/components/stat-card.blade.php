@props([
    'label',
    'value' => 0,
    'format' => 'number', // number, currency, compact_currency
    'prefix' => '',
    'suffix' => '',
    'icon' => 'sparkles',
    'accent' => 'rose', // rose, lilac, peach, mint
    'trend' => null,
    'subtext' => null,
    'href' => null,
])

@php
    $accentStyles = [
        'rose' => 'background: linear-gradient(135deg, rgba(251, 207, 232, 0.85), rgba(244, 114, 182, 0.35)); color: #9D174D;',
        'lilac' => 'background: linear-gradient(135deg, rgba(237, 233, 254, 0.9), rgba(196, 181, 253, 0.42)); color: #5B21B6;',
        'peach' => 'background: linear-gradient(135deg, rgba(253, 186, 155, 0.65), rgba(251, 207, 232, 0.48)); color: #9A3412;',
        'mint' => 'background: linear-gradient(135deg, rgba(167, 243, 208, 0.7), rgba(196, 181, 253, 0.25)); color: #065F46;',
    ];
    $iconStyle = $accentStyles[$accent] ?? $accentStyles['rose'];
@endphp

<{{ $href ? 'a' : 'div' }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'glass-card glass-card-hover p-5 flex flex-col justify-between gap-4 block']) }}
>
    <div class="flex items-start justify-between gap-3">
        <span class="text-xs font-semibold tracking-wide uppercase" style="color: var(--text-secondary);">
            {{ $label }}
        </span>
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border border-white/60 shadow-sm" style="{{ $iconStyle }}">
            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
        </div>
    </div>

    <div>
        <div
            class="text-2xl sm:text-[1.7rem] font-extrabold tracking-tight leading-none"
            style="color: var(--text-primary);"
            x-data="countUp({{ (float) $value }}, '{{ $format }}', '{{ $prefix }}', '{{ $suffix }}')"
            x-text="display"
        >
            {{ $value }}
        </div>

        <div class="flex flex-wrap items-center gap-2 mt-2.5">
            @if($trend !== null)
                <span class="badge-pill {{ str_starts_with((string) $trend, '-') ? 'badge-danger' : 'badge-success' }}">
                    <i data-lucide="{{ str_starts_with((string) $trend, '-') ? 'trending-down' : 'trending-up' }}" class="w-3 h-3"></i>
                    {{ $trend }}
                </span>
            @endif
            @if($subtext)
                <span class="text-xs" style="color: var(--text-secondary);">{{ $subtext }}</span>
            @endif
        </div>
    </div>
</{{ $href ? 'a' : 'div' }}>

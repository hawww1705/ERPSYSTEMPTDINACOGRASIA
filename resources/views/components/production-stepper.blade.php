@props([
    'status' => 'Draft',
    'compact' => false,
])

@php
    $steps = [
        ['key' => 'Draft', 'label' => 'Draft', 'icon' => 'file-edit'],
        ['key' => 'Berjalan', 'label' => 'Berjalan', 'icon' => 'cog'],
        ['key' => 'QC', 'label' => 'Quality Control', 'icon' => 'shield-check'],
        ['key' => 'Selesai', 'label' => 'Selesai', 'icon' => 'check-circle-2'],
    ];
    $currentIndex = collect($steps)->search(fn ($s) => $s['key'] === $status);
    if ($currentIndex === false) {
        $currentIndex = 0;
    }
@endphp

<div class="flex items-center {{ $compact ? 'gap-1.5' : 'gap-2 sm:gap-3 w-full' }}">
    @foreach($steps as $idx => $step)
        @php
            $done = $idx < $currentIndex || $status === 'Selesai';
            $active = $idx === $currentIndex && $status !== 'Selesai';
        @endphp

        <div class="flex items-center {{ $compact ? 'gap-1' : 'gap-2' }} shrink-0">
            <div
                class="{{ $compact ? 'w-6 h-6 text-[10px]' : 'w-8 h-8 text-xs' }} rounded-full flex items-center justify-center font-bold transition-all border"
                style="{{ $done
                    ? 'background: rgba(167, 243, 208, 0.72); color: #065F46; border-color: rgba(52, 211, 153, 0.55);'
                    : ($active
                        ? 'background: linear-gradient(135deg, #F472B6, #C084FC); color: #FFFFFF; border-color: rgba(255,255,255,0.45); box-shadow: 0 4px 12px rgba(244,114,182,0.35);'
                        : 'background: var(--glass-bg-subtle); color: var(--text-soft); border-color: var(--glass-border-rose);') }}"
                title="{{ $step['label'] }}"
            >
                <i data-lucide="{{ $done ? 'check' : $step['icon'] }}" class="{{ $compact ? 'w-3 h-3' : 'w-4 h-4' }}"></i>
            </div>

            @unless($compact)
                <span class="text-xs font-semibold hidden sm:inline" style="color: {{ ($done || $active) ? 'var(--text-primary)' : 'var(--text-soft)' }};">
                    {{ $step['label'] }}
                </span>
            @endunless
        </div>

        @if(! $loop->last)
            <div
                class="{{ $compact ? 'w-4 h-0.5' : 'flex-1 h-1' }} rounded-full transition-all"
                style="background: {{ $idx < $currentIndex ? 'linear-gradient(90deg, #6EE7B7, #F472B6)' : 'rgba(244, 114, 182, 0.18)' }};"
            ></div>
        @endif
    @endforeach
</div>

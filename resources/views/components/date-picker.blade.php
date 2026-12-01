@props([
    'name',
    'label' => null,
    'value' => null,
    'required' => false,
    'help' => null,
])

@php
    $formatted = old($name, $value);
    if ($formatted instanceof \Carbon\CarbonInterface) {
        $formatted = $formatted->format('Y-m-d');
    }
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-semibold mb-1.5" style="color: var(--text-primary);">
            {{ $label }}
            @if($required)
                <span class="text-pink-500">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="date"
            value="{{ $formatted }}"
            @if($required) required @endif
            {{ $attributes->except(['class', 'label', 'value', 'help'])->merge(['class' => 'glass-input']) }}
        />
    </div>

    @if($help)
        <p class="text-[11px] mt-1" style="color: var(--text-secondary);">{{ $help }}</p>
    @endif

    @error($name)
        <p class="text-xs text-rose-600 dark:text-rose-300 mt-1 font-medium">{{ $message }}</p>
    @enderror
</div>

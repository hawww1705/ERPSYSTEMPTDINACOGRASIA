@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => '',
    'required' => false,
    'help' => null,
    'step' => null,
    'min' => null,
    'max' => null,
])

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-semibold mb-1.5" style="color: var(--text-primary);">
            {{ $label }}
            @if($required)
                <span class="text-pink-500">*</span>
            @endif
        </label>
    @endif

    @if($type === 'textarea')
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            rows="3"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            {{ $attributes->except(['class', 'label', 'type', 'value', 'help'])->merge(['class' => 'glass-input']) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            @if($step !== null) step="{{ $step }}" @endif
            @if($min !== null) min="{{ $min }}" @endif
            @if($max !== null) max="{{ $max }}" @endif
            {{ $attributes->except(['class', 'label', 'type', 'value', 'help'])->merge(['class' => 'glass-input']) }}
        />
    @endif

    @if($help)
        <p class="text-[11px] mt-1" style="color: var(--text-secondary);">{{ $help }}</p>
    @endif

    @error($name)
        <p class="text-xs text-rose-600 dark:text-rose-300 mt-1 font-medium">{{ $message }}</p>
    @enderror
</div>

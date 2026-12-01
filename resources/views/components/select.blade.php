@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => '-- Pilih --',
    'required' => false,
    'help' => null,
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

    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->except(['class', 'label', 'options', 'value', 'placeholder', 'help'])->merge(['class' => 'glass-input']) }}
    >
        @if($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $optVal => $optLabel)
            <option value="{{ $optVal }}" @selected((string) old($name, $value) === (string) $optVal)>
                {{ $optLabel }}
            </option>
        @endforeach
        {{ $slot }}
    </select>

    @if($help)
        <p class="text-[11px] mt-1" style="color: var(--text-secondary);">{{ $help }}</p>
    @endif

    @error($name)
        <p class="text-xs text-rose-600 dark:text-rose-300 mt-1 font-medium">{{ $message }}</p>
    @enderror
</div>

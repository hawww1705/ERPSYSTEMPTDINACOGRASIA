@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia. Tambahkan data baru atau ubah kata kunci pencarian.',
    'icon' => 'sparkles',
])

<div class="flex flex-col items-center justify-center text-center py-14 px-6">
    <div class="relative mb-5">
        <svg width="110" height="110" viewBox="0 0 110 110" fill="none" xmlns="http://www.w3.org/2000/svg" class="opacity-95">
            <circle cx="55" cy="55" r="46" fill="url(#emptyGrad1)" fill-opacity="0.35"/>
            <circle cx="55" cy="55" r="32" fill="url(#emptyGrad2)" fill-opacity="0.45"/>
            <rect x="34" y="37" width="42" height="36" rx="12" fill="white" fill-opacity="0.82" stroke="#F472B6" stroke-opacity="0.45" stroke-width="1.5"/>
            <path d="M44 51H66M44 59H58" stroke="#C084FC" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="77" cy="34" r="5" fill="#FDBA9B"/>
            <circle cx="29" cy="70" r="4" fill="#A7F3D0"/>
            <defs>
                <linearGradient id="emptyGrad1" x1="12" y1="12" x2="98" y2="98" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#FBCFE8"/>
                    <stop offset="1" stop-color="#EDE9FE"/>
                </linearGradient>
                <linearGradient id="emptyGrad2" x1="25" y1="25" x2="85" y2="85" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#F472B6"/>
                    <stop offset="1" stop-color="#C4B5FD"/>
                </linearGradient>
            </defs>
        </svg>
    </div>
    <h4 class="text-base font-bold" style="color: var(--text-primary);">{{ $title }}</h4>
    <p class="text-xs max-w-sm mt-1.5 leading-relaxed" style="color: var(--text-secondary);">{{ $description }}</p>
    @if(trim($slot))
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>

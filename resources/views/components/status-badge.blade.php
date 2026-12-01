@props([
    'status',
    'label' => null,
    'dot' => true,
])

@php
    $text = $label ?? (string) $status;
    $normalized = strtolower(trim((string) $status));

    $variant = match (true) {
        in_array($normalized, ['selesai', 'lunas', 'lolos', 'aktif', 'diterima', 'hadir', 'disetujui', 'tersedia', 'layak jual', 'penerimaan', 'dikonversi', '1', 'true']) => 'badge-success',
        in_array($normalized, ['berjalan', 'dikirim', 'terkirim', 'dikonfirmasi', 'dipesan', 'paquito', 'modern trade', 'direncanakan', 'normal', 'tetap', 'bank']) => 'badge-info',
        in_array($normalized, ['qc', 'menunggu', 'tahan', 'dibayar sebagian', 'diterima sebagian', 'terlambat', 'izin', 'sakit', 'cuti', 'tinggi', 'azano', 'distributor', 'kemasan', 'kontrak', 'kas']) => 'badge-warning',
        in_array($normalized, ['jatuh tempo', 'ditolak', 'dibatalkan', 'kedaluwarsa', 'alpa', 'mendesak', 'rusak/reject', 'pembayaran', 'habis', 'belum lunas']) => 'badge-danger',
        in_array($normalized, ['oem', 'shunton', 'online', 'bahan baku', 'barang jadi', 'produk oem']) => 'badge-rose',
        default => 'badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge-pill {$variant}"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
    @endif
    {{ $text }}
</span>

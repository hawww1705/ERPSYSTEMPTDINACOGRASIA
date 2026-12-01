@extends('layouts.app')

@section('title', 'Formula / BOM')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Formula & Produksi'],
        ['label' => 'Formula / BOM'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Formula & Bill of Materials (BOM)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Kelola resep produksi, takaran bahan baku & kemasan, versi formula, dan kalkulasi HPP otomatis per unit.</p>
        </div>
        <a href="{{ route('bom.create') }}" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Formula BOM</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <x-stat-card label="Formula Aktif" :value="$stats['active_count']" suffix=" Produk" icon="flask-conical" accent="rose" subtext="Tersinkron ke HPP Master Produk" />
        <x-stat-card label="Rata-rata HPP/Unit" :value="$stats['avg_hpp']" format="currency" icon="calculator" accent="lilac" subtext="Termasuk tenaga kerja & overhead" />
        <x-stat-card label="Total Versi Formula" :value="$stats['total_versions']" suffix=" Versi" icon="git-branch" accent="mint" subtext="Riwayat revisi R&D terjaga" />
    </div>

    <x-data-table :action="route('bom.index')" searchPlaceholder="Cari kode BOM, nama produk, merek..." :paginator="$boms">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status</option>
                @foreach(['Aktif', 'Draft', 'Arsip'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @if($boms->count())
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Kode & Versi</th>
                        <th>Produk</th>
                        <th>Yield / Batch</th>
                        <th>Komponen Bahan</th>
                        <th>HPP / Unit</th>
                        <th>Margin Jual</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($boms as $bom)
                        @php
                            $sell = (float) ($bom->product?->selling_price ?? 0);
                            $margin = $sell > 0 ? round((($sell - (float) $bom->hpp_per_unit) / $sell) * 100, 1) : 0;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('bom.show', $bom) }}" class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300 hover:underline">{{ $bom->code }}</a>
                                <div class="mt-1"><span class="badge-pill badge-info">{{ $bom->version }}</span></div>
                            </td>
                            <td>
                                <p class="font-bold text-xs" style="color: var(--text-primary);">{{ $bom->product?->name }}</p>
                                <p class="text-[11px]" style="color: var(--text-secondary);">{{ $bom->product?->brand }} • {{ $bom->product?->sku }}</p>
                            </td>
                            <td class="text-xs font-semibold">{{ number_format((float) $bom->batch_yield, 0, ',', '.') }} {{ $bom->product?->unit?->code ?? 'pcs' }}</td>
                            <td class="text-xs">{{ $bom->items->count() }} bahan & kemasan</td>
                            <td class="text-xs font-extrabold" style="color: var(--text-primary);">Rp {{ number_format((float) $bom->hpp_per_unit, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge-pill {{ $margin >= 30 ? 'badge-success' : 'badge-warning' }}">{{ $margin }}%</span>
                            </td>
                            <td><x-status-badge :status="$bom->status" /></td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('bom.show', $bom) }}" class="p-2 rounded-xl glass-surface hover:border-purple-400/60" title="Detail Formula">
                                        <i data-lucide="eye" class="w-3.5 h-3.5 text-purple-500"></i>
                                    </a>
                                    <a href="{{ route('bom.edit', $bom) }}" class="p-2 rounded-xl glass-surface hover:border-pink-400/60" title="Edit Formula">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5 text-pink-500"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <x-empty-state title="Belum ada Formula BOM" description="Tambahkan resep produksi untuk menghitung HPP otomatis." />
        @endif
    </x-data-table>
@endsection

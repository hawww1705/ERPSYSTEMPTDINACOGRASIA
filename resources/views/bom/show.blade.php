@extends('layouts.app')

@section('title', 'Detail Formula ' . $bom->code)

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Formula & Produksi'],
        ['label' => 'Formula / BOM', 'url' => route('bom.index')],
        ['label' => $bom->code],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">{{ $bom->product?->name }}</h1>
                <x-status-badge :status="$bom->status" />
                <span class="badge-pill badge-info">{{ $bom->version }}</span>
            </div>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">{{ $bom->code }} • Berlaku sejak {{ $bom->effective_date?->format('d M Y') ?? '-' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('bom.edit', $bom) }}" class="btn-primary">
                <i data-lucide="pencil" class="w-4 h-4"></i>
                <span>Ubah Resep</span>
            </a>
            <a href="{{ route('bom.index') }}" class="btn-glass">Kembali</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Yield / Batch" :value="$bom->batch_yield" :suffix="' ' . ($bom->product?->unit?->code ?? 'pcs')" icon="layers" accent="lilac" />
        <x-stat-card label="Biaya Bahan / Batch" :value="$bom->material_cost_total" format="currency" icon="flask-round" accent="rose" />
        <x-stat-card label="HPP per Unit" :value="$bom->hpp_per_unit" format="currency" icon="calculator" accent="mint" />
        <x-stat-card label="Harga Jual Produk" :value="$bom->product?->selling_price ?? 0" format="currency" icon="tag" accent="peach" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-glass-card class="lg:col-span-8" title="Daftar Takaran Bahan Baku & Kemasan" subtitle="Komposisi untuk menghasilkan {{ number_format((float) $bom->batch_yield, 0, ',', '.') }} unit">
            <div class="overflow-x-auto">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Bahan / Kemasan</th>
                            <th>Tipe</th>
                            <th>Takaran</th>
                            <th>Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bom->items as $item)
                            <tr>
                                <td class="font-mono text-xs font-bold">{{ $item->material?->code }}</td>
                                <td class="font-semibold text-xs">{{ $item->material?->name }}</td>
                                <td><x-status-badge :status="$item->material?->type ?? 'Bahan Baku'" /></td>
                                <td class="font-bold text-xs">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->material?->unit?->code }}</td>
                                <td class="text-xs">Rp {{ number_format((float) $item->unit_cost_snapshot, 0, ',', '.') }}</td>
                                <td class="text-right font-bold text-xs">Rp {{ number_format((float) $item->subtotal_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-glass-card>

        <div class="lg:col-span-4 space-y-5">
            <x-glass-card title="Struktur Biaya per Batch">
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Bahan Baku & Kemasan</span>
                        <span class="font-bold">Rp {{ number_format((float) $bom->material_cost_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Tenaga Kerja Langsung</span>
                        <span class="font-bold">Rp {{ number_format((float) $bom->labor_cost, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Overhead Pabrik</span>
                        <span class="font-bold">Rp {{ number_format((float) $bom->overhead_cost, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-2 text-sm">
                        <span class="font-extrabold">Total Biaya Batch</span>
                        <span class="font-extrabold text-pink-600 dark:text-pink-300">
                            Rp {{ number_format((float) $bom->material_cost_total + (float) $bom->labor_cost + (float) $bom->overhead_cost, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
                @if($bom->notes)
                    <div class="mt-4 p-3.5 rounded-2xl text-xs" style="background: var(--glass-bg-subtle); color: var(--text-secondary);">
                        <strong class="block mb-1" style="color: var(--text-primary);">Catatan Proses:</strong>
                        {{ $bom->notes }}
                    </div>
                @endif
            </x-glass-card>

            @if($otherVersions->count())
                <x-glass-card title="Riwayat Versi Formula">
                    <div class="space-y-2">
                        @foreach($otherVersions as $v)
                            <a href="{{ route('bom.show', $v) }}" class="flex items-center justify-between p-3 rounded-2xl border hover:border-pink-400/50 transition-colors" style="border-color: var(--table-divider);">
                                <div>
                                    <p class="text-xs font-bold">{{ $v->code }} ({{ $v->version }})</p>
                                    <p class="text-[11px]" style="color: var(--text-secondary);">HPP: Rp {{ number_format((float) $v->hpp_per_unit, 0, ',', '.') }}</p>
                                </div>
                                <x-status-badge :status="$v->status" />
                            </a>
                        @endforeach
                    </div>
                </x-glass-card>
            @endif
        </div>
    </div>
@endsection

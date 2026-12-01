@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Inventori', 'url' => route('inventory.index')],
        ['label' => 'Kartu Stok'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Kartu Stok (Stock Ledger)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Riwayat lengkap keluar-masuk stok per transaksi GRN, produksi BOM, pengiriman FEFO, mutasi, dan opname.</p>
        </div>
        <a href="{{ route('inventory.index') }}" class="btn-glass">Kembali ke Batch FEFO</a>
    </div>

    <x-data-table :action="route('inventory.stock-card')" :showSearch="false" :paginator="$movements">
        <x-slot:filters>
            <select name="item_type" class="glass-input w-auto">
                <option value="all" @selected($itemType === 'all')>Semua Tipe</option>
                <option value="product" @selected($itemType === 'product')>Barang Jadi</option>
                <option value="material" @selected($itemType === 'material')>Bahan & Kemasan</option>
            </select>
            <select name="product_id" class="glass-input w-auto max-w-[220px]">
                <option value="">Filter Produk...</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" @selected((string) $productId === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="material_id" class="glass-input w-auto max-w-[220px]">
                <option value="">Filter Bahan...</option>
                @foreach($materials as $m)
                    <option value="{{ $m->id }}" @selected((string) $materialId === (string) $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
            <select name="warehouse_id" class="glass-input w-auto">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected((string) $warehouseId === (string) $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Referensi</th>
                    <th>Item & Batch</th>
                    <th>Gudang</th>
                    <th>Jenis Transaksi</th>
                    <th class="text-right">Masuk / Keluar</th>
                    <th class="text-right">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $mv)
                    <tr>
                        <td class="text-xs whitespace-nowrap">{{ $mv->movement_date->format('d M Y H:i') }}</td>
                        <td>
                            <p class="font-mono text-xs font-bold">{{ $mv->reference_number ?: $mv->movement_number }}</p>
                            <p class="text-[11px]" style="color: var(--text-soft);">{{ $mv->notes }}</p>
                        </td>
                        <td>
                            <p class="text-xs font-bold">{{ $mv->item_type === 'product' ? $mv->product?->name : $mv->material?->name }}</p>
                            <p class="text-[11px] font-mono" style="color: var(--text-secondary);">{{ $mv->stockBatch?->batch_number ?? '-' }}</p>
                        </td>
                        <td class="text-xs">{{ $mv->warehouse?->name }}</td>
                        <td>
                            <span class="badge-pill {{ $mv->direction === 'IN' ? 'badge-success' : 'badge-rose' }}">
                                {{ $mv->movement_type }}
                            </span>
                        </td>
                        <td class="text-right font-extrabold text-xs whitespace-nowrap {{ $mv->direction === 'IN' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-300' }}">
                            {{ $mv->direction === 'IN' ? '+' : '-' }}{{ number_format((float) $mv->quantity, 0, ',', '.') }}
                        </td>
                        <td class="text-right font-bold text-xs whitespace-nowrap">
                            {{ number_format((float) $mv->balance_after, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada pergerakan stok" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>
@endsection

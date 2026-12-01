@extends('layouts.app')

@section('title', 'Stok & Batch FEFO')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Inventori'],
        ['label' => 'Stok & Batch FEFO'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Stok Multi-Gudang & Batch FEFO</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Urutan otomatis <strong>First Expired, First Out (FEFO)</strong> untuk bahan baku, kemasan, dan barang jadi.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('inventory.stock-card') }}" class="btn-glass">
                <i data-lucide="file-clock" class="w-4 h-4 text-purple-400"></i>
                <span>Kartu Stok</span>
            </a>
            <a href="{{ route('inventory.movements') }}" class="btn-primary">
                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                <span>Mutasi & Stock Opname</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Total Nilai Stok" :value="$summary['total_value']" format="compact_currency" icon="boxes" accent="rose" />
        <x-stat-card label="Batch Barang Jadi" :value="$summary['product_batches']" suffix=" Batch" icon="sparkles" accent="lilac" />
        <x-stat-card label="Batch Bahan & Kemasan" :value="$summary['material_batches']" suffix=" Batch" icon="flask-round" accent="mint" />
        <x-stat-card label="Mendekati Kedaluwarsa" :value="$summary['near_expiry_count']" suffix=" Batch" icon="clock-alert" accent="peach" :href="route('inventory.index', ['filter' => 'near_expiry'])" />
    </div>

    <x-tabs :items="[
        ['label' => 'Semua Stok', 'url' => route('inventory.index', ['tab' => 'all']), 'active' => $tab === 'all', 'icon' => 'layers'],
        ['label' => 'Barang Jadi', 'url' => route('inventory.index', ['tab' => 'product']), 'active' => $tab === 'product', 'icon' => 'sparkles'],
        ['label' => 'Bahan Baku & Kemasan', 'url' => route('inventory.index', ['tab' => 'material']), 'active' => $tab === 'material', 'icon' => 'flask-round'],
        ['label' => 'Hampir Kedaluwarsa', 'url' => route('inventory.index', ['filter' => 'near_expiry']), 'active' => $filter === 'near_expiry', 'icon' => 'alert-triangle', 'badge' => $summary['near_expiry_count']],
    ]" />

    <x-data-table :action="route('inventory.index')" searchPlaceholder="Cari batch, SKU, nama barang atau bahan..." :paginator="$batches">
        <x-slot:filters>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="warehouse_id" class="glass-input w-auto">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected((string) $warehouseId === (string) $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @if($batches->count())
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Prioritas FEFO / Batch</th>
                        <th>Item</th>
                        <th>Tipe</th>
                        <th>Gudang</th>
                        <th>Tgl Produksi / Masuk</th>
                        <th>Kedaluwarsa (ED)</th>
                        <th>Stok Tersedia</th>
                        <th class="text-right">Nilai Stok</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batches as $batch)
                        @php
                            $days = $batch->days_to_expiry;
                            $unitCode = $batch->item_type === 'product' ? ($batch->product?->unit?->code ?? 'pcs') : ($batch->material?->unit?->code ?? 'unit');
                            $minStock = $batch->item_type === 'product' ? (float) ($batch->product?->min_stock ?? 0) : (float) ($batch->material?->min_stock ?? 0);
                        @endphp
                        <tr>
                            <td>
                                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-xl" style="background: rgba(237, 233, 254, 0.7); color: #5B21B6;">
                                    {{ $batch->batch_number }}
                                </span>
                                <div class="text-[10px] mt-1" style="color: var(--text-soft);">Sumber: {{ $batch->source_ref ?: $batch->source_type }}</div>
                            </td>
                            <td>
                                <p class="text-xs font-bold" style="color: var(--text-primary);">{{ $batch->item_name }}</p>
                                <p class="text-[11px] font-mono" style="color: var(--text-secondary);">{{ $batch->item_code }}</p>
                            </td>
                            <td>
                                <x-status-badge :status="$batch->item_type === 'product' ? 'Barang Jadi' : ($batch->material?->type ?? 'Bahan Baku')" />
                            </td>
                            <td class="text-xs">{{ $batch->warehouse?->name }}</td>
                            <td class="text-xs">{{ $batch->manufactured_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <div class="text-xs font-semibold">{{ $batch->expired_at?->format('d M Y') ?? 'Non-ED' }}</div>
                                @if($days !== null && $days <= 65)
                                    <span class="badge-pill {{ $days <= 25 ? 'badge-danger' : 'badge-warning' }} mt-1">
                                        {{ $days < 0 ? 'Lewat ' . abs($days) . ' hr' : $days . ' hari lagi' }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="text-sm font-extrabold {{ (float) $batch->current_qty < $minStock ? 'text-rose-600 dark:text-rose-300' : '' }}">
                                    {{ number_format((float) $batch->current_qty, 0, ',', '.') }}
                                </span>
                                <span class="text-xs ml-0.5" style="color: var(--text-secondary);">{{ $unitCode }}</span>
                            </td>
                            <td class="text-right text-xs font-bold whitespace-nowrap">
                                Rp {{ number_format((float) $batch->current_qty * (float) $batch->unit_cost, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <x-empty-state title="Tidak ada batch stok ditemukan" description="Ubah filter gudang atau kata kunci pencarian." />
        @endif
    </x-data-table>
@endsection

@extends('layouts.app')

@section('title', 'Mutasi Stok & Stock Opname')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Inventori', 'url' => route('inventory.index')],
        ['label' => 'Mutasi & Stock Opname'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Mutasi Antar-Gudang & Stock Opname</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Pindahkan batch antar gudang atau lakukan penyesuaian hasil hitung fisik (opname) secara transparan.</p>
        </div>
        <a href="{{ route('inventory.stock-card') }}" class="btn-glass">Lihat Kartu Stok</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-7">
        {{-- Form Mutasi Antar Gudang --}}
        <x-glass-card title="Mutasi Stok Antar Gudang" subtitle="Memindahkan stok batch ke gudang lain (IN/OUT otomatis di Kartu Stok)">
            <form method="POST" action="{{ route('inventory.transfer') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Pilih Batch Asal <span class="text-pink-500">*</span></label>
                    <select name="stock_batch_id" required class="glass-input text-xs">
                        @foreach($activeBatches as $b)
                            <option value="{{ $b->id }}">
                                [{{ $b->warehouse?->name }}] {{ $b->item_name }} — {{ $b->batch_number }} (Stok: {{ number_format((float) $b->current_qty, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-select name="target_warehouse_id" label="Gudang Tujuan" :options="$warehouses->pluck('name', 'id')->toArray()" required />
                    <x-form-input name="quantity" type="number" step="0.01" min="0.01" label="Jumlah Mutasi" placeholder="cth: 50" required />
                </div>

                <x-form-input name="notes" label="Catatan Mutasi" placeholder="cth: Staging bahan untuk shift produksi pagi" />

                <button type="submit" class="btn-primary w-full">
                    <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                    <span>Proses Mutasi Gudang</span>
                </button>
            </form>
        </x-glass-card>

        {{-- Form Stock Opname --}}
        <x-glass-card title="Stock Opname Cepat" subtitle="Sesuaikan saldo sistem dengan hasil hitung fisik di rak gudang">
            <form method="POST" action="{{ route('inventory.opname') }}" class="space-y-4">
                @csrf
                <x-select name="warehouse_id" label="Gudang Opname" :options="$warehouses->pluck('name', 'id')->toArray()" required />

                <div>
                    <label class="block text-xs font-semibold mb-1.5">Batch yang Dihitung <span class="text-pink-500">*</span></label>
                    <select name="stock_batch_id" required class="glass-input text-xs">
                        @foreach($activeBatches as $b)
                            <option value="{{ $b->id }}">
                                {{ $b->item_name }} — {{ $b->batch_number }} (Sistem: {{ number_format((float) $b->current_qty, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-form-input name="physical_qty" type="number" step="0.01" min="0" label="Jumlah Fisik Terhitung" placeholder="Masukkan angka aktual" required />
                <x-form-input name="notes" label="Keterangan Selisih" placeholder="cth: Selisih timbang / sampel QC" />

                <button type="submit" class="btn-primary w-full">
                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    <span>Simpan Hasil Stock Opname</span>
                </button>
            </form>
        </x-glass-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-glass-card class="lg:col-span-7" title="Riwayat Mutasi & Penyesuaian Terbaru">
            <div class="overflow-x-auto">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th>No. Mutasi</th>
                            <th>Item & Batch</th>
                            <th>Gudang</th>
                            <th>Tipe</th>
                            <th class="text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransfers as $m)
                            <tr>
                                <td class="font-mono text-xs font-bold">{{ $m->movement_number }}</td>
                                <td>
                                    <p class="text-xs font-semibold">{{ $m->item_type === 'product' ? $m->product?->name : $m->material?->name }}</p>
                                    <p class="text-[11px] font-mono" style="color: var(--text-secondary);">{{ $m->stockBatch?->batch_number }}</p>
                                </td>
                                <td class="text-xs">{{ $m->warehouse?->name }}</td>
                                <td><span class="badge-pill {{ $m->direction === 'IN' ? 'badge-success' : 'badge-warning' }}">{{ $m->movement_type }}</span></td>
                                <td class="text-right font-bold text-xs">{{ $m->direction === 'IN' ? '+' : '-' }}{{ number_format((float) $m->quantity, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-xs py-6" style="color: var(--text-secondary);">Belum ada riwayat mutasi/opname.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-glass-card>

        <x-glass-card class="lg:col-span-5" title="Dokumen Stock Opname">
            <div class="space-y-3">
                @forelse($opnames as $op)
                    <div class="p-3.5 rounded-2xl border flex items-center justify-between gap-3" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <div>
                            <p class="font-mono text-xs font-bold">{{ $op->opname_number }}</p>
                            <p class="text-xs mt-0.5">{{ $op->warehouse?->name }} • {{ $op->opname_date->format('d M Y') }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">{{ $op->notes ?: 'Opname rutin gudang' }}</p>
                        </div>
                        <x-status-badge :status="$op->status" />
                    </div>
                @empty
                    <p class="text-xs text-center py-8" style="color: var(--text-secondary);">Belum ada dokumen stock opname.</p>
                @endforelse
            </div>
        </x-glass-card>
    </div>
@endsection

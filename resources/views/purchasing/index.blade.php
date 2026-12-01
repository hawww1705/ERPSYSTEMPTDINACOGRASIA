@extends('layouts.app')

@section('title', 'Purchase Order & Penerimaan Barang (GRN)')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pembelian'],
        ['label' => 'PO & Penerimaan Barang'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Purchase Order & Penerimaan (GRN)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Penerimaan GRN otomatis menambah stok batch bahan baku/kemasan sekaligus mencatat hutang supplier.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('purchasing.payables') }}" class="btn-glass">
                <i data-lucide="credit-card" class="w-4 h-4 text-purple-400"></i>
                <span>Hutang Supplier</span>
            </a>
            <button type="button" @click="$dispatch('open-modal', 'create-po')" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Buat Purchase Order</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="PO Aktif / Terbuka" :value="$stats['open_po']" suffix=" PO" icon="shopping-bag" accent="rose" />
        <x-stat-card label="Belanja Bulan Ini" :value="$stats['total_po_month']" format="compact_currency" icon="wallet" accent="lilac" />
        <x-stat-card label="Total Dokumen GRN" :value="$stats['grn_count']" suffix=" GRN" icon="package-plus" accent="mint" />
        <x-stat-card label="Sisa Hutang Supplier" :value="$stats['unpaid_ap']" format="compact_currency" icon="credit-card" accent="peach" :href="route('purchasing.payables')" />
    </div>

    <x-data-table :action="route('purchasing.index')" searchPlaceholder="Cari No. PO atau nama supplier..." :paginator="$purchaseOrders">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status PO</option>
                @foreach(['Draft', 'Dikirim', 'Diterima Sebagian', 'Diterima'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. PO</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Gudang Tujuan</th>
                    <th>Item</th>
                    <th>Total (incl. PPN)</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchaseOrders as $po)
                    <tr>
                        <td class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $po->po_number }}</td>
                        <td class="text-xs">
                            <div>{{ $po->order_date->format('d M Y') }}</div>
                            <div class="text-[11px]" style="color: var(--text-soft);">Est: {{ $po->expected_date?->format('d M') ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="font-bold text-xs">{{ $po->supplier?->name }}</div>
                            <div class="text-[11px]" style="color: var(--text-secondary);">{{ $po->supplier?->city }}</div>
                        </td>
                        <td class="text-xs">{{ $po->warehouse?->name }}</td>
                        <td class="text-xs">{{ $po->items->count() }} material</td>
                        <td class="text-xs font-extrabold whitespace-nowrap">Rp {{ number_format((float) $po->total_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$po->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            @if($po->status !== 'Diterima' && $po->status !== 'Dibatalkan')
                                <a href="{{ route('purchasing.po.receive', $po) }}" class="btn-primary text-xs py-1.5 px-3">
                                    <i data-lucide="package-check" class="w-3.5 h-3.5"></i>
                                    <span>Terima (GRN)</span>
                                </a>
                            @else
                                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-300">✓ Lengkap ({{ $po->goodsReceipts->count() }} GRN)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8"><x-empty-state title="Belum ada Purchase Order" /></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    {{-- Recent GRNs --}}
    <x-glass-card class="mt-6" title="Riwayat Penerimaan Barang (GRN) Terbaru" subtitle="Setiap GRN otomatis masuk ke Batch Stok FEFO & Hutang Supplier">
        <div class="overflow-x-auto">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>No. GRN</th>
                        <th>Referensi PO</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Surat Jalan Supplier</th>
                        <th>Gudang</th>
                        <th class="text-right">Nilai Diterima</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($goodsReceipts as $grn)
                        <tr>
                            <td class="font-mono text-xs font-bold">{{ $grn->grn_number }}</td>
                            <td class="font-mono text-xs">{{ $grn->purchaseOrder?->po_number }}</td>
                            <td class="text-xs">{{ $grn->receipt_date->format('d M Y') }}</td>
                            <td class="text-xs font-semibold">{{ $grn->supplier?->name }}</td>
                            <td class="text-xs font-mono">{{ $grn->delivery_note_ref }}</td>
                            <td class="text-xs">{{ $grn->warehouse?->name }}</td>
                            <td class="text-right text-xs font-bold">Rp {{ number_format((float) $grn->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-glass-card>

    {{-- Modal Create PO --}}
    @php
        $matData = $materials->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'unit' => $m->unit?->code ?? 'unit',
            'cost' => (float) $m->unit_cost,
        ])->values();
    @endphp
    <x-modal name="create-po" title="Buat Purchase Order (PO) Baru" subtitle="Pemesanan bahan baku & kemasan ke supplier" maxWidth="max-w-3xl">
        <form
            method="POST"
            action="{{ route('purchasing.po.store') }}"
            x-data="{
                mats: @js($matData),
                rows: [{ material_id: {{ $materials->first()?->id ?? 'null' }}, quantity: 100, unit_price: {{ (float) ($materials->first()?->unit_cost ?? 0) }} }],
                addRow() {
                    const f = this.mats[0] || { id: '', cost: 0 };
                    this.rows.push({ material_id: f.id, quantity: 50, unit_price: f.cost });
                },
                syncPrice(r) {
                    const m = this.mats.find(x => String(x.id) === String(r.material_id));
                    if (m) r.unit_price = m.cost;
                },
                get subtotal() {
                    return this.rows.reduce((s, r) => s + ((Number(r.quantity)||0) * (Number(r.unit_price)||0)), 0);
                }
            }"
            class="space-y-4"
        >
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="supplier_id" label="Supplier" :options="$suppliers->pluck('name', 'id')->toArray()" required />
                <x-select name="warehouse_id" label="Gudang Penerima" :options="$warehouses->pluck('name', 'id')->toArray()" required />
                <x-date-picker name="order_date" label="Tanggal PO" :value="now()->toDateString()" required />
                <x-date-picker name="expected_date" label="Estimasi Tiba" :value="now()->addDays(5)->toDateString()" />
            </div>

            <div class="pt-2">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-bold">Daftar Material Dipesan</label>
                    <button type="button" @click="addRow()" class="btn-glass text-xs py-1 px-3">+ Tambah Baris</button>
                </div>
                <div class="space-y-2.5">
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <div class="col-span-6">
                                <select :name="`items[${i}][material_id]`" x-model="row.material_id" @change="syncPrice(row)" class="glass-input text-xs" required>
                                    <template x-for="m in mats" :key="m.id">
                                        <option :value="m.id" x-text="`${m.name} (${m.unit})`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <input type="number" step="0.01" min="1" :name="`items[${i}][quantity]`" x-model.number="row.quantity" class="glass-input text-xs" placeholder="Qty" required>
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="100" min="0" :name="`items[${i}][unit_price]`" x-model.number="row.unit_price" class="glass-input text-xs" placeholder="Harga" required>
                            </div>
                            <div class="col-span-1 text-right">
                                <button type="button" @click="if(rows.length>1) rows.splice(i,1)" class="text-rose-500 text-xs font-bold cursor-pointer">✕</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="p-4 rounded-2xl flex items-center justify-between text-xs" style="background: rgba(251, 207, 232, 0.35);">
                <div>
                    <span>Subtotal: <strong x-text="'Rp ' + Math.round(subtotal).toLocaleString('id-ID')"></strong></span>
                    <span class="mx-2">•</span>
                    <span>PPN 11%: <strong x-text="'Rp ' + Math.round(subtotal*0.11).toLocaleString('id-ID')"></strong></span>
                </div>
                <div class="text-sm font-extrabold">
                    Total: <span x-text="'Rp ' + Math.round(subtotal*1.11).toLocaleString('id-ID')"></span>
                </div>
            </div>

            <x-form-input name="notes" type="textarea" label="Catatan PO" placeholder="Syarat pengiriman atau spesifikasi COA bahan..." />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$dispatch('close-modal', 'create-po')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan & Terbitkan PO</button>
            </div>
        </form>
    </x-modal>
@endsection

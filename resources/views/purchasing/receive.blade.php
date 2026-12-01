@extends('layouts.app')

@section('title', 'Penerimaan Barang (GRN) — ' . $purchaseOrder->po_number)

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pembelian', 'url' => route('purchasing.index')],
        ['label' => 'Terima Barang (GRN) ' . $purchaseOrder->po_number],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Penerimaan Barang (GRN)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">
                Referensi <strong>{{ $purchaseOrder->po_number }}</strong> • Supplier: <strong>{{ $purchaseOrder->supplier?->name }}</strong>
            </p>
        </div>
        <a href="{{ route('purchasing.index') }}" class="btn-glass">Kembali</a>
    </div>

    <div class="mb-5 p-4 rounded-2xl glass-surface border border-emerald-300/60 flex items-center gap-3 text-xs">
        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
            <i data-lucide="sparkles" class="w-5 h-5"></i>
        </div>
        <div>
            <p class="font-bold" style="color: var(--text-primary);">Otomatisasi Antar-Modul Aktif</p>
            <p style="color: var(--text-secondary);">Menyimpan GRN ini otomatis menambah <strong>Batch Stok FEFO</strong> ke gudang terpilih, mencatat <strong>Kartu Stok</strong>, menerbitkan <strong>Hutang Supplier</strong>, serta memposting <strong>Jurnal Akuntansi</strong>.</p>
        </div>
    </div>

    <x-glass-card>
        <form method="POST" action="{{ route('purchasing.grn.store', $purchaseOrder) }}" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-date-picker name="receipt_date" label="Tanggal Penerimaan" :value="now()->toDateString()" required />
                <x-select name="warehouse_id" label="Gudang Penyimpanan" :options="$warehouses->pluck('name', 'id')->toArray()" :value="$purchaseOrder->warehouse_id" required />
                <x-form-input name="delivery_note_ref" label="No. Surat Jalan Supplier" :value="'SJ-' . strtoupper(substr($purchaseOrder->supplier?->code ?? 'SUP', 0, 6)) . '-' . now()->format('md')" required />
            </div>

            <div class="overflow-x-auto">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Dipesan</th>
                            <th>Sudah Diterima</th>
                            <th>Qty Diterima Sekarang</th>
                            <th>Nomor Batch / Lot</th>
                            <th>Tgl Kedaluwarsa (ED)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $idx => $item)
                            @php
                                $rem = max(0, (float) $item->quantity - (float) $item->received_qty);
                                $defaultExp = now()->addMonths($item->material?->shelf_life_months ?: 18)->toDateString();
                            @endphp
                            <tr>
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $item->id }}">
                                    <p class="font-bold text-xs">{{ $item->material?->name }}</p>
                                    <p class="text-[11px] font-mono" style="color: var(--text-secondary);">{{ $item->material?->code }} • Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}/{{ $item->material?->unit?->code }}</p>
                                </td>
                                <td class="text-xs font-semibold">{{ number_format((float) $item->quantity, 0, ',', '.') }} {{ $item->material?->unit?->code }}</td>
                                <td class="text-xs">{{ number_format((float) $item->received_qty, 0, ',', '.') }}</td>
                                <td class="w-36">
                                    <input type="number" step="0.01" min="0" max="{{ $rem }}" name="items[{{ $idx }}][received_qty]" value="{{ $rem }}" class="glass-input text-xs font-bold" required>
                                </td>
                                <td class="w-48">
                                    <input type="text" name="items[{{ $idx }}][batch_number]" value="LOT-{{ now()->format('ymd') }}-{{ str_pad((string) ($item->material_id), 2, '0', STR_PAD_LEFT) }}" class="glass-input text-xs font-mono" required>
                                </td>
                                <td class="w-44">
                                    <input type="date" name="items[{{ $idx }}][expired_at]" value="{{ $defaultExp }}" class="glass-input text-xs" required>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-form-input name="notes" type="textarea" label="Catatan Pemeriksaan Kedatangan" placeholder="Kondisi kemasan drum/karton baik, segel utuh, COA terlampir." />

            <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--table-divider);">
                <a href="{{ route('purchasing.index') }}" class="btn-glass">Batal</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    <span>Konfirmasi GRN & Tambah Stok</span>
                </button>
            </div>
        </form>
    </x-glass-card>
@endsection

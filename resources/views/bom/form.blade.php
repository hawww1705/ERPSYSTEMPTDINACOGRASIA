@extends('layouts.app')

@section('title', $bom ? 'Ubah Formula BOM' : 'Buat Formula BOM')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Formula & Produksi'],
        ['label' => 'Formula / BOM', 'url' => route('bom.index')],
        ['label' => $bom ? 'Ubah ' . $bom->code : 'Formula Baru'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">
                {{ $bom ? 'Ubah Formula ' . $bom->code : 'Buat Formula / BOM Baru' }}
            </h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Susun komposisi bahan baku & kemasan per batch. HPP per unit dihitung real-time secara otomatis.</p>
        </div>
        <a href="{{ route('bom.index') }}" class="btn-glass">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>
    </div>

    @php
        $materialCatalog = $materials->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'code' => $m->code,
            'type' => $m->type,
            'unit' => $m->unit?->code ?? 'unit',
            'unit_cost' => (float) $m->unit_cost,
        ])->values();

        $initialRows = $bom
            ? $bom->items->map(fn ($i) => [
                'material_id' => $i->material_id,
                'quantity' => (float) $i->quantity,
                'unit_cost' => (float) $i->unit_cost_snapshot,
                'notes' => $i->notes ?? '',
            ])->values()
            : collect([['material_id' => $materials->first()?->id ?? '', 'quantity' => 10, 'unit_cost' => (float) ($materials->first()?->unit_cost ?? 0), 'notes' => '']]);
    @endphp

    <form
        method="POST"
        action="{{ $bom ? route('bom.update', $bom) : route('bom.store') }}"
        x-data="{
            catalog: @js($materialCatalog),
            batchYield: {{ (float) old('batch_yield', $bom->batch_yield ?? 1000) }},
            laborCost: {{ (float) old('labor_cost', $bom->labor_cost ?? 650000) }},
            overheadCost: {{ (float) old('overhead_cost', $bom->overhead_cost ?? 450000) }},
            rows: @js($initialRows),
            addRow() {
                const first = this.catalog[0] || { id: '', unit_cost: 0 };
                this.rows.push({ material_id: first.id, quantity: 1, unit_cost: first.unit_cost, notes: '' });
            },
            removeRow(idx) {
                if (this.rows.length > 1) this.rows.splice(idx, 1);
            },
            syncCost(row) {
                const found = this.catalog.find(m => String(m.id) === String(row.material_id));
                if (found) row.unit_cost = found.unit_cost;
            },
            unitOf(matId) {
                const found = this.catalog.find(m => String(m.id) === String(matId));
                return found ? found.unit : '-';
            },
            get materialTotal() {
                return this.rows.reduce((sum, r) => sum + ((Number(r.quantity) || 0) * (Number(r.unit_cost) || 0)), 0);
            },
            get totalBatchCost() {
                return this.materialTotal + (Number(this.laborCost) || 0) + (Number(this.overheadCost) || 0);
            },
            get hppPerUnit() {
                const y = Math.max(1, Number(this.batchYield) || 1);
                return this.totalBatchCost / y;
            },
            rupiah(val) {
                return 'Rp ' + Math.round(val).toLocaleString('id-ID');
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
        @csrf
        @if($bom)
            @method('PUT')
        @endif

        <div class="lg:col-span-8 space-y-6">
            <x-glass-card title="Informasi Formula & Versi">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold mb-1.5">Produk Jadi <span class="text-pink-500">*</span></label>
                        <select name="product_id" required class="glass-input">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id', $bom->product_id ?? '') == $p->id)>
                                    [{{ $p->brand }}] {{ $p->name }} ({{ $p->sku }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-form-input name="version" label="Versi Formula" :value="$bom->version ?? 'v1.0'" placeholder="v1.0 / v1.1" required />

                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Yield Output per Batch (Unit) <span class="text-pink-500">*</span></label>
                        <input type="number" name="batch_yield" x-model.number="batchYield" min="1" step="1" required class="glass-input">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Biaya Tenaga Kerja / Batch (Rp)</label>
                        <input type="number" name="labor_cost" x-model.number="laborCost" min="0" step="10000" class="glass-input">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Biaya Overhead Pabrik / Batch (Rp)</label>
                        <input type="number" name="overhead_cost" x-model.number="overheadCost" min="0" step="10000" class="glass-input">
                    </div>

                    <x-select name="status" label="Status Formula" :options="['Aktif' => 'Aktif (Dipakai Produksi & HPP)', 'Draft' => 'Draft', 'Arsip' => 'Arsip']" :value="$bom->status ?? 'Aktif'" required />
                    <x-date-picker name="effective_date" label="Tanggal Berlaku" :value="$bom->effective_date ?? now()->toDateString()" />

                    <div class="md:col-span-2">
                        <x-form-input name="notes" type="textarea" label="Catatan Formula / Standar Proses" :value="$bom->notes ?? ''" placeholder="cth: Suhu pencampuran 65°C, curing sabun 24 jam sebelum stamping." />
                    </div>
                </div>
            </x-glass-card>

            <x-glass-card title="Komposisi Bahan Baku & Kemasan (Per 1 Batch)">
                <x-slot:actions>
                    <button type="button" @click="addRow()" class="btn-glass text-xs py-1.5 px-3">
                        <i data-lucide="plus" class="w-3.5 h-3.5 text-pink-500"></i>
                        <span>Tambah Bahan</span>
                    </button>
                </x-slot:actions>

                <div class="space-y-3">
                    <template x-for="(row, idx) in rows" :key="idx">
                        <div class="grid grid-cols-12 gap-2.5 items-end p-3.5 rounded-2xl border" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                            <div class="col-span-12 sm:col-span-5">
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-secondary);">Bahan / Kemasan</label>
                                <select :name="`items[${idx}][material_id]`" x-model="row.material_id" @change="syncCost(row)" class="glass-input text-xs" required>
                                    <template x-for="m in catalog" :key="m.id">
                                        <option :value="m.id" x-text="`[${m.type}] ${m.name} (${m.unit})`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="col-span-5 sm:col-span-2">
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-secondary);">Takaran (<span x-text="unitOf(row.material_id)"></span>)</label>
                                <input type="number" step="0.01" min="0.01" :name="`items[${idx}][quantity]`" x-model.number="row.quantity" class="glass-input text-xs" required>
                            </div>
                            <div class="col-span-5 sm:col-span-3">
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-secondary);">Harga Satuan (Rp)</label>
                                <input type="number" step="100" min="0" :name="`items[${idx}][unit_cost]`" x-model.number="row.unit_cost" class="glass-input text-xs" required>
                            </div>
                            <div class="col-span-2 sm:col-span-2 flex items-center justify-end gap-2">
                                <div class="text-right hidden md:block">
                                    <p class="text-[10px]" style="color: var(--text-soft);">Subtotal</p>
                                    <p class="text-xs font-bold" x-text="rupiah((Number(row.quantity)||0)*(Number(row.unit_cost)||0))"></p>
                                </div>
                                <button type="button" @click="removeRow(idx)" class="p-2 rounded-xl hover:bg-rose-100/70 text-rose-500 cursor-pointer" title="Hapus baris">
                                    ✕
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </x-glass-card>
        </div>

        {{-- Live HPP Calculator Sidebar --}}
        <div class="lg:col-span-4">
            <div class="sticky top-24 space-y-5">
                <x-glass-card title="Kalkulasi HPP Otomatis" subtitle="Simulasi biaya produksi per batch & per unit">
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                            <span style="color: var(--text-secondary);">Total Biaya Bahan & Kemasan</span>
                            <span class="font-bold" x-text="rupiah(materialTotal)"></span>
                        </div>
                        <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                            <span style="color: var(--text-secondary);">Biaya Tenaga Kerja</span>
                            <span class="font-bold" x-text="rupiah(laborCost)"></span>
                        </div>
                        <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                            <span style="color: var(--text-secondary);">Biaya Overhead Pabrik</span>
                            <span class="font-bold" x-text="rupiah(overheadCost)"></span>
                        </div>
                        <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                            <span class="font-bold" style="color: var(--text-primary);">Total Biaya 1 Batch</span>
                            <span class="font-extrabold" x-text="rupiah(totalBatchCost)"></span>
                        </div>
                    </div>

                    <div class="mt-5 p-4 rounded-2xl text-center border border-pink-200/70" style="background: linear-gradient(135deg, rgba(251, 207, 232, 0.55), rgba(237, 233, 254, 0.55));">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-secondary);">HPP Otomatis per Unit</p>
                        <p class="text-3xl font-extrabold mt-1" style="color: var(--text-primary);" x-text="rupiah(hppPerUnit)"></p>
                        <p class="text-[11px] mt-1" style="color: var(--text-secondary);">Berdasarkan yield <span class="font-bold" x-text="batchYield"></span> unit/batch</p>
                    </div>

                    <button type="submit" class="btn-primary w-full py-3 mt-5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Formula BOM</span>
                    </button>
                </x-glass-card>
            </div>
        </div>
    </form>
@endsection

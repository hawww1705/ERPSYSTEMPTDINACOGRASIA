@extends('layouts.app')

@section('title', 'Penawaran Penjualan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Penawaran'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Penawaran Penjualan (Quotation)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Buat penawaran harga resmi untuk retailer, distributor, dan proyek OEM. Konversi 1-klik menjadi Sales Order.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'create-qt')" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Penawaran</span>
        </button>
    </div>

    <x-data-table :action="route('sales.quotations')" :showSearch="false" :paginator="$quotations">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Penawaran</th>
                    <th>Tanggal & Berlaku</th>
                    <th>Pelanggan</th>
                    <th>Channel</th>
                    <th>Total (incl. PPN 11%)</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($quotations as $qt)
                    <tr>
                        <td class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $qt->quotation_number }}</td>
                        <td class="text-xs">
                            <div>{{ $qt->quotation_date->format('d M Y') }}</div>
                            <div class="text-[11px]" style="color: var(--text-soft);">s/d {{ $qt->valid_until->format('d M Y') }}</div>
                        </td>
                        <td class="font-bold text-xs">{{ $qt->customer?->name }}</td>
                        <td><x-status-badge :status="$qt->channel" /></td>
                        <td class="text-xs font-extrabold">Rp {{ number_format((float) $qt->total_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$qt->status" /></td>
                        <td class="text-right">
                            @if($qt->status !== 'Dikonversi' && $qt->status !== 'Kedaluwarsa')
                                <form method="POST" action="{{ route('sales.quotations.convert', $qt) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs py-1.5 px-3">
                                        <i data-lucide="arrow-right-circle" class="w-3.5 h-3.5"></i>
                                        <span>Konversi ke SO</span>
                                    </button>
                                </form>
                            @else
                                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-300">✓ Sudah jadi SO</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada penawaran penjualan" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    @php
        $prodList = $products->map(fn ($p) => ['id' => $p->id, 'name' => "[{$p->brand}] {$p->name}", 'price' => (float) $p->selling_price])->values();
    @endphp
    <x-modal name="create-qt" title="Buat Penawaran Penjualan Baru" maxWidth="max-w-3xl">
        <form
            method="POST"
            action="{{ route('sales.quotations.store') }}"
            x-data="{
                prods: @js($prodList),
                rows: [{ product_id: {{ $products->first()?->id ?? 'null' }}, quantity: 100, unit_price: {{ (float) ($products->first()?->selling_price ?? 0) }}, discount_percent: 0 }],
                addRow() {
                    const f = this.prods[0] || { id: '', price: 0 };
                    this.rows.push({ product_id: f.id, quantity: 50, unit_price: f.price, discount_percent: 0 });
                },
                sync(r) {
                    const p = this.prods.find(x => String(x.id) === String(r.product_id));
                    if (p) r.unit_price = p.price;
                },
                get sub() {
                    return this.rows.reduce((s, r) => s + ((Number(r.quantity)||0) * (Number(r.unit_price)||0) * (1 - (Number(r.discount_percent)||0)/100)), 0);
                }
            }"
            class="space-y-4"
        >
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="customer_id" label="Pelanggan / Mitra" :options="$customers->pluck('name', 'id')->toArray()" required />
                <x-select name="channel" label="Channel" :options="['Modern Trade' => 'Modern Trade', 'Distributor' => 'Distributor', 'Online' => 'Online', 'OEM' => 'OEM']" value="Modern Trade" required />
                <x-date-picker name="quotation_date" label="Tanggal Penawaran" :value="now()->toDateString()" required />
                <x-date-picker name="valid_until" label="Berlaku Hingga" :value="now()->addDays(14)->toDateString()" required />
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold">Item Produk Ditawarkan</label>
                    <button type="button" @click="addRow()" class="btn-glass text-xs py-1 px-3">+ Tambah Item</button>
                </div>
                <template x-for="(r, i) in rows" :key="i">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-5">
                            <select :name="`items[${i}][product_id]`" x-model="r.product_id" @change="sync(r)" class="glass-input text-xs" required>
                                <template x-for="p in prods" :key="p.id">
                                    <option :value="p.id" x-text="p.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="col-span-2"><input type="number" min="1" :name="`items[${i}][quantity]`" x-model.number="r.quantity" class="glass-input text-xs" required></div>
                        <div class="col-span-3"><input type="number" min="0" step="100" :name="`items[${i}][unit_price]`" x-model.number="r.unit_price" class="glass-input text-xs" required></div>
                        <div class="col-span-1"><input type="number" min="0" max="100" :name="`items[${i}][discount_percent]`" x-model.number="r.discount_percent" class="glass-input text-xs" title="Diskon %"></div>
                        <div class="col-span-1 text-right"><button type="button" @click="if(rows.length>1) rows.splice(i,1)" class="text-rose-500 font-bold cursor-pointer">✕</button></div>
                    </div>
                </template>
            </div>

            <div class="p-3.5 rounded-2xl flex items-center justify-between text-xs" style="background: rgba(251, 207, 232, 0.35);">
                <span>DPP: <strong x-text="'Rp ' + Math.round(sub).toLocaleString('id-ID')"></strong> + PPN 11%: <strong x-text="'Rp ' + Math.round(sub*0.11).toLocaleString('id-ID')"></strong></span>
                <span class="text-sm font-extrabold">Total: <span x-text="'Rp ' + Math.round(sub*1.11).toLocaleString('id-ID')"></span></span>
            </div>

            <x-form-input name="notes" type="textarea" label="Syarat & Ketentuan" placeholder="Harga franco gudang Semarang, termin 30 hari." />
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'create-qt')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Penawaran</button>
            </div>
        </form>
    </x-modal>
@endsection

@extends('layouts.app')

@section('title', 'Sales Order')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Sales Order'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Sales Order (Multi-Channel)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Kelola pesanan Modern Trade (Indomaret, Super Indo), Distributor, Online (Tokopedia/Shopee), & OEM. Terbitkan Surat Jalan FEFO 1-klik.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'create-so')" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Sales Order</span>
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Total Sales Order" :value="$stats['total_so']" suffix=" SO" icon="shopping-cart" accent="rose" />
        <x-stat-card label="Siap Kirim (Dikonfirmasi)" :value="$stats['confirmed']" suffix=" SO" icon="package-check" accent="peach" />
        <x-stat-card label="Omzet Modern Trade" :value="$stats['modern_trade']" format="compact_currency" icon="store" accent="lilac" />
        <x-stat-card label="Omzet Mitra OEM" :value="$stats['oem_sales']" format="compact_currency" icon="award" accent="mint" />
    </div>

    <x-data-table :action="route('sales.orders')" searchPlaceholder="Cari No. SO atau pelanggan..." :paginator="$orders">
        <x-slot:filters>
            <select name="channel" class="glass-input w-auto">
                <option value="">Semua Channel</option>
                @foreach(['Modern Trade', 'Distributor', 'Online', 'OEM'] as $ch)
                    <option value="{{ $ch }}" @selected(request('channel') === $ch)>{{ $ch }}</option>
                @endforeach
            </select>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status</option>
                @foreach(['Draft', 'Dikonfirmasi', 'Dikirim', 'Selesai'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. SO & Tgl</th>
                    <th>Pelanggan</th>
                    <th>Channel</th>
                    <th>Produk</th>
                    <th>Total (incl. PPN 11%)</th>
                    <th>Status</th>
                    <th class="text-right">Aksi 1-Klik</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $so)
                    <tr>
                        <td>
                            <p class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $so->so_number }}</p>
                            <p class="text-[11px]" style="color: var(--text-soft);">{{ $so->order_date->format('d M Y') }}</p>
                        </td>
                        <td>
                            <p class="text-xs font-bold">{{ $so->customer?->name }}</p>
                            @if($so->po_customer_ref)
                                <p class="text-[10px] font-mono" style="color: var(--text-secondary);">PO Klien: {{ $so->po_customer_ref }}</p>
                            @endif
                        </td>
                        <td>
                            <x-status-badge :status="$so->channel" />
                            @if($so->marketplace_name)
                                <div class="text-[10px] mt-1 font-semibold" style="color: var(--text-secondary);">{{ $so->marketplace_name }}</div>
                            @endif
                        </td>
                        <td class="text-xs">
                            {{ $so->items->count() }} SKU ({{ number_format((float) $so->items->sum('quantity'), 0, ',', '.') }} pcs)
                        </td>
                        <td class="text-xs font-extrabold whitespace-nowrap">Rp {{ number_format((float) $so->total_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$so->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            @if($so->status === 'Dikonfirmasi' || $so->status === 'Draft')
                                <form method="POST" action="{{ route('sales.deliveries.store', $so) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs py-1.5 px-3">
                                        <i data-lucide="truck" class="w-3.5 h-3.5"></i>
                                        <span>Kirim & Potong FEFO</span>
                                    </button>
                                </form>
                            @elseif($so->deliveryOrders->first() && ! $so->invoices->count())
                                <form method="POST" action="{{ route('sales.deliveries.invoice', $so->deliveryOrders->first()) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-glass text-xs py-1.5 px-3">
                                        <i data-lucide="receipt" class="w-3.5 h-3.5 text-pink-500"></i>
                                        <span>Buat Invoice</span>
                                    </button>
                                </form>
                            @elseif($so->invoices->first())
                                <a href="{{ route('sales.invoices.show', $so->invoices->first()) }}" class="text-xs font-bold text-pink-600 dark:text-pink-300 hover:underline">
                                    {{ $so->invoices->first()->invoice_number }} →
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada Sales Order" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    @php
        $prodList = $products->map(fn ($p) => ['id' => $p->id, 'name' => "[{$p->brand}] {$p->name}", 'price' => (float) $p->selling_price])->values();
        $custList = $customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'channel' => $c->channel, 'sub' => $c->sub_channel])->values();
    @endphp
    <x-modal name="create-so" title="Buat Sales Order Baru" subtitle="Otomatis menghitung PPN 11% sesuai ketentuan pajak" maxWidth="max-w-3xl">
        <form
            method="POST"
            action="{{ route('sales.orders.store') }}"
            x-data="{
                prods: @js($prodList),
                custs: @js($custList),
                customerId: '{{ $customers->first()?->id }}',
                channel: '{{ $customers->first()?->channel ?? 'Modern Trade' }}',
                marketplace: '',
                rows: [{ product_id: {{ $products->first()?->id ?? 'null' }}, quantity: 100, unit_price: {{ (float) ($products->first()?->selling_price ?? 0) }} }],
                syncCustomer() {
                    const c = this.custs.find(x => String(x.id) === String(this.customerId));
                    if (c) {
                        this.channel = c.channel;
                        this.marketplace = c.channel === 'Online' ? (c.sub || 'Tokopedia') : '';
                    }
                },
                addRow() {
                    const f = this.prods[0] || { id: '', price: 0 };
                    this.rows.push({ product_id: f.id, quantity: 50, unit_price: f.price });
                },
                syncPrice(r) {
                    const p = this.prods.find(x => String(x.id) === String(r.product_id));
                    if (p) r.unit_price = p.price;
                },
                get sub() {
                    return this.rows.reduce((s, r) => s + ((Number(r.quantity)||0) * (Number(r.unit_price)||0)), 0);
                }
            }"
            class="space-y-4"
        >
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Pelanggan / Retailer <span class="text-pink-500">*</span></label>
                    <select name="customer_id" x-model="customerId" @change="syncCustomer()" class="glass-input text-xs" required>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->channel }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Channel Penjualan <span class="text-pink-500">*</span></label>
                    <select name="channel" x-model="channel" class="glass-input text-xs" required>
                        <option value="Modern Trade">Modern Trade</option>
                        <option value="Distributor">Distributor</option>
                        <option value="Online">Online (Marketplace)</option>
                        <option value="OEM">OEM / Toll Manufacturing</option>
                    </select>
                </div>
                <x-select name="warehouse_id" label="Gudang Pengirim" :options="$warehouses->pluck('name', 'id')->toArray()" :value="$warehouses->first()?->id" required />
                <x-form-input name="po_customer_ref" label="No. PO Pelanggan (Opsional)" placeholder="cth: PO-IDM-2026-089" />
                <x-date-picker name="order_date" label="Tanggal SO" :value="now()->toDateString()" required />
                <x-date-picker name="delivery_date" label="Target Pengiriman" :value="now()->addDays(2)->toDateString()" />
            </div>

            <div x-show="channel === 'Online'" x-cloak>
                <label class="block text-xs font-semibold mb-1.5">Platform Marketplace</label>
                <select name="marketplace_name" x-model="marketplace" class="glass-input text-xs">
                    <option value="Tokopedia">Tokopedia Official Store</option>
                    <option value="Shopee">Shopee Mall</option>
                </select>
            </div>

            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold">Daftar Produk Dipesan</label>
                    <button type="button" @click="addRow()" class="btn-glass text-xs py-1 px-3">+ Tambah Baris</button>
                </div>
                <template x-for="(r, i) in rows" :key="i">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-6">
                            <select :name="`items[${i}][product_id]`" x-model="r.product_id" @change="syncPrice(r)" class="glass-input text-xs" required>
                                <template x-for="p in prods" :key="p.id">
                                    <option :value="p.id" x-text="p.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="col-span-2"><input type="number" min="1" :name="`items[${i}][quantity]`" x-model.number="r.quantity" class="glass-input text-xs" required></div>
                        <div class="col-span-3"><input type="number" min="0" step="100" :name="`items[${i}][unit_price]`" x-model.number="r.unit_price" class="glass-input text-xs" required></div>
                        <div class="col-span-1 text-right"><button type="button" @click="if(rows.length>1) rows.splice(i,1)" class="text-rose-500 font-bold cursor-pointer">✕</button></div>
                    </div>
                </template>
            </div>

            <div class="p-4 rounded-2xl flex items-center justify-between text-xs" style="background: rgba(251, 207, 232, 0.35);">
                <span>DPP: <strong x-text="'Rp ' + Math.round(sub).toLocaleString('id-ID')"></strong> • PPN 11%: <strong x-text="'Rp ' + Math.round(sub*0.11).toLocaleString('id-ID')"></strong></span>
                <span class="text-sm font-extrabold">Total: <span x-text="'Rp ' + Math.round(sub*1.11).toLocaleString('id-ID')"></span></span>
            </div>

            <x-form-input name="notes" type="textarea" label="Catatan Pesanan" />

            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'create-so')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Sales Order</button>
            </div>
        </form>
    </x-modal>
@endsection

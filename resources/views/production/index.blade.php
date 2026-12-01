@extends('layouts.app')

@section('title', 'Produksi & Work Order')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Formula & Produksi'],
        ['label' => 'Rencana & Work Order'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Produksi, Work Order & Order OEM</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Berbasis Formula BOM otomatis. Tombol 1-klik memproses status Draft → Berjalan → QC → Selesai (potong bahan & tambah stok barang jadi).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="$dispatch('open-modal', 'create-plan')" class="btn-glass">
                <i data-lucide="calendar-plus" class="w-4 h-4 text-purple-400"></i>
                <span>Rencana Produksi</span>
            </button>
            <button type="button" @click="$dispatch('open-modal', 'create-wo')" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Buat Work Order</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
        <x-stat-card label="Draft" :value="$stats['draft']" icon="file-edit" accent="lilac" />
        <x-stat-card label="Sedang Berjalan" :value="$stats['running']" icon="cog" accent="rose" />
        <x-stat-card label="Tahap QC" :value="$stats['qc']" icon="shield-check" accent="peach" />
        <x-stat-card label="Selesai" :value="$stats['done']" icon="check-circle-2" accent="mint" />
        <x-stat-card label="Order OEM Aktif" :value="$stats['oem_active']" icon="award" accent="rose" :href="route('production.index', ['oem' => 1])" />
    </div>

    <x-data-table :action="route('production.index')" searchPlaceholder="Cari No. WO, nomor batch, atau produk..." :paginator="$workOrders">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status</option>
                @foreach(['Draft', 'Berjalan', 'QC', 'Selesai'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <select name="oem" class="glass-input w-auto">
                <option value="">Internal & OEM</option>
                <option value="1" @selected(request('oem') === '1')>Khusus Order OEM</option>
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. WO & Batch</th>
                    <th>Produk & Spesifikasi OEM</th>
                    <th>Target / Output</th>
                    <th>Tahapan</th>
                    <th>Status</th>
                    <th class="text-right">Aksi 1-Klik</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workOrders as $wo)
                    @php
                        $nextStep = match ($wo->status) {
                            'Draft' => ['target' => 'Berjalan', 'label' => 'Mulai Produksi', 'icon' => 'play'],
                            'Berjalan' => ['target' => 'QC', 'label' => 'Kirim ke QC', 'icon' => 'shield-check'],
                            'QC' => ['target' => 'Selesai', 'label' => 'Selesaikan WO', 'icon' => 'check-circle-2'],
                            default => null,
                        };
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('production.show', $wo) }}" class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300 hover:underline">{{ $wo->wo_number }}</a>
                            <div class="text-[11px] font-mono mt-0.5" style="color: var(--text-secondary);">{{ $wo->batch_number }}</div>
                            <div class="text-[10px] mt-0.5" style="color: var(--text-soft);">{{ $wo->planned_start_date->format('d M Y') }}</div>
                        </td>
                        <td class="max-w-xs">
                            <p class="text-xs font-bold" style="color: var(--text-primary);">{{ $wo->product?->name }}</p>
                            @if($wo->is_oem)
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <x-status-badge status="OEM" :label="'OEM • ' . ($wo->oemCustomer?->name ?? 'Maklon')" :dot="false" />
                                </div>
                                @if($wo->oem_spec)
                                    <p class="text-[11px] mt-1 line-clamp-1" style="color: var(--text-secondary);">Spec: {{ $wo->oem_spec }}</p>
                                @endif
                            @else
                                <p class="text-[11px] mt-0.5" style="color: var(--text-secondary);">{{ $wo->product?->brand }} • {{ $wo->bom?->code ?? 'Tanpa BOM' }}</p>
                            @endif
                        </td>
                        <td class="text-xs whitespace-nowrap">
                            <div class="font-bold">{{ number_format((float) $wo->planned_qty, 0, ',', '.') }} pcs</div>
                            @if($wo->status === 'Selesai')
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-300">Baik: {{ number_format((float) $wo->good_qty, 0, ',', '.') }} • Reject: {{ number_format((float) $wo->reject_qty, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td>
                            <x-production-stepper :status="$wo->status" :compact="true" />
                        </td>
                        <td>
                            <x-status-badge :status="$wo->status" />
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('production.show', $wo) }}" class="btn-glass text-xs py-1.5 px-2.5" title="Detail WO & BOM">Detail</a>
                                @if($nextStep)
                                    <form method="POST" action="{{ route('production.wo.transition', $wo) }}">
                                        @csrf
                                        <input type="hidden" name="target_status" value="{{ $nextStep['target'] }}">
                                        @if($nextStep['target'] === 'Selesai')
                                            <input type="hidden" name="good_qty" value="{{ (float) $wo->planned_qty }}">
                                            <input type="hidden" name="reject_qty" value="0">
                                        @endif
                                        <button type="submit" class="btn-primary text-xs py-1.5 px-3">
                                            <i data-lucide="{{ $nextStep['icon'] }}" class="w-3.5 h-3.5"></i>
                                            <span>{{ $nextStep['label'] }}</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-300">✓ Masuk Stok</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada Work Order" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    {{-- Rencana Produksi --}}
    <x-glass-card class="mt-6" title="Rencana Produksi Bulanan (MPS)" subtitle="Target produksi internal & permintaan OEM dari mitra retail">
        <div class="overflow-x-auto">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>No. Rencana</th>
                        <th>Periode</th>
                        <th>Produk</th>
                        <th>Prioritas</th>
                        <th>Target</th>
                        <th>Terealisasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($plans as $pl)
                        @php $pct = (float) $pl->target_qty > 0 ? min(100, round(((float) $pl->produced_qty / (float) $pl->target_qty) * 100)) : 0; @endphp
                        <tr>
                            <td class="font-mono text-xs font-bold">{{ $pl->plan_number }}</td>
                            <td class="text-xs">{{ $pl->period_month }}</td>
                            <td>
                                <span class="text-xs font-bold">{{ $pl->product?->name }}</span>
                                @if($pl->is_oem)
                                    <span class="ml-1.5"><x-status-badge status="OEM" label="OEM" :dot="false" /></span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$pl->priority" /></td>
                            <td class="text-xs font-semibold">{{ number_format((float) $pl->target_qty, 0, ',', '.') }}</td>
                            <td class="w-40">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span>{{ number_format((float) $pl->produced_qty, 0, ',', '.') }}</span>
                                    <span class="font-bold">{{ $pct }}%</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-pink-100/80 overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ $pct }}%; background: linear-gradient(90deg, #F472B6, #C4B5FD);"></div>
                                </div>
                            </td>
                            <td><x-status-badge :status="$pl->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-glass-card>

    {{-- Modal Buat Work Order --}}
    <x-modal name="create-wo" title="Buat Work Order Produksi (Berbasis BOM)" subtitle="Kebutuhan bahan baku dihitung otomatis sesuai Formula aktif produk" maxWidth="max-w-2xl">
        <form method="POST" action="{{ route('production.wo.store') }}" x-data="{ isOem: false }" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1.5">Produk yang Diproduksi <span class="text-pink-500">*</span></label>
                    <select name="product_id" required class="glass-input text-xs">
                        @foreach($products as $p)
                            <option value="{{ $p->id }}">
                                [{{ $p->brand }}] {{ $p->name }} {{ $p->activeBom ? '— BOM ' . $p->activeBom->version : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-form-input name="planned_qty" type="number" min="1" label="Jumlah Target Produksi (Unit)" value="1000" required />
                <x-date-picker name="planned_start_date" label="Tanggal Mulai" :value="now()->toDateString()" required />

                <x-select name="warehouse_material_id" label="Gudang Bahan Baku Asal" :options="$warehouses->pluck('name', 'id')->toArray()" :value="$warehouses->firstWhere('type', 'Bahan Baku')?->id ?? $warehouses->first()?->id" required />
                <x-select name="warehouse_finished_id" label="Gudang Barang Jadi Tujuan" :options="$warehouses->pluck('name', 'id')->toArray()" :value="$warehouses->firstWhere('type', 'Barang Jadi')?->id ?? $warehouses->first()?->id" required />
            </div>

            <label class="flex items-center gap-3 p-3.5 rounded-2xl glass-surface cursor-pointer">
                <input type="checkbox" name="is_oem" value="1" x-model="isOem" class="rounded border-pink-300 text-pink-500">
                <div>
                    <p class="text-xs font-bold">Tandai sebagai Order OEM / Toll Manufacturing</p>
                    <p class="text-[11px]" style="color: var(--text-secondary);">Tambahkan klien retail & spesifikasi khusus kemasan/aroma OEM</p>
                </div>
            </label>

            <div x-show="isOem" x-cloak class="grid grid-cols-1 gap-4 p-4 rounded-2xl border border-pink-300/60" style="background: rgba(251, 207, 232, 0.2);">
                <x-select name="oem_customer_id" label="Mitra OEM / Retailer" :options="$oemCustomers->pluck('name', 'id')->toArray()" />
                <x-form-input name="oem_spec" type="textarea" label="Spesifikasi Khusus Klien OEM" placeholder="cth: Emboss logo Indomaret, berat 120g ±2g, karton isi 72 pcs, label BPOM Private Label." />
            </div>

            <x-form-input name="notes" type="textarea" label="Catatan Lini Produksi" placeholder="Shift 1, Mesin Mixer Line B..." />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$dispatch('close-modal', 'create-wo')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Terbitkan Work Order</button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Rencana Produksi --}}
    <x-modal name="create-plan" title="Tambah Rencana Produksi" maxWidth="max-w-xl">
        <form method="POST" action="{{ route('production.plans.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input name="period_month" label="Periode Bulan" :value="now()->translatedFormat('F Y')" required />
                <x-select name="priority" label="Prioritas" :options="['Normal' => 'Normal', 'Tinggi' => 'Tinggi', 'Mendesak' => 'Mendesak']" value="Normal" required />
                <div class="sm:col-span-2">
                    <x-select name="product_id" label="Produk" :options="$products->pluck('name', 'id')->toArray()" required />
                </div>
                <x-form-input name="target_qty" type="number" min="1" label="Target Produksi (Unit)" value="5000" required />
                <x-select name="oem_customer_id" label="Mitra OEM (Opsional)" :options="$oemCustomers->pluck('name', 'id')->toArray()" />
            </div>
            <x-form-input name="notes" type="textarea" label="Catatan" />
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'create-plan')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Rencana</button>
            </div>
        </form>
    </x-modal>
@endsection

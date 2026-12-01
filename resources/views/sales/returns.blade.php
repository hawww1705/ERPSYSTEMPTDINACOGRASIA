@extends('layouts.app')

@section('title', 'Retur Penjualan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Retur Penjualan'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Retur Penjualan</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Kelola klaim retur pelanggan. Retur berkondisi <strong>Layak Jual</strong> otomatis dikembalikan ke stok gudang barang jadi.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'create-return')" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Catat Retur Baru</span>
        </button>
    </div>

    <x-data-table :action="route('sales.returns')" :showSearch="false" :paginator="$returns">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Produk & Qty</th>
                    <th>Alasan</th>
                    <th>Kondisi</th>
                    <th>Nilai Kredit</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returns as $ret)
                    <tr>
                        <td class="font-mono text-xs font-bold">{{ $ret->return_number }}</td>
                        <td class="text-xs">{{ $ret->return_date->format('d M Y') }}</td>
                        <td class="text-xs font-bold">{{ $ret->customer?->name }}</td>
                        <td class="text-xs">
                            <div class="font-semibold">{{ $ret->product?->name }}</div>
                            <div class="text-[11px]" style="color: var(--text-secondary);">{{ number_format((float) $ret->quantity, 0, ',', '.') }} pcs</div>
                        </td>
                        <td class="text-xs">{{ $ret->reason }}</td>
                        <td><x-status-badge :status="$ret->condition" /></td>
                        <td class="text-xs font-bold">Rp {{ number_format((float) $ret->refund_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$ret->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state title="Belum ada retur penjualan" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    <x-modal name="create-return" title="Catat Retur Penjualan" maxWidth="max-w-xl">
        <form method="POST" action="{{ route('sales.returns.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-date-picker name="return_date" label="Tanggal Retur" :value="now()->toDateString()" required />
                <x-select name="customer_id" label="Pelanggan" :options="$customers->pluck('name', 'id')->toArray()" required />
                <x-select name="invoice_id" label="Referensi Invoice (Opsional)" :options="$invoices->pluck('invoice_number', 'id')->toArray()" />
                <x-select name="product_id" label="Produk Diretur" :options="$products->pluck('name', 'id')->toArray()" required />
                <x-form-input name="quantity" type="number" min="1" label="Jumlah Retur (pcs)" value="24" required />
                <x-select name="condition" label="Kondisi Barang" :options="['Layak Jual' => 'Layak Jual (Masuk Stok)', 'Rusak/Reject' => 'Rusak / Reject']" value="Layak Jual" required />
                <div class="sm:col-span-2">
                    <x-form-input name="reason" label="Alasan Retur" placeholder="cth: Dus luar penyok saat pengiriman ekspedisi" required />
                </div>
                <x-select name="status" label="Status" :options="['Selesai' => 'Selesai (Langsung Proses)', 'Disetujui' => 'Disetujui', 'Menunggu' => 'Menunggu']" value="Selesai" required />
                <x-form-input name="refund_amount" type="number" label="Nilai Nota Kredit (Opsional)" placeholder="Kosongkan untuk hitung otomatis" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'create-return')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Retur</button>
            </div>
        </form>
    </x-modal>
@endsection

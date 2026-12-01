@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Invoice & Piutang', 'url' => route('sales.invoices')],
        ['label' => $invoice->invoice_number],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-3 flex-wrap">
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">{{ $invoice->invoice_number }}</h1>
            <x-status-badge :status="$invoice->status" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('sales.invoices.pdf', $invoice) }}" target="_blank" class="btn-glass">
                <i data-lucide="printer" class="w-4 h-4 text-pink-500"></i>
                <span>Cetak PDF Resmi</span>
            </a>
            @if($invoice->remaining_amount > 0)
                <button type="button" @click="$dispatch('open-modal', 'pay-current-inv')" class="btn-primary">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                    <span>Catat Pembayaran</span>
                </button>
            @endif
            <a href="{{ route('sales.invoices') }}" class="btn-glass">Kembali</a>
        </div>
    </div>

    <x-glass-card class="max-w-4xl mx-auto p-7 sm:p-9">
        <div class="flex flex-col sm:flex-row justify-between gap-6 pb-6 border-b" style="border-color: var(--table-divider);">
            <div>
                <img src="{{ asset('images/logo.png') }}" alt="PT Dinaco Grasia" class="h-10 mb-3 block dark:hidden">
                <img src="{{ asset('images/logo-white.png') }}" alt="PT Dinaco Grasia" class="h-10 mb-3 hidden dark:block">
                <p class="text-xs font-bold">{{ $company->company_name }}</p>
                <p class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $company->address }}, {{ $company->city }}</p>
                <p class="text-xs" style="color: var(--text-secondary);">NPWP: {{ $company->npwp }} • Telp: {{ $company->phone }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-bold uppercase tracking-widest text-pink-500">Faktur Penjualan</p>
                <p class="text-xl font-extrabold font-mono mt-1">{{ $invoice->invoice_number }}</p>
                <p class="text-xs mt-2" style="color: var(--text-secondary);">Tanggal: <strong>{{ $invoice->invoice_date->format('d F Y') }}</strong></p>
                <p class="text-xs" style="color: var(--text-secondary);">Jatuh Tempo: <strong class="{{ $invoice->status === 'Jatuh Tempo' ? 'text-rose-600' : '' }}">{{ $invoice->due_date->format('d F Y') }}</strong></p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-6 border-b text-xs" style="border-color: var(--table-divider);">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1.5" style="color: var(--text-soft);">Ditagihkan Kepada</p>
                <p class="text-sm font-extrabold">{{ $invoice->customer?->name }}</p>
                <p class="mt-1" style="color: var(--text-secondary);">{{ $invoice->customer?->address ?? $invoice->customer?->city }}</p>
                <p style="color: var(--text-secondary);">PIC: {{ $invoice->customer?->contact_person }} • {{ $invoice->customer?->phone }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1.5" style="color: var(--text-soft);">Referensi Dokumen</p>
                <p>Sales Order: <strong class="font-mono">{{ $invoice->salesOrder?->so_number ?? '-' }}</strong></p>
                <p>Surat Jalan: <strong class="font-mono">{{ $invoice->deliveryOrder?->do_number ?? '-' }}</strong></p>
                <p>Channel: <strong>{{ $invoice->salesOrder?->channel ?? $invoice->customer?->channel }}</strong></p>
            </div>
        </div>

        <div class="overflow-x-auto my-6">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Produk / Deskripsi</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->items as $it)
                        <tr>
                            <td>
                                <p class="font-bold text-xs">{{ $it->description }}</p>
                                @if($it->product)
                                    <p class="text-[11px] font-mono" style="color: var(--text-soft);">{{ $it->product->sku }} • {{ $it->product->brand }}</p>
                                @endif
                            </td>
                            <td class="text-right text-xs font-semibold">{{ number_format((float) $it->quantity, 0, ',', '.') }}</td>
                            <td class="text-right text-xs">Rp {{ number_format((float) $it->unit_price, 0, ',', '.') }}</td>
                            <td class="text-right text-xs font-bold">Rp {{ number_format((float) $it->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-5 border-t" style="border-color: var(--table-divider);">
            <div class="p-4 rounded-2xl text-xs" style="background: var(--glass-bg-subtle);">
                <p class="font-bold mb-1">Informasi Transfer Pembayaran</p>
                <p style="color: var(--text-secondary);">{{ $company->bank_info }}</p>
                @if($invoice->notes)
                    <p class="mt-2 italic" style="color: var(--text-soft);">Catatan: {{ $invoice->notes }}</p>
                @endif
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span style="color: var(--text-secondary);">Subtotal (DPP)</span>
                    <span class="font-bold">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span style="color: var(--text-secondary);">PPN ({{ number_format((float) $invoice->tax_rate, 0) }}%)</span>
                    <span class="font-bold">Rp {{ number_format((float) $invoice->tax_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t text-base font-extrabold" style="border-color: var(--table-divider);">
                    <span>Total Tagihan</span>
                    <span class="text-pink-600 dark:text-pink-300">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-emerald-700 dark:text-emerald-300 font-semibold">
                    <span>Sudah Dibayar</span>
                    <span>Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between font-extrabold">
                    <span>Sisa Piutang</span>
                    <span>Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </x-glass-card>

    @if($invoice->remaining_amount > 0)
        <x-modal name="pay-current-inv" title="Catat Pelunasan {{ $invoice->invoice_number }}" maxWidth="max-w-md">
            <form method="POST" action="{{ route('sales.invoices.pay', $invoice) }}" class="space-y-4">
                @csrf
                <x-form-input name="amount" type="number" label="Nominal Pembayaran (Rp)" :value="$invoice->remaining_amount" required />
                <x-select name="bank_account_id" label="Rekening Penerima" :options="$bankAccounts->pluck('name', 'id')->toArray()" required />
                <x-date-picker name="payment_date" label="Tanggal Diterima" :value="now()->toDateString()" required />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$dispatch('close-modal', 'pay-current-inv')" class="btn-glass">Batal</button>
                    <button type="submit" class="btn-primary">Simpan Pelunasan</button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection

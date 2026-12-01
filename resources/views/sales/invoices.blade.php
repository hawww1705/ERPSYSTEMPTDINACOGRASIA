@extends('layouts.app')

@section('title', 'Invoice & Piutang Pelanggan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Invoice & Piutang'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Invoice Penjualan (PPN 11%) & Piutang</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Invoice terkirim yang melewati jatuh tempo otomatis berubah status menjadi <strong>Jatuh Tempo</strong> dan memicu notifikasi.</p>
        </div>
        <a href="{{ route('sales.deliveries') }}" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Invoice dari Surat Jalan</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Total Tagihan (Invoiced)" :value="$stats['total_invoiced']" format="compact_currency" icon="receipt" accent="rose" />
        <x-stat-card label="Sudah Diterima (Lunas)" :value="$stats['total_paid']" format="compact_currency" icon="check-circle-2" accent="mint" />
        <x-stat-card label="Total Sisa Piutang (AR)" :value="$stats['outstanding']" format="compact_currency" icon="wallet" accent="lilac" />
        <x-stat-card label="Piutang Jatuh Tempo" :value="$stats['overdue']" format="compact_currency" icon="alert-circle" accent="peach" :href="route('sales.invoices', ['status' => 'Jatuh Tempo'])" />
    </div>

    <x-data-table :action="route('sales.invoices')" searchPlaceholder="Cari No. Invoice atau pelanggan..." :paginator="$invoices">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status</option>
                @foreach(['Terkirim', 'Dibayar Sebagian', 'Jatuh Tempo', 'Lunas', 'Draft'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Pelanggan</th>
                    <th>Tgl & Jatuh Tempo</th>
                    <th>DPP + PPN 11%</th>
                    <th>Sisa Piutang</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td>
                            <a href="{{ route('sales.invoices.show', $inv) }}" class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300 hover:underline">{{ $inv->invoice_number }}</a>
                            <div class="text-[10px] font-mono" style="color: var(--text-soft);">{{ $inv->deliveryOrder?->do_number ?? $inv->salesOrder?->so_number ?? '-' }}</div>
                        </td>
                        <td>
                            <p class="text-xs font-bold">{{ $inv->customer?->name }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">{{ $inv->customer?->channel }}</p>
                        </td>
                        <td class="text-xs">
                            <div>{{ $inv->invoice_date->format('d M Y') }}</div>
                            <div class="text-[11px] {{ $inv->status === 'Jatuh Tempo' ? 'text-rose-600 dark:text-rose-300 font-bold' : '' }}" style="{{ $inv->status !== 'Jatuh Tempo' ? 'color: var(--text-soft);' : '' }}">
                                JT: {{ $inv->due_date->format('d M Y') }}
                            </div>
                        </td>
                        <td class="text-xs whitespace-nowrap">
                            <div class="font-extrabold">Rp {{ number_format((float) $inv->total_amount, 0, ',', '.') }}</div>
                            <div class="text-[10px]" style="color: var(--text-soft);">PPN: Rp {{ number_format((float) $inv->tax_amount, 0, ',', '.') }}</div>
                        </td>
                        <td class="text-xs font-bold whitespace-nowrap">Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$inv->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('sales.invoices.show', $inv) }}" class="btn-glass text-xs py-1.5 px-2.5">Detail</a>
                                <a href="{{ route('sales.invoices.pdf', $inv) }}" target="_blank" class="p-2 rounded-xl glass-surface hover:border-pink-400/60" title="Cetak PDF">
                                    <i data-lucide="printer" class="w-3.5 h-3.5 text-pink-500"></i>
                                </a>
                                @if($inv->remaining_amount > 0)
                                    <button type="button" @click="$dispatch('open-modal', 'pay-inv-{{ $inv->id }}')" class="btn-primary text-xs py-1.5 px-2.5">
                                        Terima Bayar
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada Invoice" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    @foreach($invoices as $inv)
        @if($inv->remaining_amount > 0)
            <x-modal name="pay-inv-{{ $inv->id }}" title="Catat Pelunasan {{ $inv->invoice_number }}" :subtitle="$inv->customer?->name" maxWidth="max-w-md">
                <form method="POST" action="{{ route('sales.invoices.pay', $inv) }}" class="space-y-4">
                    @csrf
                    <x-form-input name="amount" type="number" label="Nominal Diterima (Rp)" :value="$inv->remaining_amount" required />
                    <x-select name="bank_account_id" label="Masuk ke Rekening / Kas" :options="$bankAccounts->pluck('name', 'id')->toArray()" required />
                    <x-date-picker name="payment_date" label="Tanggal Pembayaran" :value="now()->toDateString()" required />
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal', 'pay-inv-{{ $inv->id }}')" class="btn-glass">Batal</button>
                        <button type="submit" class="btn-primary">Catat Penerimaan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
@endsection

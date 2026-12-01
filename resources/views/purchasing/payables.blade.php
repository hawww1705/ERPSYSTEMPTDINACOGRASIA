@extends('layouts.app')

@section('title', 'Hutang Supplier (AP)')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pembelian', 'url' => route('purchasing.index')],
        ['label' => 'Hutang Supplier'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Hutang Supplier (Account Payable)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Tercatat otomatis dari setiap penerimaan GRN. Pembayaran langsung memotong saldo Kas & Bank.</p>
        </div>
        <a href="{{ route('purchasing.index') }}" class="btn-glass">Kembali ke PO & GRN</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <x-stat-card label="Sisa Hutang Belum Lunas" :value="$summary['total_outstanding']" format="compact_currency" icon="credit-card" accent="rose" />
        <x-stat-card label="Hutang Jatuh Tempo" :value="$summary['overdue_total']" format="compact_currency" icon="alert-triangle" accent="peach" />
        <x-stat-card label="Total Sudah Dibayar" :value="$summary['paid_total']" format="compact_currency" icon="check-circle-2" accent="mint" />
    </div>

    <x-data-table :action="route('purchasing.payables')" :showSearch="false" :paginator="$payables">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status</option>
                @foreach(['Belum Lunas', 'Dibayar Sebagian', 'Jatuh Tempo', 'Lunas'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Hutang</th>
                    <th>Supplier</th>
                    <th>Ref GRN / PO</th>
                    <th>Jatuh Tempo</th>
                    <th>Total Tagihan</th>
                    <th>Terbayar</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payables as $ap)
                    <tr>
                        <td class="font-mono text-xs font-bold">{{ $ap->payable_number }}</td>
                        <td class="font-semibold text-xs">{{ $ap->supplier?->name }}</td>
                        <td class="text-xs font-mono">{{ $ap->goodsReceipt?->grn_number ?? $ap->purchaseOrder?->po_number ?? '-' }}</td>
                        <td class="text-xs">{{ $ap->due_date->format('d M Y') }}</td>
                        <td class="text-xs font-semibold">Rp {{ number_format((float) $ap->total_amount, 0, ',', '.') }}</td>
                        <td class="text-xs text-emerald-700 dark:text-emerald-300">Rp {{ number_format((float) $ap->paid_amount, 0, ',', '.') }}</td>
                        <td class="text-xs font-extrabold">Rp {{ number_format($ap->remaining_amount, 0, ',', '.') }}</td>
                        <td><x-status-badge :status="$ap->status" /></td>
                        <td class="text-right">
                            @if($ap->remaining_amount > 0)
                                <button type="button" @click="$dispatch('open-modal', 'pay-ap-{{ $ap->id }}')" class="btn-primary text-xs py-1.5 px-3">
                                    Bayar
                                </button>
                            @else
                                <span class="text-xs font-semibold text-emerald-600">✓ Lunas</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty-state title="Tidak ada data hutang supplier" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    @foreach($payables as $ap)
        @if($ap->remaining_amount > 0)
            <x-modal name="pay-ap-{{ $ap->id }}" title="Catat Pembayaran Hutang {{ $ap->payable_number }}" :subtitle="$ap->supplier?->name" maxWidth="max-w-md">
                <form method="POST" action="{{ route('purchasing.payables.pay', $ap) }}" class="space-y-4">
                    @csrf
                    <x-form-input name="amount" type="number" label="Nominal Bayar (Rp)" :value="$ap->remaining_amount" required />
                    <x-select name="bank_account_id" label="Sumber Dana Kas / Bank" :options="$bankAccounts->pluck('name', 'id')->toArray()" required />
                    <x-date-picker name="payment_date" label="Tanggal Pembayaran" :value="now()->toDateString()" required />
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="$dispatch('close-modal', 'pay-ap-{{ $ap->id }}')" class="btn-glass">Batal</button>
                        <button type="submit" class="btn-primary">Simpan Pembayaran</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
@endsection

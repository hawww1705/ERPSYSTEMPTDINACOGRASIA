@extends('layouts.app')

@section('title', 'Kas & Bank')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Keuangan'],
        ['label' => 'Kas & Bank'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Kas & Bank</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Pantau saldo kas operasional & rekening bank PT Dinaco Grasia serta arus penerimaan dan pembayaran.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('finance.ledger') }}" class="btn-glass">Jurnal & Laba Rugi</a>
            <button type="button" @click="$dispatch('open-modal', 'new-cash-trx')" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Catat Penerimaan / Pembayaran</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <x-stat-card label="Total Saldo Kas & Bank" :value="$summary['total_cash_bank']" format="compact_currency" icon="landmark" accent="rose" />
        <x-stat-card label="Penerimaan Bulan Ini" :value="$summary['inflow_month']" format="compact_currency" icon="arrow-down-left" accent="mint" />
        <x-stat-card label="Pembayaran Bulan Ini" :value="$summary['outflow_month']" format="compact_currency" icon="arrow-up-right" accent="peach" />
    </div>

    {{-- Bank & Cash Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        @foreach($accounts as $acc)
            <div class="glass-card glass-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <x-status-badge :status="$acc->type" />
                    <span class="font-mono text-xs font-bold" style="color: var(--text-soft);">{{ $acc->code }}</span>
                </div>
                <p class="text-sm font-extrabold" style="color: var(--text-primary);">{{ $acc->name }}</p>
                <p class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $acc->bank_name }} {{ $acc->account_number ? '• ' . $acc->account_number : '' }}</p>
                <p class="text-2xl font-extrabold mt-4 tracking-tight" style="color: var(--text-primary);">
                    Rp {{ number_format((float) $acc->balance, 0, ',', '.') }}
                </p>
            </div>
        @endforeach
    </div>

    <x-data-table :action="route('finance.cash-bank')" :showSearch="false" :paginator="$transactions">
        <x-slot:filters>
            <select name="type" class="glass-input w-auto">
                <option value="">Semua Arus Kas</option>
                <option value="Penerimaan" @selected(request('type') === 'Penerimaan')>Penerimaan (Masuk)</option>
                <option value="Pembayaran" @selected(request('type') === 'Pembayaran')>Pembayaran (Keluar)</option>
            </select>
            <select name="bank_account_id" class="glass-input w-auto">
                <option value="">Semua Rekening / Kas</option>
                @foreach($accounts as $a)
                    <option value="{{ $a->id }}" @selected((string) request('bank_account_id') === (string) $a->id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Rekening / Kas</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Tipe</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $trx)
                    <tr>
                        <td class="font-mono text-xs font-bold">{{ $trx->transaction_number }}</td>
                        <td class="text-xs">{{ $trx->transaction_date->format('d M Y') }}</td>
                        <td class="text-xs font-semibold">{{ $trx->bankAccount?->name }}</td>
                        <td class="text-xs">{{ $trx->category }}</td>
                        <td class="text-xs max-w-xs truncate" style="color: var(--text-secondary);">{{ $trx->description }}</td>
                        <td><x-status-badge :status="$trx->type" /></td>
                        <td class="text-right font-extrabold text-xs whitespace-nowrap {{ $trx->type === 'Penerimaan' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-300' }}">
                            {{ $trx->type === 'Penerimaan' ? '+' : '-' }}Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada transaksi kas/bank" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    <x-modal name="new-cash-trx" title="Catat Penerimaan / Pembayaran Kas & Bank" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('finance.transactions.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-date-picker name="transaction_date" label="Tanggal Transaksi" :value="now()->toDateString()" required />
                <x-select name="type" label="Jenis Transaksi" :options="['Penerimaan' => 'Penerimaan (Kas Masuk)', 'Pembayaran' => 'Pembayaran (Kas Keluar)']" value="Pembayaran" required />
                <x-select name="bank_account_id" label="Akun Kas / Bank" :options="$accounts->pluck('name', 'id')->toArray()" required />
                <x-select name="category" label="Kategori" :options="['Pelunasan Piutang' => 'Pelunasan Piutang', 'Pembayaran Hutang' => 'Pembayaran Hutang', 'Biaya Operasional' => 'Biaya Operasional & Listrik', 'Biaya Produksi' => 'Biaya Produksi / Maintenance', 'Gaji Karyawan' => 'Gaji Karyawan', 'Lainnya' => 'Lainnya']" value="Biaya Operasional" required />
            </div>
            <x-form-input name="amount" type="number" step="1000" min="100" label="Nominal (Rp)" placeholder="cth: 4500000" required />
            <x-form-input name="reference_number" label="No. Bukti / Referensi (Opsional)" placeholder="cth: BKK-2026-045" />
            <x-form-input name="description" type="textarea" label="Uraian Transaksi" placeholder="cth: Pembayaran tagihan listrik PLN pabrik Semarang" required />
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'new-cash-trx')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan & Posting Jurnal</button>
            </div>
        </form>
    </x-modal>
@endsection

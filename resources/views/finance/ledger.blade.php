@extends('layouts.app')

@section('title', 'Jurnal Sederhana & Laba Rugi')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Keuangan', 'url' => route('finance.cash-bank')],
        ['label' => 'Jurnal & Laba Rugi'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Jurnal Umum & Laporan Laba Rugi</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Jurnal terposting otomatis dari GRN, Produksi, Surat Jalan, Invoice, dan Kas/Bank.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'new-journal')" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Posting Jurnal Manual</span>
        </button>
    </div>

    {{-- Date Filter --}}
    <x-glass-card class="mb-6" padding="p-4">
        <form method="GET" action="{{ route('finance.ledger') }}" class="flex flex-wrap items-end gap-3">
            <x-date-picker name="start_date" label="Dari Tanggal" :value="$startDate" />
            <x-date-picker name="end_date" label="Sampai Tanggal" :value="$endDate" />
            <button type="submit" class="btn-primary text-xs py-2.5">Terapkan Periode</button>
        </form>
    </x-glass-card>

    {{-- Laporan Laba Rugi Dasar --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
        <x-glass-card class="lg:col-span-5" title="Laporan Laba Rugi Dasar" subtitle="Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}">
            <div class="space-y-3 text-xs">
                <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                    <span class="font-bold">Pendapatan Penjualan (Netto)</span>
                    <span class="font-extrabold text-emerald-700 dark:text-emerald-300">Rp {{ number_format($pnl['revenue'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-2 border-b" style="border-color: var(--table-divider);">
                    <span style="color: var(--text-secondary);">Harga Pokok Penjualan (HPP)</span>
                    <span class="font-bold text-rose-600 dark:text-rose-300">(Rp {{ number_format($pnl['hpp'], 0, ',', '.') }})</span>
                </div>
                <div class="flex justify-between py-2.5 px-3 rounded-xl" style="background: rgba(237, 233, 254, 0.55);">
                    <span class="font-extrabold">Laba Kotor ({{ $pnl['gross_margin'] }}%)</span>
                    <span class="font-extrabold">Rp {{ number_format($pnl['gross_profit'], 0, ',', '.') }}</span>
                </div>

                <div class="pt-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider mb-2" style="color: var(--text-soft);">Beban Operasional</p>
                    @forelse($pnl['expenses_breakdown'] as $accName => $amt)
                        <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                            <span style="color: var(--text-secondary);">{{ $accName }}</span>
                            <span class="font-semibold">Rp {{ number_format((float) $amt, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-[11px] italic" style="color: var(--text-soft);">Belum ada beban operasional pada periode ini.</p>
                    @endforelse
                </div>

                <div class="flex justify-between items-center p-4 rounded-2xl mt-3 border border-pink-300/60" style="background: linear-gradient(135deg, rgba(251, 207, 232, 0.55), rgba(167, 243, 208, 0.4));">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Laba Bersih Usaha</p>
                        <p class="text-xs font-semibold">Net Margin: {{ $pnl['net_margin'] }}%</p>
                    </div>
                    <p class="text-xl font-extrabold" style="color: var(--text-primary);">Rp {{ number_format($pnl['net_profit'], 0, ',', '.') }}</p>
                </div>
            </div>
        </x-glass-card>

        <x-glass-card class="lg:col-span-7" title="Jurnal Umum Terbaru" subtitle="Catatan double-entry otomatis lintas modul">
            <div class="space-y-3">
                @forelse($journals as $j)
                    <div class="p-4 rounded-2xl border" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div>
                                <span class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $j->journal_number }}</span>
                                <span class="text-xs mx-1.5" style="color: var(--text-soft);">•</span>
                                <span class="text-xs font-semibold">{{ $j->description }}</span>
                            </div>
                            <span class="text-[11px]" style="color: var(--text-secondary);">{{ $j->entry_date->format('d M Y') }}</span>
                        </div>
                        <div class="space-y-1 text-xs">
                            @foreach($j->lines as $line)
                                <div class="grid grid-cols-12 gap-2 py-0.5">
                                    <div class="col-span-6 {{ (float) $line->credit > 0 ? 'pl-5' : 'font-semibold' }}">
                                        <span class="font-mono text-[10px] opacity-70">{{ $line->account_code }}</span>
                                        {{ $line->account_name }}
                                    </div>
                                    <div class="col-span-3 text-right font-mono">
                                        {{ (float) $line->debit > 0 ? 'Rp ' . number_format((float) $line->debit, 0, ',', '.') : '-' }}
                                    </div>
                                    <div class="col-span-3 text-right font-mono">
                                        {{ (float) $line->credit > 0 ? 'Rp ' . number_format((float) $line->credit, 0, ',', '.') : '-' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada jurnal pada periode ini" />
                @endforelse
            </div>
            <div class="mt-4">{{ $journals->links() }}</div>
        </x-glass-card>
    </div>

    <x-modal name="new-journal" title="Posting Jurnal Umum Manual" maxWidth="max-w-xl">
        <form method="POST" action="{{ route('finance.journals.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <x-date-picker name="entry_date" label="Tanggal Jurnal" :value="now()->toDateString()" required />
                <x-form-input name="reference_number" label="Referensi" placeholder="cth: ADJ-2026-01" />
            </div>
            <x-form-input name="description" label="Deskripsi Jurnal" placeholder="cth: Penyesuaian beban penyusutan mesin pabrik" required />

            <div class="grid grid-cols-3 gap-2.5 p-3 rounded-2xl border" style="border-color: var(--table-divider);">
                <x-form-input name="debit_account_code" label="Kode Akun Debit" value="5230" required />
                <x-form-input name="debit_account_name" label="Nama Akun Debit" value="Beban Penyusutan Mesin" required />
                <x-select name="debit_account_type" label="Tipe" :options="['Aset'=>'Aset','Kewajiban'=>'Kewajiban','Ekuitas'=>'Ekuitas','Pendapatan'=>'Pendapatan','HPP'=>'HPP','Beban'=>'Beban']" value="Beban" required />
            </div>

            <div class="grid grid-cols-3 gap-2.5 p-3 rounded-2xl border" style="border-color: var(--table-divider);">
                <x-form-input name="credit_account_code" label="Kode Akun Kredit" value="1219" required />
                <x-form-input name="credit_account_name" label="Nama Akun Kredit" value="Akumulasi Penyusutan" required />
                <x-select name="credit_account_type" label="Tipe" :options="['Aset'=>'Aset','Kewajiban'=>'Kewajiban','Ekuitas'=>'Ekuitas','Pendapatan'=>'Pendapatan','HPP'=>'HPP','Beban'=>'Beban']" value="Aset" required />
            </div>

            <x-form-input name="amount" type="number" min="100" step="1000" label="Nominal Seimbang Debit/Kredit (Rp)" required />

            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'new-journal')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Posting Jurnal</button>
            </div>
        </form>
    </x-modal>
@endsection

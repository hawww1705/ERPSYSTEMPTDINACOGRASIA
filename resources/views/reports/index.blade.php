@extends('layouts.app')

@section('title', 'Laporan Bisnis')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Laporan & Sistem'],
        ['label' => 'Laporan Bisnis'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Pusat Laporan Bisnis</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Analisis Penjualan, Persediaan FEFO, Produksi, HPP, serta Piutang/Hutang — siap ekspor PDF & Excel (.xlsx).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.pdf', ['type' => $type, 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn-glass">
                <i data-lucide="file-text" class="w-4 h-4 text-rose-500"></i>
                <span>Ekspor PDF</span>
            </a>
            <a href="{{ route('reports.excel', ['type' => $type, 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn-primary">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    <x-tabs :items="collect($tabs)->map(fn ($t, $key) => [
        'label' => $t['label'],
        'icon' => $t['icon'],
        'url' => route('reports.index', ['type' => $key, 'start_date' => $startDate, 'end_date' => $endDate]),
        'active' => $type === $key,
    ])->values()->all()" />

    <x-glass-card class="mb-6" padding="p-4">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="type" value="{{ $type }}">
            <x-date-picker name="start_date" label="Tanggal Mulai" :value="$startDate" />
            <x-date-picker name="end_date" label="Tanggal Akhir" :value="$endDate" />
            <button type="submit" class="btn-primary text-xs py-2.5">Tampilkan Laporan</button>
        </form>
    </x-glass-card>

    {{-- Summary Pills --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach($report['summary'] as $sLabel => $sVal)
            <div class="glass-card p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-secondary);">{{ $sLabel }}</p>
                <p class="text-xl font-extrabold mt-2" style="color: var(--text-primary);">{{ $sVal }}</p>
            </div>
        @endforeach
    </div>

    <x-glass-card :title="$report['title']" subtitle="Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}">
        <div class="overflow-x-auto">
            <table class="glass-table">
                <thead>
                    <tr>
                        @foreach($report['columns'] as $col)
                            <th>{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['rows'] as $row)
                        <tr>
                            @foreach($row as $cIdx => $cell)
                                <td class="text-xs {{ in_array($cIdx, $report['currency_cols'] ?? [], true) ? 'font-bold whitespace-nowrap' : '' }}">
                                    @if(in_array($cIdx, $report['currency_cols'] ?? [], true) && is_numeric($cell))
                                        Rp {{ number_format((float) $cell, 0, ',', '.') }}
                                    @elseif($cIdx === count($row) - 1 && is_string($cell) && !str_ends_with($cell, '%'))
                                        <x-status-badge :status="$cell" />
                                    @else
                                        {{ is_numeric($cell) && !in_array($cIdx, [0,1]) ? number_format((float) $cell, 0, ',', '.') : $cell }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['columns']) }}"><x-empty-state title="Tidak ada data untuk periode ini" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-glass-card>
@endsection

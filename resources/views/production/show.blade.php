@extends('layouts.app')

@section('title', 'Detail Work Order ' . $workOrder->wo_number)

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Produksi', 'url' => route('production.index')],
        ['label' => $workOrder->wo_number],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">{{ $workOrder->wo_number }}</h1>
                <x-status-badge :status="$workOrder->status" />
                @if($workOrder->is_oem)
                    <x-status-badge status="OEM" :label="'OEM • ' . ($workOrder->oemCustomer?->name ?? 'Maklon')" />
                @endif
            </div>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">
                {{ $workOrder->product?->name }} • Batch <strong class="font-mono">{{ $workOrder->batch_number }}</strong> • Formula {{ $workOrder->bom?->code ?? '-' }}
            </p>
        </div>
        <a href="{{ route('production.index') }}" class="btn-glass">Kembali ke Daftar WO</a>
    </div>

    {{-- Production Stepper Banner --}}
    <x-glass-card class="mb-6">
        <div class="mb-5">
            <x-production-stepper :status="$workOrder->status" />
        </div>

        @if($workOrder->is_oem && $workOrder->oem_spec)
            <div class="p-4 rounded-2xl border border-pink-300/60 mb-5" style="background: rgba(251, 207, 232, 0.25);">
                <p class="text-xs font-extrabold text-pink-700 dark:text-pink-200 flex items-center gap-1.5">
                    <i data-lucide="award" class="w-4 h-4"></i>
                    <span>Spesifikasi Klien OEM ({{ $workOrder->oemCustomer?->name }})</span>
                </p>
                <p class="text-xs mt-1 leading-relaxed" style="color: var(--text-primary);">{{ $workOrder->oem_spec }}</p>
            </div>
        @endif

        @if($workOrder->status !== 'Selesai')
            <div class="flex flex-wrap items-end justify-between gap-4 pt-4 border-t" style="border-color: var(--table-divider);">
                <div class="flex flex-wrap gap-2">
                    @if($workOrder->status === 'Draft')
                        <form method="POST" action="{{ route('production.wo.transition', $workOrder) }}">
                            @csrf
                            <input type="hidden" name="target_status" value="Berjalan">
                            <button type="submit" class="btn-primary">
                                <i data-lucide="play" class="w-4 h-4"></i>
                                <span>Mulai Produksi (Berjalan)</span>
                            </button>
                        </form>
                    @endif

                    @if($workOrder->status === 'Berjalan')
                        <form method="POST" action="{{ route('production.wo.transition', $workOrder) }}">
                            @csrf
                            <input type="hidden" name="target_status" value="QC">
                            <button type="submit" class="btn-primary">
                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                                <span>Kirim Batch ke Quality Control</span>
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Form Selesai Produksi dengan Hasil Baik & Reject/Waste --}}
                <form method="POST" action="{{ route('production.wo.transition', $workOrder) }}" class="flex flex-wrap items-end gap-3 p-4 rounded-2xl border" style="border-color: var(--glass-border-rose); background: var(--glass-bg-subtle);">
                    @csrf
                    <input type="hidden" name="target_status" value="Selesai">
                    <div>
                        <label class="block text-[11px] font-bold mb-1">Hasil Baik (Lolos)</label>
                        <input type="number" name="good_qty" value="{{ (float) $workOrder->planned_qty }}" min="0" class="glass-input text-xs w-32 font-bold" required>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold mb-1">Reject / Waste</label>
                        <input type="number" name="reject_qty" value="0" min="0" class="glass-input text-xs w-28">
                    </div>
                    <button type="submit" class="btn-primary text-xs">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                        <span>Selesaikan & Potong Bahan BOM</span>
                    </button>
                </form>
            </div>
        @else
            <div class="p-4 rounded-2xl bg-emerald-100/60 dark:bg-emerald-950/35 border border-emerald-300/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="font-semibold text-emerald-800 dark:text-emerald-200">
                    ✓ Produksi Selesai pada {{ $workOrder->actual_completed_at?->format('d M Y H:i') }}. Bahan baku BOM telah dikonsumsi otomatis & <strong>{{ number_format((float) $workOrder->good_qty, 0, ',', '.') }} unit</strong> telah masuk ke <strong>{{ $workOrder->finishedWarehouse?->name }}</strong> (Batch {{ $workOrder->batch_number }}).
                </div>
                <span class="badge-pill badge-warning">Reject/Waste: {{ number_format((float) $workOrder->reject_qty, 0, ',', '.') }} unit</span>
            </div>
        @endif
    </x-glass-card>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-glass-card class="lg:col-span-8" title="Kebutuhan & Konsumsi Bahan Baku (Otomatis dari BOM)" subtitle="Sumber: {{ $workOrder->materialWarehouse?->name }}">
            <div class="overflow-x-auto">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Bahan / Kemasan</th>
                            <th>Rencana Konsumsi</th>
                            <th>Aktual Terpakai</th>
                            <th class="text-right">Estimasi Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($workOrder->materials as $wom)
                            <tr>
                                <td class="font-mono text-xs font-bold">{{ $wom->material?->code }}</td>
                                <td class="text-xs font-semibold">{{ $wom->material?->name }}</td>
                                <td class="text-xs font-bold">{{ rtrim(rtrim(number_format((float) $wom->planned_qty, 2, ',', '.'), '0'), ',') }} {{ $wom->material?->unit?->code }}</td>
                                <td class="text-xs font-bold {{ (float) $wom->actual_qty > 0 ? 'text-emerald-700 dark:text-emerald-300' : '' }}">
                                    {{ (float) $wom->actual_qty > 0 ? rtrim(rtrim(number_format((float) $wom->actual_qty, 2, ',', '.'), '0'), ',') . ' ' . $wom->material?->unit?->code : 'Menunggu selesai' }}
                                </td>
                                <td class="text-right text-xs font-semibold">Rp {{ number_format((float) $wom->planned_qty * (float) $wom->unit_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-glass-card>

        <div class="lg:col-span-4 space-y-5">
            <x-glass-card title="Ringkasan & Status QC">
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Target Produksi</span>
                        <span class="font-bold">{{ number_format((float) $workOrder->planned_qty, 0, ',', '.') }} {{ $workOrder->product?->unit?->code ?? 'pcs' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Estimasi Total HPP</span>
                        <span class="font-bold">Rp {{ number_format((float) $workOrder->estimated_hpp_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b" style="border-color: var(--table-divider);">
                        <span style="color: var(--text-secondary);">Gudang Barang Jadi</span>
                        <span class="font-bold">{{ $workOrder->finishedWarehouse?->name }}</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span style="color: var(--text-secondary);">Status Inspeksi QC</span>
                        @if($workOrder->qcInspection)
                            <x-status-badge :status="$workOrder->qcInspection->status" />
                        @else
                            <span style="color: var(--text-soft);">Belum diinspeksi</span>
                        @endif
                    </div>
                </div>

                @if($workOrder->qcInspection)
                    <a href="{{ route('qc.index', ['search' => $workOrder->batch_number]) }}" class="btn-glass w-full mt-4 text-xs">
                        <i data-lucide="shield-check" class="w-4 h-4 text-pink-500"></i>
                        <span>Buka Checklist QC ({{ $workOrder->qcInspection->qc_number }})</span>
                    </a>
                @endif
            </x-glass-card>
        </div>
    </div>
@endsection

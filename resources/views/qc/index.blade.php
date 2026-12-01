@extends('layouts.app')

@section('title', 'Quality Control (QC)')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Formula & Produksi'],
        ['label' => 'Quality Control'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Quality Control (Inspeksi Batch)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Verifikasi organoleptik & fisik per batch: Aroma, Tekstur, Berat Netto, dan Kemasan sebelum rilis gudang.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'new-qc')" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Inspeksi Batch Baru</span>
        </button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Menunggu Uji" :value="$stats['waiting']" icon="clock" accent="peach" />
        <x-stat-card label="Lolos QC" :value="$stats['passed']" icon="check-circle-2" accent="mint" />
        <x-stat-card label="Tahan (Hold)" :value="$stats['hold']" icon="pause-circle" accent="lilac" />
        <x-stat-card label="Ditolak (Reject)" :value="$stats['rejected']" icon="x-circle" accent="rose" />
    </div>

    <x-data-table :action="route('qc.index')" searchPlaceholder="Cari No. QC, nomor batch, atau produk..." :paginator="$inspections">
        <x-slot:filters>
            <select name="status" class="glass-input w-auto">
                <option value="">Semua Status QC</option>
                @foreach(['Menunggu', 'Lolos', 'Tahan', 'Ditolak'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. QC & Batch</th>
                    <th>Produk</th>
                    <th>Checklist Mutu (4 Parameter)</th>
                    <th>Pemeriksa</th>
                    <th>Keputusan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inspections as $qc)
                    <tr>
                        <td>
                            <p class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $qc->qc_number }}</p>
                            <p class="font-mono text-[11px]" style="color: var(--text-secondary);">{{ $qc->batch_number }}</p>
                            <p class="text-[10px]" style="color: var(--text-soft);">{{ $qc->inspection_date->format('d M Y') }} • Sampel {{ $qc->sample_size }} pcs</p>
                        </td>
                        <td>
                            <p class="text-xs font-bold">{{ $qc->product?->name }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">WO: {{ $qc->workOrder?->wo_number }}</p>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1.5">
                                <span class="badge-pill {{ $qc->aroma_pass ? 'badge-success' : 'badge-danger' }}">{{ $qc->aroma_pass ? '✓' : '✕' }} Aroma</span>
                                <span class="badge-pill {{ $qc->texture_pass ? 'badge-success' : 'badge-danger' }}">{{ $qc->texture_pass ? '✓' : '✕' }} Tekstur</span>
                                <span class="badge-pill {{ $qc->weight_pass ? 'badge-success' : 'badge-danger' }}">{{ $qc->weight_pass ? '✓' : '✕' }} Berat {{ $qc->weight_measured ? "({$qc->weight_measured})" : '' }}</span>
                                <span class="badge-pill {{ $qc->packaging_pass ? 'badge-success' : 'badge-danger' }}">{{ $qc->packaging_pass ? '✓' : '✕' }} Kemasan</span>
                            </div>
                        </td>
                        <td class="text-xs">{{ $qc->inspector_name }}</td>
                        <td><x-status-badge :status="$qc->status" /></td>
                        <td class="text-right">
                            <button type="button" @click="$dispatch('open-drawer', 'qc-drawer-{{ $qc->id }}')" class="btn-glass text-xs py-1.5 px-3">
                                <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-pink-500"></i>
                                <span>Periksa</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada data inspeksi QC" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    @foreach($inspections as $qc)
        <x-drawer name="qc-drawer-{{ $qc->id }}" title="Checklist QC {{ $qc->qc_number }}" :subtitle="$qc->product?->name . ' • ' . $qc->batch_number">
            <form method="POST" action="{{ route('qc.update', $qc) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-2 gap-3">
                    <x-form-input name="sample_size" type="number" label="Jumlah Sampel" :value="$qc->sample_size" required />
                    <x-form-input name="inspector_name" label="Petugas QC" :value="$qc->inspector_name" />
                </div>

                <div class="space-y-3 pt-2">
                    <p class="text-xs font-extrabold uppercase tracking-wider" style="color: var(--text-secondary);">4 Parameter Pemeriksaan Wajib</p>

                    <div class="p-3.5 rounded-2xl border space-y-2" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="aroma_pass" value="1" @checked($qc->aroma_pass) class="rounded border-pink-300 text-pink-500">
                            <span>1. Uji Aroma (Sesuai Standar Fragrance)</span>
                        </label>
                        <input type="text" name="aroma_note" value="{{ $qc->aroma_note }}" class="glass-input text-xs" placeholder="Catatan aroma...">
                    </div>

                    <div class="p-3.5 rounded-2xl border space-y-2" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="texture_pass" value="1" @checked($qc->texture_pass) class="rounded border-pink-300 text-pink-500">
                            <span>2. Uji Tekstur, Warna & Homogenitas</span>
                        </label>
                        <input type="text" name="texture_note" value="{{ $qc->texture_note }}" class="glass-input text-xs" placeholder="Catatan tekstur...">
                    </div>

                    <div class="p-3.5 rounded-2xl border space-y-2" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="weight_pass" value="1" @checked($qc->weight_pass) class="rounded border-pink-300 text-pink-500">
                            <span>3. Uji Berat Netto / Volume</span>
                        </label>
                        <input type="text" name="weight_measured" value="{{ $qc->weight_measured }}" class="glass-input text-xs" placeholder="cth: 120.4 gr (toleransi ±2 gr)">
                    </div>

                    <div class="p-3.5 rounded-2xl border space-y-2" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="packaging_pass" value="1" @checked($qc->packaging_pass) class="rounded border-pink-300 text-pink-500">
                            <span>4. Uji Kemasan, Segel & Cetak Batch/ED</span>
                        </label>
                        <input type="text" name="packaging_note" value="{{ $qc->packaging_note }}" class="glass-input text-xs" placeholder="Catatan kemasan...">
                    </div>
                </div>

                <x-select name="status" label="Keputusan Akhir Batch" :options="['Lolos' => 'Lolos (Rilis ke Gudang)', 'Tahan' => 'Tahan (Hold Investigasi)', 'Ditolak' => 'Ditolak (Reject/Rework)', 'Menunggu' => 'Menunggu']" :value="$qc->status" required />
                <x-form-input name="summary_notes" type="textarea" label="Kesimpulan QC" :value="$qc->summary_notes" />

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="$dispatch('close-drawer', 'qc-drawer-{{ $qc->id }}')" class="btn-glass">Tutup</button>
                    <button type="submit" class="btn-primary">Simpan Hasil QC</button>
                </div>
            </form>
        </x-drawer>
    @endforeach

    <x-modal name="new-qc" title="Catat Inspeksi Quality Control Baru" maxWidth="max-w-xl">
        <form method="POST" action="{{ route('qc.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1.5">Pilih Work Order / Batch <span class="text-pink-500">*</span></label>
                    <select name="work_order_id" required class="glass-input text-xs">
                        @foreach($workOrders as $w)
                            <option value="{{ $w->id }}">{{ $w->wo_number }} — {{ $w->batch_number }} ({{ $w->product?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <x-date-picker name="inspection_date" label="Tanggal Inspeksi" :value="now()->toDateString()" required />
                <x-form-input name="sample_size" type="number" label="Jumlah Sampel" value="12" required />
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <label class="flex items-center gap-2 p-3 rounded-xl glass-surface"><input type="checkbox" name="aroma_pass" value="1" checked> Aroma Sesuai</label>
                <label class="flex items-center gap-2 p-3 rounded-xl glass-surface"><input type="checkbox" name="texture_pass" value="1" checked> Tekstur Sesuai</label>
                <label class="flex items-center gap-2 p-3 rounded-xl glass-surface"><input type="checkbox" name="weight_pass" value="1" checked> Berat Netto Sesuai</label>
                <label class="flex items-center gap-2 p-3 rounded-xl glass-surface"><input type="checkbox" name="packaging_pass" value="1" checked> Kemasan & Label Baik</label>
            </div>
            <x-select name="status" label="Status Keputusan" :options="['Lolos' => 'Lolos', 'Tahan' => 'Tahan', 'Ditolak' => 'Ditolak', 'Menunggu' => 'Menunggu']" value="Lolos" required />
            <x-form-input name="summary_notes" type="textarea" label="Catatan Pemeriksaan" />
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'new-qc')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Inspeksi QC</button>
            </div>
        </form>
    </x-modal>
@endsection

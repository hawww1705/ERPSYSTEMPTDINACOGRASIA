@extends('layouts.app')

@section('title', 'Absensi Karyawan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'HR Ringan'],
        ['label' => 'Absensi Karyawan'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Absensi Harian Karyawan</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Pencatatan kehadiran harian shift produksi, gudang, QC, dan kantor Semarang.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('crud.index', 'employees') }}" class="btn-glass">Data Karyawan</a>
            <button type="button" @click="$dispatch('open-modal', 'record-att')" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Input Absensi</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card label="Karyawan Aktif" :value="$stats['total_employees']" suffix=" Org" icon="users" accent="lilac" />
        <x-stat-card label="Hadir Hari Ini" :value="$stats['present_today']" suffix=" Org" icon="user-check" accent="mint" />
        <x-stat-card label="Terlambat" :value="$stats['late_today']" suffix=" Org" icon="clock" accent="peach" />
        <x-stat-card label="Izin / Sakit / Cuti" :value="$stats['leave_today']" suffix=" Org" icon="calendar-off" accent="rose" />
    </div>

    <x-glass-card class="mb-6" title="Kehadiran Tanggal {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}">
        <x-slot:actions>
            <form method="GET" action="{{ route('hr.attendances') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $date }}" class="glass-input text-xs py-1.5 w-auto">
                <button type="submit" class="btn-glass text-xs py-1.5 px-3">Lihat</button>
            </form>
        </x-slot:actions>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach($employees as $emp)
                @php $att = $todayMap->get($emp->id); @endphp
                <div class="p-3.5 rounded-2xl border flex items-center justify-between gap-3" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                    <div class="min-w-0">
                        <p class="text-xs font-bold truncate">{{ $emp->name }}</p>
                        <p class="text-[11px] truncate" style="color: var(--text-secondary);">{{ $emp->position }} • {{ $emp->department }}</p>
                        @if($att)
                            <p class="text-[10px] font-mono mt-1" style="color: var(--text-soft);">Masuk {{ $att->check_in ?? '-' }} • Pulang {{ $att->check_out ?? '-' }}</p>
                        @endif
                    </div>
                    <div class="shrink-0">
                        @if($att)
                            <x-status-badge :status="$att->status" />
                        @else
                            <form method="POST" action="{{ route('hr.attendances.store') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="attendance_date" value="{{ $date }}">
                                <input type="hidden" name="check_in" value="08:00">
                                <input type="hidden" name="check_out" value="17:00">
                                <input type="hidden" name="status" value="Hadir">
                                <button type="submit" class="btn-glass text-[11px] py-1 px-2.5">✓ Hadir</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-glass-card>

    <x-data-table :action="route('hr.attendances')" :showSearch="false" :paginator="$recentAttendances">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>NIP & Nama</th>
                    <th>Departemen</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentAttendances as $row)
                    <tr>
                        <td class="text-xs">{{ $row->attendance_date->format('d M Y') }}</td>
                        <td>
                            <p class="text-xs font-bold">{{ $row->employee?->name }}</p>
                            <p class="text-[11px] font-mono" style="color: var(--text-soft);">{{ $row->employee?->employee_code }}</p>
                        </td>
                        <td class="text-xs">{{ $row->employee?->department }}</td>
                        <td class="text-xs font-mono">{{ $row->check_in ?? '-' }}</td>
                        <td class="text-xs font-mono">{{ $row->check_out ?? '-' }}</td>
                        <td><x-status-badge :status="$row->status" /></td>
                        <td class="text-xs" style="color: var(--text-secondary);">{{ $row->notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-data-table>

    <x-modal name="record-att" title="Input / Perbarui Absensi Karyawan" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('hr.attendances.store') }}" class="space-y-4">
            @csrf
            <x-select name="employee_id" label="Karyawan" :options="$employees->pluck('name', 'id')->toArray()" required />
            <div class="grid grid-cols-2 gap-4">
                <x-date-picker name="attendance_date" label="Tanggal" :value="$date" required />
                <x-select name="status" label="Status Kehadiran" :options="['Hadir'=>'Hadir','Terlambat'=>'Terlambat','Izin'=>'Izin','Sakit'=>'Sakit','Cuti'=>'Cuti','Alpa'=>'Alpa']" value="Hadir" required />
                <x-form-input name="check_in" label="Jam Masuk" value="08:00" />
                <x-form-input name="check_out" label="Jam Pulang" value="17:00" />
            </div>
            <x-form-input name="notes" label="Catatan (Opsional)" placeholder="cth: Shift lembur order OEM Indomaret" />
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'record-att')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Simpan Absensi</button>
            </div>
        </form>
    </x-modal>
@endsection

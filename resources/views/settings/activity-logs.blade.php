@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pengaturan'],
        ['label' => 'Log Aktivitas'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Log Aktivitas & Jejak Audit</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Catatan kronologis seluruh aksi penting pengguna lintas 12 modul ERP.</p>
        </div>
    </div>

    <x-data-table :action="route('settings.activity-logs')" :showSearch="false" :paginator="$logs">
        <x-slot:filters>
            <select name="module" class="glass-input w-auto">
                <option value="">Semua Modul</option>
                @foreach($modules as $m)
                    <option value="{{ $m }}" @selected($module === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="glass-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Modul</th>
                    <th>Aksi</th>
                    <th>Referensi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-xs whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                        <td class="text-xs font-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><x-status-badge :status="$log->module" :dot="false" /></td>
                        <td class="text-xs font-bold">{{ $log->action }}</td>
                        <td class="font-mono text-xs">{{ $log->reference_number ?? '-' }}</td>
                        <td class="text-xs" style="color: var(--text-secondary);">{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada log aktivitas" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>
@endsection

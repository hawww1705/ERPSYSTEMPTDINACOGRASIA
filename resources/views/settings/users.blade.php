@extends('layouts.app')

@section('title', 'Pengguna & Role')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pengaturan'],
        ['label' => 'Pengguna & Role'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Manajemen Pengguna & Hak Akses</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Kelola akun pengguna dengan 6 peran: Admin, Manager, Gudang, Produksi, Sales, dan Finance.</p>
        </div>
        <button type="button" @click="$dispatch('open-modal', 'new-user')" class="btn-primary">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Tambah Pengguna</span>
        </button>
    </div>

    <x-glass-card padding="p-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Email</th>
                        <th>Departemen</th>
                        <th>Role Akses</th>
                        <th>Status</th>
                        <th class="text-right">Ubah Role</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-extrabold text-white" style="background: linear-gradient(135deg, #F472B6, #C084FC);">
                                        {{ $u->initials }}
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold">{{ $u->name }}</p>
                                        <p class="text-[11px]" style="color: var(--text-soft);">{{ $u->phone ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs">{{ $u->email }}</td>
                            <td class="text-xs">{{ $u->department ?? $u->role }}</td>
                            <td><x-status-badge :status="$u->role" /></td>
                            <td><x-status-badge :status="$u->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('settings.users.update', $u) }}" class="inline-flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="role" class="glass-input text-xs py-1.5 w-auto">
                                        @foreach($roles as $r)
                                            <option value="{{ $r }}" @selected($u->role === $r)>{{ $r }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="is_active" value="1">
                                    <button type="submit" class="btn-glass text-xs py-1.5 px-3">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-glass-card>

    <x-modal name="new-user" title="Tambah Akun Pengguna ERP" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-4">
            @csrf
            <x-form-input name="name" label="Nama Lengkap" required />
            <x-form-input name="email" type="email" label="Email" required />
            <div class="grid grid-cols-2 gap-4">
                <x-form-input name="password" type="password" label="Kata Sandi" value="dinaco123" required />
                <x-select name="role" label="Role" :options="array_combine($roles, $roles)" value="Sales" required />
                <x-form-input name="department" label="Departemen" placeholder="cth: Produksi" />
                <x-form-input name="phone" label="No. HP" placeholder="0812-xxxx-xxxx" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('close-modal', 'new-user')" class="btn-glass">Batal</button>
                <button type="submit" class="btn-primary">Buat Pengguna</button>
            </div>
        </form>
    </x-modal>
@endsection

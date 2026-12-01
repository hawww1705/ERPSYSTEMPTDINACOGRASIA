@extends('layouts.app')

@section('title', $config['title'])

@section('content')
    <x-breadcrumb :items="[
        ['label' => $config['group'] ?? 'Master Data'],
        ['label' => $config['title']],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl flex items-center justify-center border border-white/60 shadow-sm" style="background: linear-gradient(135deg, rgba(251, 207, 232, 0.85), rgba(237, 233, 254, 0.85)); color: #9D174D;">
                    <i data-lucide="{{ $config['icon'] ?? 'layers' }}" class="w-5 h-5"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">{{ $config['title'] }}</h1>
                    <p class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $config['description'] }}</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <span class="badge-pill badge-info">Total: {{ number_format($totalCount, 0, ',', '.') }} {{ $config['singular'] }}</span>
            <a href="{{ route('crud.create', $resource) }}" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah {{ $config['singular'] }}</span>
            </a>
        </div>
    </div>

    <x-data-table
        :action="route('crud.index', $resource)"
        :searchPlaceholder="'Cari ' . strtolower($config['title']) . '...'"
        :paginator="$records"
    >
        @if(! empty($config['filters']))
            <x-slot:filters>
                @foreach($config['filters'] as $fKey => $fDef)
                    <select name="filter_{{ $fKey }}" class="glass-input w-auto min-w-[155px]">
                        <option value="">Semua {{ $fDef['label'] }}</option>
                        @foreach($fDef['options'] as $opt)
                            <option value="{{ $opt }}" @selected(request('filter_' . $fKey) === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                @endforeach
            </x-slot:filters>
        @endif

        @if($records->count() > 0)
            <table class="glass-table">
                <thead>
                    <tr>
                        @foreach($config['columns'] as $col)
                            <th>
                                @if(! empty($col['sortable']))
                                    @php
                                        $nextDir = ($sortField === $col['key'] && $sortDir === 'asc') ? 'desc' : 'asc';
                                    @endphp
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => $col['key'], 'dir' => $nextDir]) }}" class="inline-flex items-center gap-1 hover:text-pink-500 transition-colors">
                                        <span>{{ $col['label'] }}</span>
                                        <i data-lucide="{{ $sortField === $col['key'] ? ($sortDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down' }}" class="w-3 h-3 opacity-70"></i>
                                    </a>
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                        @endforeach
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($records as $item)
                        <tr>
                            @foreach($config['columns'] as $col)
                                @php
                                    $val = data_get($item, $col['key']);
                                    $subVal = ! empty($col['subkey']) ? data_get($item, $col['subkey']) : null;
                                    $type = $col['type'] ?? 'text';
                                @endphp
                                <td>
                                    @if($type === 'code')
                                        <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-xl" style="background: rgba(237, 233, 254, 0.65); color: #5B21B6;">
                                            {{ $val }}
                                        </span>
                                    @elseif($type === 'currency')
                                        <span class="font-semibold whitespace-nowrap">Rp {{ number_format((float) $val, 0, ',', '.') }}</span>
                                    @elseif($type === 'number')
                                        <span class="font-semibold">{{ number_format((float) $val, 0, ',', '.') }}</span>
                                    @elseif($type === 'days')
                                        <span class="text-xs font-medium">{{ (int) $val }} hari</span>
                                    @elseif($type === 'date')
                                        <span class="text-xs">{{ $val ? \Carbon\Carbon::parse($val)->format('d M Y') : '-' }}</span>
                                    @elseif($type === 'badge')
                                        <x-status-badge :status="$val" />
                                    @elseif($type === 'boolean')
                                        <x-status-badge :status="$val ? 'Aktif' : 'Nonaktif'" />
                                    @elseif($type === 'oem_flag')
                                        @if($val)
                                            <x-status-badge status="OEM" label="OEM / Maklon" />
                                        @else
                                            <x-status-badge status="Internal" label="Merek Sendiri" :dot="false" />
                                        @endif
                                    @else
                                        <div class="font-semibold" style="color: var(--text-primary);">{{ $val ?? '-' }}</div>
                                        @if($subVal)
                                            <div class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $subVal }}</div>
                                        @endif
                                    @endif
                                </td>
                            @endforeach

                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('crud.edit', [$resource, $item->id]) }}" class="p-2 rounded-xl glass-surface hover:border-pink-400/60 transition-colors" title="Edit">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5 text-pink-500"></i>
                                    </a>
                                    <form method="POST" action="{{ route('crud.destroy', [$resource, $item->id]) }}" onsubmit="return confirm('Hapus data {{ $config['singular'] }} ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl glass-surface hover:border-rose-400/60 transition-colors cursor-pointer" title="Hapus">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5 text-rose-500"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <x-empty-state
                :title="'Belum ada data ' . $config['singular']"
                description="Mulai dengan menambahkan data baru atau ubah kata kunci filter di atas."
            >
                <a href="{{ route('crud.create', $resource) }}" class="btn-primary">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah {{ $config['singular'] }}</span>
                </a>
            </x-empty-state>
        @endif
    </x-data-table>
@endsection

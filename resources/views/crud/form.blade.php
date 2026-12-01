@extends('layouts.app')

@section('title', ($record ? 'Ubah ' : 'Tambah ') . $config['singular'])

@section('content')
    <x-breadcrumb :items="[
        ['label' => $config['group'] ?? 'Master Data'],
        ['label' => $config['title'], 'url' => route('crud.index', $resource)],
        ['label' => $record ? 'Ubah Data' : 'Tambah Baru'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">
                {{ $record ? 'Ubah ' . $config['singular'] : 'Tambah ' . $config['singular'] . ' Baru' }}
            </h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">{{ $config['description'] }}</p>
        </div>
        <a href="{{ route('crud.index', $resource) }}" class="btn-glass">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>
    </div>

    <x-glass-card class="max-w-4xl">
        <form method="POST" action="{{ $record ? route('crud.update', [$resource, $record->id]) : route('crud.store', $resource) }}">
            @csrf
            @if($record)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($config['fields'] as $field)
                    @php
                        $fName = $field['name'];
                        $fType = $field['type'] ?? 'text';
                        $rawDefault = $field['default'] ?? null;
                        if ($rawDefault === 'today') {
                            $rawDefault = now()->toDateString();
                        }
                        $val = $record ? data_get($record, $fName) : $rawDefault;
                        $spanClass = ($field['col_span'] ?? 1) === 2 ? 'md:col-span-2' : '';
                    @endphp

                    <div class="{{ $spanClass }}">
                        @if($fType === 'select')
                            <x-select
                                :name="$fName"
                                :label="$field['label']"
                                :options="$field['options'] ?? []"
                                :value="$val"
                                :required="!empty($field['required'])"
                                :help="$field['help'] ?? null"
                            />
                        @elseif($fType === 'relation')
                            <x-select
                                :name="$fName"
                                :label="$field['label']"
                                :options="$relationOptions[$fName] ?? []"
                                :value="$val"
                                :required="!empty($field['required'])"
                                :help="$field['help'] ?? null"
                            />
                        @elseif($fType === 'date')
                            <x-date-picker
                                :name="$fName"
                                :label="$field['label']"
                                :value="$val"
                                :required="!empty($field['required'])"
                                :help="$field['help'] ?? null"
                            />
                        @elseif($fType === 'checkbox')
                            <div class="pt-5">
                                <label class="inline-flex items-center gap-3 px-4 py-3 rounded-2xl glass-surface cursor-pointer w-full">
                                    <input
                                        type="checkbox"
                                        name="{{ $fName }}"
                                        value="1"
                                        @checked((bool) old($fName, $val))
                                        class="w-4 h-4 rounded border-pink-300 text-pink-500 focus:ring-pink-400"
                                    >
                                    <span class="text-xs font-semibold" style="color: var(--text-primary);">{{ $field['label'] }}</span>
                                </label>
                            </div>
                        @else
                            <x-form-input
                                :name="$fName"
                                :label="$field['label']"
                                :type="$fType"
                                :value="$val"
                                :placeholder="$field['placeholder'] ?? ''"
                                :required="!empty($field['required'])"
                                :step="$field['step'] ?? null"
                                :help="$field['help'] ?? null"
                            />
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-3 mt-7 pt-5 border-t" style="border-color: var(--table-divider);">
                <a href="{{ route('crud.index', $resource) }}" class="btn-glass">Batal</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>{{ $record ? 'Simpan Perubahan' : 'Simpan ' . $config['singular'] }}</span>
                </button>
            </div>
        </form>
    </x-glass-card>
@endsection

@extends('layouts.app')

@section('title', 'Profil Perusahaan & Penomoran Dokumen')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Pengaturan'],
        ['label' => 'Profil Perusahaan & Penomoran'],
    ]" />

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Profil Perusahaan & Penomoran Otomatis</h1>
        <p class="text-xs mt-1" style="color: var(--text-secondary);">Identitas resmi PT Dinaco Grasia (tampil pada Invoice & Laporan PDF) serta format nomor dokumen otomatis.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-glass-card class="lg:col-span-6" title="Profil Perusahaan & Tarif PPN">
            <form method="POST" action="{{ route('settings.company.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-form-input name="company_name" label="Nama Perusahaan" :value="$company->company_name" required />
                <x-form-input name="tagline" label="Tagline / Bidang Usaha" :value="$company->tagline" />
                <x-form-input name="address" type="textarea" label="Alamat Pabrik / Kantor" :value="$company->address" />
                <div class="grid grid-cols-2 gap-4">
                    <x-form-input name="city" label="Kota & Kode Pos" :value="$company->city" />
                    <x-form-input name="phone" label="Telepon" :value="$company->phone" />
                    <x-form-input name="email" type="email" label="Email Resmi" :value="$company->email" />
                    <x-form-input name="website" label="Website" :value="$company->website" />
                    <x-form-input name="npwp" label="NPWP Perusahaan" :value="$company->npwp" />
                    <x-form-input name="default_tax_rate" type="number" step="0.01" label="Tarif PPN Default (%)" :value="$company->default_tax_rate" required />
                </div>
                <x-form-input name="bank_info" label="Info Rekening pada Invoice" :value="$company->bank_info" />

                <div class="pt-2">
                    <button type="submit" class="btn-primary">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Profil Perusahaan</span>
                    </button>
                </div>
            </form>
        </x-glass-card>

        <x-glass-card class="lg:col-span-6" title="Penomoran Dokumen Otomatis" subtitle="PO-, SO-, DO-, INV-, WO-, BATCH- dan dokumen lainnya">
            <div class="space-y-2.5 max-h-[640px] overflow-y-auto pr-1">
                @foreach($sequences as $seq)
                    <form method="POST" action="{{ route('settings.sequences.update', $seq) }}" class="p-3.5 rounded-2xl border flex flex-wrap items-center justify-between gap-3" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        @csrf
                        @method('PUT')
                        <div class="min-w-[160px]">
                            <p class="text-xs font-bold">{{ $seq->name }}</p>
                            <p class="font-mono text-[11px] text-pink-600 dark:text-pink-300 mt-0.5">Berikutnya: {{ $seq->previewNext() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" name="prefix" value="{{ $seq->prefix }}" class="glass-input text-xs font-mono w-24 py-1.5" required>
                            <input type="number" name="padding" value="{{ $seq->padding }}" min="3" max="6" class="glass-input text-xs w-16 py-1.5" title="Digit Padding">
                            <label class="inline-flex items-center gap-1 text-[11px]" title="Sertakan TahunBulan">
                                <input type="checkbox" name="include_period" value="1" @checked($seq->include_period)>
                                <span>YYYYMM</span>
                            </label>
                            <button type="submit" class="btn-glass text-xs py-1.5 px-2.5">Simpan</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </x-glass-card>
    </div>
@endsection

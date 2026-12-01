<!DOCTYPE html>
<html lang="id" x-data x-init="$store.ui.init()">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — PT Dinaco Grasia ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-8 antialiased">
    <div class="ambient-canvas" aria-hidden="true">
        <div class="ambient-blob ambient-blob-rose"></div>
        <div class="ambient-blob ambient-blob-lilac"></div>
        <div class="ambient-blob ambient-blob-peach"></div>
    </div>

    <div
        class="relative z-10 w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch"
        x-data="{
            email: '{{ old('email', 'admin@dinacograsia.co.id') }}',
            password: 'dinaco123',
            selectDemo(acc) {
                this.email = acc.email;
                this.password = acc.password;
            }
        }"
    >
        {{-- Left Brand Showcase & Demo Accounts --}}
        <div class="lg:col-span-7 glass-card p-7 sm:p-9 flex flex-col justify-between gap-6">
            <div>
                <div class="flex items-center justify-between gap-4 mb-6">
                    <img src="{{ asset('images/logo.png') }}" alt="PT Dinaco Grasia" class="h-11 w-auto block dark:hidden">
                    <img src="{{ asset('images/logo-white.png') }}" alt="PT Dinaco Grasia" class="h-11 w-auto hidden dark:block">
                    <span class="badge-pill badge-rose">Semarang Plant • Demo ERP</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight" style="color: var(--text-primary);">
                    Sistem ERP Terpadu Manufaktur Personal & Home Care
                </h1>
                <p class="text-sm mt-3 leading-relaxed" style="color: var(--text-secondary);">
                    Kelola merek <strong style="color: var(--text-primary);">Paquito, Azano, Shunton</strong> serta produksi <strong style="color: var(--text-primary);">OEM / Toll Manufacturing</strong> (Indomaret, Super Indo & mitra retail) dari Formula BOM, FEFO, Produksi, QC hingga Invoice PPN 11%.
                </p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">
                        Akun Demo Per Role (Klik untuk Isi Otomatis)
                    </p>
                    <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full" style="background: rgba(237, 233, 254, 0.75); color: #5B21B6;">
                        Sandi semua akun: dinaco123
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($demoAccounts as $acc)
                        <button
                            type="button"
                            @click="selectDemo(@js($acc))"
                            class="text-left p-3.5 rounded-2xl border transition-all duration-200 hover:-translate-y-0.5 cursor-pointer"
                            :class="email === '{{ $acc['email'] }}' ? 'ring-2 ring-pink-400/70' : ''"
                            style="background: var(--glass-bg-subtle); border-color: var(--glass-border-rose);"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold" style="color: var(--text-primary);">{{ $acc['name'] }}</span>
                                <x-status-badge :status="$acc['role']" :dot="false" />
                            </div>
                            <p class="text-[11px] font-mono mt-1 truncate" style="color: var(--text-secondary);">{{ $acc['email'] }}</p>
                            <p class="text-[10px] mt-1 line-clamp-1" style="color: var(--text-soft);">{{ $acc['desc'] }}</p>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Login Form Card --}}
        <div class="lg:col-span-5 glass-card p-7 sm:p-9 flex flex-col justify-center">
            <div class="mb-7">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center mb-4 border border-white/60 shadow-sm" style="background: linear-gradient(135deg, rgba(251, 207, 232, 0.9), rgba(237, 233, 254, 0.9)); color: #9D174D;">
                    <i data-lucide="sparkles" class="w-6 h-6"></i>
                </div>
                <h2 class="text-xl font-extrabold" style="color: var(--text-primary);">Selamat Datang</h2>
                <p class="text-xs mt-1" style="color: var(--text-secondary);">Masuk ke ruang kerja PT Dinaco Grasia ERP</p>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-2xl text-xs font-medium bg-rose-100/75 text-rose-800 border border-rose-300/60">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold mb-1.5" style="color: var(--text-primary);">Email Perusahaan</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        x-model="email"
                        required
                        autofocus
                        class="glass-input"
                        placeholder="admin@dinacograsia.co.id"
                    >
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold mb-1.5" style="color: var(--text-primary);">Kata Sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        x-model="password"
                        required
                        class="glass-input"
                        placeholder="••••••••"
                    >
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs cursor-pointer" style="color: var(--text-secondary);">
                        <input type="checkbox" name="remember" checked class="rounded border-pink-300 text-pink-500 focus:ring-pink-400">
                        <span>Ingat sesi saya</span>
                    </label>
                    <span class="text-[11px]" style="color: var(--text-soft);">12 Modul Aktif</span>
                </div>

                <button type="submit" class="btn-primary w-full py-3 mt-2 text-sm">
                    <span>Masuk ke Dashboard</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <div class="mt-8 pt-5 border-t flex items-center justify-between text-[11px]" style="border-color: var(--table-divider); color: var(--text-soft);">
                <span>© {{ date('Y') }} PT Dinaco Grasia</span>
                <span>Kawasan Industri Terboyo, Semarang</span>
            </div>
        </div>
    </div>

    <x-toast />
</body>
</html>

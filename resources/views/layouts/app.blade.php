<!DOCTYPE html>
<html lang="id" x-data x-init="$store.ui.init()">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — PT Dinaco Grasia ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        if (localStorage.getItem('dinaco_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="antialiased selection:bg-pink-200 selection:text-[#4A2C4A]">
    {{-- Top Glowing Progress Bar for Smooth Module Switching --}}
    <div id="erp-progress-bar" aria-hidden="true"></div>

    {{-- Ambient Pastel Mesh Blobs --}}
    <div class="ambient-canvas" aria-hidden="true">
        <div class="ambient-blob ambient-blob-rose"></div>
        <div class="ambient-blob ambient-blob-lilac"></div>
        <div class="ambient-blob ambient-blob-peach"></div>
    </div>

    @php
        $navGroups = [
            [
                'label' => 'Utama',
                'items' => [
                    ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'match' => 'dashboard'],
                ],
            ],
            [
                'label' => 'Master Data',
                'items' => [
                    ['label' => 'Produk', 'icon' => 'sparkles', 'url' => route('crud.index', 'products'), 'active' => request()->is('master/products*')],
                    ['label' => 'Bahan & Kemasan', 'icon' => 'flask-round', 'url' => route('crud.index', 'materials'), 'active' => request()->is('master/materials*')],
                    ['label' => 'Supplier', 'icon' => 'truck', 'url' => route('crud.index', 'suppliers'), 'active' => request()->is('master/suppliers*')],
                    ['label' => 'Pelanggan & OEM', 'icon' => 'building-2', 'url' => route('crud.index', 'customers'), 'active' => request()->is('master/customers*')],
                    ['label' => 'Gudang', 'icon' => 'warehouse', 'url' => route('crud.index', 'warehouses'), 'active' => request()->is('master/warehouses*')],
                    ['label' => 'Satuan', 'icon' => 'scale', 'url' => route('crud.index', 'units'), 'active' => request()->is('master/units*')],
                ],
            ],
            [
                'label' => 'Formula & Produksi',
                'items' => [
                    ['label' => 'Formula / BOM', 'icon' => 'flask-conical', 'route' => 'bom.index', 'match' => 'bom.*'],
                    ['label' => 'Work Order & OEM', 'icon' => 'factory', 'route' => 'production.index', 'match' => 'production.*'],
                    ['label' => 'Quality Control', 'icon' => 'shield-check', 'route' => 'qc.index', 'match' => 'qc.*'],
                ],
            ],
            [
                'label' => 'Pembelian & Inventori',
                'items' => [
                    ['label' => 'Permintaan Beli', 'icon' => 'clipboard-list', 'url' => route('crud.index', 'purchase-requests'), 'active' => request()->is('master/purchase-requests*')],
                    ['label' => 'PO & Penerimaan', 'icon' => 'shopping-bag', 'route' => 'purchasing.index', 'match' => 'purchasing.index|purchasing.po.*'],
                    ['label' => 'Hutang Supplier', 'icon' => 'credit-card', 'route' => 'purchasing.payables', 'match' => 'purchasing.payables*'],
                    ['label' => 'Stok & Batch FEFO', 'icon' => 'boxes', 'route' => 'inventory.index', 'match' => 'inventory.index'],
                    ['label' => 'Mutasi & Opname', 'icon' => 'arrow-left-right', 'route' => 'inventory.movements', 'match' => 'inventory.movements'],
                    ['label' => 'Kartu Stok', 'icon' => 'file-clock', 'route' => 'inventory.stock-card', 'match' => 'inventory.stock-card'],
                ],
            ],
            [
                'label' => 'Penjualan',
                'items' => [
                    ['label' => 'Penawaran', 'icon' => 'file-spreadsheet', 'route' => 'sales.quotations', 'match' => 'sales.quotations*'],
                    ['label' => 'Sales Order', 'icon' => 'shopping-cart', 'route' => 'sales.orders', 'match' => 'sales.orders*'],
                    ['label' => 'Surat Jalan', 'icon' => 'package-check', 'route' => 'sales.deliveries', 'match' => 'sales.deliveries*'],
                    ['label' => 'Invoice & Piutang', 'icon' => 'receipt', 'route' => 'sales.invoices', 'match' => 'sales.invoices*'],
                    ['label' => 'Retur Penjualan', 'icon' => 'rotate-ccw', 'route' => 'sales.returns', 'match' => 'sales.returns*'],
                ],
            ],
            [
                'label' => 'Keuangan & HR',
                'items' => [
                    ['label' => 'Kas & Bank', 'icon' => 'landmark', 'route' => 'finance.cash-bank', 'match' => 'finance.cash-bank*'],
                    ['label' => 'Jurnal & Laba Rugi', 'icon' => 'book-open-check', 'route' => 'finance.ledger', 'match' => 'finance.ledger*'],
                    ['label' => 'Karyawan', 'icon' => 'users', 'url' => route('crud.index', 'employees'), 'active' => request()->is('master/employees*')],
                    ['label' => 'Absensi', 'icon' => 'calendar-check-2', 'route' => 'hr.attendances', 'match' => 'hr.*'],
                ],
            ],
            [
                'label' => 'Laporan & Sistem',
                'items' => [
                    ['label' => 'Laporan Bisnis', 'icon' => 'bar-chart-3', 'route' => 'reports.index', 'match' => 'reports.*'],
                    ['label' => 'Pengguna & Role', 'icon' => 'user-cog', 'route' => 'settings.users', 'match' => 'settings.users*'],
                    ['label' => 'Profil & Penomoran', 'icon' => 'settings', 'route' => 'settings.company', 'match' => 'settings.company*'],
                    ['label' => 'Log Aktivitas', 'icon' => 'history', 'route' => 'settings.activity-logs', 'match' => 'settings.activity-logs*'],
                ],
            ],
        ];
    @endphp

    <div class="relative z-10 min-h-screen flex">
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-show="$store.ui.mobileSidebarOpen"
            x-transition.opacity
            x-cloak
            @click="$store.ui.mobileSidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#4A2C4A]/35 backdrop-blur-sm lg:hidden"
        ></div>

        {{-- Left Glass Sidebar --}}
        <aside
            class="fixed lg:sticky top-0 left-0 z-40 h-screen flex flex-col glass-surface transition-all duration-300 ease-out border-r shrink-0"
            :class="[
                $store.ui.sidebarCollapsed ? 'lg:w-[82px]' : 'lg:w-[272px]',
                $store.ui.mobileSidebarOpen ? 'translate-x-0 w-[278px]' : '-translate-x-full lg:translate-x-0'
            ]"
            style="border-color: var(--glass-border);"
        >
            {{-- Brand Logo Header --}}
            <div class="h-[74px] px-4 flex items-center justify-between border-b shrink-0" style="border-color: var(--table-divider);">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <template x-if="!$store.ui.sidebarCollapsed || $store.ui.mobileSidebarOpen">
                        <div class="flex items-center">
                            <img src="{{ asset('images/logo.png') }}" alt="PT Dinaco Grasia" class="h-9 w-auto object-contain block dark:hidden">
                            <img src="{{ asset('images/logo-white.png') }}" alt="PT Dinaco Grasia" class="h-9 w-auto object-contain hidden dark:block">
                        </div>
                    </template>
                    <template x-if="$store.ui.sidebarCollapsed && !$store.ui.mobileSidebarOpen">
                        <div class="w-10 h-10 mx-auto rounded-2xl flex items-center justify-center font-extrabold text-white text-sm shadow-md" style="background: linear-gradient(135deg, #F472B6, #C4B5FD);">
                            DG
                        </div>
                    </template>
                </a>

                <button
                    type="button"
                    @click="$store.ui.mobileSidebarOpen = false"
                    class="lg:hidden p-2 rounded-xl hover:bg-pink-100/50 cursor-pointer"
                    style="color: var(--text-secondary);"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            {{-- Grouped Navigation --}}
            <nav id="erp-sidebar-nav" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <div id="sidebar-active-pill" aria-hidden="true"></div>
                @foreach($navGroups as $group)
                    <div>
                        <p
                            x-show="!$store.ui.sidebarCollapsed || $store.ui.mobileSidebarOpen"
                            class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest"
                            style="color: var(--text-soft);"
                        >
                            {{ $group['label'] }}
                        </p>
                        <div class="space-y-1">
                            @foreach($group['items'] as $item)
                                @php
                                    $href = $item['url'] ?? route($item['route']);
                                    $isActive = isset($item['active'])
                                        ? $item['active']
                                        : collect(explode('|', $item['match'] ?? ''))->contains(fn ($m) => request()->routeIs($m));
                                @endphp
                                <a
                                    href="{{ $href }}"
                                    class="sidebar-link {{ $isActive ? 'sidebar-link-active' : '' }}"
                                    :class="$store.ui.sidebarCollapsed && !$store.ui.mobileSidebarOpen ? 'justify-center px-0' : ''"
                                    title="{{ $item['label'] }}"
                                >
                                    <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px] shrink-0"></i>
                                    <span
                                        x-show="!$store.ui.sidebarCollapsed || $store.ui.mobileSidebarOpen"
                                        class="truncate"
                                    >{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar Collapse Footer --}}
            <div class="hidden lg:flex items-center justify-between p-3 border-t" style="border-color: var(--table-divider);">
                <div x-show="!$store.ui.sidebarCollapsed" class="px-2">
                    <p class="text-[11px] font-bold" style="color: var(--text-primary);">Semarang Plant</p>
                    <p class="text-[10px]" style="color: var(--text-soft);">ERP Demo v1.0 • SQLite</p>
                </div>
                <button
                    type="button"
                    @click="$store.ui.toggleSidebar()"
                    class="w-9 h-9 rounded-xl glass-surface flex items-center justify-center hover:border-pink-400/50 transition-colors cursor-pointer mx-auto"
                    :class="$store.ui.sidebarCollapsed ? '' : 'mx-0'"
                    title="Ciutkan / Lebarkan Sidebar"
                >
                    <i data-lucide="panel-left-close" class="w-4 h-4" x-show="!$store.ui.sidebarCollapsed"></i>
                    <i data-lucide="panel-left-open" class="w-4 h-4" x-show="$store.ui.sidebarCollapsed"></i>
                </button>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Glass Topbar --}}
            <header class="sticky top-0 z-30 h-[74px] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 glass-surface border-b" style="border-color: var(--glass-border);">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <button
                        type="button"
                        @click="$store.ui.mobileSidebarOpen = true"
                        class="lg:hidden w-10 h-10 rounded-xl glass-surface flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    {{-- Global Search Trigger (Ctrl+K) --}}
                    <button
                        type="button"
                        @click="$store.ui.commandOpen = true; $nextTick(() => document.getElementById('cmd-palette-input')?.focus())"
                        class="flex items-center justify-between gap-3 w-full max-w-md px-4 py-2.5 rounded-2xl text-left transition-all cursor-pointer border hover:border-pink-400/50"
                        style="background: var(--input-bg); border-color: var(--input-border);"
                    >
                        <span class="flex items-center gap-2.5 text-xs truncate" style="color: var(--text-soft);">
                            <i data-lucide="search" class="w-4 h-4 shrink-0 text-pink-400"></i>
                            <span class="truncate">Cari produk, WO, batch, invoice, menu...</span>
                        </span>
                        <kbd class="hidden sm:inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg text-[10px] font-bold border" style="background: var(--glass-bg); border-color: var(--glass-border-rose); color: var(--text-secondary);">
                            Ctrl K
                        </kbd>
                    </button>
                </div>

                {{-- Topbar Right Controls --}}
                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    {{-- Dark/Light Toggle --}}
                    <button
                        type="button"
                        @click="$store.ui.toggleTheme()"
                        class="w-10 h-10 rounded-2xl glass-surface flex items-center justify-center hover:border-pink-400/50 transition-all cursor-pointer"
                        title="Ganti Tema Terang / Gelap"
                    >
                        <i data-lucide="moon" class="w-[18px] h-[18px]" x-show="!$store.ui.dark"></i>
                        <i data-lucide="sun" class="w-[18px] h-[18px] text-amber-300" x-show="$store.ui.dark"></i>
                    </button>

                    {{-- Notifications Dropdown --}}
                    <div id="erp-notifications-slot" class="relative" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            class="relative w-10 h-10 rounded-2xl glass-surface flex items-center justify-center hover:border-pink-400/50 transition-all cursor-pointer"
                            title="Notifikasi Otomatis ERP"
                        >
                            <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
                            @if(($topbarUnreadCount ?? 0) > 0)
                                <span class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full text-[10px] font-bold text-white flex items-center justify-center shadow" style="background: linear-gradient(135deg, #F472B6, #FB7185);">
                                    {{ $topbarUnreadCount > 9 ? '9+' : $topbarUnreadCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            @click.outside="open = false"
                            x-transition.origin.top.right
                            class="absolute right-0 mt-3 w-80 sm:w-96 glass-surface-strong rounded-[24px] p-4 z-50"
                        >
                            <div class="flex items-center justify-between pb-3 mb-3 border-b" style="border-color: var(--table-divider);">
                                <div>
                                    <h4 class="text-sm font-bold" style="color: var(--text-primary);">Notifikasi Otomatis</h4>
                                    <p class="text-[11px]" style="color: var(--text-secondary);">Stok minimum, FEFO kedaluwarsa & jatuh tempo</p>
                                </div>
                                @if(($topbarUnreadCount ?? 0) > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-pink-500 hover:underline cursor-pointer">
                                            Tandai baca
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-80 overflow-y-auto space-y-2 pr-1">
                                @forelse($topbarNotifications ?? [] as $notif)
                                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left p-3 rounded-2xl transition-all hover:bg-pink-50/70 dark:hover:bg-pink-500/15 border cursor-pointer {{ $notif->is_read ? 'opacity-65' : '' }}" style="border-color: var(--table-divider);">
                                            <div class="flex items-start gap-2.5">
                                                <span class="w-2.5 h-2.5 rounded-full mt-1 shrink-0 {{ $notif->severity === 'danger' ? 'bg-rose-400' : 'bg-amber-400' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-bold leading-snug" style="color: var(--text-primary);">{{ $notif->title }}</p>
                                                    <p class="text-[11px] mt-0.5 leading-relaxed" style="color: var(--text-secondary);">{{ $notif->message }}</p>
                                                </div>
                                            </div>
                                        </button>
                                    </form>
                                @empty
                                    <div class="py-8 text-center text-xs" style="color: var(--text-secondary);">
                                        Semua indikator operasional dalam kondisi aman.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- User Profile Dropdown --}}
                    @auth
                        <div class="relative" x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                class="flex items-center gap-2.5 pl-1.5 pr-3 py-1.5 rounded-2xl glass-surface hover:border-pink-400/50 transition-all cursor-pointer"
                            >
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-extrabold text-white shrink-0" style="background: linear-gradient(135deg, #F472B6, #C084FC);">
                                    {{ auth()->user()->initials }}
                                </div>
                                <div class="hidden md:block text-left leading-tight">
                                    <p class="text-xs font-bold" style="color: var(--text-primary);">{{ auth()->user()->name }}</p>
                                    <p class="text-[10px] font-semibold" style="color: var(--text-secondary);">{{ auth()->user()->role }}</p>
                                </div>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 hidden sm:block" style="color: var(--text-soft);"></i>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                x-transition.origin.top.right
                                class="absolute right-0 mt-3 w-56 glass-surface-strong rounded-[22px] p-2.5 z-50"
                            >
                                <div class="px-3 py-2.5 mb-1.5 rounded-xl" style="background: rgba(251, 207, 232, 0.24);">
                                    <p class="text-xs font-bold" style="color: var(--text-primary);">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--text-secondary);">{{ auth()->user()->email }}</p>
                                    <div class="mt-1.5">
                                        <x-status-badge :status="auth()->user()->role" />
                                    </div>
                                </div>

                                <a href="{{ route('settings.company') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium hover:bg-pink-100/50 dark:hover:bg-pink-500/15 transition-colors">
                                    <i data-lucide="settings" class="w-4 h-4 text-pink-400"></i>
                                    <span>Pengaturan Sistem</span>
                                </a>
                                <a href="{{ route('settings.activity-logs') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium hover:bg-pink-100/50 dark:hover:bg-pink-500/15 transition-colors">
                                    <i data-lucide="history" class="w-4 h-4 text-purple-400"></i>
                                    <span>Log Aktivitas</span>
                                </a>
                                <div class="my-1.5 border-t" style="border-color: var(--table-divider);"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-100/60 dark:hover:bg-rose-500/20 transition-colors cursor-pointer">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </header>

            {{-- Page Content (Swapped Smoothly Without Reloading Glass Shell) --}}
            <main id="erp-main-content" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto page-enter">
                <div x-data>
                    @if ($errors->any())
                        <div class="mb-5 glass-surface rounded-2xl p-4 border border-rose-300/70 bg-rose-50/60 dark:bg-rose-950/30">
                            <div class="flex items-start gap-3">
                                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-500 shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian formulir:</p>
                                    <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 mt-1 space-y-0.5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>

                <div id="erp-page-scripts" class="hidden">
                    @stack('scripts')
                </div>
            </main>
        </div>
    </div>

    {{-- Command Palette Modal (Ctrl+K) --}}
    <div
        x-data="commandPalette('{{ route('global.search') }}')"
        x-show="$store.ui.commandOpen"
        x-cloak
        class="fixed inset-0 z-[110] flex items-start justify-center pt-16 sm:pt-24 px-4"
    >
        <div
            x-show="$store.ui.commandOpen"
            x-transition.opacity
            @click="$store.ui.commandOpen = false"
            class="fixed inset-0 bg-[#4A2C4A]/35 backdrop-blur-sm"
        ></div>

        <div
            x-show="$store.ui.commandOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="relative w-full max-w-xl glass-surface-strong rounded-[26px] overflow-hidden z-10"
        >
            <div class="flex items-center gap-3 px-5 py-4 border-b" style="border-color: var(--table-divider);">
                <i data-lucide="search" class="w-5 h-5 text-pink-400 shrink-0"></i>
                <input
                    id="cmd-palette-input"
                    x-ref="cmdInput"
                    x-model="query"
                    @input.debounce.220ms="search()"
                    type="text"
                    placeholder="Ketik SKU produk, no. WO, pelanggan, invoice, atau lompat ke modul..."
                    class="w-full bg-transparent outline-none text-sm"
                    style="color: var(--text-primary);"
                >
                <button type="button" @click="$store.ui.commandOpen = false" class="text-xs px-2 py-1 rounded-lg border cursor-pointer" style="border-color: var(--glass-border-rose); color: var(--text-soft);">ESC</button>
            </div>

            <div class="p-3 max-h-96 overflow-y-auto">
                <template x-if="loading">
                    <div class="space-y-2 p-2">
                        <div class="h-11 skeleton-shimmer"></div>
                        <div class="h-11 skeleton-shimmer"></div>
                    </div>
                </template>

                <template x-if="!loading && query.trim().length >= 2 && results.length > 0">
                    <div class="space-y-1">
                        <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider" style="color: var(--text-soft);">Hasil Pencarian Data</p>
                        <template x-for="item in results" :key="item.url + item.title">
                            <a :href="item.url" class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl hover:bg-pink-100/50 dark:hover:bg-pink-500/15 transition-colors">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color: var(--text-primary);" x-text="item.title"></p>
                                    <p class="text-[11px] truncate" style="color: var(--text-secondary);" x-text="item.subtitle"></p>
                                </div>
                                <span class="badge-pill badge-rose shrink-0" x-text="item.badge"></span>
                            </a>
                        </template>
                    </div>
                </template>

                <template x-if="!loading && query.trim().length >= 2 && results.length === 0">
                    <div class="py-8 text-center text-xs" style="color: var(--text-secondary);">
                        Tidak ditemukan data untuk "<span class="font-bold" x-text="query"></span>".
                    </div>
                </template>

                <template x-if="query.trim().length < 2">
                    <div class="space-y-1">
                        <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider" style="color: var(--text-soft);">Pintasan Cepat Modul ERP</p>
                        <template x-for="link in quickLinks" :key="link.url">
                            <a :href="link.url" class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl hover:bg-pink-100/50 dark:hover:bg-pink-500/15 transition-colors">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold" style="color: var(--text-primary);" x-text="link.title"></p>
                                    <p class="text-[11px]" style="color: var(--text-secondary);" x-text="link.subtitle"></p>
                                </div>
                                <span class="badge-pill badge-info shrink-0" x-text="link.badge"></span>
                            </a>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <x-toast />
</body>
</html>

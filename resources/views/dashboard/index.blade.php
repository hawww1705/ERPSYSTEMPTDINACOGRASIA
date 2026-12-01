@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')

@section('content')
    {{-- Header Greeting --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-7">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-pink-500">
                PT Dinaco Grasia • Semarang Plant
            </p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-1" style="color: var(--text-primary);">
                Halo, {{ auth()->user()->name }} ✨
            </h1>
            <p class="text-xs sm:text-sm mt-1" style="color: var(--text-secondary);">
                Ringkasan operasional manufaktur, persediaan FEFO, dan penjualan per {{ now()->translatedFormat('l, d F Y') }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('production.index') }}" class="btn-glass">
                <i data-lucide="factory" class="w-4 h-4 text-purple-400"></i>
                <span>Work Order</span>
            </a>
            <a href="{{ route('sales.orders') }}" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Sales Order Baru</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Stat Cards (Count-up Animated) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-7">
        <x-stat-card
            label="Penjualan Bulan Ini"
            :value="$summary['kpi']['sales_this_month']"
            format="compact_currency"
            icon="trending-up"
            accent="rose"
            :trend="($summary['kpi']['sales_growth'] >= 0 ? '+' : '') . $summary['kpi']['sales_growth'] . '%'"
            subtext="vs bulan lalu"
            :href="route('sales.invoices')"
        />

        <x-stat-card
            label="WO Produksi Aktif"
            :value="$summary['kpi']['active_wo_count']"
            suffix=" WO"
            icon="factory"
            accent="lilac"
            :subtext="$summary['kpi']['running_wo_count'] . ' sedang berjalan di lini'"
            :href="route('production.index')"
        />

        <x-stat-card
            label="Nilai Persediaan Stok"
            :value="$summary['kpi']['stock_value']"
            format="compact_currency"
            icon="boxes"
            accent="mint"
            subtext="Bahan baku, kemasan & barang jadi"
            :href="route('inventory.index')"
        />

        <x-stat-card
            label="Piutang Jatuh Tempo"
            :value="$summary['kpi']['overdue_receivables']"
            format="compact_currency"
            icon="alert-circle"
            accent="peach"
            :subtext="$summary['kpi']['overdue_invoice_count'] . ' invoice perlu tindak lanjut'"
            :href="route('sales.invoices', ['status' => 'Jatuh Tempo'])"
        />
    </div>

    {{-- Charts Row: 6 Months Sales & Brand Donut --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
        <x-glass-card
            class="lg:col-span-8"
            title="Tren Penjualan 6 Bulan Terakhir"
            subtitle="Akumulasi omzet invoice (termasuk PPN 11%) seluruh channel penjualan"
        >
            <x-slot:actions>
                <a href="{{ route('reports.index', ['type' => 'penjualan']) }}" class="text-xs font-semibold text-pink-500 hover:underline inline-flex items-center gap-1">
                    <span>Detail Laporan</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </a>
            </x-slot:actions>
            <div id="chart-monthly-sales" class="h-[300px] w-full"></div>
        </x-glass-card>

        <x-glass-card
            class="lg:col-span-4"
            title="Penjualan per Merek"
            subtitle="Kontribusi Paquito, Azano, Shunton, Home Care & OEM"
        >
            <div id="chart-brand-donut" class="h-[300px] w-full flex items-center justify-center"></div>
        </x-glass-card>
    </div>

    {{-- Middle Operational Row: Top 5 Products & Today's Production --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
        <x-glass-card
            class="lg:col-span-5"
            title="Top 5 Produk Terlaris"
            subtitle="Berdasarkan total nilai penjualan 6 bulan terakhir"
        >
            <div class="space-y-4">
                @php
                    $maxRev = max(1, (float) ($summary['top_products']->max('total_revenue') ?? 1));
                @endphp
                @forelse($summary['top_products'] as $idx => $prod)
                    @php
                        $pct = min(100, round(((float) $prod->total_revenue / $maxRev) * 100));
                    @endphp
                    <div class="p-3.5 rounded-2xl border transition-colors hover:bg-pink-50/40 dark:hover:bg-pink-500/10" style="border-color: var(--table-divider);">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-extrabold shrink-0" style="background: rgba(251, 207, 232, 0.72); color: #9D174D;">
                                    #{{ $idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color: var(--text-primary);">{{ $prod->name }}</p>
                                    <p class="text-[11px]" style="color: var(--text-secondary);">
                                        {{ $prod->brand }} • {{ number_format((float) $prod->total_qty, 0, ',', '.') }} unit terjual
                                    </p>
                                </div>
                            </div>
                            <span class="text-xs font-extrabold whitespace-nowrap" style="color: var(--text-primary);">
                                Rp {{ number_format((float) $prod->total_revenue / 1000000, 1, ',', '.') }} Jt
                            </span>
                        </div>
                        <div class="mt-2.5 h-1.5 rounded-full overflow-hidden" style="background: rgba(244, 114, 182, 0.14);">
                            <div class="h-full rounded-full" style="width: {{ $pct }}%; background: linear-gradient(90deg, #F472B6, #C4B5FD);"></div>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada data penjualan" description="Data produk terlaris akan tampil otomatis." />
                @endforelse
            </div>
        </x-glass-card>

        <x-glass-card
            class="lg:col-span-7"
            title="Status Produksi Hari Ini & Terbaru"
            subtitle="Pantau progres Work Order internal maupun OEM / toll manufacturing"
        >
            <x-slot:actions>
                <a href="{{ route('production.index') }}" class="btn-glass text-xs py-1.5 px-3">Kelola Semua WO</a>
            </x-slot:actions>

            <div class="overflow-x-auto -mx-2">
                <table class="glass-table [&_th]:!px-3 [&_td]:!px-3 [&_td]:!py-3">
                    <thead>
                        <tr>
                            <th>Work Order</th>
                            <th>Produk & Batch</th>
                            <th>Target</th>
                            <th>Progres</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summary['today_productions'] as $wo)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('production.show', $wo) }}" class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300 hover:underline">
                                        {{ $wo->wo_number }}
                                    </a>
                                    @if($wo->is_oem)
                                        <div class="mt-1">
                                            <x-status-badge status="OEM" label="Order OEM" :dot="false" />
                                        </div>
                                    @endif
                                </td>
                                <td class="max-w-[190px]">
                                    <p class="text-xs font-bold truncate" style="color: var(--text-primary);" title="{{ $wo->product?->name }}">{{ $wo->product?->name }}</p>
                                    <p class="text-[11px] font-mono truncate" style="color: var(--text-secondary);">{{ $wo->batch_number }}</p>
                                </td>
                                <td class="text-xs font-semibold whitespace-nowrap">
                                    {{ number_format((float) $wo->planned_qty, 0, ',', '.') }} pcs
                                </td>
                                <td class="whitespace-nowrap">
                                    <x-production-stepper :status="$wo->status" :compact="true" />
                                </td>
                                <td class="whitespace-nowrap">
                                    <x-status-badge :status="$wo->status" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-glass-card>
    </div>

    {{-- Bottom Alerts & Activity Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Peringatan Stok Minimum --}}
        <x-glass-card
            title="Peringatan Stok Minimum"
            subtitle="Item di bawah batas aman — perlu restock / produksi"
        >
            <x-slot:actions>
                <span class="badge-pill badge-warning">{{ $summary['low_stock_items']->count() }} Item</span>
            </x-slot:actions>

            <div class="space-y-3">
                @forelse($summary['low_stock_items'] as $item)
                    <div class="p-3 rounded-2xl border" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold truncate" style="color: var(--text-primary);">{{ $item['name'] }}</p>
                                <p class="text-[11px]" style="color: var(--text-secondary);">{{ $item['code'] }} • {{ $item['type'] }}</p>
                            </div>
                            <span class="text-xs font-extrabold text-rose-600 dark:text-rose-300 whitespace-nowrap">
                                {{ number_format($item['current'], 0, ',', '.') }} / {{ number_format($item['min'], 0, ',', '.') }} {{ $item['unit'] }}
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 rounded-full overflow-hidden bg-rose-100/80 dark:bg-rose-950/50">
                            <div class="h-full rounded-full" style="width: {{ max(8, $item['ratio']) }}%; background: linear-gradient(90deg, #FB7185, #FDBA9B);"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs py-6 text-center" style="color: var(--text-secondary);">Seluruh stok berada di atas batas minimum.</p>
                @endforelse
            </div>
        </x-glass-card>

        {{-- Produk / Batch Mendekati Kedaluwarsa --}}
        <x-glass-card
            title="Mendekati Kedaluwarsa (FEFO)"
            subtitle="Prioritaskan distribusi & konsumsi batch terlama"
        >
            <x-slot:actions>
                <a href="{{ route('inventory.index', ['filter' => 'near_expiry']) }}" class="text-xs font-semibold text-pink-500 hover:underline">Lihat Semua</a>
            </x-slot:actions>

            <div class="space-y-3">
                @forelse($summary['near_expiry_batches'] as $batch)
                    @php
                        $days = $batch->days_to_expiry;
                    @endphp
                    <div class="p-3 rounded-2xl border flex items-center justify-between gap-3" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate" style="color: var(--text-primary);">{{ $batch->item_name }}</p>
                            <p class="text-[11px] font-mono mt-0.5" style="color: var(--text-secondary);">
                                {{ $batch->batch_number }} • {{ number_format((float) $batch->current_qty, 0, ',', '.') }} unit
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="badge-pill {{ ($days !== null && $days <= 25) ? 'badge-danger' : 'badge-warning' }}">
                                {{ $days < 0 ? 'Expired' : $days . ' hr lagi' }}
                            </span>
                            <p class="text-[10px] mt-1" style="color: var(--text-soft);">{{ $batch->expired_at?->format('d M Y') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs py-6 text-center" style="color: var(--text-secondary);">Tidak ada batch mendekati kedaluwarsa.</p>
                @endforelse
            </div>
        </x-glass-card>

        {{-- Aktivitas Terbaru --}}
        <x-glass-card
            title="Aktivitas Terbaru"
            subtitle="Jejak transaksi lintas modul secara real-time"
        >
            <x-slot:actions>
                <a href="{{ route('settings.activity-logs') }}" class="text-xs font-semibold text-pink-500 hover:underline">Log Lengkap</a>
            </x-slot:actions>

            <div class="space-y-3">
                @foreach($summary['recent_activities'] as $act)
                    <div class="flex items-start gap-3 pb-3 border-b last:border-b-0 last:pb-0" style="border-color: var(--table-divider);">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center text-[11px] font-bold shrink-0" style="background: rgba(237, 233, 254, 0.8); color: #5B21B6;">
                            {{ $act->user?->initials ?? 'SY' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold" style="color: var(--text-primary);">{{ $act->action }}</span>
                                <span class="text-[10px]" style="color: var(--text-soft);">{{ $act->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-[11px] mt-0.5 leading-snug line-clamp-2" style="color: var(--text-secondary);">{{ $act->description }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-glass-card>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const initDashboardCharts = () => {
        const salesEl = document.querySelector('#chart-monthly-sales');
        const brandEl = document.querySelector('#chart-brand-donut');
        if (!salesEl || !brandEl || typeof window.ApexCharts === 'undefined') return;

        const monthlyData = @json($summary['monthly_sales']);
        const brandData = @json($summary['brand_sales']);

        let salesChart = null;
        let brandChart = null;

        function renderCharts() {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#C8B6D0' : '#8B7A8F';
            const gridColor = isDark ? 'rgba(196, 181, 253, 0.12)' : 'rgba(244, 114, 182, 0.13)';

            if (salesChart) { salesChart.destroy(); salesChart = null; }
            if (brandChart) { brandChart.destroy(); brandChart = null; }

            if (!document.body.contains(salesEl)) return;

            salesChart = new ApexCharts(salesEl, {
                chart: {
                    type: 'area',
                    height: 295,
                    fontFamily: 'Plus Jakarta Sans, sans-serif',
                    toolbar: { show: false },
                    background: 'transparent',
                    animations: { enabled: true, speed: 620, easing: 'easeinout' },
                },
                series: [{
                    name: 'Omzet Penjualan',
                    data: monthlyData.map(m => m.omzet),
                }],
                xaxis: {
                    categories: monthlyData.map(m => m.label),
                    labels: { style: { colors: textColor, fontSize: '12px', fontWeight: 600 } },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                },
                yaxis: {
                    labels: {
                        style: { colors: textColor, fontSize: '11px' },
                        formatter: val => 'Rp ' + (val / 1000000).toFixed(0) + ' Jt'
                    }
                },
                colors: ['#F472B6'],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.48,
                        opacityTo: 0.05,
                        stops: [0, 95, 100],
                        colorStops: [
                            { offset: 0, color: '#F472B6', opacity: 0.45 },
                            { offset: 60, color: '#C4B5FD', opacity: 0.22 },
                            { offset: 100, color: '#FDBA9B', opacity: 0.04 }
                        ]
                    }
                },
                stroke: { curve: 'smooth', width: 3.5 },
                markers: { size: 5, colors: ['#F472B6'], strokeColors: isDark ? '#1D1426' : '#FFF8FA', strokeWidth: 2.5 },
                grid: { borderColor: gridColor, strokeDashArray: 4 },
                dataLabels: { enabled: false },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    y: { formatter: val => 'Rp ' + Number(val).toLocaleString('id-ID') }
                }
            });
            salesChart.render();

            brandChart = new ApexCharts(brandEl, {
                chart: {
                    type: 'donut',
                    height: 295,
                    fontFamily: 'Plus Jakarta Sans, sans-serif',
                    background: 'transparent',
                    animations: { enabled: true, speed: 620, easing: 'easeinout' },
                },
                labels: brandData.labels.length ? brandData.labels : ['Paquito', 'Azano', 'Shunton'],
                series: brandData.values.length ? brandData.values : [1, 1, 1],
                colors: ['#F472B6', '#C4B5FD', '#FDBA9B', '#6EE7B7', '#F9A8D4'],
                stroke: { width: 3, colors: [isDark ? '#2A1D38' : '#FFF8FA'] },
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    fontWeight: 600,
                    labels: { colors: textColor },
                    markers: { radius: 99 }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Omzet',
                                    fontSize: '11px',
                                    color: textColor,
                                    formatter: (w) => {
                                        const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return 'Rp ' + (sum / 1000000).toFixed(0) + ' Jt';
                                    }
                                },
                                value: {
                                    fontSize: '16px',
                                    fontWeight: 800,
                                    color: isDark ? '#F8EFF6' : '#4A2C4A'
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    y: { formatter: val => 'Rp ' + Number(val).toLocaleString('id-ID') }
                }
            });
            brandChart.render();
        }

        renderCharts();
        window.addEventListener('theme-changed', renderCharts);
        window.__erpRegisterCleanup?.(() => {
            window.removeEventListener('theme-changed', renderCharts);
            if (salesChart) { salesChart.destroy(); salesChart = null; }
            if (brandChart) { brandChart.destroy(); brandChart = null; }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardCharts, { once: true });
    } else {
        requestAnimationFrame(initDashboardCharts);
    }
})();
</script>
@endpush

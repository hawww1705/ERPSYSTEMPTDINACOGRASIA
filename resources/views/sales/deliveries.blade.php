@extends('layouts.app')

@section('title', 'Surat Jalan (Delivery Order)')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Penjualan'],
        ['label' => 'Surat Jalan'],
    ]" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight" style="color: var(--text-primary);">Surat Jalan (Pengiriman FEFO)</h1>
            <p class="text-xs mt-1" style="color: var(--text-secondary);">Setiap Surat Jalan otomatis memotong batch barang jadi terlama (FEFO). Buat Invoice PPN 11% langsung dengan 1-klik.</p>
        </div>
        <a href="{{ route('sales.invoices') }}" class="btn-glass">Lihat Daftar Invoice</a>
    </div>

    @if($readyOrders->count())
        <x-glass-card class="mb-6" title="Sales Order Siap Dikirim ({{ $readyOrders->count() }})" subtitle="Klik Terbitkan Surat Jalan untuk memotong stok barang jadi otomatis secara FEFO">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                @foreach($readyOrders->take(6) as $so)
                    <div class="p-4 rounded-2xl border flex items-center justify-between gap-3" style="border-color: var(--table-divider); background: var(--glass-bg-subtle);">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $so->so_number }}</p>
                            <p class="text-xs font-bold truncate mt-0.5">{{ $so->customer?->name }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">Rp {{ number_format((float) $so->total_amount, 0, ',', '.') }}</p>
                        </div>
                        <form method="POST" action="{{ route('sales.deliveries.store', $so) }}">
                            @csrf
                            <button type="submit" class="btn-primary text-xs py-1.5 px-3 shrink-0">Kirim FEFO</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-glass-card>
    @endif

    <x-data-table :action="route('sales.deliveries')" :showSearch="false" :paginator="$deliveries">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>No. Surat Jalan</th>
                    <th>Ref SO & Tgl</th>
                    <th>Pelanggan</th>
                    <th>Alokasi Batch FEFO</th>
                    <th>Armada</th>
                    <th>Status</th>
                    <th class="text-right">Invoice 1-Klik</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $do)
                    <tr>
                        <td class="font-mono text-xs font-bold text-pink-600 dark:text-pink-300">{{ $do->do_number }}</td>
                        <td class="text-xs">
                            <div class="font-mono font-semibold">{{ $do->salesOrder?->so_number }}</div>
                            <div class="text-[11px]" style="color: var(--text-soft);">{{ $do->delivery_date->format('d M Y') }}</div>
                        </td>
                        <td class="font-bold text-xs">{{ $do->customer?->name }}</td>
                        <td class="text-xs max-w-xs">
                            @foreach($do->items as $it)
                                <div class="mb-1">
                                    <span class="font-semibold">{{ $it->product?->name }}</span> ({{ number_format((float) $it->quantity, 0, ',', '.') }})
                                    @if(! empty($it->batch_allocations))
                                        <div class="flex flex-wrap gap-1 mt-0.5">
                                            @foreach($it->batch_allocations as $alloc)
                                                <span class="px-1.5 py-0.5 rounded-md font-mono text-[10px]" style="background: rgba(237, 233, 254, 0.72); color: #5B21B6;">
                                                    {{ $alloc['batch_number'] }} ({{ $alloc['qty'] }})
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </td>
                        <td class="text-xs">
                            <div>{{ $do->driver_name }}</div>
                            <div class="text-[11px] font-mono" style="color: var(--text-soft);">{{ $do->vehicle_number }}</div>
                        </td>
                        <td><x-status-badge :status="$do->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            @if($do->invoice)
                                <a href="{{ route('sales.invoices.show', $do->invoice) }}" class="btn-glass text-xs py-1.5 px-3">
                                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-purple-500"></i>
                                    <span>{{ $do->invoice->invoice_number }}</span>
                                </a>
                            @else
                                <form method="POST" action="{{ route('sales.deliveries.invoice', $do) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs py-1.5 px-3">
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                        <span>Buat Invoice (1-Klik)</span>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada Surat Jalan" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-data-table>
@endsection

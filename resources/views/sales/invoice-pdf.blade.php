<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #4A2C4A; font-size: 11px; line-height: 1.5; margin: 0; padding: 24px; }
        .header-table { width: 100%; border-bottom: 2px solid #FBCFE8; padding-bottom: 14px; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; color: #DB2777; margin: 0; }
        .muted { color: #8B7A8F; font-size: 10px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 10px; font-weight: bold; background: #FCE7F3; color: #831843; }
        .items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .items th { background: #FDF2F8; color: #4A2C4A; font-size: 10px; text-transform: uppercase; padding: 9px 10px; border-bottom: 1px solid #FBCFE8; text-align: left; }
        .items td { padding: 9px 10px; border-bottom: 1px solid #F3E8FF; }
        .right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .grand { font-size: 14px; font-weight: bold; color: #DB2777; border-top: 2px solid #FBCFE8; padding-top: 8px; }
        .box { background: #FFF8FA; border: 1px solid #FBCFE8; border-radius: 8px; padding: 12px; margin-top: 18px; }
        .footer-sign { width: 100%; margin-top: 40px; text-align: center; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                @if(extension_loaded('gd') && file_exists(public_path('images/logo.png')))
                    <img src="{{ public_path('images/logo.png') }}" style="height: 36px; margin-bottom: 6px;">
                @else
                    <div style="margin-bottom: 6px;">
                        <span style="display: inline-block; width: 28px; height: 28px; line-height: 28px; text-align: center; border-radius: 14px; background: #F472B6; color: #FFFFFF; font-weight: bold; font-size: 11px; margin-right: 6px;">DG</span>
                        <span style="font-size: 16px; font-weight: bold; color: #4A2C4A;">Dinaco Grasia</span>
                    </div>
                @endif
                <div style="font-weight: bold; font-size: 13px;">{{ $company->company_name }}</div>
                <div class="muted">{{ $company->address }}, {{ $company->city }}</div>
                <div class="muted">NPWP: {{ $company->npwp }} | Telp: {{ $company->phone }} | {{ $company->email }}</div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: top;">
                <p class="title">INVOICE</p>
                <div style="font-size: 13px; font-weight: bold; margin-top: 4px;">{{ $invoice->invoice_number }}</div>
                <div style="margin-top: 6px;"><span class="badge">{{ strtoupper($invoice->status) }}</span></div>
                <div class="muted" style="margin-top: 8px;">Tanggal: {{ $invoice->invoice_date->format('d F Y') }}</div>
                <div class="muted">Jatuh Tempo: <strong>{{ $invoice->due_date->format('d F Y') }}</strong></div>
            </td>
        </tr>
    </table>

    <table style="width: 100%; margin-bottom: 12px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="muted" style="text-transform: uppercase; font-weight: bold;">Ditagihkan Kepada:</div>
                <div style="font-size: 13px; font-weight: bold; margin-top: 3px;">{{ $invoice->customer?->name }}</div>
                <div class="muted">{{ $invoice->customer?->address ?? $invoice->customer?->city }}</div>
                <div class="muted">PIC: {{ $invoice->customer?->contact_person }} | {{ $invoice->customer?->phone }}</div>
            </td>
            <td style="width: 45%; text-align: right; vertical-align: top;">
                <div class="muted">No. Sales Order: <strong>{{ $invoice->salesOrder?->so_number ?? '-' }}</strong></div>
                <div class="muted">No. Surat Jalan: <strong>{{ $invoice->deliveryOrder?->do_number ?? '-' }}</strong></div>
                <div class="muted">Channel: <strong>{{ $invoice->salesOrder?->channel ?? $invoice->customer?->channel }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 46%;">Produk / Keterangan</th>
                <th class="right" style="width: 12%;">Qty</th>
                <th class="right" style="width: 18%;">Harga Satuan</th>
                <th class="right" style="width: 18%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->description }}</strong>
                        @if($item->product)
                            <div class="muted">{{ $item->product->sku }} • {{ $item->product->brand }}</div>
                        @endif
                    </td>
                    <td class="right">{{ number_format((float) $item->quantity, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="muted">Subtotal (DPP)</td>
            <td class="right">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="muted">PPN {{ number_format((float) $invoice->tax_rate, 0) }}%</td>
            <td class="right">Rp {{ number_format((float) $invoice->tax_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="grand">TOTAL TAGIHAN</td>
            <td class="right grand">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="muted">Sudah Dibayar</td>
            <td class="right">Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><strong>Sisa Tagihan</strong></td>
            <td class="right"><strong>Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <div class="box">
        <strong>Instruksi Pembayaran:</strong><br>
        {{ $company->bank_info }}<br>
        <span class="muted">Mohon cantumkan nomor invoice <strong>{{ $invoice->invoice_number }}</strong> pada berita transfer.</span>
    </div>

    <table class="footer-sign">
        <tr>
            <td style="width: 50%;">
                Penerima / Pelanggan,<br><br><br><br>
                ( _________________________ )
            </td>
            <td style="width: 50%;">
                Hormat Kami, {{ $company->company_name }}<br><br><br><br>
                ( Finance & Accounting Dept. )
            </td>
        </tr>
    </table>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #4A2C4A; font-size: 10px; margin: 0; padding: 18px; }
        .head { border-bottom: 2px solid #FBCFE8; padding-bottom: 10px; margin-bottom: 14px; }
        h1 { font-size: 16px; color: #DB2777; margin: 0; }
        .muted { color: #8B7A8F; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: #FDF2F8; color: #4A2C4A; padding: 7px 8px; text-align: left; border-bottom: 1px solid #F472B6; font-size: 9px; text-transform: uppercase; }
        td { padding: 7px 8px; border-bottom: 1px solid #F3E8FF; }
        .summary { margin-top: 10px; background: #FFF8FA; border: 1px solid #FBCFE8; padding: 8px 12px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $company->company_name }} — {{ $report['title'] }}</h1>
        <div class="muted">Periode: {{ $startDate }} s/d {{ $endDate }} | Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
    </div>

    <div class="summary">
        @foreach($report['summary'] as $k => $v)
            <strong style="margin-right: 18px;">{{ $k }}: {{ $v }}</strong>
        @endforeach
    </div>

    <table>
        <thead>
            <tr>
                @foreach($report['columns'] as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($report['rows'] as $row)
                <tr>
                    @foreach($row as $i => $val)
                        <td>
                            @if(in_array($i, $report['currency_cols'] ?? [], true) && is_numeric($val))
                                Rp {{ number_format((float) $val, 0, ',', '.') }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

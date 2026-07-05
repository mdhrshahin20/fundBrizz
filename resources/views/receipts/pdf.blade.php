<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #111827; font-size: 13px; margin: 0; }
        .bar { height: 8px; background: {{ $brand }}; }
        .wrap { padding: 40px; }
        .row { width: 100%; }
        .muted { color: #6b7280; }
        .small { font-size: 11px; }
        .badge {
            display: inline-block; width: 40px; height: 40px; line-height: 40px;
            text-align: center; border-radius: 8px; color: #fff; font-weight: bold;
            background: {{ $brand }};
        }
        h1 { font-size: 16px; margin: 0; }
        .label { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        .divider { border-top: 1px solid #e5e7eb; margin: 18px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 6px 0; }
        .total { font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="bar"></div>
    <div class="wrap">
        <table>
            <tr>
                <td style="width: 55px;"><span class="badge">{{ strtoupper(substr($tenantName, 0, 1)) }}</span></td>
                <td>
                    <h1>{{ $tenantName }}</h1>
                    @if($taxId)<div class="small muted">Tax ID: {{ $taxId }}</div>@endif
                </td>
                <td style="text-align: right;">
                    <div class="label">Tax receipt</div>
                    <div class="small muted">{{ $reference }}</div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td style="width: 50%;">
                    <div class="label">Received from</div>
                    <div><strong>{{ $donor ?? 'Anonymous donor' }}</strong></div>
                </td>
                <td>
                    <div class="label">Date of gift</div>
                    <div><strong>{{ $donatedAt }}</strong></div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Campaign</div>
                    <div><strong>{{ $campaign ?? '—' }}</strong></div>
                </td>
                <td>
                    <div class="label">Issued</div>
                    <div><strong>{{ $issuedAt }}</strong></div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td class="muted">Total donation</td>
                <td style="text-align: right;" class="total">{{ $amount }}</td>
            </tr>
        </table>

        @if($statement)
            <div class="divider"></div>
            <p class="small muted">{{ $statement }}</p>
        @endif
    </div>
</body>
</html>

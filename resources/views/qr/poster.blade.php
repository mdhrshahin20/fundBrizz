<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Donate to {{ $title }} · {{ $orgName }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f3f4f6;
            color: #111827;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 32px 20px 60px;
        }
        .toolbar {
            width: 100%;
            max-width: 600px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 20px;
        }
        .btn {
            appearance: none; border: 0; cursor: pointer;
            background: {{ $color }}; color: #fff;
            font-weight: 600; font-size: 14px;
            padding: 10px 18px; border-radius: 999px;
        }
        .btn.secondary { background: #e5e7eb; color: #111827; }
        .poster {
            width: 100%;
            max-width: 600px;
            background: #fff;
            border-radius: 24px;
            border: 1px solid #e5e7eb;
            padding: 56px 48px;
            text-align: center;
        }
        .logo { max-height: 56px; margin: 0 auto 24px; display: block; }
        .org { font-size: 15px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: {{ $color }}; }
        h1 { font-size: 34px; line-height: 1.15; margin: 12px 0 8px; }
        .summary { font-size: 16px; color: #6b7280; margin-bottom: 32px; max-width: 44ch; margin-left: auto; margin-right: auto; }
        .qr {
            width: 340px; height: 340px;
            margin: 0 auto 24px;
            padding: 20px;
            background: #fff;
            border: 4px solid {{ $color }};
            border-radius: 20px;
        }
        .qr svg { width: 100%; height: 100%; display: block; }
        .cta { font-size: 22px; font-weight: 700; }
        .url { margin-top: 8px; font-size: 15px; color: #6b7280; word-break: break-all; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .poster { border: 0; border-radius: 0; max-width: 100%; padding: 40px; }
            @page { margin: 16mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn secondary" onclick="window.close()">Close</button>
        <button type="button" class="btn" onclick="window.print()">Print</button>
    </div>

    <div class="poster">
        @if ($logoUrl)
            <img class="logo" src="{{ $logoUrl }}" alt="{{ $orgName }}">
        @else
            <div class="org">{{ $orgName }}</div>
        @endif

        <h1>{{ $title }}</h1>
        @if ($summary)
            <p class="summary">{{ \Illuminate\Support\Str::limit($summary, 140) }}</p>
        @endif

        <div class="qr">{!! $qrSvg !!}</div>

        <div class="cta">Scan to donate</div>
        <div class="url">{{ $displayUrl }}</div>
    </div>
</body>
</html>

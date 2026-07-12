<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'Helvetica', 'Arial', sans-serif; color: #1f2937; }
        .frame { border: 14px solid {{ $brand }}; padding: 56px 64px; text-align: center; height: 100%; }
        .inner { border: 1px solid #e5e7eb; padding: 48px 40px; }
        .org { font-size: 15px; letter-spacing: 2px; text-transform: uppercase; color: #6b7280; }
        .logo { max-height: 48px; margin-bottom: 16px; }
        .title { font-size: 40px; font-weight: 700; margin: 24px 0 8px; color: {{ $brand }}; }
        .subtitle { font-size: 15px; color: #6b7280; margin-bottom: 40px; }
        .presented { font-size: 14px; color: #6b7280; }
        .name { font-size: 34px; font-weight: 700; margin: 12px 0 28px; border-bottom: 2px solid #e5e7eb; display: inline-block; padding: 0 40px 8px; }
        .body { font-size: 16px; line-height: 1.7; color: #374151; max-width: 520px; margin: 0 auto; }
        .hours { color: {{ $brand }}; font-weight: 700; }
        .footer { margin-top: 48px; font-size: 13px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="inner">
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ $organization }}" class="logo">
            @endif
            <div class="org">{{ $organization }}</div>

            <div class="title">Certificate of Appreciation</div>
            <div class="subtitle">In recognition of dedicated volunteer service</div>

            <div class="presented">This certificate is proudly presented to</div>
            <div class="name">{{ $name }}</div>

            <div class="body">
                with heartfelt thanks for contributing
                <span class="hours">{{ $hours }} hours</span>
                of volunteer time in support of {{ $organization }} and the communities we serve.
            </div>

            <div class="footer">Issued {{ $issuedAt }} · {{ $organization }}</div>
        </div>
    </div>
</body>
</html>

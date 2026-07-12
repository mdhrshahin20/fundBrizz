<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scan to donate — {{ $orgName }}</title>
    <style>
        :root { --brand: {{ $brand }}; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { background: transparent; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a; -webkit-font-smoothing: antialiased;
        }
        .card {
            max-width: 300px; margin: 0 auto; background: #fff; text-align: center;
            border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .title { font-size: 15px; font-weight: 700; margin-bottom: 4px; }
        .org { font-size: 12px; color: #64748b; margin-bottom: 14px; }
        .qr {
            width: 200px; height: 200px; margin: 0 auto; padding: 10px;
            border: 1px solid #e2e8f0; border-radius: 12px;
        }
        .qr svg { width: 100%; height: 100%; display: block; }
        .hint { margin-top: 12px; font-size: 12px; font-weight: 600; color: var(--brand); }
    </style>
</head>
<body>
    <div class="card" id="card">
        <div class="title">{{ $campaign->title }}</div>
        <div class="org">{{ $orgName }}</div>
        <div class="qr">{!! $qrSvg !!}</div>
        <div class="hint">Scan to donate</div>
    </div>

    <script>
        (function () {
            function postHeight() {
                var h = document.getElementById('card').offsetHeight + 4;
                if (window.parent !== window) {
                    window.parent.postMessage({ type: 'fundraise-embed-height', height: h }, '*');
                }
            }
            window.addEventListener('load', postHeight);
            setTimeout(postHeight, 300);
        })();
    </script>
</body>
</html>

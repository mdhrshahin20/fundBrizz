<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaign->title }} — {{ $orgName }}</title>
    <style>
        :root { --brand: {{ $brand }}; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { background: transparent; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a; -webkit-font-smoothing: antialiased;
        }
        .card {
            max-width: 460px; margin: 0 auto; background: #fff;
            border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .title { font-size: 14px; font-weight: 600; color: #334155; margin-bottom: 12px; }
        .stats { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 8px; }
        .raised { font-size: 22px; font-weight: 800; letter-spacing: -.01em; }
        .goal { font-size: 12px; color: #64748b; }
        .track { height: 10px; background: #f1f5f9; border-radius: 999px; overflow: hidden; }
        .fill { height: 100%; width: 0; background: var(--brand); border-radius: 999px; transition: width .8s ease; }
        .meta { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; }
        .supporters { font-size: 12px; color: #64748b; }
        .donate {
            text-decoration: none; background: var(--brand); color: #fff; font-weight: 600; font-size: 13px;
            padding: 8px 16px; border-radius: 999px;
        }
        .donate:hover { filter: brightness(.95); }
    </style>
</head>
<body>
    <div class="card" id="card">
        <div class="title">{{ $campaign->title }}</div>
        <div class="stats">
            <span class="raised" id="raised">{{ $money($raised) }}</span>
            @if ($goal > 0)
                <span class="goal">of <span id="goal">{{ $money($goal) }}</span> · <span id="percent">{{ $percent }}</span>%</span>
            @endif
        </div>
        <div class="track"><div class="fill" id="fill" style="width: {{ $goal > 0 ? $percent : 100 }}%"></div></div>
        <div class="meta">
            <span class="supporters"><span id="supporters">{{ $supporters }}</span> supporter{{ $supporters === 1 ? '' : 's' }}</span>
            <a class="donate" href="{{ $donateUrl }}" target="_blank" rel="noopener">Donate</a>
        </div>
    </div>

    <script>
        (function () {
            var STATS = @json($statsUrl, JSON_UNESCAPED_SLASHES);
            var hasGoal = {{ $goal > 0 ? 'true' : 'false' }};

            function postHeight() {
                var h = document.getElementById('card').offsetHeight + 4;
                if (window.parent !== window) {
                    window.parent.postMessage({ type: 'fundraise-embed-height', height: h }, '*');
                }
            }

            function refresh() {
                fetch(STATS, { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (d) {
                    document.getElementById('raised').textContent = d.raised_formatted || document.getElementById('raised').textContent;
                    if (hasGoal) {
                        var fill = document.getElementById('fill');
                        if (fill) fill.style.width = d.percent + '%';
                        var pct = document.getElementById('percent');
                        if (pct) pct.textContent = d.percent;
                    } else {
                        document.getElementById('fill').style.width = '100%';
                    }
                    var sup = document.getElementById('supporters');
                    if (sup) sup.textContent = d.supporters;
                }).catch(function () {});
            }

            window.addEventListener('load', postHeight);
            window.addEventListener('resize', postHeight);
            setTimeout(postHeight, 300);
            setInterval(refresh, 15000);
        })();
    </script>
</body>
</html>

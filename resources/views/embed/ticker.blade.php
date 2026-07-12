<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recent supporters — {{ $orgName }}</title>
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
            border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        .label { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; }
        .donate { text-decoration: none; color: var(--brand); font-weight: 700; font-size: 12px; }
        .feed { position: relative; height: 64px; overflow: hidden; }
        .row {
            position: absolute; inset: 0; display: flex; align-items: center; gap: 12px;
            opacity: 0; transform: translateY(8px); transition: opacity .4s ease, transform .4s ease;
        }
        .row.show { opacity: 1; transform: translateY(0); }
        .avatar {
            flex: 0 0 auto; width: 40px; height: 40px; border-radius: 999px; display: flex;
            align-items: center; justify-content: center; font-weight: 700; color: #fff;
            background: var(--brand);
        }
        .who { font-weight: 600; font-size: 15px; }
        .sub { font-size: 12px; color: #64748b; }
        .amt { margin-left: auto; font-weight: 700; font-size: 15px; }
        .empty { font-size: 13px; color: #64748b; padding: 14px 0; }
    </style>
</head>
<body>
    <div class="card" id="card">
        <div class="head">
            <span class="label">Recent supporters</span>
            <a class="donate" href="{{ $donateUrl }}" target="_blank" rel="noopener">Donate →</a>
        </div>
        <div class="feed" id="feed">
            @if (count($recent) === 0)
                <div class="empty">Be the first to support {{ $campaign->title }}.</div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            var STATS = @json($statsUrl, JSON_UNESCAPED_SLASHES);
            var initial = @json($recent);
            var money = @json(collect($recent)->map(fn ($d) => $money($d['amount']))->all());
            var items = initial.map(function (d, i) { return { name: d.name, amount: money[i], when: d.when }; });
            var idx = 0, feed = document.getElementById('feed');

            function initials(name) {
                if (!name) return '★';
                return name.trim().charAt(0).toUpperCase();
            }

            function render(item) {
                if (!item) return;
                feed.querySelectorAll('.row').forEach(function (r) { r.classList.remove('show'); setTimeout(function () { r.remove(); }, 400); });
                var row = document.createElement('div');
                row.className = 'row';
                row.innerHTML = '<span class="avatar">' + initials(item.name) + '</span>'
                    + '<span><span class="who">' + (item.name || 'Anonymous') + '</span>'
                    + '<span class="sub"> gave' + (item.when ? ' · ' + item.when : '') + '</span></span>'
                    + '<span class="amt">' + item.amount + '</span>';
                feed.appendChild(row);
                requestAnimationFrame(function () { row.classList.add('show'); });
            }

            function rotate() {
                if (!items.length) return;
                render(items[idx % items.length]);
                idx++;
            }

            function postHeight() {
                var h = document.getElementById('card').offsetHeight + 4;
                if (window.parent !== window) {
                    window.parent.postMessage({ type: 'fundraise-embed-height', height: h }, '*');
                }
            }

            function refresh() {
                fetch(STATS, { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (d) {
                    if (Array.isArray(d.recent)) {
                        items = d.recent.map(function (x) { return { name: x.name, amount: x.amount, when: x.when }; });
                    }
                }).catch(function () {});
            }

            if (items.length) { rotate(); setInterval(rotate, 3500); }
            setInterval(refresh, 20000);
            window.addEventListener('load', postHeight);
            setTimeout(postHeight, 300);
        })();
    </script>
</body>
</html>

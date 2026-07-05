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
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            max-width: 420px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .accent { height: 6px; background: var(--brand); }
        .body { padding: 20px; }
        .org { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .logo {
            width: 36px; height: 36px; border-radius: 8px; object-fit: cover;
            display: flex; align-items: center; justify-content: center;
            background: var(--brand); color: #fff; font-weight: 700; font-size: 15px;
        }
        .org-name { font-size: 13px; color: #64748b; }
        h1 { font-size: 18px; line-height: 1.3; font-weight: 700; margin-bottom: 14px; }
        .summary { font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 16px; }
        .stats { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 6px; }
        .raised { font-size: 20px; font-weight: 700; }
        .goal { font-size: 12px; color: #64748b; }
        .track { height: 8px; background: #f1f5f9; border-radius: 999px; overflow: hidden; margin-bottom: 16px; }
        .fill { height: 100%; background: var(--brand); border-radius: 999px; transition: width .6s ease; }
        .presets { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 14px; }
        .preset {
            appearance: none; cursor: pointer; font: inherit; font-weight: 600; font-size: 14px;
            padding: 9px 0; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #0f172a;
            transition: all .12s ease;
        }
        .preset:hover { border-color: var(--brand); }
        .preset.active { border-color: var(--brand); color: var(--brand); background: color-mix(in srgb, var(--brand) 8%, #fff); }
        .donate {
            display: block; text-align: center; text-decoration: none; cursor: pointer;
            background: var(--brand); color: #fff; font-weight: 600; font-size: 15px;
            padding: 12px; border-radius: 10px; border: 0; width: 100%;
        }
        .donate:hover { filter: brightness(.95); }
        .ended {
            display: block; text-align: center; background: #f1f5f9; color: #64748b;
            font-weight: 600; font-size: 14px; padding: 12px; border-radius: 10px;
        }
        .footer { margin-top: 12px; text-align: center; font-size: 11px; color: #94a3b8; }
        .footer a { color: inherit; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card" id="card">
        <div class="accent"></div>
        <div class="body">
            <div class="org">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="logo">
                @else
                    <span class="logo">{{ strtoupper(substr($orgName, 0, 1)) }}</span>
                @endif
                <span class="org-name">{{ $orgName }}</span>
            </div>

            <h1>{{ $campaign->title }}</h1>

            @if ($campaign->summary)
                <p class="summary">{{ \Illuminate\Support\Str::limit($campaign->summary, 120) }}</p>
            @endif

            <div class="stats">
                <span class="raised">{{ $money($raised) }}</span>
                @if ($goal > 0)
                    <span class="goal">of {{ $money($goal) }} · {{ $percent }}%</span>
                @endif
            </div>
            <div class="track">
                <div class="fill" style="width: {{ $goal > 0 ? $percent : 100 }}%"></div>
            </div>

            @if ($accepts)
                <div class="presets" id="presets">
                    @foreach ($presets as $cents)
                        <button type="button" class="preset" data-amount="{{ (int) ($cents / 100) }}">
                            {{ $money($cents) }}
                        </button>
                    @endforeach
                </div>
                <a class="donate" id="donate" href="{{ $donateUrl }}" target="_blank" rel="noopener">
                    Donate now
                </a>
            @else
                <span class="ended">This campaign is not currently accepting donations.</span>
            @endif

            <div class="footer">
                <a href="{{ $donateUrl }}" target="_blank" rel="noopener">Powered by {{ $orgName }}</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var base = @json($donateUrl);
            var donate = document.getElementById('donate');
            var presets = document.getElementById('presets');
            var selected = null;

            if (presets) {
                presets.addEventListener('click', function (e) {
                    var btn = e.target.closest('.preset');
                    if (!btn) return;
                    var wasActive = btn.classList.contains('active');
                    presets.querySelectorAll('.preset').forEach(function (b) { b.classList.remove('active'); });
                    if (wasActive) {
                        selected = null;
                    } else {
                        btn.classList.add('active');
                        selected = btn.getAttribute('data-amount');
                    }
                    if (donate) {
                        donate.href = selected ? base + '?amount=' + selected : base;
                    }
                });
            }

            // Report our rendered height to the parent so the embed iframe can size itself.
            function postHeight() {
                var h = document.getElementById('card').offsetHeight + 4;
                if (window.parent !== window) {
                    window.parent.postMessage({ type: 'fundraise-embed-height', height: h }, '*');
                }
            }
            window.addEventListener('load', postHeight);
            window.addEventListener('resize', postHeight);
            setTimeout(postHeight, 300);
        })();
    </script>
</body>
</html>

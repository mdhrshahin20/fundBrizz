<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offline · {{ $name }}</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f7f7f8;
            color: #111827;
            padding: 24px;
        }
        @media (prefers-color-scheme: dark) {
            body { background: #0a0a0a; color: #f3f4f6; }
            .card { background: #171717 !important; border-color: #262626 !important; }
        }
        .card {
            max-width: 360px;
            width: 100%;
            text-align: center;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 40px 28px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.06);
        }
        .badge {
            width: 56px; height: 56px;
            margin: 0 auto 20px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            background: {{ $color }};
            color: #fff;
        }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { font-size: 14px; line-height: 1.5; margin: 0 0 20px; opacity: 0.7; }
        button {
            appearance: none; border: 0; cursor: pointer;
            background: {{ $color }};
            color: #fff; font-weight: 600; font-size: 14px;
            padding: 10px 20px; border-radius: 999px;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 1l22 22"/><path d="M16.72 11.06A10.94 10.94 0 0119 12.55"/><path d="M5 12.55a10.94 10.94 0 015.17-2.39"/><path d="M10.71 5.05A16 16 0 0122.58 9"/><path d="M1.42 9a15.91 15.91 0 014.7-2.88"/><path d="M8.53 16.11a6 6 0 016.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>
            </svg>
        </div>
        <h1>You're offline</h1>
        <p>{{ $name }} needs a connection to load this page. Check your network and try again.</p>
        <button type="button" onclick="location.reload()">Try again</button>
    </div>
</body>
</html>

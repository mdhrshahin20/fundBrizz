<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $platform }} — Under maintenance</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc; color: #0f172a; }
        .box { max-width: 28rem; padding: 2.5rem; text-align: center; }
        .dot { width: 44px; height: 44px; border-radius: 12px; background: #10b981; margin: 0 auto 1.25rem; }
        h1 { font-size: 1.5rem; margin: 0 0 .5rem; }
        p { color: #64748b; line-height: 1.6; margin: 0; }
    </style>
</head>
<body>
    <div class="box">
        <div class="dot"></div>
        <h1>We’ll be right back</h1>
        <p>{{ $platform }} is undergoing scheduled maintenance. Please check back in a few minutes — your data is safe.</p>
    </div>
</body>
</html>

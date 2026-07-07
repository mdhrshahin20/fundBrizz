<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New comment awaiting review</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
    <div style="max-width:520px;margin:0 auto;padding:32px 16px;">
        <div style="background:#ffffff;border-radius:16px;padding:32px;">
            <div style="height:6px;width:48px;background:#10b981;border-radius:999px;margin-bottom:24px;"></div>
            <h1 style="font-size:20px;margin:0 0 12px;">A comment needs review</h1>
            <p style="font-size:15px;line-height:1.6;color:#3f3f46;margin:0 0 16px;">
                <strong>{{ $author }}</strong> commented on
                <strong>{{ $post_title }}</strong>.
            </p>
            <blockquote style="margin:0 0 24px;padding:12px 16px;background:#f4f4f5;border-left:3px solid #10b981;border-radius:0 8px 8px 0;font-size:14px;line-height:1.6;color:#3f3f46;">
                {{ $excerpt }}
            </blockquote>
            <a href="{{ $moderate_url }}" style="display:inline-block;background:#10b981;color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:12px 20px;border-radius:10px;">
                Review comment
            </a>
        </div>
        <p style="text-align:center;font-size:12px;color:#a1a1aa;margin-top:16px;">
            You're receiving this because you moderate the blog.
        </p>
    </div>
</body>
</html>

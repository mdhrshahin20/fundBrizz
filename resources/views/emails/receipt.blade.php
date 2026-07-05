<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"></head>
<body style="font-family: sans-serif; color: #111827; line-height: 1.5;">
    <p>Hi {{ $donor ?? 'there' }},</p>
    <p>
        Thank you for your generous gift of <strong>{{ $amount }}</strong>
        @if($campaign) to <strong>{{ $campaign }}</strong>@endif.
    </p>
    <p>Your tax receipt ({{ $reference }}) is attached to this email for your records.</p>
    <p>With gratitude,<br>{{ $tenantName }}</p>
</body>
</html>

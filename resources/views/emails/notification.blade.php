<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family: -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                    {{-- Header: email-header image if set, else a branded colour bar with the logo/name --}}
                    @if (! empty($branding['email_header_url']))
                        <tr><td><img src="{{ $branding['email_header_url'] }}" alt="{{ $organization }}" style="display:block; width:100%; height:auto;"></td></tr>
                    @else
                        <tr>
                            <td style="background:{{ $branding['primary_color'] ?? '#10b981' }}; padding:24px 32px;">
                                @if (! empty($branding['logo_url']))
                                    <img src="{{ $branding['logo_url'] }}" alt="{{ $organization }}" style="max-height:40px; display:block;">
                                @else
                                    <span style="color:#ffffff; font-size:18px; font-weight:700;">{{ $organization }}</span>
                                @endif
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td style="padding:32px;">
                            <div style="color:#111827; font-size:15px; line-height:1.6;">
                                {!! nl2br(e($bodyText)) !!}
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:20px 32px; border-top:1px solid #e5e7eb; color:#9ca3af; font-size:12px;">
                            Sent by {{ $organization }}
                            @if (! empty($whiteLabel['support_email']))
                                · <a href="mailto:{{ $whiteLabel['support_email'] }}" style="color:#9ca3af; text-decoration:underline;">{{ $whiteLabel['support_email'] }}</a>
                            @endif
                            @if (! empty($whiteLabel['footer_note']))
                                <br>{{ $whiteLabel['footer_note'] }}
                            @endif
                            @if (! empty($unsubscribeUrl))
                                <br><a href="{{ $unsubscribeUrl }}" style="color:#9ca3af; text-decoration:underline;">Unsubscribe from these emails</a>
                            @endif
                            @if (! empty($whiteLabel['show_platform_credit']) && ! empty($whiteLabel['platform_name']))
                                <br><span style="color:#c4c8cf;">Powered by <a href="{{ $whiteLabel['platform_url'] ?? '#' }}" style="color:#c4c8cf; text-decoration:underline;">{{ $whiteLabel['platform_name'] }}</a></span>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

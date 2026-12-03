<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Models\Setting::siteName())</title>
</head>
<body style="margin:0;padding:0;background:#f1ede8;font-family:Arial,Helvetica,sans-serif;color:#1d1c1f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1ede8;padding:24px 12px;">
<tr><td align="center">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">
        <tr>
            <td style="background:#1d1c1f;border-radius:12px 12px 0 0;padding:22px 28px;">
                @php
                    $nameParts = preg_split('/\s+/u', trim(\App\Models\Setting::siteName()), 2);
                    $mailInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : ''));
                @endphp
                <span style="display:inline-block;width:40px;height:40px;line-height:34px;text-align:center;border-radius:8px;background:#1d1c1f;border:2px solid #b8553a;color:#f7f5f2;font-family:Georgia,serif;font-weight:bold;font-size:16px;letter-spacing:1px;vertical-align:middle;margin-right:10px;">{{ $mailInitials }}</span><span style="vertical-align:middle;font-size:24px;font-weight:bold;color:#ffffff;letter-spacing:3px;text-transform:uppercase;">{{ $nameParts[0] }}@if(!empty($nameParts[1]))<span style="color:#e39a80;"> {{ $nameParts[1] }}</span>@endif</span>
                <div style="font-size:13px;color:#c9c3bb;margin-top:4px;">{{ \App\Models\Setting::tagline() }}</div>
            </td>
        </tr>
        <tr>
            <td style="background:#ffffff;padding:28px;border-left:1px solid #e7e2db;border-right:1px solid #e7e2db;font-size:15px;line-height:1.55;">
                @yield('content')
            </td>
        </tr>
        <tr>
            <td style="background:#f7f5f2;border:1px solid #e7e2db;border-top:0;border-radius:0 0 12px 12px;padding:18px 28px;font-size:13px;color:#77716b;">
                @php
                    $shopPhones = \App\Models\Setting::phones();
                    $shopEmail = \App\Models\Setting::get('email');
                @endphp
                {{ __('mail.questions') }}
                @foreach($shopPhones as $shopPhone) <a href="tel:{{ preg_replace('/[^\d+]/', '', $shopPhone) }}" style="color:#1d1c1f;font-weight:bold;text-decoration:none;">{{ $shopPhone }}</a>@if(!$loop->last) · @endif @endforeach
                @if($shopEmail) · <a href="mailto:{{ $shopEmail }}" style="color:#1d1c1f;">{{ $shopEmail }}</a>@endif
                <br><a href="{{ url('/') }}" style="color:#1d1c1f;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
            </td>
        </tr>
    </table>
</td></tr>
</table>
</body>
</html>

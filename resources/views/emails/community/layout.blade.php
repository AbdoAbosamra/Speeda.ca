{{--
    Community Requests emails, in the reader's language.
    $footer          why they got it
    $unsubscribeUrl  optional opt-out link
--}}
@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
</head>
<body style="margin:0;padding:0;background:#F0F4FA;">
<div style="padding:32px 16px;background:#F0F4FA;font-family:-apple-system,'Segoe UI',Tahoma,Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;text-align:{{ $rtl ? 'right' : 'left' }};">
        <div style="background:#0F1F3D;padding:22px 32px;">
            <a href="{{ config('app.url') }}" style="color:#ffffff;font-size:24px;font-weight:800;text-decoration:none;">Speeda<span style="color:#F59E0B;">.</span></a>
        </div>
        <div style="padding:32px;font-size:16px;line-height:1.7;color:#374151;">
            @yield('content')
        </div>
        <div style="padding:18px 32px;background:#F8FAFC;border-top:1px solid #E2E8F0;font-size:12px;line-height:1.6;color:#64748B;">
            @yield('footer')<br>
            SPEEDA{{ config('owner.postal_address') ? ' · ' . config('owner.postal_address') : '' }}
            @if(! empty($unsubscribeUrl))
                <br><a href="{{ $unsubscribeUrl }}" style="color:#64748B;">{{ __('requests.mail_unsubscribe') }}</a>
            @endif
        </div>
    </div>
</div>
</body>
</html>

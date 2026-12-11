@extends('emails.community.layout')

@section('content')
    <p style="margin:0 0 8px;font-weight:700;font-size:18px;color:#0F1F3D;">{{ __('requests.mail_code_title') }}</p>
    <p style="margin:0 0 20px;">{{ __('requests.mail_code_text') }}</p>
    <p dir="ltr" style="margin:0 0 20px;padding:18px;background:#EFF6FF;border-radius:12px;text-align:center;font-size:34px;font-weight:800;letter-spacing:10px;color:#1D4ED8;">{{ $code }}</p>
@endsection

@section('footer', __('requests.mail_code_ignore'))

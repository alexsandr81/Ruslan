@extends('emails.layout')

@section('title', __('shop.reset_mail_subject'))

@section('content')
<h1 style="margin:0 0 10px;font-size:22px;color:#1d1c1f;">{{ __('shop.reset_mail_subject') }}</h1>
<p style="margin:0 0 4px;">{{ __('shop.reset_mail_greeting') }}</p>
<p style="margin:0;">{{ __('shop.reset_mail_line1') }}</p>

@include('emails.partials.button', ['url' => $url, 'label' => __('shop.reset_mail_action')])

<p style="margin:0;color:#77716b;font-size:13px;">{{ __('shop.reset_mail_expire', ['minutes' => $minutes]) }} {{ __('shop.reset_mail_ignore') }}</p>
<p style="margin:14px 0 0;color:#77716b;font-size:12px;word-break:break-all;">{{ __('mail.link_fallback') }}<br><a href="{{ $url }}" style="color:#1d1c1f;">{{ $url }}</a></p>
@endsection

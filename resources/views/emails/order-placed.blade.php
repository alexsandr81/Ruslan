@extends('emails.layout')

@section('title', __('mail.order_placed_subject', ['number' => $order->number]))

@section('content')
<h1 style="margin:0 0 6px;font-size:22px;color:#1d1c1f;">{{ __('mail.order_placed_title') }}</h1>
<p style="margin:0 0 4px;">{{ __('mail.hello', ['name' => $order->name]) }}</p>
<p style="margin:0;">{{ __('mail.order_placed_text') }}</p>

<div style="margin:18px 0 4px;padding:12px 16px;background:#f7f5f2;border:1px solid #e7e2db;border-radius:10px;">
    <span style="color:#77716b;">{{ __('shop.order_number') }}:</span>
    <strong style="font-size:18px;color:#1d1c1f;">№ {{ $order->number }}</strong>
</div>

@include('emails.partials.items')

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
    <tr>
        <td style="padding:4px 0;color:#77716b;width:130px;">{{ __('mail.delivery') }}</td>
        <td style="padding:4px 0;">{{ __('shop.delivery_types.' . $order->delivery) }}@if($order->address), {{ $order->address }}@endif</td>
    </tr>
    <tr>
        <td style="padding:4px 0;color:#77716b;">{{ __('mail.payment') }}</td>
        <td style="padding:4px 0;">{{ __('shop.payment_types.' . $order->payment) }}</td>
    </tr>
    <tr>
        <td style="padding:4px 0;color:#77716b;">{{ __('mail.recipient') }}</td>
        <td style="padding:4px 0;">{{ $order->name }}, {{ $order->phone }}</td>
    </tr>
    @if($order->comment)
    <tr>
        <td style="padding:4px 0;color:#77716b;vertical-align:top;">{{ __('mail.comment') }}</td>
        <td style="padding:4px 0;">{!! nl2br(e($order->comment)) !!}</td>
    </tr>
    @endif
</table>

@if($order->payment === 'card')
    <p style="margin:16px 0 0;padding:12px 16px;background:#fbefe9;border:1px solid #ecd2c7;border-radius:10px;font-size:14px;">💳 {{ __('mail.card_note') }}</p>
@endif

@if($order->user_id)
    @include('emails.partials.button', ['url' => route('account'), 'label' => __('mail.my_orders')])
@endif
@endsection

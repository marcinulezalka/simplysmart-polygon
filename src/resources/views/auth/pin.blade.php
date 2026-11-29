@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', $zone->signInText('pin_title'))
@section('heading-hidden', '1')
@section('error-fields', 'pin')

@section('panel')
    <form method="POST" action="{{ route($zone->routeName('auth.pin.store')) }}">
        @csrf
        <x-polygon::sign-in.pin-field id="pin" name="pin" :label="$zone->signInText('pin')" autocomplete="current-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-polygon::sign-in.submit>{{ $zone->signInText('pin_submit') }}</x-polygon::sign-in.submit>
    </form>
    <a class="pg-sign-in__link" href="{{ route($zone->routeName('auth.forgot-pin')) }}">{{ $zone->signInText('forgot_pin_link') }}</a>
@endsection

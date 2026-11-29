@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', $zone->signInText('pin_setup_title'))
@section('intro', $zone->signInText('pin_setup_intro', ['min' => $pinLength->min, 'max' => $pinLength->max]))
@section('error-fields', 'pin,pin_confirmation')

@section('panel')
    <form method="POST" action="{{ route($zone->routeName('auth.pin-setup.store')) }}">
        @csrf
        <x-polygon::sign-in.pin-field id="pin" name="pin" :label="$zone->signInText('pin')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-polygon::sign-in.pin-field id="pin_confirmation" name="pin_confirmation" :label="$zone->signInText('pin_confirmation')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
        <x-polygon::sign-in.submit>{{ $zone->signInText('pin_setup_submit') }}</x-polygon::sign-in.submit>
    </form>
@endsection

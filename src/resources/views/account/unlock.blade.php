@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', text('account.screen_lock.title'))
@section('heading-hidden', '1')
@section('error-fields', 'pin')

@section('panel')
    <form method="POST" action="{{ route($zone->routeName('account.unlock.store')) }}">
        @csrf
        <x-polygon::sign-in.pin-field id="pin" name="pin" :label="text('account.screen_lock.pin')" autocomplete="current-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-polygon::sign-in.submit>{{ text('account.screen_lock.submit') }}</x-polygon::sign-in.submit>
    </form>
    <form action="{{ route($zone->routeName('auth.logout')) }}" method="POST">
        @csrf
        <button class="pg-sign-in__link" type="submit">{{ text('account.screen_lock.sign_out') }}</button>
    </form>
@endsection

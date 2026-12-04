@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', $zone->signInText('title'))
@section('error-fields', 'email')

@section('panel')
    <form method="POST" action="{{ route($zone->routeName('auth.login.store')) }}">
        @csrf
        <x-polygon::honeypot />
        <x-polygon::sign-in.field id="email" name="email" type="email" :label="$zone->signInText('email')" :value="old('email')" autocomplete="username" required autofocus>
            <x-slot:icon>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('mail') !!}</x-slot:icon>
        </x-polygon::sign-in.field>
        <x-polygon::sign-in.submit>{{ $zone->signInText('submit') }}</x-polygon::sign-in.submit>
    </form>
@endsection

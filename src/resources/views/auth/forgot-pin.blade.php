@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', $zone->signInText('forgot_pin.title'))
@section('heading-hidden', '1')
@section('error-fields', $codePending ? 'code' : 'email')

@section('panel')
    @if ($codePending)
        <form method="POST" action="{{ route($zone->routeName('auth.forgot-pin.reset')) }}">
            @csrf
            <x-polygon::sign-in.field id="code" name="code" :label="$zone->signInText('code')" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $codeLength }}" pattern="[0-9]*" required autofocus />
            <x-polygon::sign-in.submit>{{ $zone->signInText('forgot_pin.recovery.reset') }}</x-polygon::sign-in.submit>
        </form>
    @else
        <form method="POST" action="{{ route($zone->routeName('auth.forgot-pin.code')) }}">
            @csrf
            <x-polygon::sign-in.field id="email" name="email" type="email" :label="$zone->signInText('forgot_pin.recovery.email')" :value="old('email')" autocomplete="username" required autofocus>
                <x-slot:icon>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('mail') !!}</x-slot:icon>
            </x-polygon::sign-in.field>
            <x-polygon::sign-in.submit>{{ $zone->signInText('forgot_pin.recovery.send') }}</x-polygon::sign-in.submit>
        </form>
    @endif
    <div class="pg-sign-in__links pg-sign-in__links--center">
        @if ($codePending)
            <form method="POST" action="{{ route($zone->routeName('auth.forgot-pin.cancel')) }}">
                @csrf
                @method('DELETE')
                <button class="pg-sign-in__link" type="submit">{{ $zone->signInText('forgot_pin.recovery.other_address') }}</button>
            </form>
        @endif
        <a class="pg-sign-in__link" href="{{ route($zone->routeName('auth.login')) }}">{{ $zone->signInText('forgot_pin.back') }}</a>
    </div>
@endsection

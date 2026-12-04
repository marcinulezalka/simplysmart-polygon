@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', $zone->signInText('code_title'))
@section('intro', $zone->signInText('code_intro', ['email' => $email, 'length' => $codeLength, 'minutes' => $validForMinutes]))
@section('error-fields', 'code')

@section('panel')
    <form method="POST" action="{{ route($zone->routeName('auth.code.store')) }}">
        @csrf
        <x-polygon::sign-in.field id="code" name="code" :label="$zone->signInText('code')" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $codeLength }}" pattern="[0-9]*" required autofocus />
        @if ($rememberDeviceDays !== null)
            <label class="pg-check">
                <input class="pg-checkbox" type="checkbox" id="remember_device" name="remember_device" value="1" @checked(old('remember_device'))>
                {{ $zone->signInText('remember_device', ['days' => $rememberDeviceDays]) }}
            </label>
        @endif
        <x-polygon::sign-in.submit>{{ $zone->signInText('continue') }}</x-polygon::sign-in.submit>
    </form>
    <div class="pg-sign-in__links">
        <form method="POST" action="{{ route($zone->routeName('auth.code.resend')) }}">
            @csrf
            <button class="pg-sign-in__link" type="submit" @disabled($resendIn > 0)>{{ $zone->signInText('resend') }}</button>
        </form>
        <a class="pg-sign-in__link" href="{{ route($zone->routeName('auth.login')) }}">{{ $zone->signInText('change_email') }}</a>
    </div>
@endsection

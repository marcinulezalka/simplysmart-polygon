@extends('polygon::layouts.sign-in')

@section('brand')<x-polygon::brand-logo />@endsection
@section('title', text('account.security_title'))

@section('panel')
    @if (Route::has($zone->routeName('dashboard')))
        <p class="pg-sign-in__links"><a class="pg-sign-in__link" href="{{ route($zone->routeName('dashboard')) }}"><x-polygon::icon name="home" />{{ text('account.back_to_app') }}</a></p>
    @endif
    <section>
        <h2>{{ text('account.pin_title') }}</h2>
        @if ($account->hasPin())
            <p>{{ text('account.pin_intro', ['min' => $pinLength->min, 'max' => $pinLength->max]) }}</p>
            <form method="POST" action="{{ route($zone->routeName('account.pin.code')) }}">
                @csrf
                <x-polygon::sign-in.pin-field id="pin_code_current_pin" name="current_pin" :label="text('account.current_pin')" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <x-polygon::sign-in.submit>{{ text('account.send_code') }}</x-polygon::sign-in.submit>
            </form>
            <form method="POST" action="{{ route($zone->routeName('account.pin.update')) }}">
                @csrf
                @method('PUT')
                <x-polygon::sign-in.pin-field id="pin_update_current_pin" name="current_pin" :label="text('account.current_pin')" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <x-polygon::sign-in.field id="pin_update_code" name="code" :label="$zone->signInText('code')" inputmode="numeric" pattern="[0-9]*" maxlength="{{ $codeLength }}" required />
                <x-polygon::sign-in.pin-field id="pin_update_pin" name="pin" :label="text('account.new_pin')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <x-polygon::sign-in.pin-field id="pin_update_pin_confirmation" name="pin_confirmation" :label="$zone->signInText('pin_confirmation')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <x-polygon::sign-in.submit>{{ text('account.pin_title') }}</x-polygon::sign-in.submit>
            </form>
        @else
            <form method="POST" action="{{ route($zone->routeName('account.pin.define')) }}">
                @csrf
                <x-polygon::sign-in.pin-field id="pin_define_pin" name="pin" :label="text('account.new_pin')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required autofocus />
                <x-polygon::sign-in.pin-field id="pin_define_pin_confirmation" name="pin_confirmation" :label="$zone->signInText('pin_confirmation')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <x-polygon::sign-in.submit>{{ text('account.pin_title') }}</x-polygon::sign-in.submit>
            </form>
        @endif
    </section>

    @if ($account->hasPin())
        <section>
            <h2>{{ text('account.pin_reset_title') }}</h2>
            <p>{{ text('account.pin_reset_intro') }}</p>
            <form method="POST" action="{{ route($zone->routeName('account.pin.reset')) }}">
                @csrf
                @method('DELETE')
                <x-polygon::sign-in.pin-field id="pin_reset" name="reset_pin" :label="text('account.current_pin')" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <x-polygon::sign-in.submit>{{ text('account.pin_reset_confirm') }}</x-polygon::sign-in.submit>
            </form>
        </section>
    @endif

    <section>
        <h2>{{ text('account.recovery.title') }}</h2>
        @if ($recoveryEmail !== null)
            <p>{{ text('account.recovery.current') }}: {{ $recoveryEmail }}</p>
            <form method="POST" action="{{ route($zone->routeName('account.recovery-email.destroy')) }}">
                @csrf
                @method('DELETE')
                <button class="pg-sign-in__link" type="submit">{{ text('account.recovery.remove') }}</button>
            </form>
        @else
            <p>{{ text('account.recovery.none') }}</p>
        @endif

        @if ($pendingRecoveryEmail !== null)
            <p>{{ text('account.recovery.code_hint', ['email' => $pendingRecoveryEmail]) }}</p>
            <form method="POST" action="{{ route($zone->routeName('account.recovery-email.update')) }}">
                @csrf
                @method('PUT')
                <x-polygon::sign-in.field id="recovery_code" name="code" :label="$zone->signInText('code')" inputmode="numeric" pattern="[0-9]*" maxlength="{{ $codeLength }}" required />
                <x-polygon::sign-in.submit>{{ text('account.recovery.confirm') }}</x-polygon::sign-in.submit>
            </form>
        @else
            <form method="POST" action="{{ route($zone->routeName('account.recovery-email.code')) }}">
                @csrf
                <x-polygon::sign-in.field id="recovery_email" name="email" type="email" :label="text('account.recovery.new_email')" required />
                <x-polygon::sign-in.submit>{{ text('account.send_code') }}</x-polygon::sign-in.submit>
            </form>
        @endif
    </section>

    @if ($devices !== null)
        <section>
            <h2>{{ text('account.devices_title') }}</h2>
            @if ($devices === [])
                <p>{{ text('account.devices_empty') }}</p>
            @else
                <ul>
                    @foreach ($devices as $device)
                        <li>
                            {{ $device->name }}
                            @if ($device->selector === $currentSelector)
                                — {{ text('account.this_device') }}
                            @endif
                            @if ($device->lastUsedAt !== null)
                                — {{ text('account.device_last_used') }}: {{ local_date($device->lastUsedAt) }}
                            @endif
                            — {{ text('account.device_expires') }}: {{ local_date($device->expiresAt) }}
                            <form method="POST" action="{{ route($zone->routeName('account.devices.revoke'), $device->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-sign-in__link" type="submit">{{ text('account.device_revoke') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route($zone->routeName('account.devices.revoke-all')) }}">
                    @csrf
                    @method('DELETE')
                    <button class="pg-sign-in__link" type="submit">{{ text('account.devices_revoke_all') }}</button>
                </form>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ route($zone->routeName('account.security.sign-out-everywhere')) }}">
        @csrf
        @method('DELETE')
        <button class="pg-sign-in__link" type="submit">{{ text('account.sign_out_everywhere') }}</button>
    </form>
@endsection

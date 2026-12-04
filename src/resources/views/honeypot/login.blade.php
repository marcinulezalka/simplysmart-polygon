{{-- Fałszywe logowanie pod adresami pułapek (Http\Controllers\HoneypotController): ten sam layout M3 i pola co logowanie strefy,
formularz wraca na ten sam adres i zawsze kończy się błędem. Bez sesji, więc bez @csrf. $failed: bool, $email: ?string. --}}
@extends('polygon::layouts.sign-in')

@section('title', text('sign_in.title'))
@section('error-fields', 'email')

@section('panel')
    <form method="POST" action="{{ url()->current() }}">
        <x-polygon::sign-in.field id="email" name="email" type="email" :label="text('sign_in.email')" :value="$email" :error="$failed ? text('sign_in.failure') : null" autocomplete="username" required autofocus>
            <x-slot:icon>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('mail') !!}</x-slot:icon>
        </x-polygon::sign-in.field>
        <x-polygon::sign-in.submit>{{ text('sign_in.submit') }}</x-polygon::sign-in.submit>
    </form>
@endsection

{{-- Powiadomienie wsparcia o zapisie na starcie Polygon (Mail\PrelaunchSignUpMail), w layoucie maili polygon
(layouts/mail.layout, docs: resources/views/mail/layout.blade.php) — bez $mailZone, bo to nie mail strefy. --}}
@extends('polygon::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('prelaunch_signup.body', ['email' => $email]) }}</p>
    <p style="margin:0;">
        {{ text_email('prelaunch_signup.apps_label') }}
        {{ $apps === [] ? text_email('prelaunch_signup.apps_none') : implode(', ', $apps) }}
    </p>
@endsection

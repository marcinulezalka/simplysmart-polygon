{{-- Potwierdzenie zgłoszenia (ReportController::submitted): kod sprawy pokazany raz — sygnalista sprawdza nim stan
i informację zwrotną. $organization, $code. --}}
@extends('polygon::whistleblowing.layout')

@section('title', text('polygon::whistleblowing.submitted.title'))

@section('content')
    <div class="pg-legal__intro pg-body-large">
        <p>{{ text('polygon::whistleblowing.submitted.lead', ['organization' => $organization->name]) }}</p>
        <p class="pg-headline-medium"><code>{{ $code }}</code></p>
        <p><strong>{{ text('polygon::whistleblowing.submitted.keep') }}</strong></p>
        <p><a href="{{ route('polygon.whistleblowing.case') }}">{{ text('polygon::whistleblowing.form.have_code') }}</a></p>
    </div>
@endsection

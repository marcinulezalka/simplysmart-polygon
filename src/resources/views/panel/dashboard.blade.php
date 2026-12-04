{{-- Pulpit panelu zarządzania (Http\Controllers\Panel\DashboardController): karta każdej sekcji, którą konto może otworzyć ($cards). --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.dashboard.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.dashboard_intro') }}</p>
    <ul class="pg-panel__cards">
        @foreach ($cards as $card)
            <li>
                <a class="pg-panel__card pg-card pg-card--outlined" href="{{ $card->url }}">
                    <span class="pg-panel__card-icon"><x-polygon::icon :name="$card->item->icon" /></span>
                    <span class="pg-card__title">{{ $card->item->label }}</span>
                    <span class="pg-card__text">{{ $card->item->description }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endsection

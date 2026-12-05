{{-- Sekcja „Słowniki” (Http\Controllers\Panel\Dictionaries — jeden kontroler na zakładkę, wspólny DictionaryScreen): zakładki Panel\DictionaryTab i treść bieżącej — kraje, języki,
waluty (wyszukiwarka, stan, włączanie), kursy walut (filtr, dodanie i usunięcie kursu ręcznego, pobranie z NBP), święta
(kraj, rok, dodanie i usunięcie dnia wolnego, pobranie z Nager.Date) stawki VAT (kraj, nowa stawka, zakończenie stawki) i jednostki miar (kraj, podgląd).
Bez `dictionaries.manage` ($canManage) bez formularzy zmian. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.dictionaries.label'))

@section('content')
    <nav class="pg-panel__tabs pg-tabs" aria-label="{{ text('polygon::panel.sections.dictionaries.label') }}">
        @foreach (\Simplysmart\Polygon\Panel\DictionaryTab::cases() as $option)
            <a class="pg-tabs__tab" href="{{ route('polygon.' . $option->routeName()) }}" @if ($option === $tab) aria-current="page" @endif>{{ $option->label() }}</a>
        @endforeach
    </nav>
    @include('polygon::panel.dictionaries.' . $tab->value, ['dictionary' => $tab->dictionary()])
@endsection

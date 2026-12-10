{{-- Formularz zgłoszenia sygnalisty (ReportController::create): dziedzina, opis, osoba, której dotyczy, oraz dobrowolnie
dane sygnalisty — bez nich zgłoszenie jest anonimowe; po wysłaniu sygnalista dostaje kod sprawy. $organization,
$categories. --}}
@extends('polygon::whistleblowing.layout')

@section('title', text('polygon::whistleblowing.form.title', ['organization' => $organization->name]))

@section('content')
    <div class="pg-legal__intro pg-body-large">
        <p>{{ text('polygon::whistleblowing.form.lead') }}</p>
        <p>{{ text('polygon::whistleblowing.form.anonymous') }}</p>
    </div>
    <form class="pg-panel__fields" method="POST" action="{{ route('polygon.whistleblowing.store', ['organization' => $organization->token]) }}">
        @csrf
        <div class="pg-text-field">
            <select class="pg-text-field__input" id="wb-category" name="category" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="wb-category">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'category') }}</label>
        </div>
        <div class="pg-text-field">
            <textarea class="pg-text-field__input" id="wb-description" name="description" rows="8" required minlength="20" maxlength="{{ \Simplysmart\Polygon\Models\WhistleblowerReport::DESCRIPTION_MAX_LENGTH }}" placeholder=" ">{{ old('description') }}</textarea>
            <label class="pg-text-field__label" for="wb-description">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'description') }}</label>
        </div>
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="wb-concerned" name="concerned_person" value="{{ old('concerned_person') }}" maxlength="500" placeholder=" ">
            <label class="pg-text-field__label" for="wb-concerned">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'concerned_person') }}</label>
        </div>
        <fieldset class="pg-panel__fields">
            <legend class="pg-title-medium">{{ text('polygon::whistleblowing.form.identity') }}</legend>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="wb-name" name="reporter_name" value="{{ old('reporter_name') }}" maxlength="200" autocomplete="off" placeholder=" ">
                <label class="pg-text-field__label" for="wb-name">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'reporter_name') }}</label>
            </div>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="wb-contact" name="reporter_contact" value="{{ old('reporter_contact') }}" maxlength="500" autocomplete="off" placeholder=" ">
                <label class="pg-text-field__label" for="wb-contact">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'reporter_contact') }}</label>
            </div>
        </fieldset>
        <p class="pg-body-medium">{{ text('polygon::whistleblowing.form.privacy') }}</p>
        <p><button class="pg-button" type="submit"><x-polygon::icon name="publish" />{{ text('polygon::whistleblowing.form.submit') }}</button></p>
    </form>
    <p class="pg-body-medium"><a href="{{ route('polygon.whistleblowing.case') }}">{{ text('polygon::whistleblowing.form.have_code') }}</a></p>
@endsection

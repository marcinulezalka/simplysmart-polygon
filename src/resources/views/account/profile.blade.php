{{-- Profil konta strefy `polygon` w panelu (ekran ZoneView::Profile, Http\Controllers\Account\ProfileController): awatar
(inicjały, kolor etykiety, zdjęcie i jego usunięcie — jeden zapis, Http\Controllers\Account\AvatarController) i dane konta —
imię i nazwisko, adres e-mail tylko do odczytu i język interfejsu, gdy włączonych jest kilka. $zone, $account,
$avatar: Profile\AvatarData, $hasPhoto, $locales: array<kod, nazwa>, $currentLocale, $defaultLocale (nazwa domyślnego języka), wygląd konta (tryb kolorów
i rozmiar tekstu, Profile\AccountAppearance): $theme, $fontSize, $hasAppearance. --}}
@extends('polygon::layouts.panel')

@section('title', text('account.profile.title'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('account.profile.lead') }}</p>

    <div class="pg-profile">
        <form class="pg-panel__section pg-card pg-card--outlined pg-profile__photo" method="POST" action="{{ route($zone->routeName('account.avatar.update')) }}" enctype="multipart/form-data" aria-labelledby="profile-photo">
            @csrf
            @method('PUT')
            @php($avatarFields = \Simplysmart\Polygon\Profile\AccountAvatar::class)
            <h2 class="pg-card__title" id="profile-photo">{{ text('account.avatar.title') }}</h2>
            <x-polygon::avatar class="size-24" :initials="$avatar->initials" :photo="$avatar->photo" :color="$avatar->color" :label="$account->displayName()" />
            <div class="pg-panel__fields">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has($avatarFields::FIELD_INITIALS)])>
                    <input class="pg-text-field__input" id="profile-initials" name="{{ $avatarFields::FIELD_INITIALS }}" value="{{ old($avatarFields::FIELD_INITIALS, $avatar->initials) }}" required maxlength="2" autocomplete="off" placeholder=" " aria-describedby="profile-initials-hint">
                    <label class="pg-text-field__label" for="profile-initials">{{ text('account.avatar.initials') }}</label>
                    <p class="pg-text-field__supporting" id="profile-initials-hint">{{ text('account.avatar.initials_hint') }}</p>
                </div>
                <label class="pg-profile__color-field">
                    <input type="color" name="{{ $avatarFields::FIELD_COLOR }}" value="{{ strtolower(old($avatarFields::FIELD_COLOR, $avatar->color)) }}" required>
                    <span>{{ text('account.avatar.color') }}</span>
                </label>
            </div>
            <label class="pg-panel__file">
                <span>{{ text('account.avatar.photo') }}</span>
                <input type="file" name="{{ $avatarFields::FIELD_PHOTO }}" accept="image/png,image/jpeg,image/webp" aria-describedby="profile-photo-hint" @if ($errors->has($avatarFields::FIELD_PHOTO)) aria-invalid="true" @endif>
            </label>
            <p class="pg-panel__muted pg-body-small" id="profile-photo-hint">{{ text('account.avatar.photo_hint', ['size' => local_number($avatarFields::MAX_PHOTO_KILOBYTES / 1024)]) }}</p>
            @if ($hasPhoto)
                <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="{{ $avatarFields::FIELD_REMOVE_PHOTO }}" value="1">{{ text('account.avatar.remove') }}</label>
            @endif
            <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="save" />{{ text('account.avatar.save') }}</button></p>
        </form>

        <form class="pg-panel__section pg-card pg-card--outlined pg-profile__appearance" method="POST" action="{{ route($zone->routeName('account.appearance')) }}" aria-labelledby="profile-appearance">
            @csrf
            @method('PUT')
            <h2 class="pg-card__title" id="profile-appearance">{{ text('account.appearance.title') }}</h2>
            <p class="pg-panel__muted pg-body-small">{{ text('account.appearance.lead') }}</p>
            <div class="pg-panel__fields">
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="profile-theme" name="theme">
                        @foreach (\Simplysmart\Polygon\Enums\ColorTheme::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $theme)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="profile-theme">{{ text('account.appearance.theme') }}</label>
                </div>
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="profile-font-size" name="font_size">
                        @foreach (\Simplysmart\Polygon\Enums\FontSize::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $fontSize)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="profile-font-size">{{ text('account.appearance.font_size') }}</label>
                </div>
            </div>
            <p class="pg-panel__button-row">
                <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="save" />{{ text('account.appearance.save') }}</button>
                @if ($hasAppearance)
                    <button class="pg-button pg-button--text" type="submit" form="profile-appearance-reset">{{ text('account.appearance.reset') }}</button>
                @endif
            </p>
        </form>
        @if ($hasAppearance)
            <form id="profile-appearance-reset" method="POST" action="{{ route($zone->routeName('account.appearance.reset')) }}" hidden>
                @csrf
                @method('DELETE')
            </form>
        @endif

        <form class="pg-panel__section pg-card pg-card--outlined pg-profile__details" method="POST" action="{{ route($zone->routeName('account.profile.update')) }}" aria-labelledby="profile-details">
            @csrf
            @method('PUT')
            <h2 class="pg-card__title" id="profile-details">{{ text('account.profile.details') }}</h2>
            <div class="pg-panel__fields">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('name')])>
                    <input class="pg-text-field__input" id="profile-name" name="name" value="{{ old('name', $account->displayName()) }}" required maxlength="255" autocomplete="name" placeholder=" ">
                    <label class="pg-text-field__label" for="profile-name">{{ text('account.profile.fields.name') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="profile-email" value="{{ $account->emailAddress() }}" readonly placeholder=" ">
                    <label class="pg-text-field__label" for="profile-email">{{ text('account.profile.fields.email') }}</label>
                </div>
                @if ($locales !== [])
                    <div class="pg-text-field">
                        <select class="pg-text-field__input" id="profile-locale" name="locale">
                            <option value="">{{ text('account.profile.default_locale', ['name' => $defaultLocale]) }}</option>
                            @foreach ($locales as $code => $name)
                                <option value="{{ $code }}" lang="{{ $code }}" @selected(old('locale', $currentLocale) === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <label class="pg-text-field__label" for="profile-locale">{{ text('account.profile.fields.locale') }}</label>
                    </div>
                @endif
            </div>
            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('account.profile.save') }}</button></p>
        </form>
    </div>
@endsection

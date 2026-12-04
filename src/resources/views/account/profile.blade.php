{{-- Profil konta strefy `polygon` w panelu (ekran ZoneView::Profile, Http\Controllers\Account\ProfileController): zdjęcie awatara
(wysłanie, usunięcie) i dane konta — imię i nazwisko, adres e-mail tylko do odczytu, kolor awatara (radio z podglądem inicjałów)
i język interfejsu, gdy włączonych jest kilka. $zone, $account, $avatar: Profile\AvatarData, $hasPhoto, $color: Profile\AvatarColor,
$colors, $locales: array<kod, nazwa>, $currentLocale, $defaultLocale (nazwa domyślnego języka). --}}
@extends('polygon::layouts.panel')

@section('title', text('account.profile.title'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('account.profile.lead') }}</p>

    <div class="pg-profile">
        <section class="pg-panel__section pg-card pg-card--outlined pg-profile__photo" aria-labelledby="profile-photo">
            <h2 class="pg-card__title" id="profile-photo">{{ text('account.profile.photo') }}</h2>
            <x-polygon::avatar class="size-24" :initials="$avatar->initials" :photo="$avatar->photo" :color="$avatar->color" :label="$account->displayName()" />
            <form method="POST" action="{{ route($zone->routeName('account.avatar.store')) }}" enctype="multipart/form-data" class="pg-profile__upload">
                @csrf
                <label class="pg-profile__file">
                    <span>{{ text('account.profile.photo_file') }}</span>
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required aria-describedby="profile-photo-hint" @if ($errors->has('avatar')) aria-invalid="true" @endif>
                </label>
                <p class="pg-panel__muted pg-body-small" id="profile-photo-hint">{{ text('account.profile.photo_hint', ['size' => local_number(\Simplysmart\Polygon\Profile\AccountAvatar::MAX_KILOBYTES / 1024)]) }}</p>
                <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="upload" />{{ text('account.profile.photo_upload') }}</button></p>
            </form>
            @if ($hasPhoto)
                <form method="POST" action="{{ route($zone->routeName('account.avatar.destroy')) }}">
                    @csrf
                    @method('DELETE')
                    <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('account.profile.photo_remove') }}</button>
                </form>
            @endif
        </section>

        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route($zone->routeName('account.profile.update')) }}" aria-labelledby="profile-details">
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
                @php($selectedColor = old('avatar_color', $color->value))
                <fieldset class="pg-profile__colors">
                    <legend>{{ text('account.profile.fields.avatar_color') }}</legend>
                    @foreach ($colors as $option)
                        <label class="pg-profile__color" title="{{ $option->label() }}">
                            <input type="radio" name="avatar_color" value="{{ $option->value }}" @checked($selectedColor === $option->value)>
                            <x-polygon::avatar class="size-10" :initials="$avatar->initials" :color="$option->hex()" />
                            <span class="pg-visually-hidden">{{ $option->label() }}</span>
                        </label>
                    @endforeach
                </fieldset>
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

# Klawiatura numeryczna PIN-u

- [Pole z klawiaturą](#field)

Mechanizm i podział odpowiedzialności: [Klawiatura numeryczna PIN-u](../docs/strefy.md#klawiatura-numeryczna-pin-u).

<a name="field"></a>
## Pole z klawiaturą

Przycisk pokazuje klawisze. „C” czyści pole, „OK” wysyła formularz, a jego zwykły przycisk jest wtedy ukryty. Klawisze to tonalne koła M3 (co najmniej 48 px, WCAG 2.5.8)
z warstwą stanu przy najechaniu i wciśnięciu.

```blade preview
<form onsubmit="return false">
    <div data-pg-pinpad>
        <div class="pg-text-field pg-text-field--trailing">
            <input class="pg-text-field__input" id="pin" type="password" inputmode="numeric" maxlength="8" placeholder=" ">
            <label class="pg-text-field__label" for="pin">Kod PIN</label>
            <span class="pg-text-field__trailing"><button type="button" aria-label="Klawiatura" aria-expanded="false" aria-controls="pin-pinpad" data-pg-pinpad-toggle hidden>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('grid-3x3', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button></span>
        </div>
        <x-polygon::pinpad id="pin-pinpad" />
    </div>
    <p><button class="pg-button" type="submit" data-pg-pinpad-submit>Zatwierdź</button></p>
</form>
```

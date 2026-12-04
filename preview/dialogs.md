# Okna, menu i postęp

- [Okno dialogowe](#dialog)
- [Menu](#menu)
- [Postęp](#progress)

<a name="dialog"></a>
## Okno dialogowe

Natywny `<dialog>` otwierany `showModal()`: fokus zostaje w oknie, Esc zamyka, a po zamknięciu fokus wraca do przycisku (WCAG 2.4.3). Zaokrąglenie `extra-large`, tło przyciemniające `scrim`.

```blade preview
<dialog class="pg-dialog" open aria-labelledby="dialog-title" style="position: static">
    <h2 class="pg-dialog__headline" id="dialog-title">Usunąć fakturę?</h2>
    <p>Faktura FV/12 zniknie z listy. Można ją przywrócić z kosza przez 30 dni.</p>
    <div class="pg-dialog__actions">
        <button class="pg-button pg-button--text" type="button">Anuluj</button>
        <button class="pg-button pg-button--danger" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('trash-2', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Usuń</button>
    </div>
</dialog>
```

<a name="menu"></a>
## Menu

```blade preview
<ul class="pg-menu" role="menu" aria-label="Akcje faktury">
    <li role="none"><button class="pg-menu__item" type="button" role="menuitem">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('pencil', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Edytuj</button></li>
    <li role="none"><button class="pg-menu__item" type="button" role="menuitem">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('copy', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Duplikuj</button></li>
    <li role="none"><button class="pg-menu__item" type="button" role="menuitem">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('download', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Pobierz PDF</button></li>
</ul>
```

<a name="progress"></a>
## Postęp

Natywny `<progress>` z nazwą (`aria-label` albo `<label>`).

```blade preview
<progress class="pg-progress" value="60" max="100" aria-label="Wysyłanie faktur">60%</progress>
```
